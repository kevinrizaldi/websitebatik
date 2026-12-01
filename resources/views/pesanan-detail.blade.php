<x-storefront-layout title="Detail Pesanan #{{ $order->code }} — Hamzah Style">
@php
    $deadline = $order->getEffectivePaymentDeadline();
    $isExpired = $order->isPaymentExpired();
    $statusRaw = $isExpired ? 'dibatalkan' : strtolower(trim($order->status));
    $statusKey = match($statusRaw) {
        'belum dibayar', 'menunggu pembayaran' => 'menunggu_pembayaran',
        'menunggu diproses' => 'menunggu_diproses',
        'menunggu verifikasi', 'sudah dibayar' => 'diproses',
        'diproses', 'sedang diproses' => 'diproses',
        'dikirim', 'sedang dikirim' => 'dikirim',
        'selesai' => 'selesai',
        'batal', 'dibatalkan' => 'dibatalkan',
        default => 'menunggu_pembayaran',
    };
    $badgeClass = match($statusRaw) {
        'menunggu verifikasi' => 'bg-amber-50 text-amber-800 border-amber-300',
        default => match($statusKey) {
            'menunggu_pembayaran' => 'bg-amber-100 text-amber-900 border-amber-300',
            'menunggu_diproses', 'diproses' => 'bg-blue-100 text-blue-900 border-blue-300',
            'dikirim' => 'bg-indigo-100 text-indigo-900 border-indigo-300',
            'selesai' => 'bg-emerald-100 text-emerald-900 border-emerald-300',
            'dibatalkan' => 'bg-rose-100 text-rose-900 border-rose-300',
            default => 'bg-stone-100 text-stone-900 border-stone-300',
        },
    };
    $statusLabel = match($statusRaw) {
        'menunggu verifikasi' => 'Menunggu Verifikasi',
        default => match($statusKey) {
            'menunggu_pembayaran' => 'Menunggu Pembayaran',
            'menunggu_diproses' => 'Menunggu Diproses',
            'diproses' => 'Sedang Diproses',
            'dikirim' => 'Sedang Dikirim',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => $order->status,
        },
    };

    // Tracking / Resi & Kurir
    $hasResi = !empty($order->tracking_number) || !empty($order->shipment?->tracking_number) || !empty($order->shipment?->no_resi);
    $trackingNo = $order->tracking_number ?: ($order->shipment?->tracking_number ?: ($order->shipment?->no_resi ?: null));
    $kurirFromAddress = null;
    if (preg_match('/\[Kurir:\s*([^\]]+)\]/i', (string) ($order->address ?? ''), $m)) {
        $kurirFromAddress = trim($m[1]);
    }
    $kurir = $order->shipment?->ekspedisi ?: ($order->shipment?->courier ?: ($kurirFromAddress ?: '-'));

    // Bersihkan alamat pengiriman dari tag kurir internal [Kurir: ...]
    $cleanAddress = trim(preg_replace('/\[Kurir:.*?\]/i', '', (string) ($order->address ?? '')));
    $cleanAddress = rtrim($cleanAddress, " ,•-");

    // Perhitungan finansial
    $subtotal = (float) $order->items->sum(fn($it) => $it->price * $it->quantity);
    $ongkir = (float) ($order->shipping_cost ?? max(0, $order->total_price - $subtotal));
    $diskon = (float) max(0, ($subtotal + $ongkir) - $order->total_price);
    $total = (float) $order->total_price;
    $isPaid = in_array($statusKey, ['menunggu_diproses', 'diproses', 'dikirim', 'selesai'], true);

    // Estimasi tiba (hanya dari data pengiriman asli jika tersedia)
    $estimasiTiba = !empty($order->shipment?->estimasi_tiba) ? $order->shipment->estimasi_tiba : null;

    // Tahapan stepper tracking (1 s/d 5)
    $currentStep = match($statusKey) {
        'menunggu_pembayaran' => 1,
        'menunggu_diproses' => 2,
        'diproses' => 3,
        'dikirim' => 4,
        'selesai' => 5,
        'dibatalkan' => 1,
        default => 1,
    };
    $progressPercent = match($currentStep) {
        1 => 0,
        2 => 25,
        3 => 50,
        4 => 75,
        5 => 100,
        default => 0,
    };

    // Teks status terkini
    $statusTerkiniWaktu = $order->updated_at->format('d M Y, H:i') . ' WIB';
    if ($statusKey === 'dikirim') {
        $statusTerkiniJudul = 'Pesanan Sedang Dalam Pengiriman';
        $statusTerkiniDeskripsi = 'Paket telah diserahkan ke kurir ' . $kurir . '. Gunakan nomor resi di atas untuk melacak posisi paket di situs resmi kurir.';
    } elseif ($statusKey === 'menunggu_diproses') {
        $statusTerkiniJudul = 'Pembayaran Terverifikasi — Menunggu Diproses';
        $statusTerkiniDeskripsi = 'Pembayaran Anda sudah diterima. Penjual akan segera menyiapkan dan mengemas pesanan Anda.';
    } elseif ($statusKey === 'diproses') {
        $statusTerkiniJudul = 'Pesanan Sedang Dipersiapkan & Dikemas';
        $statusTerkiniDeskripsi = 'Tim Hamzah Style sedang melakukan Quality Control dan mengemas busana batik Anda dengan eco packaging ramah lingkungan.';
    } elseif ($statusKey === 'menunggu_pembayaran') {
        $statusTerkiniJudul = 'Menunggu Pembayaran dari Pelanggan';
        $statusTerkiniDeskripsi = 'Silakan selesaikan pembayaran pesanan Anda agar pesanan dapat segera dipersiapkan dan dikirimkan.';
    } elseif ($statusKey === 'selesai') {
        $statusTerkiniJudul = 'Pesanan Telah Tiba & Diterima';
        $statusTerkiniDeskripsi = 'Pesanan telah berhasil diserahkan kepada penerima. Terima kasih telah mempercayai karya batik autentik Hamzah Style Official!';
    } else {
        $statusTerkiniJudul = 'Pesanan Dibatalkan';
        $statusTerkiniDeskripsi = 'Pesanan ini telah dibatalkan.';
    }

    // URL cek resi resmi berdasarkan kurir (Gratis tanpa API berbayar)
    $courierTrackUrl = null;
    if ($trackingNo && $statusKey !== 'dibatalkan') {
        $kurirLower = strtolower((string) $kurir);
        $courierTrackUrl = match(true) {
            str_contains($kurirLower, 'jne') => 'https://www.jne.co.id/tracking-package',
            str_contains($kurirLower, 'j&t'), str_contains($kurirLower, 'jnt') => 'https://www.jet.co.id/track',
            str_contains($kurirLower, 'sicepat') => 'https://www.sicepat.com/checkAwb',
            str_contains($kurirLower, 'pos') => 'https://www.posindonesia.co.id/id/tracking',
            str_contains($kurirLower, 'tiki') => 'https://www.tiki.id/id/track',
            str_contains($kurirLower, 'anteraja') => 'https://anteraja.id/tracking',
            str_contains($kurirLower, 'ninja') => 'https://www.ninjaxpress.co/id-id/tracking',
            str_contains($kurirLower, 'id express'), str_contains($kurirLower, 'idx') => 'https://idexpress.com/tracking/',
            default => 'https://cekresi.com/?noresi=' . urlencode((string) $trackingNo),
        };
    }
@endphp

    <div class="min-h-screen bg-[#FAF7F2] py-8 sm:py-10" x-data="{
        copyText(txt, label) {
            if (!txt) return;
            navigator.clipboard.writeText(txt);
            window.dispatchEvent(new CustomEvent('show-toast', { detail: (label || 'Berhasil disalin: ') + txt }));
        }
    }">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12 lg:gap-8">

                {{-- Kolom Kiri: Sidebar Akun & Profil --}}
                <div class="lg:col-span-4">
                    <x-customer-sidebar active="pesanan" :user="Auth::user()" :alamatCount="Auth::check() ? Auth::user()->alamats()->count() : 0" :pesananAktif="$pesananAktif ?? 0" />
                </div>

                {{-- Kolom Kanan: Konten Penuh Detail Pesanan (Sesuai Desain Figma) --}}
                <div class="space-y-6 lg:col-span-8">

                    {{-- Tombol Navigasi Kembali --}}
                    <div>
                        <a href="{{ route('pesanan.index') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-stone-500 hover:text-stone-900 transition group">
                            <svg class="w-4 h-4 text-stone-400 group-hover:-translate-x-1 group-hover:text-stone-700 transition transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                            <span>Kembali ke Pesanan Saya</span>
                        </a>
                    </div>

                    {{-- Header Card: Judul, Status Badge, & No. Pesanan --}}
                    <div class="rounded-3xl border border-[#ECE4D8] bg-white p-6 shadow-xs sm:p-7">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex flex-wrap items-center gap-3">
                                <h1 class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">Detail Pesanan</h1>
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold border {{ $badgeClass }}">
                                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                    <span>{{ $statusLabel }}</span>
                                </span>
                            </div>

                            @if($statusKey === 'menunggu_pembayaran')
                                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                    <form action="{{ route('pesanan.batal', $order) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 px-4 py-2 text-xs font-semibold text-rose-600 transition">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            <span>Batalkan Pesanan</span>
                                        </button>
                                    </form>
                                    <a href="{{ url('/pembayaran/' . $order->code) }}"
                                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#B58742] hover:bg-[#966E33] px-4 py-2 text-xs font-semibold text-white shadow-xs transition">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/></svg>
                                        <span>Bayar Sekarang</span>
                                    </a>
                                </div>
                            @endif
                        </div>

                        <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs text-stone-500">
                            <span>No. Pesanan: <strong class="font-mono text-stone-800">#{{ $order->code }}</strong></span>
                            <button type="button" @click="copyText('{{ $order->code }}', 'Nomor pesanan disalin: ')" class="text-stone-400 hover:text-stone-700 transition" title="Salin Nomor Pesanan">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            </button>
                            <span>•</span>
                            <span>Tanggal Transaksi: <strong class="text-stone-700">{{ $order->created_at->format('d M Y, H:i') }} WIB</strong></span>
                        </div>
                    </div>

                    @if($statusKey === 'dibatalkan')
                        {{-- Card 1 (Dibatalkan): Info Pembatalan --}}
                        <div class="rounded-3xl border border-rose-200 bg-rose-50/40 p-6 shadow-xs sm:p-7">
                            <div class="flex items-start gap-3.5">
                                <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-rose-100 border border-rose-200 text-rose-600 shrink-0">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                </div>
                                <div>
                                    <h2 class="text-base font-bold text-rose-900 sm:text-lg">Pesanan Dibatalkan</h2>
                                    <p class="mt-1 text-xs text-rose-700 leading-relaxed">
                                        Pesanan ini telah dibatalkan pada <strong class="font-semibold">{{ $statusTerkiniWaktu }}</strong> dan tidak dilanjutkan ke proses pengiriman.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @else
                        {{-- Card 1: Status Pesanan (Horizontal Stepper Timeline) --}}
                        <div class="rounded-3xl border border-[#ECE4D8] bg-white p-6 shadow-xs sm:p-7">
                        <div class="flex items-center justify-between pb-6 border-b border-stone-100">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#FAF7F2] border border-[#ECE4D8] text-stone-800">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                                <h2 class="text-base font-bold text-stone-900 sm:text-lg">Status Pesanan</h2>
                            </div>
                            @if($estimasiTiba)
                                <span class="inline-flex items-center rounded-full bg-[#FAF7F2] border border-[#ECE4D8] px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-stone-700">
                                    ESTIMASI TIBA: {{ strtoupper($estimasiTiba) }}
                                </span>
                            @endif
                        </div>

                        {{-- Horizontal Stepper --}}
                        <div class="mt-8 overflow-x-auto no-scrollbar pb-2">
                            <div class="relative flex items-start justify-between min-w-[620px] px-4">
                                {{-- Background Line --}}
                                <div class="absolute top-5 left-10 right-10 h-0.5 bg-stone-200 -z-0">
                                    <div class="h-full bg-[#201A17] transition-all duration-500" style="width: {{ $progressPercent }}%;"></div>
                                </div>

                                {{-- Step 1: Pesanan Dibuat --}}
                                <div class="relative z-10 flex flex-col items-center text-center w-28">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-[#201A17] text-white shadow-xs">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                    </div>
                                    <h4 class="mt-3 text-xs font-bold text-stone-900">Pesanan Dibuat</h4>
                                    <p class="mt-0.5 text-[11px] text-stone-500">{{ $order->created_at->format('d M, H:i') }} WIB</p>
                                    <span class="mt-0.5 text-[10px] text-stone-400">Checkout Berhasil</span>
                                </div>

                                {{-- Step 2: Pembayaran Terverifikasi --}}
                                <div class="relative z-10 flex flex-col items-center text-center w-32">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-full {{ $currentStep >= 2 ? 'bg-[#201A17] text-white shadow-xs' : ($currentStep === 1 && $statusKey === 'menunggu_pembayaran' ? 'bg-amber-100 border-2 border-amber-400 text-amber-800' : 'bg-stone-100 border border-stone-200 text-stone-400') }}">
                                        @if($currentStep >= 2)
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                        @elseif($statusKey === 'menunggu_pembayaran')
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2"/></svg>
                                        @else
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/></svg>
                                        @endif
                                    </div>
                                    <h4 class="mt-3 text-xs font-bold {{ $currentStep >= 2 ? 'text-stone-900' : 'text-stone-500' }}">Pembayaran Terverifikasi</h4>
                                    <p class="mt-0.5 text-[11px] text-stone-500">{{ $isPaid ? ($order->paid_at ? $order->paid_at->format('d M, H:i') . ' WIB' : 'Terverifikasi') : 'Menunggu Bayar' }}</p>
                                    <span class="mt-0.5 text-[10px] text-stone-400">{{ $isPaid ? (($order->payment_method ? $order->payment_method . ' • ' : '') . 'Lunas') : 'Belum Lunas' }}</span>
                                </div>

                                {{-- Step 3: Diproses & Dikemas --}}
                                <div class="relative z-10 flex flex-col items-center text-center w-32">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-full {{ $currentStep >= 3 ? 'bg-[#201A17] text-white shadow-xs' : 'bg-stone-100 border border-stone-200 text-stone-400' }}">
                                        @if($currentStep > 3)
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                        @elseif($currentStep === 3)
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                        @else
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/></svg>
                                        @endif
                                    </div>
                                    <h4 class="mt-3 text-xs font-bold {{ $currentStep >= 3 ? 'text-stone-900' : 'text-stone-400' }}">Diproses & Dikemas</h4>
                                    <p class="mt-0.5 text-[11px] text-stone-500">{{ $currentStep === 3 ? $order->updated_at->format('d M, H:i') . ' WIB' : ($currentStep > 3 ? 'Selesai Diproses' : '-') }}</p>
                                    <span class="mt-0.5 text-[10px] text-stone-400">{{ $currentStep >= 3 ? ($currentStep === 3 ? 'Sedang Dikemas' : 'Sudah Dikemas') : 'Menunggu Diproses' }}</span>
                                </div>

                                {{-- Step 4: Dikirim --}}
                                <div class="relative z-10 flex flex-col items-center text-center w-28">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-full {{ $currentStep >= 4 ? 'bg-[#8B2500] text-white shadow-sm ring-4 ring-orange-100' : 'bg-stone-100 border border-stone-200 text-stone-400' }}">
                                        @if($currentStep > 4)
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                        @elseif($currentStep === 4)
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.25V4.875c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75"/></svg>
                                        @else
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/></svg>
                                        @endif
                                    </div>
                                    <h4 class="mt-3 text-xs font-bold {{ $currentStep >= 4 ? 'text-stone-900' : 'text-stone-400' }}">Dikirim</h4>
                                    <p class="mt-0.5 text-[11px] text-stone-500">{{ $currentStep >= 4 ? ($order->shipment?->tanggal_kirim ? $order->shipment->tanggal_kirim->format('d M, H:i') . ' WIB' : ($currentStep === 4 ? $order->updated_at->format('d M, H:i') . ' WIB' : 'Sudah Dikirim')) : '-' }}</p>
                                    <span class="mt-0.5 text-[10px] text-stone-400">{{ $currentStep >= 4 ? ($kurir !== '-' ? $kurir : 'Dalam Pengiriman') : 'Belum Dikirim' }}</span>
                                </div>

                                {{-- Step 5: Diterima --}}
                                <div class="relative z-10 flex flex-col items-center text-center w-28">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-full {{ $currentStep >= 5 ? 'bg-emerald-600 text-white shadow-xs' : 'bg-stone-100 border border-stone-200 text-stone-400' }}">
                                        @if($currentStep >= 5)
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                        @else
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                                        @endif
                                    </div>
                                    <h4 class="mt-3 text-xs font-bold {{ $currentStep >= 5 ? 'text-stone-900' : 'text-stone-400' }}">Diterima</h4>
                                    <p class="mt-0.5 text-[11px] text-stone-500">{{ $currentStep >= 5 ? $order->updated_at->format('d M, H:i') . ' WIB' : '-' }}</p>
                                    <span class="mt-0.5 text-[10px] text-stone-400">{{ $currentStep >= 5 ? 'Paket Diterima' : ($currentStep === 4 ? 'Menunggu Kedatangan' : 'Belum Diterima') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- Grid 2 Kolom: Informasi Pengiriman & Resi | Rincian Pembayaran --}}
                    {{-- Card 2: Informasi Pengiriman & Resi --}}
                    <div class="rounded-3xl border border-[#ECE4D8] bg-white p-6 shadow-xs sm:p-7">
                            <div>
                                <div class="flex items-center gap-2.5 pb-4 border-b border-stone-100">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#FAF7F2] border border-[#ECE4D8] text-stone-800">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m16.5 0v10.5m-16.5-10.5h16.5M3.75 7.5l8.25 4.5 8.25-4.5"/></svg>
                                    </div>
                                    <h3 class="text-base font-bold text-stone-900">Informasi Pengiriman &amp; Resi</h3>
                                </div>

                                {{-- Baris Kurir & Resi --}}
                                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                                    <div>
                                        <span class="text-stone-500 block">Kurir:</span>
                                        <span class="font-bold text-stone-900">{{ $kurir }}</span>
                                    </div>
                                    @if($trackingNo)
                                        <div class="flex flex-wrap items-center gap-2">
                                            <div class="flex items-center gap-2 rounded-xl bg-[#FAF7F2] border border-[#ECE4D8] px-3 py-1.5">
                                                <span class="text-[11px] font-bold text-stone-500 uppercase">NO. RESI:</span>
                                                <span class="font-mono font-bold text-stone-900 text-xs">{{ $trackingNo }}</span>
                                                <button type="button" @click="copyText('{{ $trackingNo }}', 'Nomor resi disalin: ')" class="text-stone-400 hover:text-stone-700 transition cursor-pointer" title="Salin Nomor Resi">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                                </button>
                                            </div>
                                            @if($courierTrackUrl)
                                                <a href="{{ $courierTrackUrl }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="inline-flex items-center gap-1 rounded-xl bg-[#201A17] hover:bg-stone-800 px-3 py-1.5 text-[11px] font-semibold text-white transition shadow-2xs">
                                                    <span>Lacak Paket</span>
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                                </a>
                                            @endif
                                        </div>
                                    @elseif($statusKey !== 'dibatalkan')
                                        <div class="flex items-center gap-2 rounded-xl bg-[#FAF7F2] border border-[#ECE4D8] px-3 py-1.5">
                                            <span class="text-[11px] font-bold text-stone-400 uppercase">NO. RESI:</span>
                                            <span class="text-xs text-stone-500 italic">Belum tersedia</span>
                                        </div>
                                    @endif
                                </div>

                                {{-- Box Status Terkini --}}
                                <div class="mt-4 rounded-2xl {{ $statusKey === 'dibatalkan' ? 'bg-rose-50/60 border-rose-200' : 'bg-[#FAF7F2] border-[#ECE4D8]' }} border p-4 text-xs">
                                    <div class="flex items-center gap-1.5 font-bold uppercase tracking-wider text-[10px] {{ $statusKey === 'dibatalkan' ? 'text-rose-700' : 'text-amber-800' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $statusKey === 'dibatalkan' ? 'bg-rose-600' : 'bg-amber-600 animate-pulse' }}"></span>
                                        <span>STATUS TERKINI • {{ $statusTerkiniWaktu }}</span>
                                    </div>
                                    <h4 class="mt-1.5 font-bold text-stone-900 text-xs sm:text-sm">{{ $statusTerkiniJudul }}</h4>
                                    <p class="mt-1 text-stone-600 leading-relaxed text-[11px] sm:text-xs">{{ $statusTerkiniDeskripsi }}</p>
                                </div>

                                {{-- Alamat Pengiriman --}}
                                <div class="mt-5 pt-4 border-t border-stone-100 text-xs">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400 block mb-2">ALAMAT PENGIRIMAN</span>
                                    <div class="flex items-start gap-2.5">
                                        <svg class="w-4 h-4 text-stone-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold text-stone-900">{{ $order->customer_name }}</span>
                                                <span class="text-stone-500">• {{ $order->phone }}</span>
                                            </div>
                                            <p class="mt-1 text-stone-600 leading-relaxed">{{ $cleanAddress }}</p>
                                            @if(!empty($order->notes))
                                                <p class="mt-1 text-[11px] text-stone-400 italic">Catatan: {{ $order->notes }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                    </div>

                    {{-- Card 3: Produk yang Dibeli --}}
                    <div class="rounded-3xl border border-[#ECE4D8] bg-white p-6 shadow-xs sm:p-7">
                        <div class="flex items-center justify-between pb-5 border-b border-stone-100">
                            <div>
                                <div class="flex items-center gap-2">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#FAF7F2] border border-[#ECE4D8] text-stone-800">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>
                                    </div>
                                    <h3 class="text-base font-bold text-stone-900 sm:text-lg">Produk yang Dibeli</h3>
                                </div>
                                <p class="mt-0.5 text-xs text-stone-500">{{ $order->items->count() }} Produk dari koleksi Hamzah Style Official</p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-stone-100 px-3 py-1 text-xs font-bold text-stone-700">
                                {{ $order->items->sum('quantity') }} Items
                            </span>
                        </div>

                        {{-- Daftar Item Produk --}}
                        <div class="mt-6 space-y-4">
                            @foreach($order->items as $it)
                            @php
                                $imgUrl = $it->produk ? $it->produk->gambar_url : asset('images/beranda/folded-shirts.jpg');
                                $rawItemName = (string) ($it->produk_name ?? '');
                                $extractedUkuran = $it->ukuran;
                                if (empty($extractedUkuran) && preg_match('/\(([^)]+)\)\s*$/', $rawItemName, $m)) {
                                    $extractedUkuran = trim($m[1]);
                                }
                                $cleanItemName = trim(preg_replace('/\s*\([^)]*\)\s*$/', '', $rawItemName)) ?: $rawItemName;
                            @endphp
                            <div class="p-4 rounded-2xl border border-stone-100 bg-[#FAF7F2]/40 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 transition hover:border-[#DECDB8]">
                                <div class="flex items-center gap-4 min-w-0">
                                    <img src="{{ $imgUrl }}" alt="{{ $cleanItemName }}" class="h-20 w-20 rounded-2xl object-cover border border-[#ECE4D8] bg-white shrink-0 shadow-2xs">
                                    <div class="min-w-0">
                                        <h4 class="text-sm font-bold text-stone-900 truncate sm:text-base">{{ $cleanItemName }}</h4>
                                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-stone-500">
                                            @if($extractedUkuran)
                                                @if(strcasecmp($extractedUkuran, 'All Size') === 0)
                                                    <span class="font-medium text-stone-700">All Size</span>
                                                @else
                                                    <span>Ukuran: <strong class="text-stone-700">{{ $extractedUkuran }}</strong></span>
                                                @endif
                                                <span>•</span>
                                            @endif
                                            <span>Jumlah: <strong class="text-stone-700">{{ $it->quantity }}x</strong></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center sm:flex-col items-end justify-between w-full sm:w-auto gap-2 shrink-0">
                                    <span class="text-sm sm:text-base font-bold text-stone-900">Rp {{ number_format($it->price, 0, ',', '.') }}</span>
                                    @if($it->produk_id)
                                        <a href="{{ url('/produk-detail/' . $it->produk_id) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#B58742] hover:text-[#966E33] transition">
                                            <span>Beli Lagi</span>
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                                        </a>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Card 4 (Paling Bawah): Rincian Pembayaran --}}
                    <div class="rounded-3xl border border-[#ECE4D8] bg-white p-6 shadow-xs sm:p-7">
                            <div>
                                <div class="flex items-center gap-2.5 pb-4 border-b border-stone-100">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-[#FAF7F2] border border-[#ECE4D8] text-stone-800 shrink-0">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m16.5 0h.375c.621 0 1.125-.504 1.125-1.125V18M3.75 18v.75c0 .414-.336.75-.75.75H3m1.5-1.5H3.75a.75.75 0 01-.75-.75V6.75m0 0v-.75C3 5.586 3.336 5.25 3.75 5.25H4.5m15 0h.75c.414 0 .75.336.75.75v.75"/></svg>
                                    </div>
                                    <h3 class="text-base font-bold text-stone-900">Rincian Pembayaran</h3>
                                </div>

                                {{-- Box Metode Pembayaran --}}
                                <div class="mt-4 rounded-2xl bg-[#FAF7F2] border border-[#ECE4D8] p-3 flex items-center justify-between text-xs">
                                    <div class="flex items-center gap-2 text-stone-700">
                                        <svg class="h-4 w-4 text-stone-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.5H4.5V21m16.5 0H3"/></svg>
                                        <span>Metode: <strong class="text-stone-900">{{ $order->payment_method ?: 'Belum dipilih' }}</strong></span>
                                    </div>
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $isPaid ? 'bg-emerald-100 text-emerald-800' : ($statusKey === 'dibatalkan' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                        <span>{{ $isPaid ? 'Lunas' : ($statusKey === 'dibatalkan' ? 'Dibatalkan' : 'Belum Bayar') }}</span>
                                    </span>
                                </div>

                                {{-- Baris Rincian Biaya --}}
                                <div class="mt-4 space-y-2 text-xs">
                                    <div class="flex justify-between gap-4 text-stone-600">
                                        <span>Subtotal ({{ $order->items->sum('quantity') }} Barang)</span>
                                        <span class="font-medium text-stone-900 whitespace-nowrap shrink-0">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex justify-between gap-4 text-stone-600">
                                        <span>Ongkos Kirim ({{ $kurir }})</span>
                                        <span class="font-medium text-stone-900 whitespace-nowrap shrink-0">Rp {{ number_format($ongkir, 0, ',', '.') }}</span>
                                    </div>
                                    @if($diskon > 0)
                                        <div class="flex justify-between gap-4 text-emerald-700">
                                            <span>Diskon Voucher</span>
                                            <span class="font-medium whitespace-nowrap shrink-0">- Rp {{ number_format($diskon, 0, ',', '.') }}</span>
                                        </div>
                                    @endif

                                    <div class="pt-3 border-t border-stone-200 flex items-center justify-between">
                                        <span class="text-sm font-bold text-stone-900">Total Bayar</span>
                                        <span class="text-xl font-black text-stone-900">Rp {{ number_format($total, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Tombol Aksi di Bawah Rincian Pembayaran --}}
                            <div class="mt-6 pt-4 border-t border-stone-100 flex flex-col sm:flex-row gap-2.5">
                                @if($statusKey === 'menunggu_pembayaran')
                                    <a href="{{ url('/pembayaran/' . $order->code) }}"
                                       class="flex-1 flex items-center justify-center gap-2 rounded-xl bg-[#201A17] hover:bg-stone-800 py-2.5 px-4 text-xs font-semibold text-white shadow-xs transition">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/></svg>
                                        <span>Bayar Sekarang (Batas Tersisa)</span>
                                    </a>
                                    <form action="{{ route('pesanan.batal', $order) }}" method="POST" class="sm:w-auto" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="w-full sm:w-auto flex items-center justify-center gap-1.5 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 py-2.5 px-4 text-xs font-semibold text-rose-600 transition">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            <span>Batalkan Pesanan</span>
                                        </button>
                                    </form>
                                @endif

                                <a href="https://wa.me/6281234567890?text=Halo%20Hamzah%20Style,%20saya%20ingin%20menanyakan%20status%20pesanan%20saya%20dengan%20nomor%20pesanan%20#{{ $order->code }}"
                                   target="_blank"
                                   class="flex-1 flex items-center justify-center gap-2 rounded-xl border border-stone-300 hover:bg-stone-50 py-2.5 px-4 text-xs font-semibold text-stone-800 transition">
                                    <svg class="h-4 w-4 text-emerald-600" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                    <span>Hubungi Penjual via WhatsApp</span>
                                </a>
                            </div>
                    </div>

                </div>

            </div>
        </div>
    </div>
</x-storefront-layout>
