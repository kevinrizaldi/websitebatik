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
            {{-- 1. OMZET BULAN INI --}}
            <a href="{{ route('admin.laporan.index') }}"
               class="col-span-2 md:col-span-1 rounded-2xl border border-[#EFECE6] bg-white p-4 sm:p-5 shadow-2xs hover:shadow-md hover:border-[#D9A694] transition">
                <div class="flex items-center gap-2 text-stone-400 mb-2">
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#FAF0E4] text-[#A86544]">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <span class="text-[14px] font-bold uppercase tracking-wider text-[#A86544]">OMZET BULAN INI</span>
                </div>
                <p class="mt-1 text-xl sm:text-2xl font-extrabold text-[#1E1B18] truncate" title="Rp {{ number_format($salesThisMonth, 0, ',', '.') }}">
                    Rp {{ number_format($salesThisMonth, 0, ',', '.') }}
                </p>
                <div class="mt-3 flex items-center gap-1.5 text-[11px] font-semibold text-[#5A544E]">
                    <span>Hari ini: <strong class="text-[#1E1B18]">Rp {{ number_format($salesToday, 0, ',', '.') }}</strong></span>
                </div>
            </a>

            {{-- 2. KATALOG --}}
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

            {{-- 3. PESANAN --}}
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

            {{-- 4. TINDAKAN --}}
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

            {{-- 5. STOK MENIPIS --}}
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
        </div>

        {{-- TREN PENJUALAN PER KATEGORI --}}
        <section x-data="{ activeMetric: 'units' }" class="rounded-2xl border border-[#EFECE6] bg-white p-5 sm:p-6 shadow-2xs" aria-labelledby="category-sales-title">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 id="category-sales-title" class="text-lg font-bold text-[#1E1B18]">
                        Tren Penjualan per Kategori Tahun {{ $chartYear }}
                    </h2>
                    <p class="mt-3 text-sm font-semibold text-[#1E1B18]" x-show="activeMetric === 'units'">
                        Total produk terjual:
                        <span class="text-[#A86544]">{{ number_format($totalUnitsSold, 0, ',', '.') }} pcs</span>
                    </p>
                    <p class="mt-3 text-sm font-semibold text-[#1E1B18]" x-show="activeMetric === 'revenue'" x-cloak>
                        Total pendapatan:
                        <span class="text-[#A86544]">Rp {{ number_format($totalRevenueSold, 0, ',', '.') }}</span>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    {{-- Toggle Tab: Jumlah Terjual vs Total Pendapatan --}}
                    <div class="inline-flex items-center rounded-xl bg-[#FAF7F2] p-1 border border-[#EFECE6] text-xs font-semibold">
                        <button type="button" @click="activeMetric = 'units'"
                                :class="activeMetric === 'units' ? 'bg-white text-[#1E1B18] shadow-xs font-bold' : 'text-[#7A7269] hover:text-[#1E1B18]'"
                                class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                            Jumlah Terjual (Pcs)
                        </button>
                        <button type="button" @click="activeMetric = 'revenue'"
                                :class="activeMetric === 'revenue' ? 'bg-white text-[#1E1B18] shadow-xs font-bold' : 'text-[#7A7269] hover:text-[#1E1B18]'"
                                class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                            Total Pendapatan (Rp)
                        </button>
                    </div>

                    <form method="GET" action="{{ route('dashboard') }}" class="flex shrink-0 items-center gap-2">
                        <label for="dashboard-sales-year" class="text-sm font-semibold text-[#5A544E]">Tahun</label>
                        <select id="dashboard-sales-year" name="year" onchange="this.form.submit()"
                                class="rounded-xl border border-[#EFECE6] bg-white px-3 py-2 text-sm font-semibold text-[#1E1B18] focus:border-[#A86544] focus:ring-[#A86544]">
                            @foreach ($chartYearOptions as $yearOption)
                                <option value="{{ $yearOption }}" @selected($yearOption === $chartYear)>{{ $yearOption }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
            </div>

            @if (count($categorySalesSeries) > 0)
                <div class="mt-6">
                    <p class="mb-2 pl-12 text-[10px] font-semibold uppercase tracking-wide text-stone-400" x-show="activeMetric === 'units'">
                        Jumlah terjual (pcs)
                    </p>
                    <p class="mb-2 pl-12 text-[10px] font-semibold uppercase tracking-wide text-stone-400" x-show="activeMetric === 'revenue'" x-cloak>
                        Total pendapatan (Rp)
                    </p>
                    <div class="flex">
                        {{-- Y-Axis: Units --}}
                        <div x-show="activeMetric === 'units'" class="relative h-56 w-12 shrink-0 text-right text-[9px] text-stone-400" aria-hidden="true">
                            @foreach ($chartAxisTicks as $tickValue)
                                @php
                                    $tickPosition = 100 - (($tickValue / $chartMaxUnits) * 100);
                                    $tickTranslate = $tickValue === $chartMaxUnits
                                        ? ''
                                        : ($tickValue === 0 ? '-translate-y-full' : '-translate-y-1/2');
                                @endphp
                                <span class="absolute right-2 {{ $tickTranslate }}" style="top: {{ $tickPosition }}%">
                                    {{ number_format($tickValue, 0, ',', '.') }}
                                </span>
                            @endforeach
                        </div>
                        {{-- Y-Axis: Revenue --}}
                        <div x-show="activeMetric === 'revenue'" x-cloak class="relative h-56 w-12 shrink-0 text-right text-[9px] text-stone-400" aria-hidden="true">
                            @foreach ($chartRevenueAxisTicks as $tick)
                                @php
                                    $tickPosition = 100 - (($tick['value'] / $chartMaxRevenue) * 100);
                                    $tickTranslate = $tick['value'] === $chartMaxRevenue
                                        ? ''
                                        : ($tick['value'] == 0 ? '-translate-y-full' : '-translate-y-1/2');
                                @endphp
                                <span class="absolute right-2 {{ $tickTranslate }}" style="top: {{ $tickPosition }}%">
                                    {{ $tick['label'] }}
                                </span>
                            @endforeach
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="relative h-56 border-b border-l border-[#E8E4DC]">
                                <div x-show="activeMetric === 'units'">
                                    @foreach ($chartAxisTicks as $tickValue)
                                        <div class="absolute inset-x-0 border-t border-dashed border-[#EFECE6]"
                                             style="top: {{ 100 - (($tickValue / $chartMaxUnits) * 100) }}%"></div>
                                    @endforeach
                                </div>
                                <div x-show="activeMetric === 'revenue'" x-cloak>
                                    @foreach ($chartRevenueAxisTicks as $tick)
                                        <div class="absolute inset-x-0 border-t border-dashed border-[#EFECE6]"
                                             style="top: {{ 100 - (($tick['value'] / $chartMaxRevenue) * 100) }}%"></div>
                                    @endforeach
                                </div>

                                <div class="absolute inset-0 z-10 grid grid-cols-12">
                                    @foreach ($chartMonths as $monthIndex => $monthName)
                                        <div class="flex min-w-0 items-end justify-center gap-1 px-0.5">
                                            @foreach ($categorySalesSeries as $categorySeries)
                                                @php
                                                    $unitsSold = $categorySeries['monthly'][$monthIndex];
                                                    $revenueSold = $categorySeries['monthly_revenue'][$monthIndex] ?? 0;
                                                    $barHeightUnits = ($unitsSold / $chartMaxUnits) * 100;
                                                    $barHeightRevenue = $chartMaxRevenue > 0 ? ($revenueSold / $chartMaxRevenue) * 100 : 0;
                                                    $hasData = $unitsSold > 0 || $revenueSold > 0;
                                                @endphp
                                                <div class="flex h-full min-w-0 flex-1 items-end justify-center">
                                                    @if ($hasData)
                                                        <div class="group relative w-full rounded-t-sm transition-[height] duration-300 ease-out"
                                                             :style="'height: ' + (activeMetric === 'units' ? '{{ $barHeightUnits }}%' : '{{ $barHeightRevenue }}%') + '; background-color: {{ $categorySeries['color'] }}'"
                                                             x-show="(activeMetric === 'units' && {{ $unitsSold > 0 ? 'true' : 'false' }}) || (activeMetric === 'revenue' && {{ $revenueSold > 0 ? 'true' : 'false' }})"
                                                             tabindex="0"
                                                             role="img"
                                                             :aria-label="activeMetric === 'units' ? '{{ $categorySeries['name'] }}, {{ $monthName }} {{ $chartYear }}: {{ $unitsSold }} pcs' : '{{ $categorySeries['name'] }}, {{ $monthName }} {{ $chartYear }}: Rp {{ number_format($revenueSold, 0, ',', '.') }}'">
                                                            <span class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-lg bg-[#1E1B18] px-3 py-2 text-[10px] font-medium text-white shadow-xl group-hover:block group-focus:block">
                                                                @if ($unitsSold > 0)
                                                                    <span x-show="activeMetric === 'units'">
                                                                        {{ $categorySeries['name'] }} · {{ $monthName }} {{ $chartYear }} · {{ number_format($unitsSold, 0, ',', '.') }} pcs
                                                                    </span>
                                                                @endif
                                                                @if ($revenueSold > 0)
                                                                    <span x-show="activeMetric === 'revenue'">
                                                                        {{ $categorySeries['name'] }} · {{ $monthName }} {{ $chartYear }} · Rp {{ number_format($revenueSold, 0, ',', '.') }}
                                                                    </span>
                                                                @endif
                                                            </span>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="grid grid-cols-12">
                                @foreach ($chartMonthLabels as $monthIndex => $monthLabel)
                                    <span class="mt-2 whitespace-nowrap text-center text-[9px] font-medium text-stone-500 sm:text-[10px]"
                                          title="{{ $chartMonths[$monthIndex] }}">
                                        <span class="md:hidden">{{ $monthLabel }}</span>
                                        <span class="hidden md:inline">{{ $chartMonths[$monthIndex] }}</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap gap-x-5 gap-y-2" aria-label="Legenda kategori penjualan">
                    @foreach ($categorySalesSeries as $categorySeries)
                        <span class="inline-flex items-center gap-2 text-xs text-[#5A544E]">
                            <span class="h-2.5 w-2.5 rounded-sm" style="background-color: {{ $categorySeries['color'] }}"></span>
                            {{ $categorySeries['name'] }}
                        </span>
                    @endforeach
                </div>
            @else
                <p class="mt-6 rounded-xl bg-[#FAF7F2] px-4 py-6 text-center text-sm text-[#5A544E]">
                    Belum ada kategori produk untuk ditampilkan.
                </p>
            @endif
        </section>

        {{-- PRODUK TERLARIS DAN PESANAN TERKINI --}}
        <div class="grid grid-cols-1 items-stretch gap-4 md:grid-cols-2">
            <section class="h-full min-w-0 rounded-2xl border border-[#EFECE6] bg-white p-5 shadow-2xs sm:p-6" aria-labelledby="top-products-title">
                <div class="mb-4 flex items-center justify-between border-b border-[#EFECE6] pb-3">
                    <div>
                        <h2 id="top-products-title" class="text-base font-bold text-[#1E1B18]">Produk Terlaris</h2>
                        <p class="mt-1 text-[11px] text-[#5A544E]">Diurutkan berdasarkan jumlah pcs terjual</p>
                    </div>
                </div>

                <div class="space-y-2.5">
                    @forelse ($topProducts as $item)
                        <div class="flex min-w-0 items-center gap-3 rounded-xl p-2 transition hover:bg-[#FAF7F2]">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#FAF0E4] text-xs font-bold text-[#A86544]">
                                {{ $loop->iteration }}
                            </span>
                            <div class="h-12 w-12 shrink-0 overflow-hidden rounded-lg border border-[#EFECE6] bg-stone-100">
                                <img src="{{ $item->gambar_url }}" alt="{{ $item->produk_name }}" class="h-full w-full object-cover">
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-bold text-[#1E1B18]">{{ $item->produk_name }}</p>
                                <p class="truncate text-[10px] text-stone-500">{{ $item->kategori_nama }}</p>
                                <p class="mt-1 text-[10px] font-semibold text-[#A86544]">
                                    {{ number_format($item->units_sold, 0, ',', '.') }} pcs terjual
                                    <span class="mx-1 text-stone-300">·</span>
                                    Rp {{ number_format($item->sales_total, 0, ',', '.') }}
                                </p>
                            </div>
                            <span class="hidden shrink-0 text-[10px] text-stone-400 sm:inline">
                                Stok {{ number_format($item->stok, 0, ',', '.') }}
                            </span>
                        </div>
                    @empty
                        <p class="py-8 text-center text-xs text-stone-500">Belum ada produk terjual.</p>
                    @endforelse
                </div>
            </section>

            <section class="h-full min-w-0 rounded-2xl border border-[#EFECE6] bg-white p-5 shadow-2xs sm:p-6" aria-labelledby="recent-orders-title">
                <div class="mb-4 flex items-center justify-between border-b border-[#EFECE6] pb-3">
                    <div>
                        <h2 id="recent-orders-title" class="text-base font-bold text-[#1E1B18]">Pesanan Terkini</h2>
                        <p class="mt-1 text-[11px] text-[#5A544E]">5 pesanan terbaru dari semua status</p>
                    </div>
                    <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-[#A86544] hover:underline">
                        Lihat semua
                    </a>
                </div>

                <div class="space-y-2.5">
                    @forelse ($recentOrders as $order)
                        <a href="{{ route('admin.orders.show', $order) }}"
                           class="flex min-w-0 items-center justify-between gap-3 rounded-xl p-2 transition hover:bg-[#FAF7F2]">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-bold text-[#1E1B18]">{{ $order->code }}</p>
                                <p class="truncate text-[11px] text-stone-600">{{ $order->customer_name }}</p>
                                <p class="mt-1 text-[10px] text-stone-400">
                                    {{ $order->created_at?->format('d M Y, H:i') }}
                                    <span class="mx-1">·</span>
                                    {{ number_format($order->items_count, 0, ',', '.') }} item
                                </p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-xs font-bold text-[#1E1B18]">Rp {{ number_format($order->total_price, 0, ',', '.') }}</p>
                                <span @class([
                                    'mt-1 inline-block max-w-28 truncate rounded-full border px-2 py-1 text-[9px] font-semibold',
                                    'bg-[#E8F5E9] text-[#2E7D32] border-[#C8E6C9]' => $order->status === 'Selesai',
                                    'bg-blue-100 text-blue-700' => $order->status === 'Dikirim',
                                    'bg-[#FAF0E4] text-[#8C5E28] border-[#E9DFD0]' => $order->status === 'Diproses',
                                    'bg-amber-100 text-amber-700 border-amber-200' => in_array($order->status, ['Menunggu Pembayaran', 'Menunggu Konfirmasi'], true),
                                    'bg-[#FFEBEE] text-[#C62828] border-[#FFCDD2]' => in_array($order->status, ['Dibatalkan', 'Batal'], true),
                                    'bg-[#FAF0E4] text-[#A86544] border-[#E8D9C5]' => ! in_array($order->status, ['Selesai', 'Dikirim', 'Diproses', 'Menunggu Pembayaran', 'Menunggu Konfirmasi', 'Dibatalkan', 'Batal'], true),
                                ])>
                                    {{ $order->status }}
                                </span>
                            </div>
                        </a>
                    @empty
                        <p class="py-8 text-center text-xs text-stone-500">Belum ada pesanan.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
