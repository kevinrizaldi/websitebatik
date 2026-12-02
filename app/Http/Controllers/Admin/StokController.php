<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class StokController extends Controller
{
    /**
     * Tampilkan halaman Manajemen Stok & Inventaris Sirkular
     */
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $search = $request->input('search');
        $kategoriFilter = $request->input('kategori');
        $statusFilter = $request->input('status', 'semua');

        $query = Product::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode_produk', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        if ($kategoriFilter && $kategoriFilter !== 'Semua Kategori') {
            $query->where('kategori', $kategoriFilter);
        }

        if ($statusFilter === 'aman') {
            $query->where('stok', '>', Product::LOW_STOCK_THRESHOLD);
        } elseif ($statusFilter === 'menipis') {
            $query->whereBetween('stok', [1, Product::LOW_STOCK_THRESHOLD]);
        } elseif ($statusFilter === 'habis') {
            $query->where('stok', '<=', 0);
        }

        if ($request->input('export') === 'csv') {
            $exportProducts = $query->latest()->get();
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="laporan-stok-'.date('YmdHis').'.csv"',
            ];

            return response()->stream(function () use ($exportProducts) {
                $handle = fopen('php://output', 'w');
                fputs($handle, "\xEF\xBB\xBF");
                fputcsv($handle, ['ID', 'Kode Produk', 'Nama Produk', 'Kategori', 'Harga (Rp)', 'Stok', 'Status Stok']);

                foreach ($exportProducts as $p) {
                    $statusStok = $p->stok > Product::LOW_STOCK_THRESHOLD ? 'Aman' : ($p->stok > 0 ? 'Menipis' : 'Habis');
                    fputcsv($handle, [
                        $p->id,
                        $p->kode_produk ?? '-',
                        $p->nama,
                        $p->kategori ?? '-',
                        $p->harga,
                        $p->stok,
                        $statusStok,
                    ]);
                }
                fclose($handle);
            }, 200, $headers);
        }

        $produks = $query->latest()->paginate(10)->withQueryString();

        // Hitung metrik ringkasan
        $allProducts = Product::all();
        $totalItemFisik = (int) $allProducts->sum('stok');
        $totalSku = $allProducts->count();
        $stokAmanCount = $allProducts->where('stok', '>', Product::LOW_STOCK_THRESHOLD)->count();
        $stokMenipisCount = $allProducts->whereBetween('stok', [1, Product::LOW_STOCK_THRESHOLD])->count();
        $stokHabisCount = $allProducts->where('stok', '<=', 0)->count();

        // Kategori list
        $kategorisList = Schema::hasTable('kategori')
            ? Category::orderBy('nama_kategori')->get()
            : collect();

        return view('admin.stok.index', compact(
            'produks',
            'search',
            'kategoriFilter',
            'statusFilter',
            'totalItemFisik',
            'totalSku',
            'stokAmanCount',
            'stokMenipisCount',
            'stokHabisCount',
            'kategorisList'
        ));
    }
}
