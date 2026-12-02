<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Shipment;
use App\Services\MidtransService;
use App\Services\OrderLifecycleService;
use App\Services\RajaOngkirService;
use App\Support\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * The canonical order lifecycle and allowed admin transitions.
     * Pesanan boleh dibatalkan sebelum Dikirim (customer mengajukan, admin menyetujui);
     * refund diproses manual di luar sistem (Midtrans Dashboard/transfer).
     */
    protected array $allowedTransitions = OrderStatus::TRANSITIONS;

    protected function normalizeStatus(string $status): string
    {
        return OrderStatus::normalize($status);
    }

    public function index(Request $request)
    {
        $counts = [
            'all' => Order::count(),
            'menunggu_pembayaran' => Order::where('status', Order::STATUS_UNPAID)->count(),
            'menunggu_diproses' => Order::where('status', Order::STATUS_WAITING_PROCESS)->count(),
            'diproses' => Order::where('status', Order::STATUS_PROCESSING)->count(),
            'dikirim' => Order::where('status', Order::STATUS_SHIPPED)->count(),
            'selesai' => Order::where('status', Order::STATUS_COMPLETED)->count(),
            'dibatalkan' => Order::where('status', Order::STATUS_CANCELLED)->count(),
        ];

        // Metrik Keuangan & Pembayaran Midtrans Gateway (Omzet Bulan Berjalan)
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $pendingCount = Order::paymentPending()->count();
        $pendingAmount = (float) Order::paymentPending()->sum('total_harga');
        $monthlyPaidQuery = Order::paid()->whereBetween('created_at', [$monthStart, $monthEnd]);
        $successCount = (clone $monthlyPaidQuery)->count();
        $successAmount = (float) $monthlyPaidQuery->sum('total_harga');
        $gatewayAmount = (float) Payment::whereIn('status_pembayaran', [Payment::STATUS_PAID, 'settlement', 'capture'])
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->sum('jumlah_bayar');
        if ($gatewayAmount <= 0) {
            $gatewayAmount = $successAmount;
        }

        // Metrik Logistik & Ekspedisi Pengiriman RajaOngkir
        $dalamPerjalananCount = Order::where('status', Order::STATUS_SHIPPED)->count();
        $diterimaCount = Order::where('status', Order::STATUS_COMPLETED)->count();
        $originInfo = app(RajaOngkirService::class)->getOriginInfo();

        $query = Order::with(['items.produk', 'pembayaran', 'pengiriman', 'user'])->latest();

        // Filter Status Pesanan Utama
        if ($request->filled('status')) {
            $query->where('status', OrderStatus::normalize((string) $request->status));
        }

        // Filter Ekspedisi Kurir (JNE, POS, TIKI)
        if ($request->filled('ekspedisi') && $request->ekspedisi !== 'all') {
            $ekspedisi = $request->ekspedisi;
            $query->where(function ($q) use ($ekspedisi): void {
                $q->where('metode_pembayaran', 'like', "%{$ekspedisi}%")
                    ->orWhereHas('pengiriman', function ($sq) use ($ekspedisi): void {
                        $sq->where('ekspedisi', 'like', "%{$ekspedisi}%")
                            ->orWhere('no_resi', 'like', "%{$ekspedisi}%");
                    });
            });
        }

        // Filter Status Pembayaran Midtrans Gateway
        if ($request->filled('pembayaran')) {
            $pembayaran = $request->pembayaran;
            if ($pembayaran === 'pending') {
                $query->paymentPending();
            } elseif ($pembayaran === 'settlement' || $pembayaran === 'success') {
                $query->paid();
            } elseif ($pembayaran === 'failed') {
                $query->paymentFailed();
            }
        }

        // Pencarian Terpadu (Order ID, Pelanggan, Telepon, Alamat, Resi, Metode)
        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search): void {
                $q->where('kode_pesanan', 'like', "%{$search}%")
                    ->orWhere('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('no_telepon', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%")
                    ->orWhere('no_resi', 'like', "%{$search}%")
                    ->orWhere('metode_pembayaran', 'like', "%{$search}%")
                    ->orWhereHas('pengiriman', function ($sq) use ($search): void {
                        $sq->where('no_resi', 'like', "%{$search}%")
                            ->orWhere('ekspedisi', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query->paginate(10)->withQueryString();
        $allowedTransitions = $this->allowedTransitions;

        return view('admin.orders.index', compact(
            'orders',
            'counts',
            'allowedTransitions',
            'pendingAmount',
            'pendingCount',
            'successAmount',
            'successCount',
            'gatewayAmount',
            'dalamPerjalananCount',
            'diterimaCount',
            'originInfo'
        ));
    }

    public function show(Order $order)
    {
        $order->load(['items.produk', 'user', 'pembayaran', 'pengiriman']);

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        try {
            if (! $request->filled('status') || empty(trim($request->status))) {
                return redirect()->back()->withErrors([
                    'status' => "Silakan pilih status tujuan terlebih dahulu untuk pesanan #{$order->code} sebelum menekan tombol Ubah!",
                ]);
            }

            $request->validate([
                'status' => ['required', 'string', Rule::in(OrderStatus::ALL)],
                'tracking_number' => [
                    'nullable',
                    'string',
                    'max:30',
                    'regex:/^[A-Za-z0-9\-]+$/',
                    Rule::unique('pesanan', 'no_resi')
                        ->ignore($order->id_pesanan, 'id_pesanan')
                        ->whereNotNull('no_resi'),
                ],
            ], [
                'tracking_number.regex' => 'Nomor resi hanya boleh berisi huruf dan angka tanpa simbol khusus.',
                'tracking_number.unique' => 'Nomor resi ini sudah digunakan oleh pesanan lain.',
            ]);

            $newStatus = $this->normalizeStatus($request->status);
            $currentStatus = $order->status;

            if ($newStatus === $currentStatus) {
                if ($request->filled('tracking_number')) {
                    $cleanTracking = strtoupper(trim((string) $request->tracking_number));
                    $order->update(['no_resi' => $cleanTracking]);

                    // Update shipment table
                    Shipment::updateOrCreate(
                        ['pesanan_id' => $order->id_pesanan],
                        ['no_resi' => $cleanTracking]
                    );

                    return redirect()->back()->with('success', "Nomor resi untuk pesanan #{$order->code} berhasil diperbarui.");
                }

                return redirect()->back()->withErrors([
                    'status' => "Pesanan #{$order->code} saat ini sudah berstatus \"{$currentStatus}\". Silakan pilih status yang berbeda untuk mengubahnya.",
                ]);
            }

            $allowed = $this->allowedTransitions[$currentStatus] ?? [];

            if (empty($allowed)) {
                return redirect()->back()->withErrors([
                    'status' => "Pesanan #{$order->code} berstatus \"{$currentStatus}\" dan sudah final, tidak dapat diubah lagi.",
                ]);
            }

            if (! in_array($newStatus, $allowed)) {
                $allowedList = implode(', ', $allowed);

                return redirect()->back()->withErrors([
                    'status' => "Pesanan #{$order->code}: status \"{$currentStatus}\" hanya boleh diubah ke → {$allowedList}.",
                ]);
            }

            if ($newStatus === OrderStatus::WAITING_FOR_PROCESSING && ! $order->isCountedAsPaid()) {
                return redirect()->back()->withErrors([
                    'status' => "Pesanan #{$order->code} hanya dapat menunggu proses setelah pembayaran terkonfirmasi.",
                ]);
            }

            // Validasi wajib nomor resi jika status diubah ke 'Dikirim'
            if ($newStatus === OrderStatus::SHIPPED && empty(trim($request->tracking_number ?? '')) && empty(trim($order->tracking_number ?? ''))) {
                return redirect()->back()->withErrors([
                    'tracking_number' => "Untuk mengubah status pesanan #{$order->code} ke \"Dikirim\", Anda harus memasukkan Nomor Resi pengiriman terlebih dahulu!",
                ]);
            }

            $payload = ['status' => $newStatus];
            if ($request->filled('tracking_number')) {
                $payload['no_resi'] = strtoupper(trim((string) $request->tracking_number));
            }

            $order->update($payload);

            // Sync Shipment Record
            $pengirimanStatus = match ($newStatus) {
                OrderStatus::SHIPPED => 'Dikirim',
                OrderStatus::COMPLETED => 'Diterima',
                OrderStatus::PROCESSING => 'Diproses',
                default => 'Menunggu Pengiriman',
            };

            $shipmentData = [
                'no_resi' => $payload['no_resi'] ?? $order->no_resi,
                'status_pengiriman' => $pengirimanStatus,
            ];
            if ($newStatus === OrderStatus::SHIPPED) {
                $shipmentData['tanggal_kirim'] = now();
            }

            Shipment::updateOrCreate(
                ['pesanan_id' => $order->id_pesanan],
                $shipmentData
            );

            if ($order->user) {
                try {
                    $order->user->notify(new \App\Notifications\OrderStatusNotification($order, $newStatus));
                } catch (\Throwable $e) {
                    // Silently ignore
                }
            }

            return redirect()->back()->with(
                'success',
                "Status pesanan #{$order->code} berhasil diubah: \"{$currentStatus}\" → \"{$newStatus}\"."
            );
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return redirect()->back()->withErrors([
                'status' => "Gagal mengubah status pesanan #{$order->code}: ".$e->getMessage(),
            ]);
        }
    }

    /**
     * Update Shipping Details specifically (ekspedisi, resi, tanggal kirim, status).
     */
    public function updatePengiriman(Request $request, Order $order)
    {
        $currentStatus = $this->normalizeStatus($order->status);

        if (in_array($currentStatus, [OrderStatus::COMPLETED, OrderStatus::CANCELLED], true)) {
            return redirect()->back()->withErrors([
                'no_resi' => "Pesanan #{$order->code} sudah berstatus \"{$order->status}\", simpan resi dan tandai dikirim tidak dapat dilakukan berulang.",
            ]);
        }

        if ($currentStatus === OrderStatus::WAITING_FOR_PAYMENT) {
            return redirect()->back()->withErrors([
                'no_resi' => "Pesanan #{$order->code} belum dibayar. Verifikasi pembayaran terlebih dahulu sebelum menandai Dikirim.",
            ]);
        }

        $validated = $request->validate([
            'ekspedisi' => 'required|string|max:100',
            'no_resi' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9\-]+$/',
                Rule::unique('pesanan', 'no_resi')
                    ->ignore($order->id_pesanan, 'id_pesanan')
                    ->whereNotNull('no_resi'),
            ],
            'tanggal_kirim' => 'nullable|date',
            'status_pengiriman' => 'required|string|in:Menunggu Pengiriman,Diproses,Dikirim,Diterima',
            'catatan' => 'nullable|string|max:500',
        ], [
            'no_resi.required' => 'Nomor resi wajib diisi.',
            'no_resi.regex' => 'Nomor resi hanya boleh berisi huruf dan angka tanpa simbol khusus.',
            'no_resi.unique' => 'Nomor resi ini sudah digunakan oleh pesanan lain.',
        ]);

        if ($validated['status_pengiriman'] === OrderStatus::SHIPPED && $currentStatus !== OrderStatus::PROCESSING) {
            return redirect()->back()->withErrors([
                'status_pengiriman' => "Pesanan #{$order->code} harus berstatus Diproses sebelum dapat dikirim.",
            ]);
        }

        if ($validated['status_pengiriman'] === 'Diterima' && $currentStatus !== OrderStatus::SHIPPED) {
            return redirect()->back()->withErrors([
                'status_pengiriman' => "Pesanan #{$order->code} harus berstatus Dikirim sebelum dapat diselesaikan.",
            ]);
        }

        $cleanResi = strtoupper(trim((string) $validated['no_resi']));
        $order->update(['no_resi' => $cleanResi]);

        // If shipping status is Dikirim, ensure order status is at least Dikirim
        if ($validated['status_pengiriman'] === 'Dikirim' && $order->status !== OrderStatus::SHIPPED) {
            $order->update(['status' => OrderStatus::SHIPPED]);
        } elseif ($validated['status_pengiriman'] === 'Diterima' && $order->status !== OrderStatus::COMPLETED) {
            $order->update(['status' => OrderStatus::COMPLETED]);
        }

        Shipment::updateOrCreate(
            ['pesanan_id' => $order->id_pesanan],
            [
                'ekspedisi' => $validated['ekspedisi'],
                'no_resi' => $cleanResi,
                'tanggal_kirim' => $validated['tanggal_kirim'] ?? now(),
                'status_pengiriman' => $validated['status_pengiriman'],
                'catatan' => $validated['catatan'] ?? null,
            ]
        );

        if ($order->user && in_array($order->status, [OrderStatus::SHIPPED, OrderStatus::COMPLETED], true)) {
            try {
                $order->user->notify(new \App\Notifications\OrderStatusNotification($order, $order->status));
            } catch (\Throwable $e) {
                // Silently ignore
            }
        }

        return redirect()->back()->with('success', "Informasi pengiriman & nomor resi pesanan #{$order->code} berhasil diperbarui.");
    }

    public function cancel(Order $order)
    {
        try {
            $currentStatus = $this->normalizeStatus($order->status);
            $allowed = $this->allowedTransitions[$currentStatus] ?? [];

            if (! in_array(OrderStatus::CANCELLED, $allowed, true)) {
                return redirect()->back()->withErrors([
                    'status' => "Pesanan #{$order->code} berstatus \"{$order->status}\" dan tidak dapat dibatalkan.",
                ]);
            }

            DB::transaction(function () use ($order): void {
                // Kembalikan stok produk jika dibatalkan sebelum selesai/dikirim
                if (! in_array($order->status, [OrderStatus::COMPLETED, OrderStatus::SHIPPED], true)) {
                    foreach ($order->items as $item) {
                        if ($item->produk) {
                            $item->produk->incrementStokForUkuran($item->extractPurchasedSize(), $item->quantity);
                        }
                    }
                }

                $order->update([
                    'status' => OrderStatus::CANCELLED,
                    'status_pembayaran' => Order::PAYMENT_CANCELLED,
                    'tanggal_pengajuan_batal' => null,
                ]);

                // Cancel pending payment attempts locally and on Midtrans
                $pendingPayments = $order->payments()->where('status_pembayaran', Payment::STATUS_PENDING)->get();
                foreach ($pendingPayments as $p) {
                    $p->status = Payment::STATUS_CANCELLED;
                    $p->save();

                    try {
                        app(\App\Services\Midtrans\MidtransService::class)->cancelTransaction($p->midtrans_order_id);
                    } catch (\Throwable) {
                        // Ignore if already cancelled or expired on Midtrans
                    }
                }
            });

            if ($order->user) {
                try {
                    $order->user->notify(new \App\Notifications\OrderStatusNotification($order, OrderStatus::CANCELLED));
                } catch (\Throwable $e) {
                    // Silently ignore
                }
            }

            return redirect()->back()->with('success', "Pesanan #{$order->code} berhasil dibatalkan dan stok produk telah dikembalikan.");
        } catch (\Exception $e) {
            return redirect()->back()->withErrors([
                'status' => "Gagal membatalkan pesanan #{$order->code}: ".$e->getMessage(),
            ]);
        }
    }

    /**
     * Admin menolak permintaan pembatalan customer — status pesanan tetap berjalan.
     */
    public function rejectCancellation(Order $order, OrderLifecycleService $lifecycle)
    {
        try {
            if (! $lifecycle->rejectCancellation($order)) {
                return redirect()->back()->withErrors([
                    'status' => "Pesanan #{$order->code} tidak memiliki permintaan pembatalan yang perlu ditolak.",
                ]);
            }

            return redirect()->back()->with(
                'success',
                "Permintaan pembatalan pesanan #{$order->code} ditolak. Pesanan tetap diproses."
            );
        } catch (\Exception $e) {
            return redirect()->back()->withErrors([
                'status' => "Gagal menolak permintaan pembatalan pesanan #{$order->code}: ".$e->getMessage(),
            ]);
        }
    }

    /**
     * Sinkronisasi status transaksi pembayaran secara langsung dari gateway Midtrans.
     */
    public function syncPayment(Request $request, Order $order)
    {
        try {
            /** @var MidtransService $midtransService */
            $midtransService = app(MidtransService::class);
            $refreshed = $midtransService->refreshFromMidtrans($order);

            if ($refreshed) {
                return redirect()->back()->with('success', "Status pembayaran Midtrans untuk pesanan #{$order->code} berhasil diperbarui: {$order->fresh()->status}.");
            }

            return redirect()->back()->with('success', "Pemeriksaan status gateway Midtrans untuk pesanan #{$order->code} selesai.");
        } catch (\Exception $e) {
            return redirect()->back()->withErrors([
                'status' => 'Gagal menyinkronkan status Midtrans: '.$e->getMessage(),
            ]);
        }
    }

    /**
     * Sinkronisasi massal status transaksi Midtrans untuk seluruh pesanan pending/aktif.
     */
    public function syncAllPayments(Request $request)
    {
        try {
            /** @var MidtransService $midtransService */
            $midtransService = app(MidtransService::class);
            $pendingOrders = Order::paymentPending()
                ->latest()
                ->take(25)
                ->get();

            $updatedCount = 0;
            foreach ($pendingOrders as $order) {
                if ($midtransService->refreshFromMidtrans($order)) {
                    $updatedCount++;
                }
            }

            return redirect()->back()->with('success', 'Sinkronisasi gateway Midtrans untuk seluruh pesanan aktif berhasil diperiksa.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors([
                'status' => 'Gagal menyinkronkan gateway Midtrans: '.$e->getMessage(),
            ]);
        }
    }
}
