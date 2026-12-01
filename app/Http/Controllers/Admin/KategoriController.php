<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KategoriController extends Controller
{
    /**
     * Display a listing of product categories.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));

        $kategorisQuery = Category::withCount('produks');

        if ($search !== '') {
            $kategorisQuery->where(function ($q) use ($search) {
                $q->where('nama_kategori', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        $kategoris = $kategorisQuery->latest()->paginate(10)->withQueryString();
        $totalKategori = Category::count();
        $totalProduk = Product::count();

        $paidStatuses = array_merge(Order::PAID_STATUSES, [Order::STATUS_WAITING_PROCESS]);
        $cancelledStatuses = ['Batal', 'Dibatalkan', 'batal', 'dibatalkan', 'cancel', 'cancelled', 'expire', 'expired'];

        // Real Sales keseluruhan (dari pesanan yang sudah dibayar / diproses dan tidak dibatalkan)
        $totalTerjualKeseluruhan = (int) OrderItem::whereHas('order', function ($q) use ($paidStatuses, $cancelledStatuses) {
            $q->where(function ($sub) use ($paidStatuses) {
                $sub->where('status_pembayaran', Order::PAYMENT_PAID)
                    ->orWhereIn('status', $paidStatuses);
            })->whereNotIn('status', $cancelledStatuses);
        })->sum('jumlah');

        // Real Total Nilai Aset Stok (harga * stok seluruh produk)
        $totalNilaiAset = (float) (Product::selectRaw('SUM(harga * stok) as total')->value('total') ?? 0);

        // Ambil data penjualan per kategori
        $salesPerCategory = OrderItem::query()
            ->join('produk', 'item_pesanan.produk_id', '=', 'produk.id_produk')
            ->join('pesanan', 'item_pesanan.pesanan_id', '=', 'pesanan.id_pesanan')
            ->where(function ($q) use ($paidStatuses) {
                $q->where('pesanan.status_pembayaran', Order::PAYMENT_PAID)
                    ->orWhereIn('pesanan.status', $paidStatuses);
            })
            ->whereNotIn('pesanan.status', $cancelledStatuses)
            ->selectRaw('produk.kategori_id, produk.kategori, SUM(item_pesanan.jumlah) as total_qty, SUM(item_pesanan.subtotal) as total_revenue')
            ->groupBy('produk.kategori_id', 'produk.kategori')
            ->get();

        // Ambil data stok & aset per kategori
        $stockPerCategory = Product::query()
            ->selectRaw('kategori_id, kategori, SUM(stok) as total_stock, SUM(harga * stok) as total_asset')
            ->groupBy('kategori_id', 'kategori')
            ->get();

        foreach ($kategoris as $kat) {
            $sales = $salesPerCategory->first(function ($s) use ($kat) {
                return ($s->kategori_id !== null && $s->kategori_id == $kat->id)
                    || (!empty($s->kategori) && strcasecmp($s->kategori, $kat->nama_kategori) === 0);
            });

            $stock = $stockPerCategory->first(function ($s) use ($kat) {
                return ($s->category_id !== null && $s->category_id == $kat->id)
                    || (!empty($s->kategori) && strcasecmp($s->kategori, $kat->nama_kategori) === 0);
            });

            $kat->real_terjual = (int) ($sales->total_qty ?? 0);
            $kat->real_pendapatan = (float) ($sales->total_revenue ?? 0);
            $kat->real_stok = (int) ($stock->total_stock ?? 0);
            $kat->real_nilai_aset = (float) ($stock->total_asset ?? 0);
        }

        return view('admin.kategori.index', compact('kategoris', 'search', 'totalKategori', 'totalProduk', 'totalTerjualKeseluruhan', 'totalNilaiAset'));
    }

    /**
     * Store a newly created category.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:30', 'regex:/^[\pL\s]+$/u', 'unique:kategori,nama_kategori'],
            'deskripsi' => 'nullable|string|max:500',
            'gambar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 30 karakter.',
            'nama_kategori.regex' => 'Nama kategori hanya boleh berupa huruf dan spasi tanpa angka atau simbol.',
            'nama_kategori.unique' => 'Kategori dengan nama tersebut sudah ada.',
            'gambar.image' => 'File yang diunggah harus berupa gambar.',
            'gambar.mimes' => 'Format gambar kategori harus jpeg, png, jpg, atau webp.',
            'gambar.max' => 'Ukuran gambar maksimal 3MB.',
        ]);

        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $gambarPath = $request->file('gambar')->store('kategori', 'public');
        }

        Category::create([
            'nama_kategori' => $validated['nama_kategori'],
            'slug' => Str::slug($validated['nama_kategori']),
            'deskripsi' => $validated['deskripsi'] ?? null,
            'gambar' => $gambarPath,
        ]);

        return redirect()->route('admin.kategori.index')->with('success', "Kategori \"{$validated['nama_kategori']}\" berhasil ditambahkan.");
    }

    /**
     * Update the specified category.
     */
    public function update(Request $request, Category $kategori): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:30', 'regex:/^[\pL\s]+$/u', 'unique:kategori,nama_kategori,'.$kategori->id_kategori.',id_kategori'],
            'deskripsi' => 'nullable|string|max:500',
            'gambar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 30 karakter.',
            'nama_kategori.regex' => 'Nama kategori hanya boleh berupa huruf dan spasi tanpa angka atau simbol.',
            'nama_kategori.unique' => 'Kategori dengan nama tersebut sudah ada.',
            'gambar.image' => 'File yang diunggah harus berupa gambar.',
            'gambar.mimes' => 'Format gambar kategori harus jpeg, png, jpg, atau webp.',
            'gambar.max' => 'Ukuran gambar maksimal 3MB.',
        ]);

        $data = [
            'nama_kategori' => $validated['nama_kategori'],
            'slug' => Str::slug($validated['nama_kategori']),
            'deskripsi' => $validated['deskripsi'] ?? null,
        ];

        if ($request->hasFile('gambar')) {
            if ($kategori->gambar && Storage::disk('public')->exists($kategori->gambar)) {
                Storage::disk('public')->delete($kategori->gambar);
            }
            $data['gambar'] = $request->file('gambar')->store('kategori', 'public');
        } elseif ($request->boolean('hapus_gambar')) {
            if ($kategori->gambar && Storage::disk('public')->exists($kategori->gambar)) {
                Storage::disk('public')->delete($kategori->gambar);
            }
            $data['gambar'] = null;
        }

        $kategori->update($data);

        return redirect()->route('admin.kategori.index')->with('success', "Kategori \"{$kategori->nama_kategori}\" berhasil diperbarui.");
    }

    /**
     * Remove the specified category.
     */
    public function destroy(Category $kategori): RedirectResponse
    {
        $nama = $kategori->nama_kategori;

        if ($kategori->gambar && Storage::disk('public')->exists($kategori->gambar)) {
            Storage::disk('public')->delete($kategori->gambar);
        }

        $kategori->delete();

        return redirect()->route('admin.kategori.index')->with('success', "Kategori \"{$nama}\" berhasil dihapus.");
    }
}
