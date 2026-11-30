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
    public function index(Request $request): View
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

        // Pencarian nama pelanggan, komentar, nama produk, atau SKU produk
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('comment', 'like', "%{$search}%")
                    ->orWhereHas('produk', function ($p) use ($search) {
                        $p->where('name', 'like', "%{$search}%")
                            ->orWhere('nama', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
            });
        }

        $ulasans = $query->paginate(10)->withQueryString();

        // Hitungan ringkasan statistik
        $allCount = Review::count();
        $avgRating = $allCount > 0 ? round(Review::avg('rating'), 1) : 5.0;
        $mediaCount = $this->applyHasPhotoFilter(Review::query())->count();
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

    private function applyHasPhotoFilter($query)
    {
        return $query->where(function ($q) {
            $q->where(function ($sub) {
                $sub->whereNotNull('image_path')->where('image_path', '!=', '');
            })->orWhere(function ($sub) {
                $sub->whereNotNull('photos')
                    ->where('photos', '!=', '')
                    ->where('photos', '!=', '[]');
            });
        });
    }
}
