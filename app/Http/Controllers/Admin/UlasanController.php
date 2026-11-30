<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UlasanController extends Controller
{
    /**
     * Menampilkan daftar kelola ulasan pelanggan
     */
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $query = Review::with('produk')->latest();

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter rating bintang
        if ($request->filled('rating')) {
            $query->where('rating', $request->rating);
        }

        // Pencarian nama pelanggan, komentar, atau nama produk
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('comment', 'like', "%{$search}%")
                    ->orWhereHas('produk', function ($p) use ($search) {
                        $p->where('nama', 'like', "%{$search}%");
                    });
            });
        }

        // Filter hanya ada foto
        if ($request->boolean('has_photo') || $request->input('has_photo') == '1') {
            $query->whereNotNull('image_path')->where('image_path', '!=', '');
        }

        if ($request->input('export') === 'csv') {
            $exportReviews = $query->get();
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="laporan-ulasan-'.date('YmdHis').'.csv"',
            ];

            return response()->stream(function () use ($exportReviews) {
                $handle = fopen('php://output', 'w');
                fputs($handle, "\xEF\xBB\xBF");
                fputcsv($handle, ['ID', 'Tanggal', 'Nama Pelanggan', 'Produk', 'Rating', 'Komentar', 'Status Moderasi']);

                foreach ($exportReviews as $rev) {
                    fputcsv($handle, [
                        $rev->id,
                        $rev->created_at ? $rev->created_at->format('d/m/Y H:i') : '-',
                        $rev->customer_name,
                        $rev->produk->nama ?? 'Produk Dihapus',
                        $rev->rating,
                        $rev->comment,
                        $rev->status,
                    ]);
                }
                fclose($handle);
            }, 200, $headers);
        }

        $ulasans = $query->paginate(10)->withQueryString();

        // Hitungan ringkasan statistik
        $allCount = Review::count();
        $avgRating = $allCount > 0 ? round(Review::avg('rating'), 1) : 5.0;
        $mediaCount = Review::whereNotNull('image_path')->where('image_path', '!=', '')->count();
        $verifiedCount = Review::where(function ($q) {
            $q->whereNotNull('user_id')->orWhereNotNull('order_id');
        })->count();
        $bintang5Count = Review::where('rating', 5)->count();

        $counts = [
            'all' => $allCount,
            'menunggu' => Review::where('status', 'Menunggu')->count(),
            'disetujui' => Review::where('status', 'Disetujui')->count(),
            'ditolak' => Review::where('status', 'Ditolak')->count(),
            'avg_rating' => $avgRating ?: 5.0,
            'media_count' => $mediaCount,
            'verified_count' => $verifiedCount,
            'bintang_5' => $bintang5Count,
        ];

        return view('admin.ulasans.index', compact('ulasans', 'counts'));
    }

    /**
     * Memperbarui status moderasi ulasan (Disetujui, Ditolak)
     */
    public function updateStatus(Request $request, Review $ulasan): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'status' => ['required', 'in:Disetujui,Ditolak'],
            ], [
                'status.required' => 'Harap pilih tindakan moderasi terlebih dahulu.',
                'status.in' => 'Tindakan moderasi tidak valid. Pilih Disetujui atau Ditolak.',
            ]);

            $ulasan->update([
                'status' => $validated['status'],
            ]);

            $label = $validated['status'] === 'Disetujui' ? 'ditampilkan di web' : 'disembunyikan';

            return back()->with('success', "Ulasan dari {$ulasan->customer_name} berhasil {$label}.");
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => 'Gagal memperbarui status ulasan: '.$e->getMessage()]);
        }
    }

    /**
     * Menghapus ulasan pelanggan
     */
    public function destroy(Review $ulasan): RedirectResponse
    {
        try {
            $customerName = $ulasan->customer_name;
            $ulasan->delete();

            return back()->with('success', "Ulasan dari {$customerName} berhasil dihapus.");
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => 'Gagal menghapus ulasan: '.$e->getMessage()]);
        }
    }
}
