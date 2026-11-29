<x-app-layout>
    <div class="space-y-8">
        {{-- HEADER DASHBOARD & RINGKASAN PENJUALAN --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                {{-- Title & Subtitle --}}
                <h1 class="font-serif text-2xl sm:text-3xl font-extrabold text-[#1E1B18] tracking-tight">
                    Dashboard Utama & Ringkasan Penjualan
                    <span class="sr-only">Dashboard Admin</span>
                </h1>
                <p class="mt-1 text-xs sm:text-sm text-[#5A544E] max-w-2xl leading-relaxed">
                    Pantau data transaksi pembayaran, status pengiriman pesanan, dan ringkasan penjualan batik Hamzah Style.
                </p>
            </div>

            {{-- Action Controls --}}
            <div class="flex items-center gap-2.5 shrink-0">
                <div class="inline-flex items-center gap-2.5 rounded-xl border border-[#E8E4DC] bg-white px-4 py-2.5 text-sm font-bold text-[#1E1B18] shadow-2xs">
                    <svg class="h-5 w-5 text-[#A86544]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <time datetime="{{ now()->toDateString() }}">{{ now()->translatedFormat('l, d F Y') }}</time>
                </div>

            </div>
        </div>

        {{-- 5 KARTU METRIK UTAMA --}}
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3.5 sm:gap-4">
            {{-- 1. KATALOG --}}
            <a href="{{ route('produk.index') }}"
               class="rounded-2xl border border-[#EFECE6] bg-white p-4 sm:p-5 shadow-2xs hover:shadow-md hover:border-[#D9A694] transition">
                <div class="flex items-center gap-2 text-stone-400 mb-2">
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#FAF7F2] text-[#1E1B18]">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                    </div>
                    <span class="text-[14px] font-bold uppercase tracking-wider">KATALOG</span>
                </div>
                <p class="mt-1 text-xl sm:text-2xl font-extrabold text-[#1E1B18]">
                    {{ $totalProducts }} Produk
                </p>
                <div class="mt-3 flex items-center gap-1.5 text-[11px] font-semibold text-[#A86544]">
                    @if(($newProductsThisMonth ?? 0) > 0)
                        <span>+{{ $newProductsThisMonth }} produk baru bulan ini</span>
                    @else
                        <span>Katalog aktif terdata</span>
                    @endif
                </div>
            </a>

            {{-- 2. PESANAN --}}
            <a href="{{ route('admin.orders.index') }}"
               class="rounded-2xl border border-[#EFECE6] bg-white p-4 sm:p-5 shadow-2xs hover:shadow-md hover:border-[#D9A694] transition">
                <div class="flex items-center gap-2 text-stone-400 mb-2">
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#FAF7F2] text-[#1E1B18]">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                    </div>
                    <span class="text-[14px] font-bold uppercase tracking-wider">PESANAN</span>
                </div>
                <p class="mt-1 text-xl sm:text-2xl font-extrabold text-[#1E1B18]">
                    {{ $totalOrders }} Pesanan
                </p>
            </a>

            {{-- 3. TINDAKAN --}}
            <a href="{{ route('admin.orders.index', ['status' => 'Diproses']) }}"
               class="rounded-2xl border border-[#EFECE6] bg-white p-4 sm:p-5 shadow-2xs hover:shadow-md hover:border-[#D9A694] transition relative overflow-hidden">
                <div class="flex items-center mb-2">
                    <div class="flex items-center gap-2 text-stone-400">
                        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#FAF7F2] text-[#1E1B18]">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        </div>
                        <span class="text-[14px] font-bold uppercase tracking-wider">TINDAKAN</span>
                    </div>
                </div>
                <p class="mt-1 text-xl sm:text-2xl font-extrabold text-[#1E1B18]">
                    {{ $ordersToProcess }} Antrean
                </p>
            </a>

            {{-- 4. STOK MENIPIS --}}
            <a href="{{ route('produk.index', ['stok_menipis' => 1]) }}"
               class="rounded-2xl border border-[#EFECE6] bg-white p-4 sm:p-5 shadow-2xs hover:shadow-md hover:border-[#D9A694] transition">
                <div class="flex items-center gap-2 text-stone-400 mb-2">
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#FAF7F2] text-[#1E1B18]">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <span class="text-[14px] font-bold uppercase tracking-wider">STOK MENIPIS</span>
                </div>
                <p class="mt-1 text-xl sm:text-2xl font-extrabold text-[#A86544]">
                    {{ number_format($lowStockProducts, 0, ',', '.') }} Produk
                </p>
            </a>

            {{-- 5. OMZET --}}
            <div class="rounded-2xl border border-[#EFECE6] bg-white p-4 sm:p-5 shadow-2xs hover:shadow-xs transition col-span-2 md:col-span-1">
                <div class="flex items-center gap-2 text-stone-400 mb-2">
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#FAF7F2] text-[#1E1B18]">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                    </div>
                    <span class="text-[14px] font-bold uppercase tracking-wider">OMZET</span>
                </div>
                <p class="mt-1 text-xl sm:text-2xl font-extrabold text-[#1E1B18] truncate">
                    Rp {{ number_format($salesThisMonth, 0, ',', '.') }}
                </p>

            </div>
        </div>

        {{-- BOTTOM SECTION: PRODUK TERLARIS --}}
        <div class="grid grid-cols-1">
            {{-- PRODUK TERLARIS (TOP 3) --}}
            <div class="lg:max-w-md lg:justify-self-end w-full rounded-2xl border border-[#EFECE6] bg-white p-6 shadow-2xs space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-[#EFECE6]">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="text-amber-500"></span>
                            <h3 class="text-base font-bold text-[#1E1B18]">Produk Terlaris</h3>
                        </div>

                    </div>

                </div>

                {{-- Product List --}}
                <div class="space-y-4">
                    @forelse($topProducts->take(3) as $item)
                        <div class="flex items-center gap-3.5 p-2 rounded-xl hover:bg-[#FAF7F2] transition">
                            <div class="h-14 w-14 shrink-0 rounded-xl overflow-hidden bg-stone-100 border border-[#EFECE6]">
                                @if (!empty($item->gambar_url))
                                    <img src="{{ $item->gambar_url }}" alt="{{ $item->produk_name }}" class="h-full w-full object-cover">
                                @elseif(!empty($item->gambar))
                                    <img src="{{ asset("storage/{$item->gambar}") }}" alt="{{ $item->produk_name }}" class="h-full w-full object-cover">
                                @else
                                    <div class="h-full w-full bg-[#FAF0E4] flex items-center justify-center text-xs font-bold text-[#A86544]">
                                        Batik
                                    </div>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-xs text-[#1E1B18] truncate">
                                    {{ $item->produk_name }}
                                </p>
                                <p class="text-[10px] text-stone-400">{{ $item->kategori_nama ?? 'Koleksi Batik' }}</p>
                                <div class="mt-1 flex items-center gap-2 text-[11px] font-semibold text-[#1E1B18]">
                                    <span>Terjual: <strong class="font-extrabold">{{ $item->units_sold ?? 0 }} pcs</strong></span>
                                    <span class="text-stone-300">•</span>
                                    <span class="text-[#A86544]">Rp {{ number_format($item->sales_total ?? 0, 0, ',', '.') }}</span>
                                </div>
                                <div class="mt-1 flex items-center gap-1 text-[10px] {{ ($item->stok ?? 0) <= \App\Models\Product::LOW_STOCK_THRESHOLD ? 'text-rose-600 font-bold' : 'text-stone-500' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ ($item->stok ?? 0) <= \App\Models\Product::LOW_STOCK_THRESHOLD ? 'bg-rose-500' : 'bg-emerald-500' }}"></span>
                                    <span>Sisa Stok: {{ $item->stok ?? 0 }} pcs</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-xs text-stone-400">
                            Belum ada produk terjual pada periode ini.
                        </div>
                    @endforelse
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
