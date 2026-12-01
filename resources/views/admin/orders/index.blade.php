<x-app-layout>
    <div class="space-y-8">
        {{-- Flash Alerts --}}
        @if (session('success'))
            <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs font-semibold text-emerald-800 shadow-2xs">
                <span class="flex items-center gap-2"> {{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-base leading-none text-emerald-600 hover:text-emerald-800">&times;</button>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 shadow-2xs">
                <p class="font-bold mb-1">Perhatian Perubahan Status Pesanan:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- HEADER BREADCRUMB & TITLE --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                {{-- Title & Subtitle --}}
                <h1 class="font-serif text-2xl sm:text-3xl font-extrabold text-[#1E1B18] tracking-tight">
                    Manajemen Pesanan Pelanggan
                    <span class="sr-only">Kelola Pesanan</span>
                </h1>
                <p class="mt-1 text-xs sm:text-sm text-[#5A544E] max-w-2xl leading-relaxed">
                    Kelola transaksi, status pembayaran pelanggan, dan proses pengiriman pesanan.
                </p>
            </div>


        </div>

        {{-- 4 METRIC CARDS --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- 1. PERLU VERIFIKASI --}}
            <div class="rounded-2xl border border-[#EFECE6] bg-white p-5 shadow-2xs hover:shadow-xs transition">
                <div class="flex items-center justify-between text-stone-400 mb-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider">PERLU VERIFIKASI</span>
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#FAF0E4] text-[#A86544]">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="flex items-baseline gap-2">
                    <p class="text-2xl sm:text-3xl font-extrabold text-[#1E1B18]">
                        {{ $counts['menunggu_pembayaran'] }}
                    </p>
                    <span class="text-xs text-[#5A544E] font-medium">Transaksi</span>
                </div>
                <div class="mt-4 flex items-center gap-1.5 text-[11px] font-semibold text-[#A86544]">
                    <span>●</span>
                    <span>Menunggu Pembayaran</span>
                </div>
            </div>

            {{-- 2. SEDANG DIKEMAS --}}
            <div class="rounded-2xl border border-[#EFECE6] bg-white p-5 shadow-2xs hover:shadow-xs transition">
                <div class="flex items-center justify-between text-stone-400 mb-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider">SEDANG DIKEMAS</span>
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#FAF7F2] text-[#1E1B18]">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                </div>
                <div class="flex items-baseline gap-2">
                    <p class="text-2xl sm:text-3xl font-extrabold text-[#1E1B18]">
                        {{ $counts['diproses'] }}
                    </p>
                    <span class="text-xs text-[#5A544E] font-medium">Paket</span>
                </div>
                <div class="mt-4 flex items-center gap-1.5 text-[11px] text-stone-500 font-medium">
                    
                    <span>Siap dikirim</span>
                </div>
            </div>

            {{-- 3. DALAM PERJALANAN --}}
            <div class="rounded-2xl border border-[#EFECE6] bg-white p-5 shadow-2xs hover:shadow-xs transition">
                <div class="flex items-center justify-between text-stone-400 mb-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider">DALAM PERJALANAN</span>
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#FAF7F2] text-[#1E1B18]">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM3 9h11v8H3V9zm11 3h4l3 3v2h-7v-5z" />
                        </svg>
                    </div>
                </div>
                <div class="flex items-baseline gap-2">
                    <p class="text-2xl sm:text-3xl font-extrabold text-[#1E1B18]">
                        {{ $counts['dikirim'] }}
                    </p>
                    <span class="text-xs text-[#5A544E] font-medium">Kargo</span>
                </div>
                <div class="mt-4 flex items-center gap-1.5 text-[11px] text-stone-500 font-medium">
                    
                    <span>Sedang diantar kurir</span>
                </div>
            </div>

            {{-- 4. OMZET BULAN INI --}}
            <div class="rounded-2xl border border-[#EFECE6] bg-white p-5 shadow-2xs hover:shadow-xs transition">
                <div class="flex items-center justify-between text-stone-400 mb-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider">OMZET BULAN INI</span>
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#FAF7F2] text-[#1E1B18]">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                    </div>
                </div>
                <div class="flex items-baseline gap-2">
                    <p class="text-2xl sm:text-3xl font-extrabold text-[#1E1B18] truncate">
                        Rp {{ number_format($successAmount ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <div class="mt-4 flex items-center gap-1 text-[11px] font-semibold text-[#A86544]">
                    
                    <span>Total pesanan berhasil</span>
                </div>
            </div>
        </div>

        {{-- FILTER TABS BAR --}}
        @php
            $activeStatus = request('status', '');
            $tabs = [
                '' => ['label' => 'Semua', 'count' => $counts['all']],
                'Menunggu Pembayaran' => ['label' => 'Menunggu Pembayaran', 'count' => $counts['menunggu_pembayaran']],
                'Menunggu Diproses' => ['label' => 'Menunggu Diproses', 'count' => $counts['menunggu_diproses'] ?? 0],
                'Diproses' => ['label' => 'Diproses', 'count' => $counts['diproses']],
                'Dikirim' => ['label' => 'Dikirim', 'count' => $counts['dikirim']],
                'Selesai' => ['label' => 'Selesai', 'count' => $counts['selesai']],
                'Dibatalkan' => ['label' => 'Dibatalkan', 'count' => $counts['dibatalkan']],
            ];
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFECE6] pb-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                @foreach ($tabs as $key => $tab)
                    @php $isActive = ($activeStatus === (string) $key); @endphp
                    <a href="{{ route('admin.orders.index', array_merge(request()->only('search'), $key !== '' ? ['status' => $key] : [])) }}"
                       @class([
                           'px-3.5 py-1.5 rounded-full font-bold transition shadow-2xs',
                           'bg-[#1E1B18] text-white' => $isActive,
                           'bg-white text-stone-600 border border-[#EFECE6] hover:bg-[#FAF7F2]' => ! $isActive,
                       ])>
                        <span>{{ $tab['label'] }}</span>
                        <span class="ml-1 opacity-80">({{ $tab['count'] }})</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- FILTER SEARCH TOOLBAR --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            {{-- Search Box --}}
            <form action="{{ route('admin.orders.index') }}" method="GET" class="flex-1 max-w-md relative">
                @if(request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="search" name="search" value="{{ request('search') }}" maxlength="100"
                       placeholder="Cari Order ID, Nama Pembeli, No. WhatsApp..."
                       class="w-full rounded-2xl border border-[#E8E4DC] bg-[#FAF0E4]/30 py-2.5 pl-10 pr-4 text-xs placeholder:text-stone-400 focus:border-[#C59A53] focus:outline-none focus:ring-1 focus:ring-[#C59A53]/30 shadow-2xs">
            </form>

            {{-- Controls --}}
            <div class="flex items-center gap-2">

                <a href="{{ route('admin.orders.index') }}" class="p-2 rounded-xl border border-[#E8E4DC] bg-white text-stone-500 hover:bg-[#FAF7F2] transition shadow-2xs" title="Reset filter">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                </a>
            </div>
        </div>

        {{-- TABLE ORDERS --}}
        <div class="rounded-2xl border border-[#EFECE6] bg-white shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full table-fixed min-w-[980px] text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#EFECE6] bg-[#FAF7F2]/60 text-[10px] font-bold uppercase tracking-wider text-stone-400">
                            <th class="py-3.5 px-3 w-[125px]">ORDER ID &amp; WAKTU</th>
                            <th class="py-3.5 px-3 w-[155px]">DATA PELANGGAN</th>
                            <th class="py-3.5 px-3 w-[210px]">RINGKASAN ITEM</th>
                            <th class="py-3.5 px-3 w-[115px]">TOTAL</th>
                            <th class="py-3.5 px-3 w-[145px]">PEMBAYARAN</th>
                            <th class="py-3.5 px-3 w-[120px] text-center">STATUS</th>
                            <th class="py-3.5 px-3 w-[135px] text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE6]/70">
                        @forelse ($orders as $order)
                            @php
                                $firstItem = $order->items->first();
                                $itemCount = $order->items->count();
                                $cleanPhone = preg_replace('/[^0-9]/', '', (string)$order->phone);
                                if (str_starts_with($cleanPhone, '0')) {
                                    $cleanPhone = '62'.substr($cleanPhone, 1);
                                }

                                $statusStyle = match ($order->status) {
                                    'Diproses' => 'bg-[#FAF0E4] text-[#8C5E28] border-[#E9DFD0]',
                                    'Dikirim' => 'bg-[#EDE7F6] text-[#512DA8] border-[#D1C4E9]',
                                    'Selesai' => 'bg-[#E8F5E9] text-[#2E7D32] border-[#C8E6C9]',
                                    'Dibatalkan', 'Batal' => 'bg-[#FFEBEE] text-[#C62828] border-[#FFCDD2]',
                                    default => 'bg-[#FAF0E4] text-[#A86544] border-[#E8D9C5]',
                                };

                                $paymentStatusPill = match (true) {
                                    in_array($order->status, ['Sudah Dibayar', 'Diproses', 'Dikirim', 'Selesai']) => ['● Lunas Otomatis (Midtrans Settlement)', 'bg-[#FAF7F2] text-stone-700 border-[#EFECE6]'],
                                    in_array($order->status, ['Dibatalkan', 'Batal']) => ['● Batal / Expired', 'bg-[#FFEBEE] text-[#C62828] border-[#FFCDD2]'],
                                    default => ['● Menunggu Bayar (Midtrans Pending)', 'bg-[#FAF0E4] text-[#8C5E28] border-[#E9DFD0]'],
                                };

                                $methodName = $order->payment_method ?? 'Midtrans Gateway';
                                $methodBadge = match (true) {
                                    str_contains(strtolower($methodName), 'qris') => 'Midtrans QRIS',
                                    str_contains(strtolower($methodName), 'mandiri') => 'Midtrans Mandiri VA',
                                    str_contains(strtolower($methodName), 'bni') => 'Midtrans BNI VA',
                                    str_contains(strtolower($methodName), 'bri') => 'Midtrans BRI VA',
                                    str_contains(strtolower($methodName), 'bca') => 'Midtrans BCA VA',
                                    str_contains(strtolower($methodName), 'gopay') => 'Midtrans GoPay',
                                    default => 'Midtrans Gateway',
                                };
                            @endphp
                            <tr class="hover:bg-[#FAF7F2] transition group">
                                {{-- ORDER ID & WAKTU --}}
                                <td class="py-4 px-3 font-mono align-top">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-extrabold text-[11px] text-[#1E1B18] hover:text-[#A86544] hover:underline block truncate" title="#{{ $order->code }}">
                                        #{{ $order->code }}
                                    </a>
                                    @if ($order->cancel_requested_at)
                                        <span class="mt-1 inline-flex items-center gap-1 rounded-full border border-[#FFCDD2] bg-[#FFEBEE] px-2 py-0.5 text-[9px] font-bold text-[#C62828]">
                                            Ajukan Batal
                                        </span>
                                    @endif
                                    <p class="text-[10px] text-stone-400 mt-1 font-sans">
                                        {{ $order->created_at->format('d M Y') }} • {{ $order->created_at->format('H:i') }}
                                    </p>
                                </td>

                                {{-- DATA PELANGGAN --}}
                                @php
                                    $cleanOrderAddress = rtrim(trim(preg_replace('/\[Kurir:.*?\]/i', '', (string) $order->address)), ' ,•-');
                                @endphp
                                <td class="py-4 px-3 align-top">
                                    <p class="font-bold text-xs text-[#1E1B18] truncate" title="{{ $order->customer_name }}">{{ $order->customer_name }}</p>
                                    <a href="https://wa.me/{{ $cleanPhone }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-mono text-[#A86544] hover:underline mt-0.5 truncate max-w-full">
                                        <span>{{ $order->phone }}</span>
                                    </a>
                                    <p class="text-[10px] text-stone-400 mt-0.5 truncate" title="{{ $cleanOrderAddress }}">
                                        {{ \Illuminate\Support\Str::limit($cleanOrderAddress, 36) }}
                                    </p>
                                </td>

                                {{-- RINGKASAN ITEM PESANAN --}}
                                <td class="py-4 px-3 align-top">
                                    <div class="flex items-center gap-2.5">
                                        <div class="h-10 w-10 shrink-0 rounded-xl overflow-hidden bg-stone-100 border border-[#EFECE6]">
                                            @if ($firstItem?->produk)
                                                <img src="{{ $firstItem->produk->gambar_url }}" alt="{{ $firstItem->produk_name }}" class="h-full w-full object-cover">
                                            @else
                                                <div class="h-full w-full bg-[#FAF0E4] flex items-center justify-center text-[10px] font-bold text-[#A86544]">
                                                    Batik
                                                </div>
                                            @endif
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="font-bold text-xs text-[#1E1B18] truncate" title="{{ $firstItem->produk_name ?? 'Pesanan Busana Batik' }}">
                                                {{ $firstItem->produk_name ?? 'Pesanan Busana Batik' }}
                                            </p>
                                            <div class="flex items-center gap-1 mt-1">
                                                <span class="inline-block rounded bg-[#FAF0E4] px-1.5 py-0.5 text-[9px] font-bold text-[#8C5E28] truncate">
                                                    {{ $firstItem?->produk?->kategori ?? 'Koleksi Batik' }}
                                                </span>
                                                @if ($itemCount > 1)
                                                    <span class="text-[9px] text-stone-400 font-semibold shrink-0">+{{ $itemCount - 1 }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                {{-- TOTAL TAGIHAN --}}
                                <td class="py-4 px-3 align-top">
                                    <p class="font-bold text-xs text-[#1E1B18] whitespace-nowrap">
                                        Rp {{ number_format($order->total_price, 0, ',', '.') }}
                                    </p>
                                    <span class="inline-block rounded bg-[#FAF0E4] px-1.5 py-0.5 text-[9px] font-bold text-[#8C5E28] border border-[#E9DFD0] mt-1 truncate max-w-full" title="{{ $methodBadge }}">
                                        {{ $methodBadge }}
                                    </span>
                                </td>

                                {{-- STATUS PEMBAYARAN --}}
                                <td class="py-4 px-3 align-top">
                                    <span class="inline-block rounded-lg px-2 py-1 text-[10px] font-bold leading-snug border {{ $paymentStatusPill[1] }}">
                                        {{ $paymentStatusPill[0] }}
                                    </span>
                                </td>

                                {{-- STATUS PESANAN --}}
                                <td class="py-4 px-3 text-center align-top">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center gap-1 whitespace-nowrap rounded-lg px-2.5 py-1 text-[10px] font-extrabold border {{ $statusStyle }} hover:scale-105 transition">
                                        <span>{{ $order->status }}</span>
                                    </a>
                                </td>

                                {{-- AKSI CEPAT --}}
                                <td class="py-4 px-3 text-right align-top">
                                    <div class="inline-flex items-center justify-end gap-1.5 whitespace-nowrap">
                                        @if ($order->cancel_requested_at)
                                            <a href="{{ route('admin.orders.show', $order) }}"
                                               class="inline-flex items-center gap-1 rounded-lg bg-[#C62828] px-2.5 py-1.5 text-[10px] font-bold text-white hover:bg-[#B71C1C] transition">
                                                <span>Tinjau Batal</span>
                                            </a>
                                        @elseif ($order->status === 'Menunggu Diproses')
                                            <form action="{{ route('admin.orders.update-status', $order) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="Diproses">
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1 rounded-lg bg-[#1E1B18] px-2.5 py-1.5 text-[10px] font-bold text-white hover:bg-black transition cursor-pointer">
                                                    <span>Proses</span>
                                                </button>
                                            </form>
                                        @elseif ($order->status === 'Diproses')
                                            <a href="{{ route('admin.orders.show', $order) }}"
                                               class="inline-flex items-center gap-1 rounded-lg bg-[#1E1B18] px-2.5 py-1.5 text-[10px] font-bold text-white hover:bg-black transition">
                                                <span>Input Resi</span>
                                            </a>
                                        @elseif ($order->status === 'Dikirim')
                                            <form action="{{ route('admin.orders.update-status', $order) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Pastikan paket sudah diterima pembeli. Tandai pesanan #{{ $order->code }} sebagai Selesai?')">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="Selesai">
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1 rounded-lg bg-emerald-700 px-2.5 py-1.5 text-[10px] font-bold text-white hover:bg-emerald-800 transition cursor-pointer">
                                                    <span>Selesai</span>
                                                </button>
                                            </form>
                                        @elseif (in_array($order->status, ['Menunggu Pembayaran', 'Belum Dibayar', 'Menunggu Verifikasi', 'Menunggu Konfirmasi']))
                                            <form action="{{ route('admin.orders.cancel', $order) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Batalkan pesanan #{{ $order->code }}?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-[#C62828] hover:bg-rose-100 transition cursor-pointer">
                                                    <span>Batalkan</span>
                                                </button>
                                            </form>
                                        @endif

                                        <a href="{{ route('admin.orders.show', $order) }}"
                                           class="inline-flex items-center gap-1 rounded-lg border border-[#E8E4DC] bg-white px-2.5 py-1.5 text-[10px] font-bold text-stone-700 hover:bg-[#FAF7F2] transition"
                                           title="Lihat Detail Pesanan">
                                            <span>Detail</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-xs text-stone-400">
                                    Tidak ada data transaksi pesanan yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Table Footer / Pagination --}}
            <div class="p-4 sm:p-5 border-t border-[#EFECE6] bg-[#FAF7F2]/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <span class="text-stone-500">
                    Menampilkan {{ $orders->firstItem() ?? 1 }} - {{ $orders->lastItem() ?? $orders->count() }} dari {{ $orders->total() }} pesanan
                </span>

                <div class="flex items-center gap-2">
                    {{ $orders->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
