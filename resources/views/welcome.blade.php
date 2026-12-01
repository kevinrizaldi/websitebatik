<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hamzah Style - Warisan Batik Nusantara Modern</title>
    <meta name="description" content="Koleksi busana batik modern dan autentik Indonesia karya pengrajin lokal pilihan. Elegan dalam setiap motif untuk momen berharga Anda.">
    <x-favicon />

    <!-- Google Fonts -->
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
            color: #26211D;
        }
        .font-serif-title {
            font-family: 'Poppins', sans-serif;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="antialiased bg-[#FAF7F2] text-[#26211D] min-h-screen selection:bg-[#B58742] selection:text-white"
      x-data="{
          mobileMenuOpen: false,
          cartCount: {{ \App\Models\CartItem::forCurrentVisitor()->count() }},
          quickViewModal: false,
          selectedProduct: null,
          toastMessage: '',
          showToast(msg) {
              this.toastMessage = msg;
              setTimeout(() => { this.toastMessage = ''; }, 3000);
          },
          openQuickView(prod) {
              this.selectedProduct = prod;
              this.quickViewModal = true;
          }
      }">

    <!-- Toast Notification -->
    <div x-cloak x-show="toastMessage"
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-4"
         class="fixed bottom-6 right-6 z-50 bg-[#1F1916] text-white px-5 py-3 rounded-xl shadow-xl flex items-center gap-3 border border-stone-700">
        <svg class="w-5 h-5 text-amber-400 shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
        </svg>
        <span x-text="toastMessage" class="text-sm font-medium"></span>
    </div>

    <!-- ================= NAVBAR ================= -->
    <x-storefront-navbar />

    <!-- ================= HERO SECTION ================= -->
    <section id="home" class="relative overflow-hidden pt-8 pb-16 md:pt-14 md:pb-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-8 items-center">

                <!-- Left Column: Headline & Subtitle -->
                <div class="lg:col-span-6 lg:pr-6">
                    <!-- Heading -->
                    <h1 class="font-serif-title text-4xl sm:text-5xl lg:text-[62px] font-bold text-[#1F1916] leading-[1.12] tracking-tight mb-6">
                        Batik Pilihan<br>
                        Untuk Harimu
                    </h1>

                    <!-- Paragraph -->
                    <p class="text-stone-600 text-base sm:text-lg leading-relaxed mb-8 max-w-xl">
                        Untuk setiap cerita dan kesempatan, temukan batik asli Nusantara yang nyaman dipakai dan siap menemani setiap momen pentingmu.
                    </p>

                    <!-- CTA Buttons -->
                    <div class="flex flex-wrap items-center gap-4">
                        <a href="{{ route('koleksi.index') }}"
                           class="inline-flex items-center justify-center px-8 py-3.5 rounded-full bg-[#201A17] text-white font-medium hover:bg-stone-800 transition duration-200 shadow-md hover:shadow-lg text-sm sm:text-base">
                            Belanja Sekarang
                        </a>
                        <a href="#kategori"
                           class="inline-flex items-center justify-center px-8 py-3.5 rounded-full bg-white text-stone-800 border border-stone-300 font-medium hover:bg-stone-50 hover:border-stone-400 transition duration-200 text-sm sm:text-base shadow-xs">
                            Lihat Kategori
                        </a>
                    </div>
                </div>

                <!-- Right Column: Automatic featured-product carousel -->
                <div class="lg:col-span-6">
                    <div
                        class="relative mx-auto aspect-[4/5] max-h-[580px] w-full max-w-md overflow-hidden rounded-3xl bg-stone-200 shadow-2xl sm:aspect-[5/4] lg:aspect-[4/5] lg:max-w-none"
                        role="region"
                        aria-label="Carousel produk unggulan"
                        x-data="{
                            activeSlide: 0,
                            autoplay: null,
                            slideCount: {{ $bannerProduk->count() }},
                            startAutoplay() {
                                if (this.autoplay || this.slideCount < 2) return;
                                this.autoplay = setInterval(() => {
                                    this.activeSlide = (this.activeSlide + 1) % this.slideCount;
                                }, 3000);
                            },
                            stopAutoplay() {
                                if (!this.autoplay) return;
                                clearInterval(this.autoplay);
                                this.autoplay = null;
                            },
                            goToSlide(index) {
                                this.activeSlide = (index + this.slideCount) % this.slideCount;
                            }
                        }"
                        x-init="if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) startAutoplay()"
                        @mouseenter="stopAutoplay()"
                        @mouseleave="startAutoplay()"
                        @focusin="stopAutoplay()"
                        @focusout="if (!$el.contains($event.relatedTarget)) startAutoplay()"
                    >
                        @forelse($bannerProduk as $produk)
                            <a
                                href="{{ route('produk.detail', ['id' => $produk->id]) }}"
                                x-cloak
                                x-show="activeSlide === {{ $loop->index }}"
                                x-transition:enter="transition ease-out duration-500"
                                x-transition:enter-start="opacity-0 translate-x-full"
                                x-transition:enter-end="opacity-100 translate-x-0"
                                x-transition:leave="transition ease-in duration-300"
                                x-transition:leave-start="opacity-100 translate-x-0"
                                x-transition:leave-end="opacity-0 -translate-x-full"
                                class="group absolute inset-0 block"
                                aria-label="Lihat detail {{ $produk->nama }}"
                                aria-roledescription="slide"
                            >
                                <img
                                    src="{{ $produk->gambar_url }}"
                                    alt="{{ $produk->nama }}"
                                    class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
                                    @if($loop->index > 0) loading="lazy" @endif
                                >
                                <div class="absolute inset-0 pointer-events-none" style="position: absolute; inset: 0; z-index: 5; background: linear-gradient(to top, rgba(31, 25, 22, 0.95) 0%, rgba(31, 25, 22, 0.45) 35%, transparent 70%);"></div>
                                <div class="absolute inset-x-0 bottom-0 text-white" style="position: absolute; bottom: 0; left: 0; right: 0; z-index: 10; padding: 1.5rem 1.75rem 3.5rem 1.75rem;">
                                    <h2 class="max-w-lg text-2xl font-bold leading-tight drop-shadow sm:text-3xl lg:text-4xl">
                                        {{ $produk->nama }}
                                    </h2>
                                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <span class="text-base font-semibold text-white">
                                            Rp {{ number_format((float) $produk->harga, 0, ',', '.') }}
                                        </span>
                                        @if($produk->discount_percentage > 0)
                                            <span class="text-sm text-white/75 line-through">
                                                Rp {{ number_format((float) $produk->harga_coret, 0, ',', '.') }}
                                            </span>
                                            <span class="rounded-full bg-rose-600/90 px-2.5 py-1 text-[10px] font-bold text-white">
                                                Diskon {{ $produk->discount_percentage }}%
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="absolute inset-0 flex items-center justify-center p-8 text-center text-stone-600">
                                Produk unggulan akan tampil di sini.
                            </div>
                        @endforelse

                        @if($bannerProduk->count() > 1)
                            {{-- Tombol Panah Kiri (Previous) --}}
                            <button
                                type="button"
                                @click="goToSlide(activeSlide - 1)"
                                class="flex h-10 w-10 items-center justify-center rounded-full border border-white/60 text-white backdrop-blur-md transition hover:scale-105 hover:bg-[#201A17] sm:h-12 sm:w-12 shadow-lg"
                                style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); z-index: 20; background-color: rgba(32, 26, 23, 0.55);"
                                aria-label="Produk sebelumnya"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/>
                                </svg>
                            </button>

                            {{-- Tombol Panah Kanan (Next) --}}
                            <button
                                type="button"
                                @click="goToSlide(activeSlide + 1)"
                                class="flex h-10 w-10 items-center justify-center rounded-full border border-white/60 text-white backdrop-blur-md transition hover:scale-105 hover:bg-[#201A17] sm:h-12 sm:w-12 shadow-lg"
                                style="position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); z-index: 20; background-color: rgba(32, 26, 23, 0.55);"
                                aria-label="Produk berikutnya"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/>
                                </svg>
                            </button>

                            {{-- Indikator Slide (Dots/Pills di Tengah Bawah) --}}
                            <div
                                style="position: absolute; bottom: 1.25rem; left: 50%; transform: translateX(-50%); z-index: 20; display: flex; align-items: center; gap: 0.5rem;"
                            >
                                @foreach($bannerProduk as $produk)
                                    <button
                                        type="button"
                                        @click="goToSlide({{ $loop->index }})"
                                        :aria-current="activeSlide === {{ $loop->index }} ? 'true' : 'false'"
                                        :style="activeSlide === {{ $loop->index }} ? 'width: 1.75rem; background-color: #ffffff;' : 'width: 0.5rem; background-color: rgba(255, 255, 255, 0.5);'"
                                        class="h-2 rounded-full transition-all duration-300 hover:bg-white cursor-pointer"
                                        aria-label="Tampilkan slide {{ $loop->iteration }}"
                                    ></button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION: JELAJAHI KATEGORI ================= -->
    <section id="kategori" class="scroll-mt-20 py-12 md:py-16 bg-white/60 border-t border-b border-[#EFE8DE] relative"
             x-data="{
                 canScrollLeft: false,
                 canScrollRight: true,
                 progress: 0,
                 isDown: false,
                 moved: false,
                 startX: 0,
                 scrollLeftPos: 0,
                 checkScroll() {
                     const el = this.$refs.slider;
                     if (!el) return;
                     const maxScroll = el.scrollWidth - el.clientWidth;
                     this.canScrollLeft = el.scrollLeft > 10;
                     this.canScrollRight = el.scrollLeft < maxScroll - 10;
                     this.progress = maxScroll > 0 ? Math.min(100, Math.max(0, (el.scrollLeft / maxScroll) * 100)) : 100;
                 },
                 scroll(dir) {
                     const el = this.$refs.slider;
                     if (!el) return;
                     const card = el.querySelector('.category-card');
                     const step = card ? (card.offsetWidth + 20) : 260;
                     el.scrollBy({ left: dir === 'left' ? -step : step, behavior: 'smooth' });
                 },
                 startDrag(e) {
                     this.isDown = true;
                     this.moved = false;
                     this.startX = e.pageX - this.$refs.slider.offsetLeft;
                     this.scrollLeftPos = this.$refs.slider.scrollLeft;
                 },
                 stopDrag() {
                     this.isDown = false;
                 },
                 onDrag(e) {
                     if (!this.isDown) return;
                     const x = e.pageX - this.$refs.slider.offsetLeft;
                     const walk = (x - this.startX) * 1.4;
                     if (Math.abs(walk) > 5) {
                         this.moved = true;
                     }
                     this.$refs.slider.scrollLeft = this.scrollLeftPos - walk;
                     this.checkScroll();
                 }
             }"
             x-init="$nextTick(() => checkScroll()); window.addEventListener('resize', () => checkScroll())">
        <a id="koleksi" class="sr-only"></a>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Section Header -->
            <div class="mb-8">
                <h2 class="font-serif-title text-2xl sm:text-3xl font-bold text-[#1F1916]">
                    Jelajahi Koleksi
                </h2>
                <p class="text-stone-600 text-xs sm:text-sm mt-1.5 max-w-xl leading-relaxed">
                    Menghadirkan keindahan batik nusantara dalam model pakaian masa kini.
                </p>
            </div>

            <!-- Dynamic Collection Cards Carousel (Horizontally Scrollable) -->
            <div class="relative">
                <div x-ref="slider"
                     @scroll.passive="checkScroll()"
                     @mousedown="startDrag($event)"
                     @mouseleave="stopDrag()"
                     @mouseup="stopDrag()"
                     @mousemove="onDrag($event)"
                     class="flex gap-4 sm:gap-5 overflow-x-auto no-scrollbar scroll-smooth snap-x snap-mandatory pb-5 pt-1 -mx-4 px-4 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8 cursor-grab active:cursor-grabbing">
                    @forelse($kategoris as $kat)
                        <a href="{{ route('koleksi.index', ['kategori' => $kat->nama_kategori]) }}"
                           @click="if (moved) $event.preventDefault()"
                           class="category-card w-[210px] sm:w-[230px] md:w-[250px] shrink-0 snap-start group bg-white rounded-2xl overflow-hidden border border-[#EDE6DB] shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between select-none block cursor-pointer">
                            <div>
                                <div class="relative aspect-[4/5] overflow-hidden bg-stone-100">
                                    <span class="absolute top-3 left-3 z-10 bg-white/90 backdrop-blur-md text-stone-900 text-[10px] sm:text-[11px] font-bold px-2.5 py-0.5 sm:px-3 sm:py-1 rounded-full shadow-xs border border-white/60">
                                        {{ $kat->produks_count }} Produk
                                    </span>
                                    <img src="{{ $kat->gambar_url }}"
                                         alt="{{ $kat->nama_kategori }}"
                                         draggable="false"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out pointer-events-none">
                                </div>
                                <div class="p-4 sm:p-5">
                                    <h3 class="font-bold text-base sm:text-lg text-stone-900 mb-1.5 group-hover:text-amber-800 transition line-clamp-1">
                                        {{ $kat->nama_kategori }}
                                    </h3>
                                    <p class="text-stone-600 text-xs leading-relaxed line-clamp-2">
                                        {{ $kat->deskripsi ?: 'Koleksi busana dan kerajinan batik autentik karya pengrajin sentra lokal pilihan.' }}
                                    </p>
                                </div>
                            </div>
                            <div class="px-4 pb-4 sm:px-5 sm:pb-5 pt-0">
                                <span class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-stone-900 group-hover:text-amber-800 group-hover:translate-x-1 transition-all">
                                    <span>Lihat Koleksi</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                                    </svg>
                                </span>
                            </div>
                        </a>
                    @empty
                        <div class="w-full py-12 text-center text-stone-500 bg-white rounded-3xl border border-dashed border-stone-300">
                            Belum ada kategori yang ditambahkan.
                        </div>
                    @endforelse
                </div>

                <!-- Scroll Progress Bar Track & Hint -->
                <div class="flex items-center justify-between pt-2">

                    <div class="w-24 sm:w-32 h-1 bg-stone-200/80 rounded-full overflow-hidden">
                        <div class="h-full bg-[#B58742] rounded-full transition-all duration-200"
                             :style="'width: ' + Math.max(20, progress) + '%'"></div>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- ================= SECTION: PRODUK UTAMA ================= -->
    <section id="produk-unggulan" class="py-16 md:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Section Header -->
            <div class="mb-10">
                <h2 class="font-serif-title text-3xl sm:text-4xl font-bold text-[#1F1916]">
                    Produk Utama
                </h2>
                <p class="text-stone-600 text-sm sm:text-base mt-2 max-w-xl">
                    Pilihan terbaik yang memadukan corak tradisional dengan gaya modern.
                </p>
            </div>

            <!-- Products Grid (Dynamic from Database) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @forelse($produks as $p)
                    <div class="bg-white rounded-2xl overflow-hidden border border-[#EDE6DB] shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col group">
                        <a href="{{ route('produk.detail', ['id' => $p->id]) }}" class="relative aspect-square overflow-hidden bg-stone-100 block">
                            <img src="{{ $p->gambar_url }}"
                                 alt="{{ $p->nama }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            @if($p->is_featured)
                                <span class="absolute top-3 left-3 bg-[#1F1916] text-[#E5C38E] text-[10px] font-bold px-3 py-1 rounded-full shadow-md">
                                    Produk Utama
                                </span>
                            @endif
                            @if(!empty($p->harga_coret) && (float)$p->harga_coret > (float)$p->harga && $p->discount_percentage > 0)
                                <span class="absolute top-3 right-3 bg-rose-600 text-white text-[10px] font-bold px-2.5 py-1 rounded-full shadow-md">
                                    Diskon {{ $p->discount_percentage }}%
                                </span>
                            @endif
                        </a>
                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <!-- Star Rating -->
                                @if(($p->reviews_count ?? 0) > 0)
                                    <div class="flex items-center gap-1 mb-2">
                                        <span class="text-amber-500 text-xs"><svg class="w-3.5 h-3.5 fill-current inline-block" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg></span>
                                        <span class="text-xs font-bold text-stone-800">{{ number_format($p->avg_rating, 1) }}</span>
                                        <span class="text-[11px] text-stone-400">({{ $p->reviews_count }})</span>
                                    </div>
                                @else
                                    <div class="flex items-center gap-1 mb-2 text-stone-400 text-xs">
                                        <span class="text-amber-500 text-xs"><svg class="w-3.5 h-3.5 fill-current inline-block" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg></span>
                                        <span class="text-[11px] text-stone-500">Belum ada ulasan</span>
                                    </div>
                                @endif
                                <!-- Title -->
                                <h4 class="font-bold text-stone-900 text-sm leading-snug line-clamp-2 min-h-[2.5rem] mb-2 group-hover:text-amber-800 transition">
                                    <a href="{{ route('produk.detail', ['id' => $p->id]) }}">
                                        {{ $p->nama }}
                                    </a>
                                </h4>
                            </div>
                            <div class="mt-auto">
                                <!-- Price -->
                                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 mb-3">
                                    <p class="text-base font-extrabold text-stone-900 whitespace-nowrap">
                                        Rp {{ number_format($p->harga, 0, ',', '.') }}
                                    </p>
                                    @if(!empty($p->harga_coret) && (float)$p->harga_coret > (float)$p->harga)
                                        <p class="text-xs text-stone-400 line-through whitespace-nowrap">
                                            Rp {{ number_format($p->harga_coret, 0, ',', '.') }}
                                        </p>
                                    @endif
                                    <p class="text-[11px] font-semibold text-stone-500 whitespace-nowrap ml-auto">
                                        {{ number_format($p->terjual, 0, ',', '.') }} terjual
                                    </p>
                                </div>
                                <a href="{{ route('produk.detail', ['id' => $p->id]) }}"
                                   class="w-full py-2.5 px-4 rounded-full bg-[#201A17] hover:bg-stone-800 text-white text-xs font-semibold transition duration-200 shadow-xs flex items-center justify-center gap-1.5 text-center">
                                    Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full py-12 text-center bg-white rounded-2xl border border-[#EDE6DB] p-8">
                        <p class="font-bold text-sm text-[#1F1916]">Koleksi Pilihan Sedang Disiapkan</p>
                        <p class="text-xs text-stone-500 mt-1">Jelajahi seluruh koleksi batik autentik kami melalui tombol di bawah ini.</p>
                    </div>
                @endforelse
            </div>

            <!-- View All Link -->
            <div class="text-center mt-12">
                <a href="{{ route('koleksi.index') }}"
                   class="inline-flex items-center gap-2 px-8 py-3.5 rounded-full bg-[#201A17] hover:bg-stone-800 text-[#E5C38E] text-sm font-semibold transition shadow-md group">
                    <span>Lihat Semua Koleksi</span>
                    <svg class="w-4 h-4 text-[#E5C38E] group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                    </svg>
                </a>
            </div>

        </div>
    </section>

    <!-- ================= SECTION: TENTANG Hamzah Style ================= -->
    <section id="tentang-kami" class="scroll-mt-20 py-16 md:py-24 bg-[#FAF7F2] border-t border-[#ECE4D8]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-14 items-center">

                <!-- Left: 3-Image Collage with Floating Badge -->
                <div class="lg:col-span-6">
                    <div class="relative grid grid-cols-12 gap-3 sm:gap-4 items-center">
                        <!-- Tall Main Image -->
                        <div class="col-span-7 rounded-3xl overflow-hidden shadow-xl aspect-[3/4] bg-stone-200">
                            <img src="{{ asset('images/beranda/hero-couple.jpg') }}"
                                 alt="Karya Batik Hamzah Style"
                                 class="w-full h-full object-cover hover:scale-103 transition duration-500">
                        </div>

                        <!-- 2 Stacked Images -->
                        <div class="col-span-5 space-y-3 sm:space-y-4">
                            <div class="rounded-2xl overflow-hidden shadow-md aspect-square bg-stone-200">
                                <img src="{{ asset('images/beranda/folded-shirts.jpg') }}"
                                     alt="Lipatan Kemeja Batik"
                                     class="w-full h-full object-cover hover:scale-103 transition duration-500">
                            </div>
                            <div class="rounded-2xl overflow-hidden shadow-md aspect-square bg-stone-200">
                                <img src="{{ asset('images/beranda/bags-accessories.jpg') }}"
                                     alt="Kerajinan Kain Batik"
                                     class="w-full h-full object-cover hover:scale-103 transition duration-500">
                            </div>
                        </div>

                        <!-- Floating Badge on bottom-left -->
                        <div class="absolute -bottom-4 left-4 bg-white/95 backdrop-blur-md px-4 py-3 rounded-2xl shadow-xl border border-stone-200/80 max-w-[240px]">
                            <span class="block text-xs font-extrabold text-stone-900 leading-tight">
                                100% Motif Asli
                            </span>
                            <span class="text-[11px] text-stone-500 leading-snug block mt-0.5">
                                Dari pengrajin batik tradisional
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Right: Story, Philosophy & 3 Feature Cards -->
                <div class="lg:col-span-6 lg:pl-4">
                    <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.2em] text-[#B58742] mb-3">

                    </div>

                    <h2 class="font-serif-title text-3xl sm:text-4xl font-bold text-[#1F1916] leading-tight mb-2">
                        Tentang Hamzah Style
                    </h2>

                    <p class="text-sm sm:text-base font-semibold text-[#8C5E35] mb-4">
                        Melestarikan Budaya, Menghadirkan Batik untuk Gaya Masa Kini
                    </p>

                    <p class="text-stone-600 text-xs sm:text-sm leading-relaxed mb-8">
                        Hamzah Style hadir dengan kecintaan pada batik Indonesia. Kami menghadirkan pakaian batik berkualitas dengan desain modern, dibuat bersama para pengrajin lokal agar warisan budaya ini tetap hidup di setiap generasi.
                    </p>

                    <!-- 3 Feature Cards -->
                    <div class="space-y-3.5">
                        <!-- Card 1 -->
                        <div class="p-4 rounded-2xl bg-white border border-[#EBE3D6] shadow-2xs flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-[#FAF5ED] border border-[#EADBCC] text-amber-900 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-stone-900 text-sm">Kualitas Terjaga</h4>
                                <p class="text-xs text-stone-500 mt-0.5 leading-relaxed">
                                    Dibuat dengan bahan pilihan dan pengerjaan teliti, sehingga awet dan nyaman dipakai dalam jangka panjang.
                                </p>
                            </div>
                        </div>

                        <!-- Card 2 -->
                        <div class="p-4 rounded-2xl bg-white border border-[#EBE3D6] shadow-2xs flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-[#FAF5ED] border border-[#EADBCC] text-amber-900 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z"/>
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-stone-900 text-sm">Desain Modern & Serbaguna</h4>
                                <p class="text-xs text-stone-500 mt-0.5 leading-relaxed">
                                    Memadukan motif tradisional dengan potongan masa kini, nyaman dipakai untuk acara formal maupun sehari-hari.
                                </p>
                            </div>
                        </div>

                        <!-- Card 3 -->
                        <div class="p-4 rounded-2xl bg-white border border-[#EBE3D6] shadow-2xs flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-[#FAF5ED] border border-[#EADBCC] text-amber-900 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.098 19.902a3.75 3.75 0 005.304 0l6.401-6.402M6.75 21A3.75 3.75 0 013 17.25V4.125C3 3.504 3.504 3 4.125 3h5.25c.621 0 1.125.504 1.125 1.125v4.072M6.75 21a3.75 3.75 0 003.75-3.75V8.197M6.75 21h13.125c.621 0 1.125-.504 1.125-1.125v-5.25c0-.621-.504-1.125-1.125-1.125h-4.072M10.5 8.197l2.88-2.88c.438-.439 1.15-.439 1.59 0l3.712 3.713c.44.44.44 1.152 0 1.59l-2.879 2.88M6.75 17.25h.008v.008H6.75v-.008z"/>
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-stone-900 text-sm">Beragam Pilihan Model</h4>
                                <p class="text-xs text-stone-500 mt-0.5 leading-relaxed">
                                    Tersedia pilihan kemeja, dress, dan busana batik lainnya untuk pria dan wanita, dari ukuran standar hingga besar.
                                </p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION: CTA BANNER (TEMUKAN KOLEKSI FAVORITMU) ================= -->
    <section class="py-12 md:py-16 bg-[#FAF7F2]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="relative rounded-3xl overflow-hidden bg-[#201A17] text-white p-8 sm:p-12 md:p-16 text-center shadow-2xl border border-stone-800">
                <!-- Tag -->


                <!-- Heading -->
                <h2 class="font-serif-title text-3xl sm:text-4xl md:text-5xl font-bold tracking-tight mb-4">
                    Temukan Koleksi Favoritmu
                </h2>

                <!-- Subtitle -->
                <p class="text-stone-300 text-xs sm:text-sm md:text-base max-w-2xl mx-auto leading-relaxed mb-8">
                    Belanja produk batik premium dan olahan kain sisa ramah lingkungan dari Hamzah Style. Tampil percaya diri seraya ikut menjaga kelestarian bumi dan kebudayaan Nusantara.
                </p>

                <!-- Action Buttons -->
                <div class="flex flex-wrap items-center justify-center gap-4 mb-12">
                    <a href="{{ route('koleksi.index') }}"
                       class="px-8 py-3.5 rounded-full bg-white text-stone-900 hover:bg-stone-100 font-bold text-sm transition shadow-lg">
                        Mulai Belanja
                    </a>
                    <a href="https://wa.me/6281234567890?text=Halo%20Hamzah%20Style%20Official,%20saya%20ingin%20konsultasi%20koleksi%20batik"
                       target="_blank"
                       class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full border border-stone-600 hover:border-white text-white font-semibold text-sm transition bg-white/5 hover:bg-white/10">
                        <svg class="w-4 h-4 fill-current text-emerald-400" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                        <span>Konsultasi Lebih Lanjut</span>
                    </a>
                </div>

                <!-- Feature Icons Footer in Banner -->
                <div class="pt-8 border-t border-stone-800 flex flex-wrap items-center justify-center gap-6 sm:gap-12 text-xs text-stone-400">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#E5C38E]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.25V3.75m0 3.75h-7.5A2.25 2.25 0 004.5 9.75v5.25m12-7.5h3.75"/></svg>
                        <span>Pengiriman Seluruh Indonesia</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#E5C38E]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z"/></svg>
                        <span>Jaminan Produk Asli 100%</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#E5C38E]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                        <span>Pembayaran Aman Terverifikasi</span>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- ================= FOOTER ================= -->
    <x-storefront-footer />

    <!-- ================= QUICK VIEW MODAL ================= -->
    <div x-cloak x-show="quickViewModal"
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div x-show="quickViewModal"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="quickViewModal = false"
             class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm transition-opacity"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div x-show="quickViewModal"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative transform overflow-hidden rounded-3xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-2xl border border-stone-200">

                <!-- Close Button -->
                <button @click="quickViewModal = false"
                        class="absolute top-4 right-4 z-10 w-9 h-9 rounded-full bg-white/80 hover:bg-stone-100 text-stone-600 flex items-center justify-center transition shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>

                <template x-if="selectedProduct">
                    <div class="grid grid-cols-1 sm:grid-cols-2">
                        <!-- Product Image -->
                        <div class="relative aspect-square sm:aspect-auto bg-stone-100 overflow-hidden">
                            <img :src="selectedProduct.gambar" :alt="selectedProduct.nama" class="w-full h-full object-cover">
                        </div>

                        <!-- Product Info -->
                        <div class="p-6 sm:p-8 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center gap-1.5 text-xs text-amber-600 mb-2">
                                    <span><svg class="w-3.5 h-3.5 fill-current inline-block" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg></span>
                                    <span class="font-semibold text-stone-800" x-text="selectedProduct.rating"></span>
                                </div>
                                <h3 class="font-serif-title font-bold text-xl sm:text-2xl text-stone-900 mb-2" x-text="selectedProduct.nama"></h3>
                                <p class="text-2xl font-extrabold text-[#B58742] mb-4" x-text="selectedProduct.harga"></p>

                                <div class="border-t border-b border-stone-100 py-3 mb-4 space-y-1.5 text-xs text-stone-600">
                                    <p><strong class="text-stone-900">Material:</strong> <span x-text="selectedProduct.material"></span></p>
                                    <p><strong class="text-stone-900">Garansi:</strong> 100% Batik Asli Berkualitas</p>
                                </div>

                                <p class="text-xs sm:text-sm text-stone-600 leading-relaxed mb-6" x-text="selectedProduct.deskripsi"></p>
                            </div>

                            <div class="space-y-2">
                                <a :href="'https://wa.me/6281234567890?text=Halo%20Hamzah%20Style,%20saya%20tertarik%20dengan%20produk%20' + encodeURIComponent(selectedProduct.nama) + '%20(' + encodeURIComponent(selectedProduct.harga) + ')'"
                                   target="_blank"
                                   class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm transition shadow-sm flex items-center justify-center gap-2">
                                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                    Pesan via WhatsApp
                                </a>
                                <button @click="quickViewModal = false; showToast('Produk ditambahkan ke keranjang belanja'); cartCount++"
                                        class="w-full py-2.5 px-4 rounded-xl border border-stone-300 hover:bg-stone-50 text-stone-800 font-semibold text-sm transition">
                                    + Tambah ke Keranjang
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

            </div>
        </div>
    </div>

</body>
</html>
