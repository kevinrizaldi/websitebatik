@php
    $namaProduk = $produk->nama ?? 'Produk Batik';
    $kategoriProduk = $produk->kategoriRelasi?->nama_kategori ?? $produk->kategori ?? 'Koleksi Batik';
    $hargaProduk = (float) ($produk->harga ?? 0);
    $hargaFormatted = 'Rp ' . number_format($hargaProduk, 0, ',', '.');
    $hargaCoret = (!empty($produk->harga_coret) && (float)$produk->harga_coret > $hargaProduk)
        ? 'Rp ' . number_format((float)$produk->harga_coret, 0, ',', '.')
        : null;
    $materialProduk = $produk->material ?: 'Katun Primissima Halus Benang 60s';
    $deskripsiProduk = $produk->deskripsi ?: 'Koleksi batik berkualitas tinggi yang nyaman dipakai untuk sehari-hari maupun acara formal.';
    $gambarProduk = $produk ? $produk->gambar_url : asset('images/beranda/folded-shirts.jpg');
    $stokProduk = (int) ($produk->stok ?? 0);
    $produkTerjual = (int) ($produk->terjual ?? 0);
    $isKain = str_contains(strtolower($kategoriProduk), 'kain');
    $stokUkuranArray = $produk ? $produk->getStokUkuranArray() : ['All Size' => $stokProduk];

    // Urutkan opsi ukuran sesuai standar fashion: XS, S, M, L, XL, XXL, 3XL, 4XL, All Size
    $standardSizeOrder = ['XS' => 1, 'S' => 2, 'M' => 3, 'L' => 4, 'XL' => 5, 'XXL' => 6, '2XL' => 6, '3XL' => 7, '4XL' => 8, '5XL' => 9, 'ALL SIZE' => 99];
    uksort($stokUkuranArray, function($a, $b) use ($standardSizeOrder) {
        $orderA = $standardSizeOrder[strtoupper(trim($a))] ?? 50;
        $orderB = $standardSizeOrder[strtoupper(trim($b))] ?? 50;
        return $orderA <=> $orderB;
    });

    // Jika produk memiliki ukuran spesifik (S, M, L, dll), jangan tampilkan opsi 'All Size'
    $hasSpecificSizes = false;
    foreach (array_keys($stokUkuranArray) as $k) {
        if (in_array(strtoupper($k), ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL'])) {
            $hasSpecificSizes = true;
            break;
        }
    }
    if ($hasSpecificSizes && isset($stokUkuranArray['All Size'])) {
        unset($stokUkuranArray['All Size']);
    }

    // Untuk busana/baju: awal buka halaman TIDAK otomatis memilih ukuran (kosong)
    // Untuk kain: otomatis 'All Size'
    $firstAvailableSize = $isKain ? 'All Size' : '';
    $produkId = $produk->id ?? 1;

    // Foto asli produk dari database
    $galleryThumbnails = [$gambarProduk];
    if ($produk && !empty($produk->gambar_lainnya) && is_array($produk->gambar_lainnya)) {
        foreach ($produk->gambar_lainnya as $gl) {
            if ($gl) {
                $galleryThumbnails[] = str_starts_with($gl, 'http') ? $gl : (file_exists(public_path($gl)) ? asset($gl) : asset('storage/' . $gl));
            }
        }
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $namaProduk }} — Hamzah Style</title>
    <meta name="description" content="{{ $namaProduk }} berbahan {{ $materialProduk }} dari Hamzah Style. Warisan batik nusantara modern berkualitas premium.">
    <x-favicon />

    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

    <!-- Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #FAF7F2;
            color: #241E1A;
            -webkit-font-smoothing: antialiased;
        }
        .font-serif-title {
            font-family: 'Poppins', sans-serif;
        }
    </style>
</head>
<body class="antialiased bg-[#FAF7F2] text-[#241E1A] min-h-screen selection:bg-[#B58742] selection:text-white relative"
      x-data="{
          mobileMenuOpen: false,
          activeImage: '{{ $galleryThumbnails[0] }}',
          selectedSize: '{{ $firstAvailableSize }}',
          sizeStockMap: {{ json_encode($stokUkuranArray) }},
          totalStock: {{ $stokProduk }},
          isKain: {{ $isKain ? 'true' : 'false' }},
          sizeDescriptions: {
              'XS': '100 cm',
              'S': '104 cm',
              'M': '108 cm',
              'L': '112 cm',
              'XL': '116 cm',
              'XXL': '120 cm',
              '3XL': '124 cm',
              '4XL': '128 cm',
              'All Size': 'Satu Ukuran (All Size)'
          },
          quantity: 1,
          descOpen: true,
          guideOpen: false,
          cartCount: {{ \App\Models\CartItem::forCurrentVisitor()->count() }},
          sizeGuideModal: false,
          imageZoomModal: false,
          reviewPhotoModal: false,
          reviewActivePhoto: '',
          reviewPhotosList: [],
          reviewPhotoIndex: 0,

          openReviewPhoto(photoUrl, allPhotos = []) {
              this.reviewPhotosList = Array.isArray(allPhotos) && allPhotos.length > 0 ? allPhotos : [photoUrl];
              const idx = this.reviewPhotosList.indexOf(photoUrl);
              this.reviewPhotoIndex = idx >= 0 ? idx : 0;
              this.reviewActivePhoto = this.reviewPhotosList[this.reviewPhotoIndex];
              this.reviewPhotoModal = true;
          },
          prevReviewPhoto() {
              if (this.reviewPhotosList.length <= 1) return;
              this.reviewPhotoIndex = (this.reviewPhotoIndex - 1 + this.reviewPhotosList.length) % this.reviewPhotosList.length;
              this.reviewActivePhoto = this.reviewPhotosList[this.reviewPhotoIndex];
          },
          nextReviewPhoto() {
              if (this.reviewPhotosList.length <= 1) return;
              this.reviewPhotoIndex = (this.reviewPhotoIndex + 1) % this.reviewPhotosList.length;
              this.reviewActivePhoto = this.reviewPhotosList[this.reviewPhotoIndex];
          },

          toastMessage: '',
          toastType: 'success',
          toastTimer: null,
          sizeError: '',
          isAdding: false,

          get currentMaxStock() {
              if (this.sizeStockMap && this.selectedSize && this.sizeStockMap[this.selectedSize] !== undefined) {
                  return parseInt(this.sizeStockMap[this.selectedSize]) || 0;
              }
              return parseInt(this.totalStock) || 0;
          },
          get isOutOfStock() {
              return this.totalStock <= 0 || (Boolean(this.selectedSize) && this.currentMaxStock <= 0);
          },

          showToast(msg, type = 'success') {
              clearTimeout(this.toastTimer);
              this.toastType = type;
              this.toastMessage = msg;
              this.toastTimer = setTimeout(() => { this.toastMessage = ''; }, 3400);
          },
          notifySizeRequired() {
              this.sizeError = 'Silakan pilih ukuran terlebih dahulu sebelum menambahkan ke keranjang atau membeli.';
              this.showToast('Silakan pilih ukuran terlebih dahulu', 'warning');
              this.$nextTick(() => {
                  if (this.$refs.sizeSelectorBox) {
                      this.$refs.sizeSelectorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                  }
              });
          },
          selectSize(sz) {
              // Jika ukuran yang sama diklik lagi, batalkan pilihan (toggle / unselect)
              if (this.selectedSize === sz) {
                  this.selectedSize = '';
                  this.quantity = 1;
                  return;
              }

              if (this.sizeStockMap && this.sizeStockMap[sz] <= 0) {
                  this.showToast('Maaf, stok ukuran ' + sz + ' sedang habis', 'warning');
                  return;
              }
              this.selectedSize = sz;
              this.sizeError = '';
              const max = this.currentMaxStock;
              if (max <= 0) {
                  this.quantity = 1;
              } else if (this.quantity > max) {
                  this.quantity = max;
                  this.showToast('Jumlah disesuaikan ke stok maksimal (' + max + ' pcs)');
              }
          },
          increaseQty() {
              if (!this.isKain && !this.selectedSize) {
                  this.notifySizeRequired();
                  return;
              }
              const max = this.currentMaxStock;
              if (max <= 0) {
                  this.showToast('Maaf, stok untuk ukuran ini sedang habis', 'warning');
                  return;
              }
              if (this.quantity >= max) {
                  this.showToast('Maksimal pemesanan ' + max + ' pcs sesuai sisa stok', 'warning');
                  return;
              }
              this.quantity++;
          },
          decreaseQty() {
              if (this.quantity > 1) {
                  this.quantity--;
              }
          },
          addToCart(redirect = false) {
              if (!this.isKain && !this.selectedSize) {
                  this.notifySizeRequired();
                  return;
              }
              const max = this.currentMaxStock;
              if (max <= 0) {
                  this.showToast('Maaf, stok produk untuk ukuran ini sedang habis', 'warning');
                  return;
              }
              if (this.quantity > max) {
                  this.quantity = max;
                  this.showToast('Jumlah pesanan disesuaikan dengan sisa stok (' + max + ' pcs)', 'warning');
                  return;
              }

              this.isAdding = true;
              fetch('{{ route('keranjang.store') }}', {
                  method: 'POST',
                  headers: {
                      'Content-Type': 'application/json',
                      'X-CSRF-TOKEN': '{{ csrf_token() }}',
                      'Accept': 'application/json'
                  },
                  credentials: 'same-origin',
                  body: JSON.stringify({
                      produk_id: {{ $produkId }},
                      qty: this.quantity,
                      ukuran: this.selectedSize,
                      varian: this.selectedSize ? ('Ukuran: ' + this.selectedSize) : 'Ukuran: All Size'
                  })
              })
              .then(res => res.json())
              .then(data => {
                  this.isAdding = false;
                  if (data.success) {
                      this.cartCount = data.cartCount;
                      if (redirect) {
                          window.location.href = '{{ route('keranjang.index') }}';
                      } else {
                          this.showToast(data.message || 'Berhasil ditambahkan ke keranjang');
                      }
                  } else {
                      this.showToast(data.message || 'Gagal menambahkan ke keranjang');
                  }
              })
              .catch(err => {
                  this.isAdding = false;
                  this.showToast('Gagal menghubungi server');
              });
          }
      }">

    <!-- Floating Toast Notification -->
    <div x-cloak x-show="toastMessage"
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         :class="toastType === 'warning' ? 'bg-rose-950 border-rose-700/80' : 'bg-[#1D1714] border-[#3A3029]/80'"
         class="fixed bottom-6 right-6 z-50 text-white px-5 py-3.5 rounded-2xl shadow-2xl flex items-center gap-3 border backdrop-blur-md">
        <div :class="toastType === 'warning' ? 'bg-rose-500/20' : 'bg-[#B58742]/20'" class="w-6 h-6 rounded-full flex items-center justify-center shrink-0">
            <svg x-show="toastType !== 'warning'" class="w-4 h-4 text-[#D8AB64]" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
            </svg>
            <svg x-show="toastType === 'warning'" class="w-4 h-4 text-rose-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
            </svg>
        </div>
        <span x-text="toastMessage" class="text-xs sm:text-sm font-medium"></span>
    </div>

    <!-- ================= NAVBAR ================= -->
    <x-storefront-navbar />

    <!-- ================= MAIN PRODUCT DETAIL SECTION ================= -->
    <main class="py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Breadcrumbs -->
            <nav class="flex flex-wrap items-center gap-2 text-xs font-medium text-stone-500 mb-6">
                <a href="{{ url('/') }}" class="hover:text-stone-900 transition">Beranda</a>
                <span class="text-stone-400">&gt;</span>
                <a href="{{ route('koleksi.index') }}" class="hover:text-stone-900 transition">Produk</a>
                <span class="text-stone-400">&gt;</span>
                <a href="{{ route('koleksi.index') }}" class="hover:text-stone-900 transition">{{ $kategoriProduk }}</a>
                <span class="text-stone-400">&gt;</span>
                <span class="text-stone-900 font-semibold truncate">{{ $namaProduk }}</span>
            </nav>

            <!-- Product Showcase (2 Columns) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">

                <!-- Left Column: Gallery (Square 1:1 Aspect Ratio) -->
                <div class="lg:col-span-5 space-y-4">
                    <!-- Main Image Frame (Square 1:1) -->
                    <div class="relative aspect-square rounded-2xl overflow-hidden bg-stone-100 border border-[#EAE1D3] shadow-sm group">
                        <img :src="activeImage"
                             alt="{{ $namaProduk }}"
                             class="w-full h-full object-cover transition-all duration-500 group-hover:scale-105 cursor-pointer"
                             @click="imageZoomModal = true">

                        @if(!empty($produk->harga_coret) && (float)$produk->harga_coret > (float)$produk->harga && $produk->discount_percentage > 0)
                            <span class="absolute top-4 right-4 bg-rose-600 text-white text-xs font-bold px-3 py-1 rounded-full shadow-md">
                                Diskon {{ $produk->discount_percentage }}%
                            </span>
                        @endif

                        <!-- Zoom Indicator Pill (Bottom Right) -->
                        <button @click="imageZoomModal = true"
                                class="absolute bottom-4 right-4 w-9 h-9 rounded-full bg-white/90 backdrop-blur-md text-stone-800 hover:text-stone-950 flex items-center justify-center shadow-md hover:bg-white transition-all border border-stone-200"
                                title="Perbesar gambar">
                            <svg class="w-4 h-4 text-stone-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607zM10.5 7.5v6m3-3h-6"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Thumbnails Gallery -->
                    @if(count($galleryThumbnails) > 1)
                    <div class="grid grid-cols-5 gap-2.5">
                        @foreach($galleryThumbnails as $idx => $thumb)
                            <button @click="activeImage = '{{ $thumb }}'"
                                    :class="activeImage === '{{ $thumb }}' ? 'ring-2 ring-[#201A17] border-transparent opacity-100' : 'opacity-70 hover:opacity-100 border-[#EAE1D3]'"
                                    class="aspect-square rounded-xl overflow-hidden bg-stone-100 border transition-all duration-200 shadow-2xs">
                                <img src="{{ $thumb }}" alt="Thumbnail {{ $idx + 1 }}" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                    @endif
                </div>

                <!-- Right Column: Product Detail & Controls -->
                <div class="lg:col-span-7 space-y-5">

                    <!-- Category Badge -->
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-widest text-stone-500 block mb-1">
                            {{ strtoupper($kategoriProduk) }}
                        </span>
                        <h1 class="font-serif-title text-3xl sm:text-4xl font-bold text-[#1F1916] leading-tight">
                            {{ $namaProduk }}
                        </h1>
                    </div>

                    <!-- Rating & Reviews Bar -->
                    <div class="flex items-center gap-3 text-xs sm:text-sm text-stone-600">
                        @if($ratingCount > 0)
                            <div class="flex items-center gap-1.5 font-bold text-stone-900">
                                <div class="flex text-amber-500 text-sm">
                                    @for($s = 1; $s <= 5; $s++)
                                        <span class="{{ $s <= round($ratingAvg) ? 'text-amber-500' : 'text-stone-300' }}"><svg class="w-3.5 h-3.5 fill-current inline-block" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg></span>
                                    @endfor
                                </div>
                                <span class="ml-1 text-sm font-bold">{{ number_format($ratingAvg, 1) }}</span>
                            </div>
                            <span class="text-stone-300">|</span>
                            <a href="#ulasan-section" class="hover:text-stone-950 font-medium text-stone-600">
                                {{ $ratingCount }} Ulasan Pelanggan
                            </a>
                        @else
                            <div class="flex items-center gap-1 text-stone-400 text-xs">
                                <span class="text-amber-500"><svg class="w-3.5 h-3.5 fill-current inline-block" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg></span>
                                <span>Belum ada ulasan</span>
                            </div>
                        @endif

                        <span class="text-stone-300">|</span>
                        <div class="text-stone-600 font-medium">
                            <span class="font-bold text-stone-900">{{ number_format($produkTerjual, 0, ',', '.') }}</span> Terjual
                        </div>
                    </div>

                    <!-- Price Card -->
                    <div class="bg-[#FAF4EC] rounded-2xl p-5 border border-[#EFE5D6] flex items-center justify-between shadow-2xs">
                        <div>
                            <span class="text-[10px] text-stone-500 uppercase tracking-widest font-bold block">HARGA</span>
                            <div class="flex items-baseline gap-3 mt-1">
                                <span class="text-3xl sm:text-4xl font-extrabold text-[#1F1916] tracking-tight">
                                    {{ $hargaFormatted }}
                                </span>
                                @if(!empty($hargaCoret))
                                    <span class="text-sm sm:text-base text-stone-400 line-through">
                                        {{ $hargaCoret }}
                                    </span>
                                    @if($produk->discount_percentage > 0)
                                        <span class="rounded-full bg-rose-600 px-2.5 py-0.5 text-[11px] font-bold text-white">
                                            Diskon {{ $produk->discount_percentage }}%
                                        </span>
                                    @endif
                                @endif
                            </div>
                        </div>

                        <!-- Stock Badge -->
                        <div class="text-right">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white border border-stone-200 text-stone-800 shadow-2xs">
                                <span class="w-2 h-2 rounded-full" :class="(selectedSize ? currentMaxStock : totalStock) > 0 ? 'bg-emerald-500' : 'bg-red-500'"></span>
                                <span x-text="(selectedSize ? currentMaxStock : totalStock) > 0 ? 'Stok Tersedia' : 'Stok Habis'"></span>
                            </span>
                            <span class="block text-xs text-stone-500 mt-1 font-medium">
                                <span x-show="!selectedSize && !isKain">
                                    Total stok: <strong class="text-stone-800" x-text="totalStock"></strong> pcs
                                </span>
                                <span x-show="selectedSize || isKain">
                                    Sisa <strong class="text-stone-800" x-text="currentMaxStock"></strong> pcs <span class="text-[11px] text-stone-400" x-show="selectedSize && !isKain">(Ukuran <span x-text="selectedSize"></span>)</span>
                                </span>
                            </span>
                        </div>
                    </div>

                    <!-- Size Selector -->
                    @if($isKain)
                        <div class="space-y-1.5 pt-1">
                            <span class="text-stone-900 font-bold text-xs sm:text-sm block">Ukuran Kain</span>
                            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#FAF7F2] border border-[#D5CABB] text-xs font-bold text-stone-800">
                                
                                <span>Lembaran Kain Batik (2,4 m × 1,15 m)</span>
                            </div>
                            <p class="text-[11px] text-stone-500">Kain batik siap dijahit sesuai model pakaian yang Anda inginkan.</p>
                        </div>
                    @else
                        <div x-ref="sizeSelectorBox"
                             :class="sizeError ? 'rounded-2xl border border-rose-300 bg-rose-50/70 p-3.5 space-y-3 transition-all' : 'space-y-3 pt-1 transition-all'">
                            <div class="flex items-center justify-between text-xs sm:text-sm font-semibold">
                                <span class="text-stone-900 font-bold">Pilih Ukuran <span class="text-rose-500">*</span></span>
                                <button type="button"
                                        @click="guideOpen = true; document.getElementById('panduan-ukuran-card')?.scrollIntoView({ behavior: 'smooth' })"
                                        class="text-stone-700 hover:text-stone-950 flex items-center gap-1.5 transition text-xs font-medium cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-stone-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                                    </svg>
                                    <span>Panduan Ukuran</span>
                                </button>
                            </div>

                            <!-- Size Buttons from Database -->
                            <div class="flex flex-wrap items-center gap-2.5">
                                @foreach($stokUkuranArray as $sz => $stk)
                                    <button type="button"
                                            @click="selectSize('{{ $sz }}')"
                                            :class="selectedSize === '{{ $sz }}'
                                                ? 'bg-[#201A17] text-white shadow-xs'
                                                : '{{ $stk <= 0 ? 'bg-stone-100 text-stone-400 border border-stone-200 opacity-60' : 'bg-[#FAF7F2] text-stone-800 border border-[#D5CABB] hover:border-stone-800 cursor-pointer' }}'"
                                            class="min-w-12 h-11 px-4 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center transition-all duration-150">
                                        {{ $sz }}
                                        @if($stk <= 5 && $stk > 0)
                                            <span class="ml-1 text-[9px] text-amber-500">({{ $stk }})</span>
                                        @elseif($stk <= 0)
                                            <span class="ml-1 text-[9px] text-stone-400">(Habis)</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>

                            <!-- Inline Size Warning Notification -->
                            <div x-show="sizeError" x-transition
                                 class="flex items-center justify-between gap-2 rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs font-medium text-rose-700 shadow-2xs">
                                <div class="flex items-center gap-2">
                                    <svg class="h-4 w-4 shrink-0 text-rose-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                                    </svg>
                                    <span x-text="sizeError"></span>
                                </div>
                                <button type="button" @click="sizeError = ''" class="shrink-0 text-rose-400 hover:text-rose-700" aria-label="Tutup peringatan ukuran"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                            </div>

                            <!-- Dynamic Size Subtext -->
                            <div x-show="selectedSize" class="text-xs text-stone-500 pt-0.5">
                                Ukuran terpilih: <strong class="text-stone-900" x-text="selectedSize"></strong>
                            </div>
                        </div>
                    @endif

                    <!-- Stepper & Add to Cart Row -->
                    <div class="flex items-center gap-3 pt-2">
                        <!-- Stepper -->
                        <div class="inline-flex items-center rounded-xl bg-white border border-[#D5CABB] p-1 shadow-2xs">
                            <button @click="decreaseQty()"
                                    :disabled="quantity <= 1"
                                    :class="quantity <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-[#FAF4EC] cursor-pointer'"
                                    class="w-10 h-10 rounded-lg flex items-center justify-center text-stone-700 font-bold text-base transition">
                                −
                            </button>
                            <span class="w-10 text-center text-sm font-bold text-stone-900" x-text="quantity"></span>
                            <button @click="increaseQty()"
                                    :disabled="quantity >= currentMaxStock || (selectedSize ? currentMaxStock <= 0 : totalStock <= 0)"
                                    :class="quantity >= currentMaxStock || (selectedSize ? currentMaxStock <= 0 : totalStock <= 0) ? 'opacity-40 cursor-not-allowed' : 'hover:bg-[#FAF4EC] cursor-pointer'"
                                    class="w-10 h-10 rounded-lg flex items-center justify-center text-stone-700 font-bold text-base transition"
                                    :title="!selectedSize ? 'Pilih ukuran terlebih dahulu' : (quantity >= currentMaxStock ? 'Maksimal stok tercapai (' + currentMaxStock + ')' : 'Tambah jumlah')">
                                +
                            </button>
                        </div>

                        <!-- Primary CTA Button: Tambah ke Keranjang -->
                        <button type="button"
                                @click="addToCart(false)"
                                :disabled="isAdding || isOutOfStock"
                                :class="isOutOfStock ? 'bg-stone-300 text-stone-500 cursor-not-allowed shadow-none' : 'bg-[#201A17] hover:bg-stone-800 text-white shadow-md cursor-pointer'"
                                class="flex-1 py-3.5 px-6 rounded-xl font-semibold text-xs sm:text-sm transition duration-200 flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 text-stone-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25c-.669 0-1.189-.578-1.119-1.243l1.263-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                            </svg>
                            <span x-text="isOutOfStock ? 'Stok Habis' : (isAdding ? 'Memproses...' : 'Tambah ke Keranjang')"></span>
                        </button>
                    </div>

                    <!-- Secondary Row: Beli Sekarang & WhatsApp -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <button type="button"
                                @click="addToCart(true)"
                                :disabled="isAdding || isOutOfStock"
                                :class="isOutOfStock ? 'bg-stone-200 text-stone-400 cursor-not-allowed shadow-none' : 'bg-[#EFE8DD] hover:bg-[#E5DBCB] text-stone-900 cursor-pointer shadow-2xs'"
                                class="py-3 px-4 rounded-xl font-bold text-xs sm:text-sm transition text-center">
                            Beli Sekarang
                        </button>

                        <a href="https://wa.me/6281234567890?text=Halo%20Hamzah%20Style,%20saya%20ingin%20konsultasi%20{{ rawurlencode($namaProduk) }}"
                           target="_blank"
                           class="py-3 px-4 rounded-xl bg-[#4A2D1B] hover:bg-[#3D2415] text-white font-semibold text-xs sm:text-sm transition flex items-center justify-center gap-2 shadow-2xs">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                            <span>Konsultasi Via WhatsApp</span>
                        </a>
                    </div>

                </div>

            </div>

            <!-- Accordion: Panduan Ukuran (Diletakkan di atas Deskripsi Produk) -->
            @if(!$isKain)
            <div id="panduan-ukuran-card" class="mt-8 border border-[#EAE1D3] rounded-2xl bg-white overflow-hidden shadow-2xs">
                <button @click="guideOpen = !guideOpen"
                        class="w-full p-4 sm:p-5 flex items-center justify-between font-bold text-stone-900 text-sm sm:text-base hover:bg-[#FAF7F2] transition">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-stone-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                        </svg>
                        <span>Panduan Ukuran</span>
                    </span>
                    <svg class="w-4 h-4 text-stone-500 transition-transform duration-200"
                         :class="guideOpen ? 'rotate-180' : ''"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="guideOpen" class="px-5 pb-5 text-xs sm:text-sm text-stone-600 leading-relaxed space-y-4 border-t border-[#EAE1D3]/70 pt-4">
                    @if(!empty($produk->panduan_ukuran))
                        <div class="bg-[#FAF7F2] border border-[#ECE5D8] rounded-xl p-4 text-xs sm:text-sm text-stone-700 whitespace-pre-line leading-relaxed font-sans">
                            <div class="text-[11px] font-bold tracking-wider text-[#8C6D58] uppercase mb-1.5 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Panduan Khusus Produk Ini
                            </div>
                            {{ $produk->panduan_ukuran }}
                        </div>
                    @endif

                    <div class="overflow-x-auto">
                        <div class="text-[11px] font-semibold text-stone-500 uppercase tracking-wider mb-2">Panduan Ukuran Baju (cm)</div>
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-stone-200 text-stone-500 font-semibold">
                                    <th class="py-2.5">Ukuran</th>
                                    <th class="py-2.5">Lingkar Dada</th>
                                    <th class="py-2.5">Panjang Baju</th>
                                    <th class="py-2.5">Panjang Lengan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100 text-stone-700">
                                <tr><td class="py-2.5 font-bold">S</td><td>104 cm</td><td>72 cm</td><td>60 cm</td></tr>
                                <tr><td class="py-2.5 font-bold">M</td><td>108 cm</td><td>74 cm</td><td>61 cm</td></tr>
                                <tr><td class="py-2.5 font-bold">L</td><td>112 cm</td><td>76 cm</td><td>62 cm</td></tr>
                                <tr><td class="py-2.5 font-bold">XL</td><td>116 cm</td><td>78 cm</td><td>63 cm</td></tr>
                                <tr><td class="py-2.5 font-bold">XXL</td><td>120 cm</td><td>80 cm</td><td>64 cm</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif

            <!-- Accordion: Deskripsi Produk (Tampilan Lebar Penuh / Full Width) -->
            <div class="mt-4 border border-[#EAE1D3] rounded-2xl bg-white overflow-hidden shadow-2xs">
                <button @click="descOpen = !descOpen"
                        class="w-full p-4 sm:p-5 flex items-center justify-between font-bold text-stone-900 text-sm sm:text-base hover:bg-[#FAF7F2] transition">
                    <span>Deskripsi Produk</span>
                    <svg class="w-4 h-4 text-stone-500 transition-transform duration-200"
                         :class="descOpen ? 'rotate-180' : ''"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="descOpen" class="px-5 pb-5 text-xs sm:text-sm text-stone-600 leading-relaxed space-y-3 border-t border-[#EAE1D3]/70 pt-4">
                    <p class="text-stone-800 leading-relaxed">
                        {{ $deskripsiProduk }}
                    </p>
                    <ul class="space-y-1.5 text-stone-700 text-xs sm:text-sm pt-2">
                        <li class="flex items-start gap-2">
                            <span class="text-stone-400">•</span>
                            <span><strong>Model:</strong> Regular Fit yang pas di badan, kerah rapi dengan kancing dalam</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="text-stone-400">•</span>
                            <span><strong>Bahan:</strong> Katun Prima Halus, adem dan nyaman di kulit</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="text-stone-400">•</span>
                            <span><strong>Kancing:</strong> Kancing batok kelapa alami dengan jahitan kuat dan rapi</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="text-stone-400">•</span>
                            <span><strong>Saku:</strong> Satu saku di dada kiri dengan motif batik yang menyatu rapi</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- ================= REVIEWS SECTION (ULASAN PELANGGAN) ================= -->
            <section id="ulasan-section" class="mt-14 pt-12 border-t border-[#EAE1D3]">
                <!-- Header Title -->
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                    <div>

                        <h2 class="font-serif-title text-2xl sm:text-3xl font-bold text-[#1F1916]">
                            Ulasan Pelanggan
                        </h2>
                    </div>
                </div>

                <!-- Rating Scorecard Banner -->
                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-[#EAE1D3] shadow-xs grid grid-cols-1 md:grid-cols-12 gap-8 items-center mb-10">

                    <!-- Left Large Score -->
                    <div class="md:col-span-4 text-center md:border-r border-stone-200 md:pr-8">
                        <span class="text-5xl font-extrabold text-[#1F1916] block font-serif-title tracking-tight">
                            {{ $ratingCount > 0 ? number_format($ratingAvg, 1) : '5.0' }}
                        </span>
                        <div class="flex items-center justify-center gap-1 text-amber-500 text-lg my-2">
                            @for($s = 1; $s <= 5; $s++)
                                <span class="{{ $s <= round($ratingAvg ?: 5) ? 'text-amber-500' : 'text-stone-300' }}"><svg class="w-3.5 h-3.5 fill-current inline-block" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg></span>
                            @endfor
                        </div>
                        <span class="font-bold text-stone-900 text-sm block">
                            {{ $ratingAvg >= 4.5 ? 'Sangat Puas' : ($ratingAvg >= 4.0 ? 'Sangat Baik' : ($ratingCount > 0 ? 'Cukup Puas' : 'Batik Asli')) }}
                        </span>
                        <span class="text-xs text-stone-400 mt-0.5 block">
                            @if($ratingCount > 0)
                                Berdasarkan {{ $ratingCount }} ulasan pembeli
                            @else
                                Belum ada ulasan untuk produk ini
                            @endif
                        </span>
                    </div>

                    <!-- Right Distribution Bars -->
                    <div class="md:col-span-8 space-y-2 text-xs font-medium text-stone-600">
                        @foreach([5, 4, 3, 2, 1] as $star)
                            @php
                                $bCount = $ratingBars[$star] ?? 0;
                                $bPct = $ratingCount > 0 ? round(($bCount / $ratingCount) * 100) : ($star === 5 ? 100 : 0);
                            @endphp
                            <div class="flex items-center gap-3">
                                <span class="w-16 text-stone-700">{{ $star }} Bintang</span>
                                <div class="flex-1 h-2 rounded-full bg-stone-100 overflow-hidden">
                                    <div class="h-full bg-[#1F1916] rounded-full transition-all" style="width: {{ $bPct }}%;"></div>
                                </div>
                                <span class="w-8 text-right text-stone-400 font-semibold">{{ $bCount }}</span>
                            </div>
                        @endforeach
                    </div>

                </div>

                <!-- Customer Review Cards -->
                @if($ulasans && $ulasans->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        @foreach($ulasans as $u)
                            @php
                                $words = preg_split('/\s+/', trim($u->customer_name));
                                $initials = strtoupper(mb_substr($words[0] ?? '', 0, 1).mb_substr($words[1] ?? '', 0, 1));
                            @endphp
                            <div class="bg-white rounded-2xl p-6 border border-[#EAE1D3] shadow-xs flex flex-col justify-between hover:shadow-md transition">
                                <div>
                                    <div class="flex items-center justify-between mb-3">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-full bg-[#EFE8DD] text-[#785933] font-bold text-xs flex items-center justify-center shrink-0">
                                                {{ $initials ?: 'PL' }}
                                            </div>
                                            <div>
                                                <h4 class="font-bold text-sm text-stone-900">{{ $u->customer_name }}</h4>
                                            </div>
                                        </div>
                                        <span class="text-[11px] text-stone-400">{{ $u->created_at ? $u->created_at->translatedFormat('j M Y') : '-' }}</span>
                                    </div>

                                    <div class="flex text-amber-500 text-xs mb-3">
                                        @for($s = 1; $s <= 5; $s++)
                                            <span class="{{ $s <= $u->rating ? 'text-amber-500' : 'text-stone-300' }}"><svg class="w-3.5 h-3.5 fill-current inline-block" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg></span>
                                        @endfor
                                    </div>

                                    <p class="text-xs sm:text-sm text-stone-600 leading-relaxed mb-4">
                                        "{{ $u->comment }}"
                                    </p>

                                    @php
                                        $uPhotos = [];
                                        if (!empty($u->image_path)) {
                                            $uPhotos[] = \App\Support\MediaUrl::resolve($u->image_path);
                                        }
                                        if (!empty($u->photos) && is_array($u->photos)) {
                                            foreach ($u->photos as $p) {
                                                $resolved = \App\Support\MediaUrl::resolve($p) ?: $p;
                                                if ($resolved && !in_array($resolved, $uPhotos, true)) {
                                                    $uPhotos[] = $resolved;
                                                }
                                            }
                                        }
                                    @endphp

                                    @if(count($uPhotos) > 0)
                                        <div class="flex flex-wrap items-center gap-2 pt-2">
                                            @foreach($uPhotos as $pUrl)
                                                <button type="button"
                                                        @click="openReviewPhoto('{{ $pUrl }}', {{ json_encode($uPhotos) }})"
                                                        class="group relative w-14 h-14 rounded-xl overflow-hidden border border-stone-200 bg-stone-100 hover:border-[#B58742] hover:ring-2 hover:ring-[#B58742]/40 transition-all duration-200 cursor-pointer shadow-2xs hover:scale-105"
                                                        title="Klik untuk melihat foto ulasan secara penuh">
                                                    <img src="{{ $pUrl }}" alt="Foto ulasan {{ $u->customer_name }}" class="w-full h-full object-cover">
                                                    <span class="absolute inset-0 bg-black/35 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity text-white">
                                                        <svg class="w-4 h-4 drop-shadow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7" />
                                                        </svg>
                                                    </span>
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="bg-white rounded-2xl p-8 border border-dashed border-[#DCD2C3] text-center">
                        <p class="font-bold text-stone-900 text-sm">Belum ada ulasan untuk produk ini</p>
                        <p class="text-xs text-stone-500 mt-1">Ulasan dapat diberikan setelah pesanan selesai diterima melalui menu Pesanan Saya.</p>
                    </div>
                @endif

                @if($ratingCount > 6)
                    <div class="text-center mt-8">
                        <button @click="showToast('Menampilkan semua ulasan')"
                                class="inline-block px-7 py-3 rounded-full bg-white border border-[#EAE1D3] text-stone-800 text-xs sm:text-sm font-semibold hover:border-stone-400 hover:bg-stone-50 transition shadow-2xs">
                            Lihat Semua {{ $ratingCount }} Ulasan
                        </button>
                    </div>
                @endif
            </section>

            <!-- ================= SECTION: PRODUK TERKAIT ================= -->
            <section class="mt-20 pt-12 border-t border-[#EAE1D3]">
                <div class="flex items-center justify-between mb-8">
                    <h2 class="font-serif-title text-2xl sm:text-3xl font-bold text-[#1F1916]">
                        Produk Terkait
                    </h2>
                    <a href="{{ route('koleksi.index') }}" class="text-xs sm:text-sm font-semibold text-stone-800 hover:text-stone-950 transition flex items-center gap-1.5 group">
                        <span>Jelajahi Semua Produk</span>
                        <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                    </a>
                </div>

                <!-- Real Related Products from Database -->
                @if(isset($produksTerkait) && $produksTerkait->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                        @foreach($produksTerkait as $rel)
                            <div class="bg-white rounded-2xl overflow-hidden border border-[#EDE6DB] shadow-2xs hover:shadow-md transition flex flex-col group">
                                <a href="{{ route('produk.detail', $rel->id) }}" class="relative aspect-[4/5] overflow-hidden bg-stone-100 block">
                                    <img src="{{ $rel->gambar_url }}" alt="{{ $rel->nama }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                </a>
                                <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between">
                                    <div>
                                        <a href="{{ route('produk.detail', $rel->id) }}">
                                            <h3 class="font-bold text-stone-900 text-sm leading-snug mb-2 hover:text-amber-800 transition line-clamp-1">
                                                {{ $rel->nama }}
                                            </h3>
                                        </a>
                                    </div>
                                    <div class="flex items-center justify-between pt-2 border-t border-stone-100">
                                        <span class="text-sm font-extrabold text-stone-900">
                                            Rp {{ number_format($rel->harga, 0, ',', '.') }}
                                        </span>
                                        <a href="{{ route('produk.detail', $rel->id) }}"
                                           class="w-8 h-8 rounded-full bg-stone-100 hover:bg-[#201A17] hover:text-white text-stone-800 flex items-center justify-center transition shadow-2xs"
                                           title="Lihat Detail">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25c-.669 0-1.189-.578-1.119-1.243l1.263-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z" />
                                            </svg>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

        </div>
    </main>

    <!-- ================= FOOTER ================= -->
    <x-storefront-footer />

    <!-- Zoom Modal -->
    <div x-cloak x-show="imageZoomModal" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/80 backdrop-blur-sm p-4" @click="imageZoomModal = false">
        <div class="relative max-w-3xl max-h-[90vh] bg-white rounded-3xl overflow-hidden p-2" @click.stop>
            <button @click="imageZoomModal = false" class="absolute top-4 right-4 z-10 w-9 h-9 rounded-full bg-black/60 text-white flex items-center justify-center">
                &times;
            </button>
            <img :src="activeImage" alt="Preview zoom" class="max-h-[85vh] w-auto mx-auto rounded-2xl object-contain">
        </div>
    </div>

    <!-- Size Guide Modal -->
    <div x-cloak x-show="sizeGuideModal" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/70 backdrop-blur-sm p-4" @click="sizeGuideModal = false">
        <div class="relative max-w-lg w-full bg-white rounded-3xl p-6 sm:p-8" @click.stop>
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-stone-100">
                <h3 class="font-serif-title text-xl font-bold text-stone-900">Panduan Ukuran Baju</h3>
                <button @click="sizeGuideModal = false" class="text-stone-400 hover:text-stone-800 text-xl font-bold">&times;</button>
            </div>
            @if(!empty($produk->panduan_ukuran))
                <div class="mb-5 bg-[#FAF7F2] border border-[#ECE5D8] rounded-2xl p-4 text-xs sm:text-sm text-stone-700 whitespace-pre-line leading-relaxed font-sans">
                    <div class="text-[11px] font-bold tracking-wider text-[#8C6D58] uppercase mb-1.5 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Panduan Khusus Produk Ini
                    </div>
                    {{ $produk->panduan_ukuran }}
                </div>
            @endif
            <div class="overflow-x-auto text-xs sm:text-sm">
                <div class="text-[11px] font-semibold text-stone-500 uppercase tracking-wider mb-2">Panduan Ukuran Baju (cm)</div>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-stone-200 text-stone-500 font-semibold">
                            <th class="py-2.5">Ukuran</th>
                            <th class="py-2.5">Lingkar Dada</th>
                            <th class="py-2.5">Panjang Baju</th>
                            <th class="py-2.5">Panjang Lengan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-stone-700">
                        <tr><td class="py-2.5 font-bold">S</td><td>104 cm</td><td>72 cm</td><td>60 cm</td></tr>
                        <tr><td class="py-2.5 font-bold">M</td><td>108 cm</td><td>74 cm</td><td>61 cm</td></tr>
                        <tr><td class="py-2.5 font-bold">L</td><td>112 cm</td><td>76 cm</td><td>62 cm</td></tr>
                        <tr><td class="py-2.5 font-bold">XL</td><td>116 cm</td><td>78 cm</td><td>63 cm</td></tr>
                        <tr><td class="py-2.5 font-bold">XXL</td><td>120 cm</td><td>80 cm</td><td>64 cm</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Review Photo Lightbox Modal (Full-Screen View) -->
    <div x-cloak
         x-show="reviewPhotoModal"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @keydown.escape.window="reviewPhotoModal = false"
         @keydown.arrow-left.window="prevReviewPhoto()"
         @keydown.arrow-right.window="nextReviewPhoto()"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 backdrop-blur-md p-4 sm:p-6"
         @click="reviewPhotoModal = false">

        <!-- Controls Top -->
        <div class="absolute top-4 inset-x-4 sm:inset-x-6 flex items-center justify-between text-white z-20 pointer-events-none">
            <div class="bg-black/60 backdrop-blur-md px-3.5 py-1.5 rounded-full text-xs font-semibold tracking-wider flex items-center gap-2 pointer-events-auto border border-white/10">
                <svg class="w-4 h-4 text-[#E5C38E]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span>Foto Ulasan Pelanggan</span>
                <template x-if="reviewPhotosList.length > 1">
                    <span class="text-stone-300 font-mono" x-text="'(' + (reviewPhotoIndex + 1) + ' / ' + reviewPhotosList.length + ')'"></span>
                </template>
            </div>
            <button type="button"
                    @click="reviewPhotoModal = false"
                    class="w-10 h-10 rounded-full bg-black/60 hover:bg-black/90 text-white flex items-center justify-center transition border border-white/20 pointer-events-auto cursor-pointer"
                    title="Tutup (Esc)">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Navigation Buttons -->
        <template x-if="reviewPhotosList.length > 1">
            <button type="button"
                    @click.stop="prevReviewPhoto()"
                    class="absolute left-4 sm:left-8 top-1/2 -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-black/60 hover:bg-black/90 text-white flex items-center justify-center transition border border-white/20 cursor-pointer shadow-lg"
                    title="Foto Sebelumnya (←)">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </button>
        </template>

        <template x-if="reviewPhotosList.length > 1">
            <button type="button"
                    @click.stop="nextReviewPhoto()"
                    class="absolute right-4 sm:right-8 top-1/2 -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-black/60 hover:bg-black/90 text-white flex items-center justify-center transition border border-white/20 cursor-pointer shadow-lg"
                    title="Foto Selanjutnya (→)">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </template>

        <!-- Main Image Container -->
        <div class="relative max-w-4xl max-h-[85vh] flex items-center justify-center" @click.stop>
            <img :src="reviewActivePhoto"
                 alt="Foto Ulasan Pelanggan Full"
                 class="max-h-[82vh] max-w-[88vw] w-auto h-auto rounded-2xl object-contain shadow-2xl border border-white/10 select-none">
        </div>
    </div>

</body>
</html>
