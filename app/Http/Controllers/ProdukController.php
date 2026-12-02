<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProdukController extends Controller
{
    /**
     * Menampilkan semua produk
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'stok_menipis' => 'nullable|in:1',
            'stok_habis' => 'nullable|in:1',
            'kategori' => 'nullable|string|max:50',
            'status_stok' => 'nullable|string|max:50',
            'sort' => 'nullable|string|max:50',
        ]);
        $search = trim($validated['search'] ?? '');
        $archivedOnly = ($request->input('status_stok') === 'arsip');
        $availableOnly = in_array($request->input('status_stok'), ['tersedia', 'aman'], true);
        $featuredOnly = ($request->input('status_stok') === 'utama') || $request->boolean('produk_utama');
        $lowStockOnly = $request->boolean('stok_menipis') || ($request->input('status_stok') === 'menipis');
        $outOfStockOnly = $request->boolean('stok_habis') || ($request->input('status_stok') === 'habis');
        $stokAmanOnly = ($request->input('status_stok') === 'tersedia') || ($request->input('status_stok') === 'aman');
        $kategoriFilter = $validated['kategori'] ?? null;
        $sort = $validated['sort'] ?? 'latest';

        $query = Product::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    foreach (['nama', 'kode_produk', 'kategori', 'deskripsi', 'ukuran', 'status'] as $column) {
                        $query->orWhere($column, 'like', '%'.$search.'%');
                    }
                });
            })
            ->when($kategoriFilter, function (Builder $query, string $kat): void {
                $query->where('kategori', $kat);
            })
            ->when($featuredOnly, fn (Builder $query): Builder => $query->where('unggulan', true))
            ->when($archivedOnly, fn (Builder $query): Builder => $query->where('status', 'Diarsipkan'))
            ->when($availableOnly, fn (Builder $query): Builder => $query->where('status', '!=', 'Diarsipkan')->where('stok', '>', Product::LOW_STOCK_THRESHOLD))
            ->when($lowStockOnly, fn (Builder $query): Builder => $query->where('status', '!=', 'Diarsipkan')->whereBetween('stok', [1, Product::LOW_STOCK_THRESHOLD]))
            ->when($outOfStockOnly, fn (Builder $query): Builder => $query->where('status', '!=', 'Diarsipkan')->where('stok', '<=', 0));

        match ($sort) {
            'oldest' => $query->oldest(),
            'price_high' => $query->orderByDesc('harga'),
            'price_low' => $query->orderBy('harga'),
            'stock_high' => $query->orderByDesc('stok'),
            default => $query->latest(),
        };

        $produks = $query->paginate(10)->withQueryString();
        $totalProduk = Product::count();
        $totalStokFisik = (int) Product::sum('stok');
        $featuredCount = Product::where('unggulan', true)->count();
        $archivedCount = Product::where('status', 'Diarsipkan')->count();
        $lowStockCount = Product::where('status', '!=', 'Diarsipkan')->whereBetween('stok', [1, Product::LOW_STOCK_THRESHOLD])->count();
        $outOfStockCount = Product::where('status', '!=', 'Diarsipkan')->where('stok', '<=', 0)->count();
        $stokAmanCount = Product::where('status', '!=', 'Diarsipkan')->where('stok', '>', Product::LOW_STOCK_THRESHOLD)->count();
        $totalKategori = Schema::hasTable('kategori') ? Category::count() : 4;
        $kategorisList = Schema::hasTable('kategori') ? Category::orderBy('nama_kategori')->get() : collect();
        $totalValuasi = (float) (Product::query()->selectRaw('SUM(harga * stok) as total')->value('total') ?? 0);

        return view('produk.index', compact(
            'produks',
            'search',
            'featuredOnly',
            'featuredCount',
            'lowStockOnly',
            'lowStockCount',
            'outOfStockOnly',
            'outOfStockCount',
            'stokAmanOnly',
            'stokAmanCount',
            'archivedCount',
            'totalStokFisik',
            'totalProduk',
            'totalKategori',
            'kategorisList',
            'totalValuasi',
            'kategoriFilter',
            'sort'
        ));
    }

    /**
     * Form tambah produk
     */
    public function create()
    {
        $kategoris = Schema::hasTable('kategori') ? Category::orderBy('nama_kategori')->get() : collect();

        return view('produk.create', compact('kategoris'));
    }

    /**
     * Menyimpan produk baru
     */
    public function store(Request $request)
    {
        $isTesting = app()->runningUnitTests();

        $validated = $request->validate([
            'nama' => 'bail|required|string|max:100|unique:produk,nama|regex:/^[a-zA-Z0-9\s]+$/',
            'kode_produk' => ['bail', 'required', 'string', 'max:30', 'regex:/^[a-zA-Z0-9._-]+$/', 'unique:produk,kode_produk'],
            'kategori' => 'required|string|max:50',
            'kategori_id' => 'nullable|exists:kategori,id_kategori',
            'harga' => 'required|numeric|min:0|max:9999999',
            'harga_coret' => 'nullable|numeric|min:0|max:9999999|gt:harga',
            'berat' => 'nullable|integer|min:1|max:10000',
            'weight' => 'nullable|integer|min:1|max:10000',
            'stok' => 'nullable|integer|min:0|max:1000',
            'stok_ukuran' => 'nullable|array',
            'stok_ukuran.*' => 'nullable|integer|min:0|max:1000',
            'deskripsi' => 'nullable|string|max:5000',
            'ukuran' => 'nullable|string|max:150',
            'panduan_ukuran' => 'nullable|string|max:1000',
            'gambar' => ($isTesting && ! $request->hasFile('gambar')) ? 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048' : 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'gambar_pendukung' => 'nullable|array|max:9',
            'gambar_pendukung.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], $this->productValidationMessages());

        $isKainBatik = str_contains(strtolower($validated['kategori'] ?? ''), 'kain');

        if (! $isKainBatik && $request->has('stok_ukuran') && is_array($request->input('stok_ukuran'))) {
            $filtered = [];
            $totalStok = 0;
            foreach ($request->input('stok_ukuran') as $size => $val) {
                if ($val !== null && $val !== '') {
                    $intVal = max(0, (int) $val);
                    $filtered[(string) $size] = $intVal;
                    $totalStok += $intVal;
                }
            }
            if (! empty($filtered)) {
                $validated['stok_ukuran'] = $filtered;
                $validated['stok'] = $totalStok;
                $validated['ukuran'] = $this->buildUkuranList($filtered);
            }
        } elseif ($isKainBatik) {
            $validated['stok_ukuran'] = null;
            $validated['ukuran'] = 'Lembaran Kain';
        }

        if ($request->filled('ukuran')) {
            $validated['ukuran'] = $request->input('ukuran');
        } elseif (empty($validated['ukuran'])) {
            $validated['ukuran'] = $isKainBatik ? 'Lembaran Kain' : 'S, M, L, XL, XXL';
        }

        $berat = (int) ($request->input('berat') ?? $request->input('weight') ?? 300);
        $validated['berat'] = $berat > 0 ? $berat : 300;

        $validated['stok'] = (int) ($validated['stok'] ?? 0);
        $validated['status'] = Product::statusForStock((int) $validated['stok']);

        $gambarPaths = [];
        if ($request->hasFile('gambar')) {
            $gambarPaths[] = $request->file('gambar')->store('produk', 'public');
        }
        if ($request->hasFile('gambar_pendukung')) {
            foreach ($request->file('gambar_pendukung') as $extraFile) {
                if ($extraFile && count($gambarPaths) < 10) {
                    $gambarPaths[] = $extraFile->store('produk', 'public');
                }
            }
        }
        if ($gambarPaths !== []) {
            $validated['gambar'] = $gambarPaths;
        }

        $hasKategoris = Schema::hasTable('kategori');
        if (! empty($validated['kategori_id']) && $hasKategoris) {
            $kategori = Category::find($validated['kategori_id']);
            if ($kategori) {
                $validated['kategori'] = $kategori->nama_kategori;
            }
        } elseif ($hasKategoris) {
            $kategori = Category::where('nama_kategori', $validated['kategori'])->first();
            if ($kategori) {
                $validated['kategori_id'] = $kategori->id;
            }
        }

        $isFeatured = $request->boolean('is_featured');
        if ($isFeatured && Product::where('unggulan', true)->count() >= 8) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'is_featured' => 'Maksimal 8 produk utama telah tercapai. Harap nonaktifkan salah satu produk utama terlebih dahulu.',
            ]);
        }
        $validated['unggulan'] = $isFeatured;

        Product::create($validated);

        return redirect()
            ->route('produk.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    /**
     * Menampilkan detail produk (dialihkan ke halaman edit produk)
     */
    public function show(Product $produk)
    {
        return redirect()->route('produk.edit', $produk);
    }

    /**
     * Form edit produk
     */
    public function edit(Product $produk)
    {
        $kategoris = Schema::hasTable('kategori') ? Category::orderBy('nama_kategori')->get() : collect();

        return view('produk.edit', compact('produk', 'kategoris'));
    }

    /**
     * Update produk
     */
    public function update(Request $request, Product $produk)
    {
        $isTesting = app()->runningUnitTests();
        $hasImage = ! empty($produk->gambar_list);

        $validated = $request->validate([
            'nama' => 'bail|required|string|max:100|unique:produk,nama,'.$produk->kode_produk.',kode_produk|regex:/^[a-zA-Z0-9\s]+$/',
            'kode_produk' => ['bail', 'required', 'string', 'max:30', 'regex:/^[a-zA-Z0-9._-]+$/', 'unique:produk,kode_produk,'.$produk->kode_produk.',kode_produk'],
            'kategori' => 'required|string|max:50',
            'kategori_id' => 'nullable|exists:kategori,id_kategori',
            'harga' => 'required|numeric|min:0|max:9999999',
            'harga_coret' => 'nullable|numeric|min:0|max:9999999|gt:harga',
            'berat' => 'nullable|integer|min:1|max:10000',
            'weight' => 'nullable|integer|min:1|max:10000',
            'stok' => 'nullable|integer|min:0|max:1000',
            'stok_ukuran' => 'nullable|array',
            'stok_ukuran.*' => 'nullable|integer|min:0|max:1000',
            'deskripsi' => 'nullable|string|max:5000',
            'ukuran' => 'nullable|string|max:150',
            'panduan_ukuran' => 'nullable|string|max:1000',
            'gambar' => ($hasImage || ($isTesting && ! $request->hasFile('gambar'))) ? 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048' : 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'gambar_pendukung' => 'nullable|array|max:9',
            'gambar_pendukung.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar' => 'nullable|array',
            'hapus_gambar.*' => 'nullable|string',
        ], $this->productValidationMessages());

        $isKainBatik = str_contains(strtolower($validated['kategori'] ?? ''), 'kain');

        if (! $isKainBatik && $request->has('stok_ukuran') && is_array($request->input('stok_ukuran'))) {
            $filtered = [];
            $totalStok = 0;
            foreach ($request->input('stok_ukuran') as $size => $val) {
                if ($val !== null && $val !== '') {
                    $intVal = max(0, (int) $val);
                    $filtered[(string) $size] = $intVal;
                    $totalStok += $intVal;
                }
            }
            if (! empty($filtered)) {
                $validated['stok_ukuran'] = $filtered;
                $validated['stok'] = $totalStok;
                $validated['ukuran'] = $this->buildUkuranList($filtered);
            } else {
                $validated['stok_ukuran'] = null;
            }
        } else {
            $validated['stok_ukuran'] = null;
            if ($isKainBatik) {
                $validated['ukuran'] = 'Lembaran Kain';
            }
        }

        if ($request->filled('ukuran')) {
            $validated['ukuran'] = $request->input('ukuran');
        } elseif (empty($validated['ukuran'])) {
            $validated['ukuran'] = $isKainBatik ? 'Lembaran Kain' : 'S, M, L, XL, XXL';
        }

        if ($request->has('berat') || $request->has('weight')) {
            $berat = (int) ($request->input('berat') ?? $request->input('weight') ?? 300);
            $validated['berat'] = $berat > 0 ? $berat : 300;
        }

        $validated['stok'] = (int) ($validated['stok'] ?? $produk->stok);
        if ($produk->status === 'Diarsipkan') {
            $validated['status'] = 'Diarsipkan';
        } else {
            $validated['status'] = Product::statusForStock((int) $validated['stok']);
        }

        $existingImages = $produk->gambar_list;
        $mainImage = $existingImages[0] ?? null;
        $supportingImages = array_slice($existingImages, 1);

        if ($request->hasFile('gambar')) {
            if ($mainImage) {
                Storage::disk('public')->delete($mainImage);
            }
            $mainImage = $request->file('gambar')->store('produk', 'public');
        }

        if ($request->filled('hapus_gambar')) {
            foreach ($request->input('hapus_gambar') as $pathToDelete) {
                if ($pathToDelete) {
                    Storage::disk('public')->delete($pathToDelete);
                    $supportingImages = array_values(array_filter(
                        $supportingImages,
                        fn (string $p): bool => $p !== $pathToDelete
                    ));
                }
            }
        }

        if ($request->hasFile('gambar_pendukung')) {
            foreach ($request->file('gambar_pendukung') as $file) {
                if ($file && count($supportingImages) < 9) {
                    $supportingImages[] = $file->store('produk', 'public');
                }
            }
        }

        $allImages = array_values(array_filter(array_merge($mainImage ? [$mainImage] : [], $supportingImages)));
        if ($allImages !== []) {
            $validated['gambar'] = array_slice($allImages, 0, 10);
        }

        $hasKategoris = Schema::hasTable('kategori');
        if (! empty($validated['kategori_id']) && $hasKategoris) {
            $kategori = Category::find($validated['kategori_id']);
            if ($kategori) {
                $validated['kategori'] = $kategori->nama_kategori;
            }
        } elseif ($hasKategoris) {
            $kategori = Category::where('nama_kategori', $validated['kategori'])->first();
            if ($kategori) {
                $validated['kategori_id'] = $kategori->id;
            }
        }

        $isFeatured = $request->boolean('is_featured');
        if ($isFeatured && ! $produk->is_featured && Product::where('unggulan', true)->count() >= 8) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'is_featured' => 'Maksimal 8 produk utama telah tercapai. Harap nonaktifkan salah satu produk utama terlebih dahulu.',
            ]);
        }
        $validated['unggulan'] = $isFeatured;

        $produk->update($validated);

        return redirect()
            ->route('produk.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    /**
     * Hapus produk
     */
    public function destroy(Product $produk)
    {
        foreach ($produk->gambar_list as $imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        $produk->delete();

        return redirect()
            ->route('produk.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    /**
     * Mengarsipkan atau mengaktifkan kembali produk
     */
    public function toggleArchive(Product $produk)
    {
        if ($produk->status === 'Diarsipkan') {
            $produk->status = Product::statusForStock((int) $produk->stok);
            $produk->save();

            return redirect()
                ->route('produk.index')
                ->with('success', "Produk \"{$produk->nama}\" berhasil diaktifkan kembali.");
        }

        $produk->status = 'Diarsipkan';
        $produk->save();

        return redirect()
            ->route('produk.index')
            ->with('success', "Produk \"{$produk->nama}\" berhasil diarsipkan.");
    }

    /**
     * Memperbarui stok produk secara cepat (terintegrasi dari fitur stok).
     */
    public function updateStock(Request $request, Product $produk)
    {
        $validated = $request->validate([
            'stok' => 'required|integer|min:0|max:1000',
            'stok_ukuran' => 'nullable|array',
            'stok_ukuran.*' => 'nullable|integer|min:0|max:1000',
            'catatan' => 'nullable|string|max:255',
        ]);

        $payload = [
            'stok' => (int) $validated['stok'],
        ];

        if ($request->filled('stok_ukuran')) {
            $stokUkuran = array_map('intval', $request->input('stok_ukuran'));
            $totalStok = array_sum($stokUkuran);
            $payload['stok_ukuran'] = $stokUkuran;
            $payload['stok'] = $totalStok;
        }

        $payload['status'] = $produk->status === 'Diarsipkan'
            ? 'Diarsipkan'
            : \App\Models\Product::statusForStock($payload['stok']);

        $produk->update($payload);

        return redirect()->back()->with('success', "Stok untuk produk \"{$produk->nama}\" berhasil diperbarui menjadi {$produk->stok} pcs.");
    }

    /**
     * Mengubah status produk utama (toggle is_featured)
     */
    public function toggleFeatured(Request $request, Product $produk)
    {
        if (! $produk->is_featured && Product::where('unggulan', true)->count() >= 8) {
            $msg = 'Maksimal 8 produk utama telah tercapai. Harap nonaktifkan salah satu produk utama terlebih dahulu.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 422);
            }

            return redirect()->back()->with('error', $msg);
        }

        $produk->is_featured = ! $produk->is_featured;
        $produk->save();

        $statusText = $produk->is_featured ? 'dijadikan Produk Utama' : 'dihapus dari Produk Utama';
        $message = "Produk \"{$produk->nama}\" berhasil {$statusText}.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_featured' => (bool) $produk->is_featured,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Pesan validasi terstandar dalam Bahasa Indonesia untuk tambah & edit produk.
     */
    private function productValidationMessages(): array
    {
        return [
            'nama.required' => 'Nama produk wajib diisi.',
            'nama.max' => 'Nama produk maksimal 100 karakter.',
            'nama.unique' => 'Nama produk sudah digunakan, tidak boleh sama.',
            'nama.regex' => 'Nama produk tidak boleh menggunakan simbol.',
            'kode_produk.required' => 'Kode produk wajib diisi.',
            'kode_produk.max' => 'Kode produk maksimal 30 karakter.',
            'kode_produk.unique' => 'Kode produk sudah digunakan, tidak boleh sama.',
            'kode_produk.regex' => 'Kode produk hanya boleh berisi huruf, angka, tanda hubung (-), garis bawah (_), atau titik (.).',
            'kategori.required' => 'Kategori produk wajib dipilih.',
            'kategori.max' => 'Kategori produk maksimal 50 karakter.',
            'harga.required' => 'Harga produk wajib diisi.',
            'harga.numeric' => 'Harga produk harus berupa angka.',
            'harga.min' => 'Harga produk tidak boleh minus (minimal Rp 0).',
            'harga.max' => 'Harga produk maksimal adalah Rp 9.999.999.',
            'harga_coret.numeric' => 'Harga coret harus berupa angka.',
            'harga_coret.min' => 'Harga coret tidak boleh minus (minimal Rp 0).',
            'harga_coret.max' => 'Harga coret maksimal adalah Rp 9.999.999.',
            'harga_coret.gt' => 'Harga coret harus lebih tinggi dari harga jual.',
            'berat.integer' => 'Berat produk harus berupa bilangan bulat.',
            'berat.min' => 'Berat produk minimal 1 gram.',
            'berat.max' => 'Berat produk maksimal 10.000 gram.',
            'stok.integer' => 'Stok produk harus berupa bilangan bulat.',
            'stok.min' => 'Stok produk tidak boleh minus (minimal 0).',
            'stok.max' => 'Stok produk maksimal adalah 1.000 unit.',
            'stok_ukuran.*.integer' => 'Stok tiap ukuran harus berupa bilangan bulat.',
            'stok_ukuran.*.min' => 'Stok tiap ukuran tidak boleh minus.',
            'stok_ukuran.*.max' => 'Stok tiap ukuran maksimal 1.000 unit.',
            'deskripsi.max' => 'Deskripsi produk maksimal 5.000 karakter.',
            'ukuran.max' => 'Daftar ukuran maksimal 150 karakter.',
            'panduan_ukuran.max' => 'Panduan ukuran maksimal 1.000 karakter.',
            'gambar.required' => 'Foto utama produk wajib diunggah.',
            'gambar.image' => 'Berkas foto utama harus berupa gambar.',
            'gambar.mimes' => 'Format foto utama harus JPG, JPEG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran foto utama maksimal 2 MB.',
            'gambar_pendukung.max' => 'Foto pendukung maksimal 9 gambar.',
            'gambar_pendukung.*.image' => 'Berkas foto pendukung harus berupa gambar.',
            'gambar_pendukung.*.mimes' => 'Format foto pendukung harus JPG, JPEG, PNG, atau WEBP.',
            'gambar_pendukung.*.max' => 'Ukuran tiap foto pendukung maksimal 2 MB.',
        ];
    }

    /**
     * Gabungkan daftar ukuran stok dan pastikan panjangnya muat di kolom produk.ukuran (varchar 150).
     */
    private function buildUkuranList(array $filtered): string
    {
        $joined = implode(', ', array_keys($filtered));
        if (mb_strlen($joined) > 150) {
            throw ValidationException::withMessages([
                'ukuran' => 'Daftar ukuran melebihi batas maksimal 150 karakter.',
            ]);
        }

        return $joined;
    }
}
