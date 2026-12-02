<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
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
        $query = Review::with(['produk', 'order.items'])->latest();

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter rating bintang
        if ($request->filled('rating')) {
            $query->where('rating', $request->rating);
        }

        // Filter per produk
        if ($request->filled('produk_id')) {
            $query->where('kode_produk', $request->string('produk_id')->toString());
        }

        // Pencarian nama pelanggan, komentar, nama produk, atau SKU produk
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('komentar', 'like', "%{$search}%")
                    ->orWhereHas('produk', function ($p) use ($search) {
                        $p->where('nama', 'like', "%{$search}%")
                            ->orWhere('kode_produk', 'like', "%{$search}%");
                    });
            });
        }

        $ulasans = $query->paginate(10)->withQueryString();

        // Hitungan ringkasan statistik
        $allCount = Review::count();
        $avgRating = $allCount > 0 ? round(Review::avg('rating'), 1) : 5.0;
        $mediaCount = $this->applyHasPhotoFilter(Review::query())->count();
        $verifiedCount = Review::where(function ($q) {
            $q->whereNotNull('pengguna_id')->orWhereNotNull('pesanan_id');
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

        $produks = Product::query()->orderBy('nama')->get();

        return view('admin.ulasans.index', compact('ulasans', 'counts', 'produks'));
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
        return $query->whereNotNull('foto')
            ->where('foto', '!=', '')
            ->where('foto', '!=', '[]');
    }
}
