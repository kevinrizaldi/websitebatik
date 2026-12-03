<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Review;
use App\Services\MidtransService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class PesananController extends Controller
{
    public function index(): View
    {
        $orders = collect();
        $reviewedIds = [];
        $reviewedPairs = [];
        $reviewMap = [];
        $pesananAktif = 0;

        try {
            if (Schema::hasTable('pesanan') && Auth::check()) {
                $orders = Order::with(['items.produk', 'payments'])
                    ->where('pengguna_id', Auth::id())
                    ->latest()
                    ->get();

                foreach ($orders as $ord) {
                    if ($ord->isPaymentExpired()) {
                        $ord->markAsExpired();
                    }
                }

                app(MidtransService::class)->refreshPendingOrders($orders);

                $pesananAktif = Order::where('pengguna_id', Auth::id())
                    ->whereIn('status', Order::ACTIVE_STATUSES)
                    ->count();

                if (Schema::hasTable('ulasan')) {
                    $myReviews = Review::where('pengguna_id', Auth::id())
                        ->get(['id_ulasan', 'pesanan_id', 'kode_produk', 'rating', 'komentar']);
                    $reviewedIds = $myReviews->pluck('kode_produk')->all();
                    $reviewedPairs = $myReviews->whereNotNull('pesanan_id')
                        ->groupBy('pesanan_id')
                        ->map(fn ($rows) => $rows->pluck('kode_produk')->all())
                        ->all();
                    foreach ($myReviews as $review) {
                        if ($review->order_id) {
                            $reviewMap[$review->order_id][$review->kode_produk] = [
                                'id' => $review->id,
                                'rating' => $review->rating,
                                'comment' => $review->comment,
                            ];
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            $orders = collect();
            $pesananAktif = 0;
        }

        return view('pesanan', compact('orders', 'reviewedIds', 'reviewedPairs', 'reviewMap', 'pesananAktif'));
    }

    public function show(string $orderParam): View|RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $cleanParam = trim(ltrim($orderParam, '#'));

        $order = Order::with(['items.produk', 'shipment', 'payments', 'user'])
            ->where('pengguna_id', Auth::id())
            ->where(function ($q) use ($cleanParam, $orderParam) {
                $q->where('kode_pesanan', $orderParam)
                    ->orWhere('kode_pesanan', $cleanParam)
                    ->orWhere('id_pesanan', is_numeric($cleanParam) ? (int) $cleanParam : 0);
            })
            ->firstOrFail();

        if ($order->isPaymentExpired()) {
            $order->markAsExpired();
        } else {
            app(MidtransService::class)->refreshPendingOrders([$order]);
        }

        $pesananAktif = Order::where('pengguna_id', Auth::id())
            ->whereIn('status', Order::ACTIVE_STATUSES)
            ->count();

        return view('pesanan-detail', compact('order', 'pesananAktif'));
    }
}
