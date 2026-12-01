<x-app-layout>
    <div class="space-y-6">
        {{-- Flash Alerts --}}
        @if (session('success'))
            <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs font-semibold text-emerald-800 shadow-2xs">
                <span class="flex items-center gap-2"><svg class="w-4 h-4 inline-block text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> {{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-base leading-none text-emerald-600 hover:text-emerald-800">&times;</button>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 shadow-2xs">
                <p class="font-bold mb-1">Perhatian Pengubahan Pesanan:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- BREADCRUMB & HEADER --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                {{-- Breadcrumbs --}}
                <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-stone-400 mb-1">
                    <a href="{{ route('dashboard') }}" class="hover:text-stone-700">DASHBOARD</a>
                    <span>/</span>
                    <a href="{{ route('admin.orders.index') }}" class="hover:text-stone-700">PESANAN</a>
                    <span>/</span>
                    <span class="text-[#A86544]">#{{ $order->code }}</span>
                </div>

                {{-- Order ID & Status Badge --}}
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="font-serif text-2xl sm:text-3xl font-extrabold text-[#1E1B18] tracking-tight">
                        #{{ $order->code }}
                    </h1>
                    @php
                        $badgeBg = match ($order->status) {
                            'Sudah Dibayar', 'Diproses' => 'bg-[#FAF0E4] text-[#8C5E28] border-[#E9DFD0]',
                            'Dikirim' => 'bg-[#EDE7F6] text-[#512DA8] border-[#D1C4E9]',
                            'Selesai' => 'bg-[#E8F5E9] text-[#2E7D32] border-[#C8E6C9]',
                            'Dibatalkan', 'Batal' => 'bg-[#FFEBEE] text-[#C62828] border-[#FFCDD2]',
                            default => 'bg-[#FAF0E4] text-[#8C5E28] border-[#E9DFD0]',
                        };
                    @endphp
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold border {{ $badgeBg }}">
                        <span class="h-2 w-2 rounded-full bg-current"></span>
                        <span>{{ $order->status }}</span>
                    </span>
                </div>

                <div class="mt-1 text-xs text-stone-400">
                    {{ $order->created_at->format('d F Y, H:i') }} WIB
                </div>
            </div>

            {{-- Header Actions --}}
            <div class="flex items-center gap-2.5">
                <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-xl border border-[#E8E4DC] bg-white px-3.5 py-2 text-xs font-semibold text-[#1E1B18] shadow-2xs hover:bg-[#FAF7F2] transition">
                    <svg class="h-4 w-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak Invoice / Surat Jalan</span>
                </button>

                @php
                    $cleanPhone = preg_replace('/[^0-9]/', '', (string) $order->phone);
                    if (str_starts_with($cleanPhone, '0')) {
                        $cleanPhone = '62'.substr($cleanPhone, 1);
                    }
                @endphp
                <a href="https://wa.me/{{ $cleanPhone }}?text=Halo%20{{ urlencode($order->customer_name) }},%20kami%20dari%20Hamzah%20Style%20mengonfirmasi%20pesanan%20%23{{ $order->code }}" target="_blank" class="inline-flex items-center gap-2 rounded-xl border border-[#E8E4DC] bg-white px-3.5 py-2 text-xs font-semibold text-[#1E1B18] shadow-2xs hover:bg-[#FAF7F2] transition">
                    <svg class="h-4 w-4 text-emerald-600" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/>
                    </svg>
                    <span>Hubungi WA Pembeli</span>
                </a>
            </div>
        </div>

        {{-- RINGKASAN PESANAN BANNER --}}
        <div class="rounded-2xl border border-[#E8D9C5] bg-[#FAF0E4]/70 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#1E1B18] text-[#C59A53]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-xs font-bold text-[#1E1B18]">Ringkasan Produk Pesanan Pelanggan</h3>
                    <p class="text-[11px] text-[#5A544E] mt-0.5">
                        Pesanan ini memuat {{ $order->items->count() }} item ({{ $order->items->pluck('produk_name')->filter()->take(2)->implode(', ') }}{{ $order->items->count() > 2 ? ', dan lainnya' : '' }}).
                    </p>
                </div>
            </div>
            <span class="rounded-full border border-[#E9DFD0] bg-white px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-[#8C5E28] shrink-0 self-start sm:self-center">
                {{ $order->items->sum('quantity') }} TOTAL UNIT
            </span>
        </div>

        {{-- MAIN 2-COLUMN GRID (7 / 5) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- ==================== LEFT COLUMN (7 / 12) ==================== --}}
            <div class="lg:col-span-7 space-y-6">
                @php
                    $adminStep = match(true) {
                        in_array($order->status, ['Dibatalkan', 'Batal'], true) => 0,
                        in_array($order->status, ['Dikirim', 'Selesai'], true) => 4,
                        in_array($order->status, ['Diproses', 'Sudah Dibayar'], true) => 3,
                        $order->status === 'Menunggu Diproses' => 2,
                        default => 1,
                    };
                    $stepsList = [
                        1 => 'Pembayaran',
                        2 => 'Siapkan Pesanan',
                        3 => 'Kemas & Input Resi',
                        4 => 'Dikirim / Selesai',
                    ];
                @endphp

                {{-- 1. PANEL AKSI & STATUS PESANAN BERTAHAP (FOKUS KERJA ADMIN) --}}
                <div class="rounded-2xl border border-[#EFECE6] bg-white p-5 sm:p-6 shadow-2xs space-y-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-[#1E1B18]">Tahapan &amp; Aksi Admin</h3>
                            <p class="text-[11px] text-stone-400">Ikuti tahapan berurutan dari kiri ke kanan.</p>
                        </div>
                        <span class="rounded-full border border-[#E8E4DC] bg-[#FAF7F2] px-3 py-1 text-[11px] font-bold text-[#1E1B18]">
                            {{ $order->status }}
                        </span>
                    </div>

                    {{-- 4-Step Progress Indicator --}}
                    @if ($adminStep > 0)
                        <div class="grid grid-cols-4 gap-2 pt-1">
                            @foreach ($stepsList as $stepNum => $stepTitle)
                                @php
                                    $isDone = $adminStep > $stepNum || ($stepNum === 4 && $order->status === 'Selesai');
                                    $isCurrent = $adminStep === $stepNum && ! ($stepNum === 4 && $order->status === 'Selesai');
                                @endphp
                                <div class="flex flex-col items-center text-center gap-1.5">
                                    <div class="w-full flex items-center">
                                        <div class="h-1 flex-1 rounded-full {{ $stepNum === 1 ? 'bg-transparent' : ($adminStep >= $stepNum ? 'bg-[#1E1B18]' : 'bg-[#EFECE6]') }}"></div>
                                        <div class="h-7 w-7 shrink-0 rounded-full flex items-center justify-center text-[11px] font-bold border transition
                                            {{ $isDone ? 'bg-emerald-600 border-emerald-600 text-white' : ($isCurrent ? 'bg-[#1E1B18] border-[#1E1B18] text-[#C59A53] ring-4 ring-[#FAF0E4]' : 'bg-[#FAF7F2] border-[#E8E4DC] text-stone-400') }}">
                                            @if ($isDone)
                                                ✓
                                            @else
                                                {{ $stepNum }}
                                            @endif
                                        </div>
                                        <div class="h-1 flex-1 rounded-full {{ $stepNum === 4 ? 'bg-transparent' : ($adminStep > $stepNum ? 'bg-[#1E1B18]' : 'bg-[#EFECE6]') }}"></div>
                                    </div>
                                    <span class="text-[10px] leading-tight {{ $isCurrent ? 'font-bold text-[#1E1B18]' : ($isDone ? 'font-semibold text-emerald-700' : 'text-stone-400') }}">
                                        {{ $stepTitle }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($order->cancel_requested_at)
                        <div class="rounded-xl border border-[#FFCDD2] bg-[#FFEBEE] p-3 text-xs text-[#C62828] space-y-1">
                            <strong>Permintaan pembatalan dari customer</strong>
                            <span class="block text-[11px]">Diajukan {{ $order->cancel_requested_at->diffForHumans() }} — stok dikembalikan bila disetujui.</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <form action="{{ route('admin.orders.cancel', $order) }}" method="POST" onsubmit="return confirm('Setujui pembatalan pesanan ini? Stok akan dikembalikan dan refund diproses manual.')">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#C62828] py-3 text-xs font-bold text-white shadow-xs hover:bg-[#B71C1C] transition">
                                    <svg class="w-4 h-4 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Setujui Pembatalan</span>
                                </button>
                            </form>

                            <form action="{{ route('admin.orders.reject-cancellation', $order) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-300 bg-emerald-50 py-3 text-xs font-bold text-emerald-800 hover:bg-emerald-100 transition">
                                    <svg class="w-4 h-4 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    <span>Tolak Pembatalan</span>
                                </button>
                            </form>
                        </div>
                    @elseif ($order->status === 'Menunggu Diproses')
                        <div class="rounded-xl bg-blue-50 border border-blue-200 p-4 text-xs space-y-3">
                            <div class="flex items-center gap-2 text-blue-900 font-bold">
                                <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Pembayaran Terverifikasi (Lunas). Pesanan siap disiapkan dan dikemas oleh toko.</span>
                            </div>
                            <form action="{{ route('admin.orders.update-status', $order) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="Diproses">
                                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#1E1B18] py-3 text-xs font-bold text-white shadow-xs hover:bg-black transition">
                                    <span>Proses Pesanan (Mulai Siapkan Batik)</span>
                                </button>
                            </form>
                        </div>
                    @elseif (in_array($order->status, ['Menunggu Pembayaran', 'Belum Dibayar', 'Menunggu Verifikasi', 'Menunggu Konfirmasi']))
                        <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900 font-medium space-y-1">
                            <p class="font-bold">Menunggu pelanggan menyelesaikan pembayaran via Midtrans.</p>
                            <p class="text-[11px] text-amber-800/90">Status akan otomatis berpindah ke <strong>Menunggu Diproses</strong> setelah pembayaran terkonfirmasi oleh Midtrans.</p>
                        </div>
                        <div class="pt-1">
                            <form action="{{ route('admin.orders.cancel', $order) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#C62828] py-2.5 px-4 text-xs font-bold text-white shadow-xs hover:bg-[#B71C1C] transition">
                                    <svg class="w-4 h-4 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    <span>Batalkan Pesanan (Expire)</span>
                                </button>
                            </form>
                        </div>
                    @elseif ($order->status === 'Diproses')
                        <div class="rounded-xl bg-indigo-50/70 border border-indigo-200 p-4 space-y-4">
                            <div class="text-xs text-indigo-900 font-semibold flex items-center gap-2">
                                <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                <span>Pesanan sedang dikemas. Masukkan nomor resi pengiriman di bawah ini untuk menandai pesanan <strong>Dikirim</strong>.</span>
                            </div>

                            <form action="{{ route('admin.orders.update-pengiriman', $order) }}" method="POST" class="space-y-3">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status_pengiriman" value="Dikirim">

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @php
                                        $ekspedisiCustomer = $order->pengiriman->ekspedisi ?? 'JNE Reguler';
                                    @endphp
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase tracking-wider text-stone-500 mb-1">
                                            EKSPEDISI / KURIR (PILIHAN CUSTOMER)
                                        </label>
                                        <input type="hidden" name="ekspedisi" value="{{ $ekspedisiCustomer }}">
                                        <div class="w-full rounded-xl border border-[#E8E4DC] bg-[#FAF7F2] px-3 py-2.5 text-xs font-bold text-[#1E1B18] flex items-center justify-between">
                                            <span>{{ $ekspedisiCustomer }}</span>
                                            <span class="text-[10px] font-semibold text-stone-400">Otomatis</span>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[10px] font-bold uppercase tracking-wider text-stone-500 mb-1">
                                            NOMOR RESI / AWB
                                        </label>
                                        <input type="text" name="no_resi" value="{{ old('no_resi', $order->tracking_number) }}"
                                               maxlength="30"
                                               oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9\-]/g, '')"
                                               placeholder="Masukkan nomor resi..."
                                               class="w-full rounded-xl border border-[#E8E4DC] bg-white px-3 py-2.5 text-xs font-mono font-bold text-[#1E1B18] placeholder:text-stone-400 focus:border-[#C59A53] focus:outline-none focus:ring-1 focus:ring-[#C59A53]/30 shadow-2xs">
                                    </div>
                                </div>

                                <p class="text-[11px] text-stone-500">
                                    Notifikasi nomor resi akan otomatis dikirim ke akun website &amp; aplikasi mobile pembeli.
                                </p>

                                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#1E1B18] py-3 text-xs font-bold text-white shadow-xs hover:bg-black transition">
                                    <svg class="w-4 h-4 text-[#C59A53]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM3 9h11v8H3V9zm11 3h4l3 3v2h-7v-5z" />
                                    </svg>
                                    <span>Simpan Resi &amp; Tandai Dikirim</span>
                                </button>
                            </form>
                        </div>
                    @elseif ($order->status === 'Dikirim')
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 space-y-3 text-xs">
                            <div class="flex items-center gap-2 text-emerald-800 font-semibold">
                                <svg class="w-4 h-4 inline-block text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Pesanan sedang dalam pengiriman. Menunggu konfirmasi diterima dari pembeli (otomatis selesai setelah 7 hari).</span>
                            </div>
                            <form action="{{ route('admin.orders.update-status', $order) }}" method="POST" onsubmit="return confirm('Pastikan paket sudah benar-benar diterima pembeli menurut pelacakan kurir. Tandai pesanan sebagai Selesai?')">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="Selesai">
                                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#1E1B18] py-2.5 px-4 text-xs font-bold text-white shadow-xs hover:bg-black transition">
                                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Tandai Selesai (Sudah Diterima)</span>
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-xs text-emerald-800 flex items-center gap-2 font-semibold">
                            <svg class="w-4 h-4 inline-block text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Status pesanan saat ini: <strong>{{ $order->status }}</strong>.</span>
                        </div>
                    @endif
                </div>

                {{-- 2. DAFTAR PRODUK DIPESAN --}}
                <div class="rounded-2xl border border-[#EFECE6] bg-white p-5 sm:p-6 shadow-2xs space-y-5">
                    <div class="flex items-center justify-between pb-3 border-b border-[#EFECE6]">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-[#1E1B18]">Daftar Produk Dipesan</h3>
                            <span class="rounded bg-[#FAF7F2] px-2 py-0.5 text-[10px] font-bold text-stone-500">
                                {{ $order->items->count() }} Item
                            </span>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400">
                            RINCIAN BARANG
                        </span>
                    </div>

                    {{-- Items List --}}
                    <div class="divide-y divide-[#EFECE6]/60 space-y-4">
                        @foreach ($order->items as $item)
                            <div class="pt-4 first:pt-0 flex items-start gap-4">
                                <div class="h-16 w-16 shrink-0 rounded-xl overflow-hidden bg-stone-100 border border-[#EFECE6]">
                                    @if ($item->produk)
                                        <img src="{{ $item->produk->gambar_url }}" alt="{{ $item->produk_name }}" class="h-full w-full object-cover">
                                    @else
                                        <div class="h-full w-full bg-[#FAF0E4] flex items-center justify-center text-xs font-bold text-[#A86544]">
                                            Batik
                                        </div>
                                    @endif
                                </div>

                                <div class="flex-1 min-w-0">
                                    <span class="inline-block rounded bg-[#FAF0E4] px-1.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-[#A86544] mb-1">
                                        {{ strtoupper($item->produk?->kategori ?? 'KOLEKSI BATIK') }}
                                    </span>
                                    <h4 class="font-bold text-xs text-[#1E1B18]">{{ $item->produk_name }}</h4>
                                    <div class="mt-1 flex flex-wrap items-center gap-3 text-[10px] text-stone-400">
                                        @if ($item->ukuran)
                                            <span>Ukuran: <strong class="text-stone-700">{{ $item->ukuran }}</strong></span>
                                            <span>•</span>
                                        @endif
                                        @if ($item->produk?->material)
                                            <span>Material: <strong class="text-stone-700">{{ $item->produk->material }}</strong></span>
                                            <span>•</span>
                                        @endif
                                        <span>Kode: <span class="font-mono text-stone-600">{{ $item->produk?->kode_produk ?? ('KODE-'.str_pad((string) ($item->produk_id ?? 1), 4, '0', STR_PAD_LEFT)) }}</span></span>
                                    </div>
                                </div>

                                <div class="text-right shrink-0">
                                    <p class="text-[11px] text-stone-400">
                                        {{ $item->quantity }} x Rp {{ number_format($item->price, 0, ',', '.') }}
                                    </p>
                                    <p class="text-xs font-extrabold text-[#1E1B18] mt-0.5">
                                        Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Buyer Note Callout --}}
                    @if (!empty($order->catatan))
                        <div class="rounded-xl border border-[#E8D9C5] bg-[#FAF0E4]/60 p-3.5 text-xs">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#8C5E28] block mb-1">
                                CATATAN KHUSUS PEMBELI:
                            </span>
                            <blockquote class="italic text-stone-700">
                                "{{ $order->catatan }}"
                            </blockquote>
                        </div>
                    @else
                        <div class="rounded-xl border border-[#EFECE6] bg-[#FAF7F2]/50 p-3 text-xs text-stone-400 italic">
                            Tidak ada catatan khusus dari pembeli untuk pesanan ini.
                        </div>
                    @endif

                    {{-- Financial Breakdown --}}
                    <div class="space-y-2 pt-2 border-t border-[#EFECE6] text-xs">
                        <div class="flex justify-between text-stone-500">
                            <span>Subtotal Produk ({{ $order->items->count() }} Item)</span>
                            <span class="font-semibold text-stone-800">
                                Rp {{ number_format($order->items->sum('subtotal') ?: $order->total_price, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex justify-between text-stone-500">
                            <span class="flex items-center gap-1.5">
                                <span>Ongkos Kirim ({{ $order->pengiriman->ekspedisi ?? $order->shipment->courier ?? 'RajaOngkir' }})</span>
                            </span>
                            <span class="font-semibold text-stone-800">
                                Rp {{ number_format($order->shipping_cost ?? 0, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="pt-3 border-t border-[#EFECE6] flex justify-between items-baseline">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-[#1E1B18]">Total Tagihan Pesanan</p>
                                <p class="text-[10px] text-stone-400">Status Pesanan: {{ $order->status }}</p>
                            </div>
                            <p class="font-serif text-xl sm:text-2xl font-extrabold text-[#1E1B18]">
                                Rp {{ number_format($order->total_price, 0, ',', '.') }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- 3. DETAIL TEKNIS PEMBAYARAN MIDTRANS (TERPISAH & RINGKAS) --}}
                <div x-data="{ openGateway: false }" class="rounded-2xl border border-[#EFECE6] bg-white p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-[#1E1B18]">Detail Gateway Midtrans</h3>
                            <p class="text-[11px] text-stone-400">
                                @if (in_array($order->status, ['Menunggu Diproses', 'Sudah Dibayar', 'Diproses', 'Dikirim', 'Selesai']) || $order->payment_status === 'paid')
                                    <span class="text-emerald-700 font-bold">● Settlement (Lunas)</span>
                                @elseif (in_array($order->status, ['Batal', 'Dibatalkan']))
                                    <span class="text-rose-700 font-bold">● Expired / Batal</span>
                                @else
                                    <span class="text-[#A86544] font-bold">● Pending (Menunggu)</span>
                                @endif
                                • {{ strtoupper($order->payment_method ?? ($order->payment?->payment_type ? 'MIDTRANS '.strtoupper($order->payment->payment_type) : 'MIDTRANS SNAP')) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <form action="{{ route('admin.orders.sync-payment', $order) }}" method="POST">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#1E1B18] text-white text-xs font-semibold hover:bg-black transition shadow-xs">
                                    <svg class="w-3.5 h-3.5 text-[#C59A53]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    <span>Sinkronisasi Midtrans</span>
                                </button>
                            </form>
                            <button type="button" @click="openGateway = !openGateway" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-[#E8E4DC] bg-[#FAF7F2] text-xs font-semibold text-[#1E1B18] hover:bg-[#EFECE6] transition">
                                <span x-text="openGateway ? 'Sembunyikan' : 'Detail Teknis'">Detail Teknis</span>
                            </button>
                        </div>
                    </div>

                    <div x-show="openGateway" x-cloak class="space-y-3 pt-2 border-t border-[#EFECE6]">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 rounded-xl bg-[#FAF7F2] p-3.5 text-xs">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400">ID TRANSAKSI MIDTRANS</span>
                                <p class="mt-1 font-bold text-[#1E1B18] font-mono truncate" title="{{ $order->midtrans_order_id ?? $order->payment?->midtrans_order_id ?? 'MIDTRANS-'.$order->code }}">
                                    {{ $order->midtrans_order_id ?? $order->payment?->midtrans_order_id ?? 'MIDTRANS-'.$order->code }}
                                </p>
                                <p class="text-[10px] text-stone-400 font-mono truncate">ID: {{ $order->transaction_id ?? $order->payment?->transaction_id ?? 'TRX-'.substr(md5($order->code), 0, 10) }}</p>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400">TOTAL TAGIHAN GATEWAY</span>
                                <p class="mt-1 font-extrabold text-[#1E1B18]">Rp {{ number_format($order->total_price, 0, ',', '.') }}</p>
                                <p class="text-[10px] text-[#A86544] font-semibold truncate">Kanal: {{ $order->payment_type ?? $order->payment?->payment_type ?? $order->payment_method ?? 'Midtrans Snap' }}</p>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400">WAKTU TRANSAKSI</span>
                                <p class="mt-1 font-bold text-[#1E1B18]">{{ ($order->paid_at ?? $order->created_at)->format('d M Y, H:i') }} WIB</p>
                                <p class="text-[10px] text-emerald-700 font-semibold">Webhook Secure</p>
                            </div>
                        </div>
                        <p class="text-[11px] text-stone-400 font-mono">
                            Token Snap: {{ substr((string)($order->snap_token ?? $order->payment?->snap_token ?? 'MIDTRANS-TOKEN-AVAILABLE'), 0, 24) }}...
                        </p>
                    </div>
                </div>

                {{-- 3. STATUS & LOG RIWAYAT PESANAN (AUDIT TRAIL) --}}
                <div class="rounded-2xl border border-[#EFECE6] bg-white p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-[#EFECE6]">
                        <h3 class="text-sm font-bold text-[#1E1B18]">Status &amp; Log Riwayat Pesanan</h3>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Audit Trail Otomatis</span>
                    </div>

                    <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-[#EFECE6]">
                        {{-- Step 1 --}}
                        <div class="relative">
                            <span class="absolute -left-6 top-1 h-3.5 w-3.5 rounded-full bg-[#1E1B18] ring-4 ring-white"></span>
                            <p class="text-xs font-bold text-[#1E1B18]">
                                Pesanan Dibuat oleh Pelanggan
                                <span class="font-normal text-stone-400 ml-2">{{ $order->created_at->format('d M • H:i') }} WIB</span>
                            </p>
                            <p class="text-[11px] text-stone-500 mt-0.5">Checkout via Web Portal dengan tarif ongkos kirim RajaOngkir &amp; kanal pembayaran {{ $order->payment_method ?? 'Midtrans Gateway' }}.</p>
                        </div>

                        {{-- Step 2 --}}
                        <div class="relative">
                            <span class="absolute -left-6 top-1 h-3.5 w-3.5 rounded-full bg-[#1E1B18] ring-4 ring-white"></span>
                            <p class="text-xs font-bold text-[#1E1B18]">
                                Tagihan Gateway Midtrans Diterbitkan
                                <span class="font-normal text-stone-400 ml-2">{{ $order->created_at->format('d M • H:i') }} WIB</span>
                            </p>
                            <p class="text-[11px] text-stone-500 mt-0.5">Snap Token Midtrans aktif untuk transaksi sebesar Rp {{ number_format($order->total_price, 0, ',', '.') }}.</p>
                        </div>

                        {{-- Step 3 --}}
                        <div class="relative">
                            <span class="absolute -left-6 top-1 h-3.5 w-3.5 rounded-full {{ in_array($order->status, ['Sudah Dibayar', 'Diproses', 'Dikirim', 'Selesai']) ? 'bg-emerald-600' : 'bg-[#A86544]' }} ring-4 ring-white"></span>
                            <div class="flex items-center gap-2">
                                <p class="text-xs font-bold {{ in_array($order->status, ['Sudah Dibayar', 'Diproses', 'Dikirim', 'Selesai']) ? 'text-emerald-700' : 'text-[#A86544]' }}">
                                    {{ in_array($order->status, ['Sudah Dibayar', 'Diproses', 'Dikirim', 'Selesai']) ? 'Pembayaran Terverifikasi (Midtrans Settlement)' : 'Menunggu Pembayaran / Settlement Midtrans' }}
                                </p>
                                <span class="rounded bg-[#FAF0E4] px-1.5 py-0.2 text-[9px] font-bold text-[#8C5E28]">
                                    {{ in_array($order->status, ['Sudah Dibayar', 'Diproses', 'Dikirim', 'Selesai']) ? 'Lunas Otomatis' : 'Aktif Sekarang' }}
                                </span>
                            </div>
                            <p class="text-[11px] text-stone-500 mt-0.5">Notifikasi status pembayaran diproses secara realtime dari webhook gateway Midtrans.</p>
                        </div>

                        {{-- Step 4 --}}
                        <div class="relative">
                            <span class="absolute -left-6 top-1 h-3.5 w-3.5 rounded-full {{ in_array($order->status, ['Diproses', 'Dikirim', 'Selesai']) ? 'bg-[#1E1B18]' : 'bg-stone-300' }} ring-4 ring-white"></span>
                            <p class="text-xs font-bold {{ in_array($order->status, ['Diproses', 'Dikirim', 'Selesai']) ? 'text-[#1E1B18]' : 'text-stone-400' }}">Pengemasan Pesanan &amp; Input Resi</p>
                            <p class="text-[11px] text-stone-400 mt-0.5">Kemas pesanan dengan rapi dan input nomor resi pengiriman.</p>
                        </div>

                        {{-- Step 5 --}}
                        <div class="relative">
                            <span class="absolute -left-6 top-1 h-3.5 w-3.5 rounded-full {{ in_array($order->status, ['Dikirim', 'Selesai']) ? 'bg-emerald-600' : 'bg-stone-300' }} ring-4 ring-white"></span>
                            <p class="text-xs font-bold {{ in_array($order->status, ['Dikirim', 'Selesai']) ? 'text-[#1E1B18]' : 'text-stone-400' }}">Serah Terima Logistik &amp; Pengiriman</p>
                            <p class="text-[11px] text-stone-400 mt-0.5">Paket diserahkan ke pihak ekspedisi ({{ $order->pengiriman->ekspedisi ?? 'JNE/POS/TIKI' }}).</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ==================== RIGHT COLUMN (5 / 12) ==================== --}}
            <div class="lg:col-span-5 space-y-6">
                {{-- 1. INFORMASI PELANGGAN --}}
                <div class="rounded-2xl border border-[#EFECE6] bg-white p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-[#EFECE6]">
                        <h3 class="text-sm font-bold text-[#1E1B18]">Informasi Pelanggan</h3>
                        <span class="rounded bg-[#FAF0E4] px-2 py-0.5 text-[10px] font-bold text-[#8C5E28]">
                            Pelanggan Terdaftar
                        </span>
                    </div>

                    <div class="flex items-center gap-3.5">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#FAF0E4] text-[#A86544] font-extrabold text-sm">
                            {{ strtoupper(substr($order->customer_name, 0, 2)) }}
                        </div>
                        <div>
                            <p class="font-bold text-sm text-[#1E1B18]">{{ $order->customer_name }}</p>
                            <p class="text-[11px] text-stone-400">ID: CST-{{ strtoupper(substr($order->user?->alamats?->first()?->kota ?? 'IDN', 0, 3)) }}-{{ str_pad((string) ($order->user_id ?? 1), 5, '0', STR_PAD_LEFT) }}</p>
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 mt-0.5">
                                <svg class="w-4 h-4 inline-block text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Pelanggan Terverifikasi
                            </span>
                        </div>
                    </div>

                    <div class="space-y-2.5 pt-2 border-t border-[#EFECE6] text-xs text-stone-600">
                        <div class="flex items-center gap-2">
                            
                            <span class="font-mono text-[11px]">{{ $order->user->email ?? '-' }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            
                            <span class="font-mono text-[11px]">{{ $order->phone ?: '-' }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-stone-500">
                            
                            @php
                                $prevOrdersCount = $order->user ? $order->user->orders()->where('id_pesanan', '!=', $order->id_pesanan)->where('status', 'Selesai')->count() : 0;
                            @endphp
                            <span>{{ $prevOrdersCount }} Pesanan Selesai sebelumnya</span>
                        </div>
                    </div>
                </div>

                {{-- 2. ALAMAT PENGIRIMAN --}}
                <div class="rounded-2xl border border-[#EFECE6] bg-white p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="pb-3 border-b border-[#EFECE6]">
                        <h3 class="text-sm font-bold text-[#1E1B18]">Alamat Pengiriman</h3>
                    </div>

                    <div class="flex items-start gap-3 text-xs">
                        
                        <div class="space-y-1">
                            <p class="font-bold text-[#1E1B18]">{{ $order->customer_name }} (Rumah Utama)</p>
                            <p class="text-stone-600 leading-relaxed">{{ $order->address }}</p>
                            <p class="text-stone-400">Telepon: {{ $order->phone }}</p>

                            @php
                                $orderAddr = $order->user?->alamats?->first(function($a) use ($order) {
                                    return !empty($a->alamat_lengkap) && str_contains($order->address, $a->alamat_lengkap);
                                }) ?? $order->user?->alamats?->where('is_utama', true)->first() ?? $order->user?->alamats?->first();
                            @endphp
                            @if ($orderAddr && $orderAddr->latitude && $orderAddr->longitude)
                                <div class="mt-2 pt-2 border-t border-[#EFECE6] flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="text-stone-600 flex items-center gap-1">
                                        Koordinat: <strong class="font-mono text-stone-900">{{ number_format($orderAddr->latitude, 5) }}, {{ number_format($orderAddr->longitude, 5) }}</strong>
                                    </span>
                                    <a href="https://www.google.com/maps?q={{ $orderAddr->latitude }},{{ $orderAddr->longitude }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-bold text-[#A86544] hover:underline">
                                        <span>Buka di Google Maps ↗</span>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if (!empty($order->catatan))
                        {{-- Kurir Note Box --}}
                        <div class="rounded-xl bg-[#FAF7F2] p-3 text-[11px] text-stone-600 border border-[#EFECE6]">
                            <span class="font-bold text-[10px] uppercase tracking-wider text-stone-400 block mb-0.5">
                                ⓘ INSTRUKSI / CATATAN PEMBELI:
                            </span>
                            {{ $order->catatan }}
                        </div>
                    @endif
                </div>

                {{-- 3. LOGISTIK & EKSPEDISI PENGIRIMAN --}}
                <div class="rounded-2xl border border-[#EFECE6] bg-white p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-[#EFECE6]">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-[#1E1B18]">Logistik &amp; Ekspedisi Pengiriman</h3>
                            <span class="rounded bg-[#FAF0E4] px-2 py-0.5 text-[9px] font-extrabold uppercase text-[#8C5E28]">
                                Layanan Pengiriman
                            </span>
                        </div>
                        <span class="rounded bg-[#FAF7F2] px-2 py-0.5 text-[10px] font-bold text-stone-600 border border-[#EFECE6]">
                            {{ $order->pengiriman->ekspedisi ?? 'JNE Express' }}
                        </span>
                    </div>

                    {{-- Shipping Courier Box --}}
                    <div class="rounded-xl border border-[#EFECE6] bg-[#FAF7F2]/60 p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white border border-[#E8E4DC] text-stone-700 shadow-2xs">
                                    
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-[#1E1B18]">{{ $order->pengiriman->ekspedisi ?? 'JNE Reguler (REG)' }}</p>
                                    <p class="text-[11px] text-stone-400">Estimasi Pengiriman: 2 - 3 Hari Kerja</p>
                                </div>
                            </div>
                            <span class="text-xs font-bold text-[#8C5E28] bg-[#FAF0E4] px-2 py-1 rounded-lg">
                                Tarif: Rp {{ number_format($order->shipping_cost ?? 0, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="pt-2.5 border-t border-[#EFECE6]/80 grid grid-cols-2 gap-2 text-[11px] text-stone-500">
                            <div>
                                <span class="text-[9px] font-bold uppercase tracking-wider text-stone-400 block">ASAL (RAJAONGKIR)</span>
                                <span class="font-semibold text-stone-700">Kota Surakarta (Solo)</span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold uppercase tracking-wider text-stone-400 block">BERAT PAKET</span>
                                <span class="font-semibold text-stone-700">{{ max(1, $order->items->sum('quantity')) * 0.5 }} Kg (Estimasi)</span>
                            </div>
                        </div>
                    </div>

                    {{-- AWB / Resi Form --}}
                    @if (in_array($order->status, ['Dikirim', 'Selesai']))
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 space-y-2.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 font-bold text-emerald-800">
                                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>{{ $order->status === 'Selesai' ? 'Pesanan Telah Selesai' : 'Resi Tersimpan &amp; Sudah Dikirim' }}</span>
                                </span>
                                <span class="rounded-full bg-white px-2.5 py-0.5 text-[10px] font-bold text-emerald-700 border border-emerald-200">
                                    Terkunci
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-3 pt-1 text-[11px]">
                                <div>
                                    <span class="text-[9px] font-bold uppercase tracking-wider text-emerald-700/70 block">EKSPEDISI</span>
                                    <span class="font-semibold text-[#1E1B18]">{{ $order->pengiriman->ekspedisi ?? '-' }}</span>
                                </div>
                                <div>
                                    <span class="text-[9px] font-bold uppercase tracking-wider text-emerald-700/70 block">NOMOR RESI</span>
                                    <span class="font-mono font-bold text-[#1E1B18]">{{ $order->tracking_number ?? ($order->pengiriman->no_resi ?? '-') }}</span>
                                </div>
                            </div>
                            @if ($order->pengiriman?->tanggal_kirim)
                                <p class="text-[10px] text-emerald-700">
                                    Dikirim pada: {{ \Illuminate\Support\Carbon::parse($order->pengiriman->tanggal_kirim)->format('d M Y, H:i') }} WIB
                                </p>
                            @endif
                        </div>
                    @elseif (in_array($order->status, ['Dibatalkan', 'Batal']))
                        <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-4 text-xs font-semibold text-rose-700">
                            Pesanan telah dibatalkan. Input resi dan pengiriman dinonaktifkan.
                        </div>
                    @elseif (in_array($order->status, ['Menunggu Pembayaran', 'Belum Dibayar', 'Menunggu Verifikasi', 'Menunggu Konfirmasi']))
                        <div class="rounded-xl border border-[#E8E4DC] bg-[#FAF7F2] p-4 text-xs font-semibold text-stone-600">
                            <strong>Tahap 1:</strong> Pesanan masih menunggu pembayaran. Selesaikan verifikasi pembayaran terlebih dahulu.
                        </div>
                    @elseif ($order->status === 'Menunggu Diproses')
                        <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 text-xs font-semibold text-blue-900">
                            <strong>Tahap 2:</strong> Klik <strong>Proses Pesanan (Mulai Siapkan Batik)</strong> di panel <em>Tahapan &amp; Aksi Admin</em> terlebih dahulu.
                        </div>
                    @else
                        <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-4 text-xs font-semibold text-indigo-900">
                            <strong>Tahap 3:</strong> Form input nomor resi tersedia langsung di panel <strong>Tahapan &amp; Aksi Admin</strong> di sebelah kiri atas.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
