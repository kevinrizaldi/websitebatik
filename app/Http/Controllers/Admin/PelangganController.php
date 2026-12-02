<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PelangganController extends Controller
{
    /**
     * Display customer & patron directory.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $tier = $request->input('tier', 'all');
        $sort = $request->input('sort', 'spend_desc');

        $query = User::query()
            ->where(function ($q): void {
                $q->where('peran', '!=', 'admin')->orWhereNull('peran');
            })
            ->with(['orders', 'alamats']);

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('no_telepon', 'like', "%{$search}%")
                    ->orWhere('kode_pengguna', 'like', "%{$search}%");
            });
        }

        $allCustomers = $query->get();

        // Calculate metrics
        $totalPelanggan = User::where(function ($q): void {
            $q->where('peran', '!=', 'admin')->orWhereNull('peran');
        })->count();

        $paidStatuses = array_merge(Order::PAID_STATUSES, [Order::STATUS_WAITING_PROCESS]);
        $cancelledStatuses = ['Batal', 'Dibatalkan', 'batal', 'dibatalkan', 'cancel', 'cancelled', 'expire', 'expired'];

        // Attach computed values
        $patrons = $allCustomers->map(function (User $user) use ($paidStatuses, $cancelledStatuses) {
            $orders = $user->orders;
            $ordersCount = $orders->count();
            $totalSpent = (float) $orders->filter(function (Order $order) use ($paidStatuses, $cancelledStatuses): bool {
                $isPaid = $order->payment_status === Order::PAYMENT_PAID || in_array($order->status, $paidStatuses, true);

                return $isPaid && ! in_array($order->status, $cancelledStatuses, true);
            })->sum('total_price');
            $primaryAddress = $user->alamats->first();
            $city = $primaryAddress ? ($primaryAddress->kota.', '.$primaryAddress->provinsi) : 'Indonesia';

            return (object) [
                'id' => $user->id,
                'patron_code' => $user->kode_pengguna ? '#'.$user->kode_pengguna : '#'.User::roleCodePrefix($user->peran).'-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
                'name' => $user->name,
                'initials' => strtoupper(substr($user->name, 0, 2)),
                'email' => $user->email,
                'phone' => $user->phone ?: '-',
                'clean_phone' => $user->phone ? preg_replace('/[^0-9]/', '', (string) $user->phone) : null,
                'city' => $city,
                'orders_count' => $ordersCount,
                'total_spent' => $totalSpent,
                'has_pending' => $orders->whereIn('status', ['Menunggu Pembayaran', 'Belum Dibayar', 'Menunggu Verifikasi'])->isNotEmpty(),
            ];
        });

        // Summary counts
        $repeatCount = $patrons->filter(fn ($p) => $p->orders_count >= 2)->count();
        $repeatRate = $totalPelanggan > 0 ? round(($repeatCount / $totalPelanggan) * 100, 1) : 0;
        $totalOmzet = (float) $patrons->sum('total_spent');

        // Sort collection
        $patrons = match ($sort) {
            'spend_asc' => $patrons->sortBy('total_spent'),
            'orders_desc' => $patrons->sortByDesc('orders_count'),
            'name_asc' => $patrons->sortBy('name'),
            default => $patrons->sortByDesc('total_spent'),
        };

        // Customer growth calculation
        $startThisMonth = now()->startOfMonth();
        $startLastMonth = now()->subMonth()->startOfMonth();
        $endLastMonth = now()->subMonth()->endOfMonth();

        $customersThisMonth = User::where(function ($q): void {
            $q->where('peran', '!=', 'admin')->orWhereNull('peran');
        })->where('created_at', '>=', $startThisMonth)->count();

        $customersLastMonth = User::where(function ($q): void {
            $q->where('peran', '!=', 'admin')->orWhereNull('peran');
        })->whereBetween('created_at', [$startLastMonth, $endLastMonth])->count();

        $growthPercent = $customersLastMonth > 0
            ? round((($customersThisMonth - $customersLastMonth) / $customersLastMonth) * 100)
            : ($customersThisMonth > 0 ? 100 : 0);

        return view('admin.pelanggan.index', [
            'patrons' => $patrons,
            'totalPelanggan' => $totalPelanggan,
            'customersThisMonth' => $customersThisMonth,
            'growthPercent' => $growthPercent,
            'repeatRate' => $repeatRate,
            'totalOmzet' => $totalOmzet,
            'search' => $search,
            'sort' => $sort,
        ]);
    }
}
