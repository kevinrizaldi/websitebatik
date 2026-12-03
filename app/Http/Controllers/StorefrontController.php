<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class StorefrontController extends Controller
{
    public function home(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('dashboard');
        }

        $produks = collect();
        $produkTerbaru = collect();
        $produkRating = collect();
        $bannerProduk = collect();
        $kategoris = collect();

        try {
            $approvedReviews = static fn ($query) => $query->where('status', 'Disetujui');

            if (Schema::hasTable('produk')) {
                $produks = Product::query()
                    ->where('status', '!=', 'Diarsipkan')
                    ->where('unggulan', true)
                    ->withAvg(['reviews as avg_rating' => $approvedReviews], 'rating')
                    ->withCount(['reviews as approved_reviews_count' => $approvedReviews])
                    ->withTerjual()
                    ->latest()
                    ->take(8)
                    ->get();

                // Prioritaskan produk utama (unggulan) pilihan admin untuk carousel banner
                $bannerProduk = Product::query()
                    ->where('status', '!=', 'Diarsipkan')
                    ->where('unggulan', true)
                    ->withAvg(['reviews as avg_rating' => $approvedReviews], 'rating')
                    ->latest()
                    ->take(4)
                    ->get();

                if ($bannerProduk->count() < 4) {
                    $remainingNeeded = 4 - $bannerProduk->count();
                    $additionalProduk = Product::query()
                        ->where('status', '!=', 'Diarsipkan')
                        ->whereNotIn('kode_produk', $bannerProduk->modelKeys())
                        ->withAvg(['reviews as avg_rating' => $approvedReviews], 'rating')
                        ->latest()
                        ->take($remainingNeeded)
                        ->get();

                    $bannerProduk = $bannerProduk
                        ->concat($additionalProduk)
                        ->unique('kode_produk')
                        ->values();
                }
            }

            if (Schema::hasTable('kategori')) {
                $kategoris = Category::withCount('produks')->orderBy('nama_kategori')->get();
            }
        } catch (Throwable $e) {
            Log::warning('Error loading homepage data: '.$e->getMessage(), ['exception' => $e]);
            $produks = collect();
            $produkTerbaru = collect();
            $produkRating = collect();
            $bannerProduk = collect();
            $kategoris = collect();
        }

        return view('welcome', compact('produks', 'produkTerbaru', 'produkRating', 'bannerProduk', 'kategoris'));
    }

    public function koleksi(): View
    {
        $produks = collect();
        $kategoris = collect();

        try {
            if (Schema::hasTable('produk')) {
                $approvedReviews = static fn ($query) => $query->where('status', 'Disetujui');
                $produks = Product::query()
                    ->where('status', '!=', 'Diarsipkan')
                    ->withAvg(['reviews as avg_rating' => $approvedReviews], 'rating')
                    ->withCount(['reviews as approved_reviews_count' => $approvedReviews])
                    ->withTerjual()
                    ->latest()
                    ->get();
            }
            if (Schema::hasTable('kategori')) {
                $kategoris = Category::withCount('produks')->orderBy('nama_kategori')->get();
            }
        } catch (Throwable $e) {
            Log::warning('Error loading produk catalog: '.$e->getMessage(), ['exception' => $e]);
            $produks = collect();
            $kategoris = collect();
        }

        return view('koleksi', compact('produks', 'kategoris'));
    }

    public function produkDetail(?string $id = null): View
    {
        if (! $id) {
            abort(404);
        }

        $produk = Product::find($id);
        if (! $produk) {
            abort(404);
        }

        $produksTerkait = collect();
        $ulasans = collect();
        $ratingAvg = 0;
        $ratingCount = 0;
        $ratingBars = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

        try {
            $produksTerkait = Product::where('kode_produk', '!=', $produk->kode_produk)->latest()->take(4)->get();

            if (Schema::hasTable('ulasan')) {
                $approved = Review::where('kode_produk', $produk->kode_produk)->where('status', 'Disetujui');
                $ulasans = (clone $approved)->latest()->take(6)->get();
                $ratingCount = (clone $approved)->count();
                $ratingAvg = $ratingCount > 0 ? round((float) (clone $approved)->avg('rating'), 1) : 0;
                foreach ([5, 4, 3, 2, 1] as $star) {
                    $ratingBars[$star] = (clone $approved)->where('rating', $star)->count();
                }
            }
        } catch (Throwable $e) {
            Log::warning('Error loading product detail relations: '.$e->getMessage(), ['exception' => $e]);
            $produksTerkait = collect();
            $ulasans = collect();
        }

        return view('produk-detail', compact('produk', 'produksTerkait', 'ulasans', 'ratingAvg', 'ratingCount', 'ratingBars'));
    }
}
