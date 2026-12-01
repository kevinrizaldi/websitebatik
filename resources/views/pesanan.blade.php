<x-storefront-layout title="Pesanan Saya — Hamzah Style">
@php
    $ordersData = [];
    if (isset($orders) && $orders->isNotEmpty()) {
        foreach ($orders as $ord) {
            $deadline = $ord->getEffectivePaymentDeadline();
            $isExpired = $ord->isPaymentExpired();
            $statusRaw = $isExpired ? 'dibatalkan' : strtolower(trim($ord->status));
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
            $statusLabel = match($statusRaw) {
                'menunggu diproses' => 'Menunggu Diproses',
                'menunggu verifikasi' => 'Menunggu Verifikasi',
                default => match($statusKey) {
                    'menunggu_pembayaran' => 'Menunggu Pembayaran',
                    'menunggu_diproses' => 'Menunggu Diproses',
                    'diproses' => 'Diproses',
                    'dikirim' => 'Dikirim',
                    'selesai' => 'Selesai',
                    'dibatalkan' => 'Dibatalkan',
                    default => $ord->status,
                },
            };
            $badgeClass = match($statusRaw) {
                'menunggu verifikasi' => 'bg-amber-50 text-amber-800 border-amber-300',
                default => match($statusKey) {
                    'menunggu_pembayaran' => 'bg-amber-100 text-amber-900 border-amber-300',
                    'diproses' => 'bg-blue-100 text-blue-900 border-blue-300',
                    'dikirim' => 'bg-indigo-100 text-indigo-900 border-indigo-300',
                    'selesai' => 'bg-emerald-100 text-emerald-900 border-emerald-300',
                    'dibatalkan' => 'bg-rose-100 text-rose-900 border-rose-300',
                    default => 'bg-stone-100 text-stone-900 border-stone-300',
                },
            };
            $hasShipped = in_array($statusKey, ['dikirim', 'selesai'], true);
            $trackingNo = $hasShipped ? ($ord->tracking_number ?: ($ord->shipment?->tracking_number ?: $ord->shipment?->no_resi)) : null;
            $ordCourier = $ord->shipment?->ekspedisi ?: ($ord->shipment?->courier ?: 'JNE Reguler');
            $firstItem = $ord->items->first();
            $otherItemsCount = max(0, $ord->items->count() - 1);
            $diff = now()->diff($deadline);
            $isPast = $deadline->isPast() || $isExpired;
            if ($isPast) {
                $initialBatasBayar = 'Waktu pembayaran telah habis';
            } else {
                $totalHours = ($diff->d * 24) + $diff->h;
                $initialBatasBayar = sprintf('%02d jam %02d menit', $totalHours, $diff->i);
            }

            // Hitung subtotal produk, ongkos kirim, dan diskon untuk rincian pembayaran
            $ordSubtotal = (float) $ord->items->sum(fn($it) => $it->price * $it->quantity);
            $ordOngkir = (float) ($ord->shipping_cost ?? max(0, $ord->total_price - $ordSubtotal));
            $ordDiskon = (float) max(0, ($ordSubtotal + $ordOngkir) - $ord->total_price);

            // Bersihkan alamat pengiriman dari tag kurir internal [Kurir: ...]
            $cleanAddress = trim(preg_replace('/\[Kurir:.*?\]/i', '', (string) ($ord->address ?? '')));
            $cleanAddress = rtrim($cleanAddress, " ,•-");

            $orderItems = [];
            foreach ($ord->items as $it) {
                $itReviewed = isset($reviewMap[$ord->id][$it->produk_id]);
                $itReview = $reviewMap[$ord->id][$it->produk_id] ?? null;
                $rawItemName = (string) ($it->produk_name ?? '');
                $extractedUkuran = $it->ukuran;
                if (empty($extractedUkuran) && preg_match('/\(([^)]+)\)\s*$/', $rawItemName, $m)) {
                    $extractedUkuran = trim($m[1]);
                }
                $cleanItemName = trim(preg_replace('/\s*\([^)]*\)\s*$/', '', $rawItemName)) ?: $rawItemName;
                $varianLabel = ($extractedUkuran && strcasecmp($extractedUkuran, 'All Size') !== 0)
                    ? 'Ukuran: ' . $extractedUkuran
                    : ($extractedUkuran ?: 'Jumlah: ' . (int) $it->quantity . 'x');
                $orderItems[] = [
                    'produk_id' => (int) $it->produk_id,
                    'nama' => $rawItemName,
                    'cleanNama' => $cleanItemName,
                    'varian' => $varianLabel,
                    'harga' => (float) $it->price,
                    'qty' => (int) $it->quantity,
                    'gambar' => (string) ($it->produk ? $it->produk->gambar_url : asset('images/beranda/folded-shirts.jpg')),
                    'reviewed' => (bool) $itReviewed,
                    'review' => $itReview,
                ];
            }

            $ordCourierTrackUrl = null;
            if ($trackingNo && $statusKey !== 'dibatalkan') {
                $kurirLower = strtolower((string) $ordCourier);
                $ordCourierTrackUrl = match (true) {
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
            $ordShippedAt = $ord->shipment?->tanggal_kirim
                ? \Illuminate\Support\Carbon::parse($ord->shipment->tanggal_kirim)->format('d M Y, H:i') . ' WIB'
                : null;

            $ordersData[] = [
                'id' => (string) $ord->code,
                'dbId' => (int) $ord->id,
                'tanggal' => $ord->created_at->format('d M Y, H:i') . ' WIB',
                'status' => $statusKey,
                'statusLabel' => $statusLabel,
                'statusBadgeClass' => $badgeClass,
                'nama' => (string) ($orderItems[0]['cleanNama'] ?? ($firstItem?->produk_name ?? 'Produk Batik')),
                'varian' => (string) ($orderItems[0]['varian'] ?? ''),
                'extraItemsCount' => $otherItemsCount,
                'extraItemsText' => $otherItemsCount > 0 ? "+ {$otherItemsCount} produk lainnya" : '',
                'subtotal' => $ordSubtotal > 0 ? $ordSubtotal : (float) $ord->total_price,
                'ongkir' => $ordOngkir,
                'diskon' => $ordDiskon,
                'total' => (float) $ord->total_price,
                'batasBayarText' => $initialBatasBayar,
                'deadlineTimestamp' => $deadline->getTimestamp() * 1000,
                'kurir' => (string) $ordCourier,
                'noResi' => $trackingNo ? (string) $trackingNo : null,
                'tanggalKirim' => $ordShippedAt,
                'courierTrackUrl' => $ordCourierTrackUrl,
                'penerima' => (string) ($ord->customer_name ?? ''),
                'telepon' => (string) ($ord->phone ?? ''),
                'metodePembayaran' => (string) ($ord->payment_method ?? 'Transfer Bank'),
                'alamat' => $cleanAddress ?: (string) ($ord->address ?? ''),
                'rawAlamat' => (string) ($ord->address ?? ''),
                'gambar' => (string) ($firstItem?->produk ? $firstItem->produk->gambar_url : asset('images/beranda/folded-shirts.jpg')),
                'items' => $orderItems,
            ];
        }
    }
@endphp

    <div class="min-h-screen bg-[#FAF7F2] py-8 sm:py-10" x-data="pesananPage()">

        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12 lg:gap-8">
                {{-- Kolom Kiri: Sidebar Profil & Navigasi --}}
                <div class="lg:col-span-4">
                    <x-customer-sidebar active="pesanan" :user="Auth::user()" :alamatCount="Auth::check() ? Auth::user()->alamats()->count() : 0" :pesananAktif="$pesananAktif ?? (Auth::check() ? Auth::user()->orders()->whereIn('status', ['Menunggu Pembayaran', 'Belum Dibayar', 'Menunggu Verifikasi', 'Menunggu Konfirmasi', 'Diproses', 'Sudah Dibayar', 'Dikirim', 'sedang dikirim', 'sedang diproses'])->count() : 0)" />
                </div>

                {{-- Kolom Kanan: Pesanan Saya --}}
                <div class="space-y-6 lg:col-span-8">
                    {{-- Header Section --}}
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">Pesanan Saya</h1>
                        <p class="mt-1 text-xs text-stone-500 sm:text-sm">
                            Pantau status pesanan dan pengiriman paket batik Anda di sini.
                        </p>
                    </div>

                    {{-- Filter Status Tabs --}}
                    @php
                        $ordersCol = collect($ordersData);
                    @endphp
                    <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs scrollbar-none sm:text-sm">
                        <button @click="activeTab = 'semua'"
                                :class="activeTab === 'semua' ? 'bg-[#201A17] text-white font-semibold' : 'bg-stone-100 hover:bg-stone-200 text-stone-700 font-medium'"
                                class="flex items-center gap-1.5 rounded-full px-4 py-1.5 transition whitespace-nowrap">
                            <span>Semua</span>
                            <span class="text-xs" x-text="counts.semua">{{ $ordersCol->count() }}</span>
                        </button>
                        <button @click="activeTab = 'menunggu_pembayaran'"
                                :class="activeTab === 'menunggu_pembayaran' ? 'bg-[#201A17] text-white font-semibold' : 'bg-stone-100 hover:bg-stone-200 text-stone-700 font-medium'"
                                class="flex items-center gap-1.5 rounded-full px-3.5 py-1.5 transition whitespace-nowrap">
                            <span>Menunggu Pembayaran</span>
                            <span class="text-xs" x-text="counts.menunggu_pembayaran">{{ $ordersCol->where('status', 'menunggu_pembayaran')->count() }}</span>
                        </button>
                        <button @click="activeTab = 'menunggu_diproses'"
                                :class="activeTab === 'menunggu_diproses' ? 'bg-[#201A17] text-white font-semibold' : 'bg-stone-100 hover:bg-stone-200 text-stone-700 font-medium'"
                                class="flex items-center gap-1.5 rounded-full px-3.5 py-1.5 transition whitespace-nowrap">
                            <span>Menunggu Diproses</span>
                            <span class="text-xs" x-text="counts.menunggu_diproses">{{ $ordersCol->where('status', 'menunggu_diproses')->count() }}</span>
                        </button>
                        <button @click="activeTab = 'diproses'"
                                :class="activeTab === 'diproses' ? 'bg-[#201A17] text-white font-semibold' : 'bg-stone-100 hover:bg-stone-200 text-stone-700 font-medium'"
                                class="flex items-center gap-1.5 rounded-full px-3.5 py-1.5 transition whitespace-nowrap">
                            <span>Diproses</span>
                            <span class="text-xs" x-text="counts.diproses">{{ $ordersCol->where('status', 'diproses')->count() }}</span>
                        </button>
                        <button @click="activeTab = 'dikirim'"
                                :class="activeTab === 'dikirim' ? 'bg-[#201A17] text-white font-semibold' : 'bg-stone-100 hover:bg-stone-200 text-stone-700 font-medium'"
                                class="flex items-center gap-1.5 rounded-full px-3.5 py-1.5 transition whitespace-nowrap">
                            <span>Dikirim</span>
                            <span class="text-xs" x-text="counts.dikirim">{{ $ordersCol->where('status', 'dikirim')->count() }}</span>
                        </button>
                        <button @click="activeTab = 'selesai'"
                                :class="activeTab === 'selesai' ? 'bg-[#201A17] text-white font-semibold' : 'bg-stone-100 hover:bg-stone-200 text-stone-700 font-medium'"
                                class="flex items-center gap-1.5 rounded-full px-3.5 py-1.5 transition whitespace-nowrap">
                            <span>Selesai</span>
                            <span class="text-xs" x-text="counts.selesai">{{ $ordersCol->where('status', 'selesai')->count() }}</span>
                        </button>
                        <button @click="activeTab = 'dibatalkan'"
                                :class="activeTab === 'dibatalkan' ? 'bg-[#201A17] text-white font-semibold' : 'bg-stone-100 hover:bg-stone-200 text-stone-700 font-medium'"
                                class="flex items-center gap-1.5 rounded-full px-3.5 py-1.5 transition whitespace-nowrap">
                            <span>Dibatalkan</span>
                            <span class="text-xs" x-text="counts.dibatalkan">{{ $ordersCol->where('status', 'dibatalkan')->count() }}</span>
                        </button>
                    </div>

                    {{-- Daftar Kartu Pesanan --}}
                    <div class="space-y-4">
                        <template x-for="order in filteredOrders" :key="order.id">
                            <div class="space-y-4 rounded-3xl border border-[#ECE4D8] bg-white p-5 shadow-xs sm:p-6 transition hover:border-[#DECDB8]">
                                {{-- Header Kartu: Kode Pesanan, Tanggal, Resi / Penerima, Status Badge --}}
                                <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                                    <div class="flex flex-wrap items-center gap-2 text-stone-500">
                                        <button @click="copyText(order.id)" class="font-bold text-stone-900 hover:underline" title="Salin nomor pesanan">
                                            #<span x-text="order.id"></span>
                                        </button>
                                        <span>•</span>
                                        <span x-text="order.tanggal"></span>

                                        {{-- Resi Info (if shipped) --}}
                                        <template x-if="order.status === 'dikirim' && order.noResi">
                                            <div class="flex items-center gap-1.5">
                                                <span>•</span>
                                                <span>Resi: <span class="font-semibold text-stone-800" x-text="order.noResi"></span></span>
                                                <button @click="copyText(order.noResi)" class="text-stone-400 hover:text-stone-700" title="Salin nomor resi">
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                                </button>
                                            </div>
                                        </template>

                                        {{-- Diterima Oleh (if finished) --}}
                                        <template x-if="order.status === 'selesai' && order.penerima">
                                            <div class="flex items-center gap-1.5">
                                                <span>•</span>
                                                <svg class="h-3.5 w-3.5 text-stone-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                                <span class="text-stone-700 font-medium" x-text="order.penerima.includes('Diterima oleh') ? order.penerima : 'Diterima oleh ' + order.penerima"></span>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Status Pill --}}
                                    <div>
                                        <template x-if="order.status === 'menunggu_pembayaran'">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FDEEE8] px-3 py-1 text-xs font-semibold text-[#B84A39]">
                                                <span class="h-1.5 w-1.5 rounded-full bg-[#B84A39]"></span>
                                                <span>Menunggu Pembayaran</span>
                                            </span>
                                        </template>
                                        <template x-if="order.status === 'menunggu_diproses'">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 border border-blue-200/80 px-3 py-1 text-xs font-semibold text-blue-800">
                                                <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                                                <span>Menunggu Diproses</span>
                                            </span>
                                        </template>
                                        <template x-if="order.status === 'diproses'">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 border border-amber-200/80 px-3 py-1 text-xs font-semibold text-amber-900">
                                                <span class="h-1.5 w-1.5 rounded-full bg-amber-700"></span>
                                                <span>Diproses</span>
                                            </span>
                                        </template>
                                        <template x-if="order.status === 'dikirim'">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-stone-700">
                                                <span class="h-1.5 w-1.5 rounded-full bg-stone-600"></span>
                                                <span>Dikirim</span>
                                            </span>
                                        </template>
                                        <template x-if="order.status === 'selesai'">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#201A17] px-3 py-1 text-xs font-semibold text-white">
                                                <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                                                <span>Selesai</span>
                                            </span>
                                        </template>
                                        <template x-if="order.status === 'dibatalkan'">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 border border-rose-200/80 px-3 py-1 text-xs font-semibold text-rose-700">
                                                <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                                <span>Dibatalkan</span>
                                            </span>
                                        </template>
                                    </div>
                                </div>

                                {{-- Isi Kartu: Thumbnail, Tag Kategori, Judul, Varian, Total Belanja --}}
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-4">
                                        <img :src="order.gambar"
                                             :alt="order.nama"
                                             class="h-20 w-20 rounded-2xl object-cover border border-[#ECE4D8] shrink-0 bg-stone-100 shadow-2xs">
                                        <div>
                                            {{-- Judul Produk --}}
                                            <h3 class="text-sm font-bold text-stone-900 sm:text-base leading-snug" x-text="order.nama"></h3>

                                            {{-- Varian & Extra items --}}
                                            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-stone-500">
                                                <span x-text="order.varian"></span>
                                                <template x-if="order.extraItemsText">
                                                    <span class="rounded bg-stone-100 px-1.5 py-0.5 text-[11px] font-semibold text-stone-600" x-text="order.extraItemsText"></span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Kolom Total Belanja --}}
                                    <div class="text-left sm:text-right shrink-0">
                                        <span class="text-[11px] font-medium text-stone-400 block">Total Belanja</span>
                                        <span class="text-base font-bold text-stone-900 sm:text-lg block mt-0.5" x-text="formatRupiah(order.total)"></span>
                                    </div>
                                </div>

                                {{-- In-Card Tracking Banner (Khusus Dikirim) --}}
                                <template x-if="order.status === 'dikirim'">
                                    <div class="flex items-center justify-between rounded-2xl bg-[#FAF7F2] p-3.5 border border-[#ECE4D8]/80">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-white border border-stone-200 text-stone-700 shadow-2xs shrink-0">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.25V4.875c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75" />
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="text-xs font-bold text-stone-800" x-text="'Paket dalam perjalanan via ' + (order.kurir || 'JNE Reguler')"></p>
                                                <p class="text-[11px] text-stone-500" x-text="order.noResi ? ('No. Resi: ' + order.noResi) : 'Klik Lacak Pengiriman untuk info status'"></p>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- Footer Kartu: Pesan Konfirmasi & Tombol Aksi --}}
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-stone-100">
                                    {{-- Sisi Kiri: Pesan Info/Batas/Garansi --}}
                                    <div class="text-xs">
                                        <template x-if="order.status === 'menunggu_pembayaran'">
                                            <div class="flex items-center gap-2 text-stone-600">
                                                <svg class="h-4 w-4 text-amber-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2"/></svg>
                                                <span>Batas pembayaran tersisa <strong class="text-stone-800" x-text="getBatasBayar(order)"></strong></span>
                                            </div>
                                        </template>

                                        <template x-if="order.status === 'dikirim'">
                                            <p class="text-stone-500">Konfirmasi penerimaan barang setelah pesanan Anda tiba dengan selamat.</p>
                                        </template>

                                        <template x-if="order.status === 'selesai'">
                                            <div class="flex items-center gap-2 text-stone-600">
                                                <svg class="h-4 w-4 text-stone-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                                                <span>Garansi 100% batik asli dan jahitan rapi</span>
                                            </div>
                                        </template>

                                        <template x-if="order.status === 'menunggu_diproses'">
                                            <div class="flex items-center gap-2 text-stone-600">
                                                <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span>Pembayaran berhasil diverifikasi. Pesanan sedang menunggu diproses oleh penjual.</span>
                                            </div>
                                        </template>

                                        <template x-if="order.status === 'diproses'">
                                            <p class="text-stone-500">Pesanan sedang dipersiapkan dan dikemas.</p>
                                        </template>

                                        <template x-if="order.status === 'dibatalkan'">
                                            <div class="flex items-center gap-2 text-stone-500">
                                                <svg class="h-4 w-4 text-rose-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 9l-6 6m0-6l6 6"/></svg>
                                                <span>Pesanan telah dibatalkan</span>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Sisi Kanan: Tombol Aksi --}}
                                    <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
                                        {{-- Tombol Lihat Detail (Navigasi ke Halaman Penuh Detail Pesanan) --}}
                                        <a :href="'{{ url('/pesanan') }}/' + (order.id || order.dbId)"
                                           class="inline-flex items-center gap-1.5 rounded-xl bg-[#F5EDE1] px-4 py-2 text-xs font-semibold text-stone-800 transition hover:bg-[#EFE4D5]">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                            <span>Lihat Detail</span>
                                        </a>

                                        {{-- Tombol Status Menunggu Pembayaran -> Batalkan & Bayar Sekarang --}}
                                        <template x-if="order.status === 'menunggu_pembayaran'">
                                            <div class="flex items-center gap-2">
                                                <form :action="'{{ url('/pesanan') }}/' + (order.dbId || order.id) + '/batal'" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            class="inline-flex items-center gap-1 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-semibold text-stone-600 transition hover:bg-stone-50 hover:text-rose-600">
                                                        <span>Batalkan</span>
                                                    </button>
                                                </form>
                                                <a :href="'{{ url('/pembayaran') }}/' + order.id"
                                                   class="inline-flex items-center gap-1.5 rounded-xl bg-[#201A17] px-4 py-2 text-xs font-semibold text-white shadow-2xs transition hover:bg-stone-800">
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/>
                                                    </svg>
                                                    <span>Bayar Sekarang</span>
                                                </a>
                                            </div>
                                        </template>

                                        {{-- Tombol Status Dibatalkan -> Beli Lagi --}}
                                        <template x-if="order.status === 'dibatalkan'">
                                            <a href="{{ route('koleksi.index') }}"
                                               class="inline-flex items-center gap-1.5 rounded-xl bg-[#F5EDE1] px-4 py-2 text-xs font-semibold text-stone-800 transition hover:bg-[#EFE4D5]">
                                                <span>Beli Lagi</span>
                                            </a>
                                        </template>

                                        {{-- Tombol Status Dikirim -> Lacak Pengiriman & Pesanan Diterima --}}
                                        <template x-if="order.status === 'dikirim'">
                                            <div class="flex items-center gap-2">
                                                <template x-if="order.courierTrackUrl">
                                                    <a :href="order.courierTrackUrl"
                                                       target="_blank"
                                                       rel="noopener noreferrer"
                                                       class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-semibold text-stone-700 transition hover:bg-stone-50">
                                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                                                        </svg>
                                                        <span>Lacak Pengiriman</span>
                                                    </a>
                                                </template>
                                                <template x-if="!order.courierTrackUrl">
                                                    <button @click="openTracking(order)"
                                                            type="button"
                                                            class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-semibold text-stone-700 transition hover:bg-stone-50">
                                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
                                                        </svg>
                                                        <span>Lacak Pengiriman</span>
                                                    </button>
                                                </template>
                                                <form :action="'{{ url('/pesanan') }}/' + (order.dbId || order.id) + '/terima'"
                                                      method="POST"
                                                      onsubmit="return confirm('Konfirmasi bahwa Anda telah menerima paket pesanan ini dengan baik?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            class="inline-flex items-center gap-1.5 rounded-xl bg-[#201A17] px-4 py-2 text-xs font-semibold text-white shadow-2xs transition hover:bg-stone-800">
                                                        <svg class="h-3.5 w-3.5 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                                                        </svg>
                                                        <span>Pesanan Diterima</span>
                                                    </button>
                                                </form>
                                            </div>
                                        </template>

                                        {{-- Tombol Status Selesai -> Beli Lagi & Berikan Ulasan --}}
                                        <template x-if="order.status === 'selesai'">
                                            <div class="flex items-center gap-2">
                                                <a href="{{ route('koleksi.index') }}"
                                                   class="inline-flex items-center gap-1.5 rounded-xl bg-[#F5EDE1] px-4 py-2 text-xs font-semibold text-stone-800 transition hover:bg-[#EFE4D5]">
                                                    <span>Beli Lagi</span>
                                                </a>
                                                <button @click="openReview(order, order.items[0])"
                                                        type="button"
                                                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#201A17] px-4 py-2 text-xs font-semibold text-white shadow-2xs transition hover:bg-stone-800">
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/>
                                                    </svg>
                                                    <span>Berikan Ulasan</span>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- Empty State jika belum ada pesanan atau filter tidak menemukan pesanan --}}
                        <div x-cloak x-show="filteredOrders.length === 0"
                             class="rounded-3xl border border-[#ECE4D8] bg-white p-10 text-center shadow-xs sm:p-12">
                            <template x-if="orders.length === 0">
                                <div class="mx-auto max-w-md py-4">
                                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#F5EDE1] text-stone-700">
                                        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25c-.669 0-1.189-.578-1.119-1.243l1.263-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                        </svg>
                                    </div>
                                    <h3 class="text-base font-bold text-stone-900 sm:text-lg">Belum Ada Riwayat Pesanan</h3>
                                    <p class="mt-1.5 text-xs text-stone-500 sm:text-sm">Anda belum pernah melakukan pemesanan batik. Jelajahi katalog koleksi kami dan temukan busana favorit Anda.</p>
                                    <a href="{{ route('koleksi.index') }}" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#201A17] px-5 py-2.5 text-xs font-semibold text-white shadow-2xs hover:bg-stone-800 transition">
                                        <span>Mulai Belanja</span>
                                    </a>
                                </div>
                            </template>
                            <template x-if="orders.length > 0">
                                <div>
                                    <p class="text-sm font-semibold text-stone-700">Tidak ada pesanan pada status ini</p>
                                    <p class="mt-1 text-xs text-stone-500">Silakan pilih tab filter status lainnya.</p>
                                    <button @click="activeTab = 'semua'" class="mt-4 rounded-xl bg-[#201A17] px-4 py-2 text-xs font-semibold text-white">Lihat Semua Pesanan</button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================= MODAL: DETAIL PESANAN ================= --}}
        <div x-cloak x-show="detailModalOpen"
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">

                <div x-show="detailModalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="detailModalOpen = false"
                     class="fixed inset-0 bg-stone-900/60 backdrop-blur-xs transition-opacity"
                     aria-hidden="true"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="detailModalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-stone-200"
                     @click.stop>

                    <div class="px-6 py-5 bg-[#FAF7F2] border-b border-[#ECE4D8] flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-stone-900">
                                Detail Pesanan
                            </h3>
                            <div class="flex items-center gap-2 mt-0.5">
                                <span class="text-xs text-stone-500 font-mono" x-text="selectedOrder ? '#' + selectedOrder.id : ''"></span>
                                <button @click="copyText(selectedOrder.id)" type="button" class="text-stone-400 hover:text-stone-700 transition" title="Salin Kode Pesanan">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                </button>
                            </div>
                        </div>
                        <button @click="detailModalOpen = false" class="p-1.5 text-stone-400 hover:text-stone-700 rounded-lg hover:bg-stone-200/50">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="p-6 max-h-[70vh] overflow-y-auto space-y-6">
                        <template x-if="selectedOrder">
                            <div>
                                <!-- Status & Tanggal Pemesanan -->
                                <div class="flex items-center justify-between p-4 rounded-xl bg-stone-50 border border-stone-200">
                                    <div>
                                        <span class="text-xs text-stone-500 block">Status Transaksi</span>
                                        <span :class="selectedOrder.statusBadgeClass" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold border mt-1">
                                            <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                            <span x-text="selectedOrder.statusLabel"></span>
                                        </span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-xs text-stone-500 block">Tanggal Pemesanan</span>
                                        <span class="text-xs font-semibold text-stone-800" x-text="selectedOrder.tanggal"></span>
                                    </div>
                                </div>

                                <!-- Item Pesanan -->
                                <div class="mt-6">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-stone-400 mb-3">Item Pesanan</h4>
                                    <div class="space-y-3">
                                        <template x-for="(item, idx) in selectedOrder.items" :key="idx">
                                            <div class="flex items-center gap-3 p-3 rounded-xl border border-stone-100 bg-white">
                                                <img :src="item.gambar" :alt="item.nama" class="w-14 h-14 rounded-lg object-cover border border-stone-200 shrink-0 bg-stone-50">
                                                <div class="flex-1 min-w-0">
                                                    <h5 class="text-xs sm:text-sm font-bold text-stone-900 truncate" x-text="item.cleanNama || item.nama"></h5>
                                                    <p class="text-[11px] text-stone-500" x-text="item.varian"></p>
                                                    <p class="text-xs text-stone-700 mt-0.5"><span x-text="item.qty"></span> x <span x-text="formatRupiah(item.harga)"></span></p>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <span class="font-bold text-xs sm:text-sm text-stone-900" x-text="formatRupiah(item.harga * item.qty)"></span>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- Alamat Pengiriman & Kurir/Pembayaran -->
                                <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-stone-100 pt-4 text-xs">
                                    <div>
                                        <span class="font-bold text-stone-400 uppercase tracking-wider block mb-1">Alamat Penerima</span>
                                        <p class="font-bold text-stone-900" x-text="selectedOrder.penerima + (selectedOrder.telepon ? ' (' + selectedOrder.telepon + ')' : '')"></p>
                                        <p class="text-stone-600 mt-1 leading-relaxed" x-text="selectedOrder.alamat"></p>
                                    </div>
                                    <div>
                                        <span class="font-bold text-stone-400 uppercase tracking-wider block mb-1">Pengiriman & Pembayaran</span>
                                        <p class="text-stone-700">Kurir: <strong class="text-stone-900" x-text="selectedOrder.kurir"></strong></p>
                                        <template x-if="selectedOrder.noResi">
                                            <p class="text-stone-700 mt-0.5">No. Resi: <strong class="font-mono text-stone-900" x-text="selectedOrder.noResi"></strong></p>
                                        </template>
                                        <p class="text-stone-700 mt-1">Metode: <strong class="text-stone-900" x-text="selectedOrder.metodePembayaran"></strong></p>
                                    </div>
                                </div>

                                <!-- Rincian Pembayaran (Payment Breakdown) -->
                                <div class="mt-6 border-t border-stone-200 pt-4 space-y-2 text-xs">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-stone-400 mb-2">Rincian Pembayaran</h4>
                                    <div class="flex justify-between text-stone-600">
                                        <span>Subtotal Produk</span>
                                        <span class="font-medium text-stone-900" x-text="formatRupiah(selectedOrder.subtotal)"></span>
                                    </div>
                                    <div class="flex justify-between text-stone-600">
                                        <span>Ongkos Kirim</span>
                                        <span class="font-medium text-stone-900" x-text="formatRupiah(selectedOrder.ongkir)"></span>
                                    </div>
                                    <template x-if="selectedOrder.diskon > 0">
                                        <div class="flex justify-between text-emerald-700">
                                            <span>Diskon Voucher</span>
                                            <span class="font-medium" x-text="'- ' + formatRupiah(selectedOrder.diskon)"></span>
                                        </div>
                                    </template>
                                    <div class="flex justify-between text-sm font-bold text-stone-900 pt-2 border-t border-stone-200">
                                        <span>Total Pembayaran</span>
                                        <span class="text-base text-stone-900" x-text="formatRupiah(selectedOrder.total)"></span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 bg-stone-50 border-t border-stone-200 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <button @click="showToast('Mengunduh faktur invoice PDF...')"
                                    type="button"
                                    class="text-xs font-semibold text-stone-700 hover:text-stone-900 flex items-center gap-1.5 transition">
                                <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Cetak / Unduh Invoice</span>
                            </button>
                            <template x-if="selectedOrder && selectedOrder.status === 'menunggu_pembayaran'">
                                <a :href="'{{ url('/pembayaran') }}/' + selectedOrder.id"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-[#B58742] hover:bg-[#966E33] rounded-xl transition shadow-xs">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/>
                                    </svg>
                                    <span>Bayar Sekarang</span>
                                </a>
                            </template>
                        </div>
                        <button @click="detailModalOpen = false"
                                type="button"
                                class="px-5 py-2 text-xs font-semibold text-white bg-[#201A17] hover:bg-stone-800 rounded-xl transition shadow-xs">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================= MODAL: TRACKING PENGIRIMAN ================= --}}
        <div x-cloak x-show="trackingModalOpen"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">
            <div class="fixed inset-0 bg-black/50 backdrop-blur-xs" @click="trackingModalOpen = false"></div>

            <div class="relative w-full max-w-md rounded-3xl border border-[#ECE4D8] bg-white p-6 shadow-2xl sm:p-8"
                 @click.stop>
                <div class="flex items-center justify-between border-b border-stone-100 pb-4">
                    <div>
                        <h3 class="text-lg font-bold text-stone-900">Lacak Pengiriman</h3>
                        <p class="text-xs text-stone-500 font-mono mt-0.5" x-text="selectedOrder ? '#' + selectedOrder.id : ''"></p>
                    </div>
                    <button @click="trackingModalOpen = false" class="rounded-full p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <template x-if="selectedOrder">
                    <div class="mt-5 space-y-5">
                        <div class="rounded-2xl bg-[#FAF7F2] p-4 space-y-3 text-xs">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <span class="text-stone-500 block">Ekspedisi / Kurir:</span>
                                    <span class="font-bold text-stone-900 text-sm" x-text="selectedOrder.kurir"></span>
                                </div>
                                <div class="text-right">
                                    <span class="text-stone-500 block">Nomor Resi:</span>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <span class="font-mono font-bold text-stone-900 text-sm" x-text="selectedOrder.noResi || 'Belum tersedia'"></span>
                                        <template x-if="selectedOrder.noResi">
                                            <button type="button" @click="copyText(selectedOrder.noResi)" class="text-stone-400 hover:text-stone-700" title="Salin Nomor Resi">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <template x-if="selectedOrder.courierTrackUrl">
                                <div class="pt-2 border-t border-stone-200/70 flex items-center justify-between gap-2">
                                    <span class="text-[11px] text-stone-500">Cek posisi paket langsung di ekspedisi:</span>
                                    <a :href="selectedOrder.courierTrackUrl"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1 rounded-lg bg-[#201A17] hover:bg-stone-800 px-3 py-1.5 text-[11px] font-semibold text-white transition">
                                        <span>Lacak di Situs Kurir</span>
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                    </a>
                                </div>
                            </template>
                        </div>

                        {{-- Timeline Pelacakan Berbasis Status Pesanan --}}
                        <div class="relative pl-6 space-y-5 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-stone-200 text-xs">
                            <div class="relative flex items-start gap-4">
                                <div class="absolute -left-6 top-1 h-3.5 w-3.5 rounded-full bg-emerald-600 border-2 border-white"></div>
                                <div>
                                    <p class="font-bold text-stone-900">Pesanan Dibuat</p>
                                    <p class="text-stone-500 mt-0.5" x-text="selectedOrder.tanggal"></p>
                                </div>
                            </div>

                            <div class="relative flex items-start gap-4">
                                <div class="absolute -left-6 top-1 h-3.5 w-3.5 rounded-full border-2 border-white"
                                     :class="['menunggu_diproses', 'diproses', 'dikirim', 'selesai'].includes(selectedOrder.status) ? 'bg-emerald-600' : 'bg-stone-300'"></div>
                                <div>
                                    <p class="font-bold" :class="['menunggu_diproses', 'diproses', 'dikirim', 'selesai'].includes(selectedOrder.status) ? 'text-stone-900' : 'text-stone-400'">Pembayaran Terverifikasi</p>
                                    <p class="text-stone-500 mt-0.5" x-text="['menunggu_diproses', 'diproses', 'dikirim', 'selesai'].includes(selectedOrder.status) ? 'Pembayaran telah diterima sistem' : 'Menunggu penyelesaian pembayaran'"></p>
                                </div>
                            </div>

                            <div class="relative flex items-start gap-4">
                                <div class="absolute -left-6 top-1 h-3.5 w-3.5 rounded-full border-2 border-white"
                                     :class="['diproses', 'dikirim', 'selesai'].includes(selectedOrder.status) ? 'bg-emerald-600' : 'bg-stone-300'"></div>
                                <div>
                                    <p class="font-bold" :class="['diproses', 'dikirim', 'selesai'].includes(selectedOrder.status) ? 'text-stone-900' : 'text-stone-400'">Pesanan Dikemas</p>
                                    <p class="text-stone-500 mt-0.5" x-text="['diproses', 'dikirim', 'selesai'].includes(selectedOrder.status) ? 'Pesanan disiapkan dan dikemas oleh penjual' : 'Menunggu proses pengemasan'"></p>
                                </div>
                            </div>

                            <div class="relative flex items-start gap-4">
                                <div class="absolute -left-6 top-1 h-3.5 w-3.5 rounded-full border-2 border-white"
                                     :class="selectedOrder.status === 'dikirim' ? 'bg-amber-600 ring-4 ring-amber-100' : (selectedOrder.status === 'selesai' ? 'bg-emerald-600' : 'bg-stone-300')"></div>
                                <div>
                                    <p class="font-bold" :class="selectedOrder.status === 'dikirim' ? 'text-amber-900' : (selectedOrder.status === 'selesai' ? 'text-stone-900' : 'text-stone-400')">Dikirim ke Ekspedisi</p>
                                    <p class="text-stone-500 mt-0.5" x-text="['dikirim', 'selesai'].includes(selectedOrder.status) ? ('Diserahkan ke ' + selectedOrder.kurir + (selectedOrder.tanggalKirim ? ' (' + selectedOrder.tanggalKirim + ')' : '')) : 'Menunggu penyerahan ke kurir'"></p>
                                </div>
                            </div>

                            <div class="relative flex items-start gap-4">
                                <div class="absolute -left-6 top-1 h-3.5 w-3.5 rounded-full border-2 border-white"
                                     :class="selectedOrder.status === 'selesai' ? 'bg-emerald-600' : 'bg-stone-300'"></div>
                                <div>
                                    <p class="font-bold" :class="selectedOrder.status === 'selesai' ? 'text-stone-900' : 'text-stone-400'">Pesanan Diterima</p>
                                    <p class="text-stone-500 mt-0.5" x-text="selectedOrder.status === 'selesai' ? 'Paket telah diterima oleh pembeli' : 'Menunggu konfirmasi penerimaan paket'"></p>
                                </div>
                            </div>
                        </div>

                        {{-- Tombol Konfirmasi Pesanan Diterima di Modal Tracking --}}
                        <template x-if="selectedOrder.status === 'dikirim'">
                            <div class="pt-3 border-t border-stone-100">
                                <form :action="'{{ url('/pesanan') }}/' + (selectedOrder.dbId || selectedOrder.id) + '/terima'"
                                      method="POST"
                                      onsubmit="return confirm('Konfirmasi bahwa Anda telah menerima paket pesanan ini dengan baik?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#201A17] px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-stone-800">
                                        <svg class="h-4 w-4 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                                        </svg>
                                        <span>Konfirmasi Pesanan Diterima</span>
                                    </button>
                                </form>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>

        {{-- ================= MODAL: BERIKAN ULASAN ================= --}}
        <div x-cloak x-show="reviewModalOpen"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">
            <div class="fixed inset-0 bg-black/50 backdrop-blur-xs" @click="closeReviewModal()"></div>

            <div class="relative w-full max-w-2xl rounded-3xl border border-[#ECE4D8] bg-white p-6 shadow-2xl sm:p-8 max-h-[90vh] overflow-y-auto"
                 @click.stop>
                <div class="flex items-center justify-between border-b border-stone-100 pb-4">
                    <div>
                        <h3 class="text-lg font-bold text-stone-900">Berikan Ulasan Produk</h3>
                        <p class="text-xs text-stone-500 mt-0.5">Ulasan hanya bisa dikirim untuk pesanan <span class="font-semibold">Selesai</span>. Satu produk = satu ulasan per pesanan.</p>
                        <p class="text-[11px] text-stone-400 font-mono mt-1" x-text="reviewOrder ? '#' + reviewOrder.id : ''"></p>
                    </div>
                    <button @click="closeReviewModal()" class="rounded-full p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <template x-if="reviewOrder">
                    <div class="mt-5 space-y-4">
                        <template x-for="item in reviewOrder.items" :key="item.produk_id">
                            <div class="rounded-2xl border border-stone-100 p-4">
                                <div class="flex items-start gap-3">
                                    <img :src="item.gambar" :alt="item.nama" class="h-14 w-14 rounded-xl object-cover bg-stone-100 border border-stone-100 shrink-0">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <p class="font-bold text-stone-900 text-sm" x-text="item.nama"></p>
                                            <template x-if="item.reviewed">
                                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 border border-emerald-200">Sudah diulas</span>
                                            </template>
                                        </div>
                                        <p class="text-[11px] text-stone-500" x-text="item.qty + ' barang'"></p>
                                    </div>
                                </div>

                                <template x-if="item.reviewed">
                                    <div class="mt-3 rounded-xl bg-stone-50 p-3 text-xs text-stone-600">
                                        <div class="text-amber-500 text-sm mb-1">
                                            <template x-for="s in [1,2,3,4,5]" :key="s"><svg :class="s <= (item.review?.rating || 0) ? 'text-amber-500 fill-current' : 'text-stone-300 fill-current'" class="w-3.5 h-3.5 inline-block" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg></template>
                                        </div>
                                        <p x-text="item.review?.comment || ''"></p>
                                        <template x-if="item.review?.tags && item.review.tags.length > 0">
                                            <div class="mt-2 flex flex-wrap gap-1.5">
                                                <template x-for="t in item.review.tags" :key="t">
                                                    <span class="inline-flex items-center rounded-lg bg-[#FAF4EE] border border-[#ECE4D8] px-2 py-0.5 text-[10px] font-semibold text-[#8C6226]" x-text="t"></span>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="!item.reviewed && !reviewDrafts[item.produk_id]">
                                    <button @click="openReview(reviewOrder, item)"
                                            type="button"
                                            class="mt-3 w-full rounded-xl bg-[#201A17] px-4 py-2 text-xs font-semibold text-white hover:bg-stone-800">
                                        <span>Beri Ulasan</span>
                                    </button>
                                </template>

                                <template x-if="!item.reviewed && reviewDrafts[item.produk_id]">
                                    <div class="mt-3 space-y-3">
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-400 mb-1.5">Penilaian</label>
                                            <div class="flex items-center gap-1">
                                                <template x-for="star in [1,2,3,4,5]" :key="star">
                                                    <button type="button" @click="reviewDrafts[item.produk_id].rating = star" class="p-0.5 focus:outline-none">
                                                        <svg class="h-6 w-6 transition" :class="star <= reviewDrafts[item.produk_id].rating ? 'text-amber-400 fill-amber-400' : 'text-stone-300 fill-none'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/>
                                                        </svg>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="flex items-center justify-between mb-1.5">
                                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500">Kesan yang paling Anda sukai</label>
                                                <span class="text-[10px] text-stone-400">Pilih kesan yang sesuai</span>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                <template x-for="tag in reviewTags" :key="tag">
                                                    <button type="button"
                                                            @click="toggleReviewTag(item.produk_id, tag)"
                                                            class="rounded-xl px-3 py-1.5 text-xs font-medium transition cursor-pointer flex items-center gap-1.5"
                                                            :class="(reviewDrafts[item.produk_id].tags || []).includes(tag)
                                                                ? 'bg-[#201A17] text-white shadow-xs'
                                                                : 'bg-[#FAF4EE] text-stone-700 hover:bg-[#F2EAE0] border border-[#ECE4D8]'">
                                                        <template x-if="(reviewDrafts[item.produk_id].tags || []).includes(tag)">
                                                            <svg class="w-3.5 h-3.5 text-[#E5C38E]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                                        </template>
                                                        <span x-text="tag"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-400 mb-1">Komentar</label>
                                            <textarea x-model="reviewDrafts[item.produk_id].comment" rows="3" placeholder="Bagikan pengalaman Anda tentang produk ini..."
                                                      class="w-full rounded-xl border border-stone-200 bg-white p-3 text-sm focus:border-stone-400 focus:outline-none"></textarea>
                                        </div>
                                        <div>
                                            <div class="flex items-center justify-between mb-1.5">
                                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-400">Media Produk (opsional)</label>
                                                <span class="text-[11px] text-stone-400 font-medium" x-text="(reviewDrafts[item.produk_id].photos ? reviewDrafts[item.produk_id].photos.length : 0) + '/3 Terunggah'"></span>
                                            </div>
                                            
                                            <!-- Preview & Tombol Unggah Foto -->
                                            <div class="flex flex-wrap items-center gap-2.5 mt-1">
                                                <!-- Preview Thumbnails -->
                                                <template x-for="(previewUrl, photoIdx) in (reviewDrafts[item.produk_id].photoPreviews || [])" :key="photoIdx">
                                                    <div class="relative h-16 w-16 rounded-xl border border-stone-200 overflow-hidden group bg-stone-50 shrink-0">
                                                        <img :src="previewUrl" alt="Preview foto ulasan" class="h-full w-full object-cover">
                                                        <button type="button"
                                                                @click.stop="removeReviewPhoto(item.produk_id, photoIdx)"
                                                                class="absolute top-1 right-1 h-5 w-5 rounded-full bg-stone-900/80 hover:bg-stone-900 text-white flex items-center justify-center transition shadow-xs"
                                                                title="Hapus foto">
                                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                                        </button>
                                                    </div>
                                                </template>

                                                <!-- Tombol Tambah Foto (maks 3) -->
                                                <template x-if="!reviewDrafts[item.produk_id].photos || reviewDrafts[item.produk_id].photos.length < 3">
                                                    <label class="h-16 w-16 flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-stone-200 hover:border-stone-400 hover:bg-stone-50 cursor-pointer transition text-stone-400 hover:text-stone-600 shrink-0">
                                                        <svg class="h-5 w-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                                        </svg>
                                                        <span class="text-[9px] font-semibold leading-none">Foto</span>
                                                        <input type="file"
                                                               accept="image/jpeg,image/png,image/webp"
                                                               multiple
                                                               @change="addReviewPhotos(item.produk_id, $event)"
                                                               class="sr-only">
                                                    </label>
                                                </template>
                                            </div>
                                            <p class="text-[10px] text-stone-400 mt-1.5">
                                                Maksimal 3 foto kain & produk riil (JPG, PNG, atau WebP, maks. 5 MB/foto).
                                            </p>
                                        </div>
                                        <p x-show="reviewDrafts[item.produk_id].error" x-text="reviewDrafts[item.produk_id].error" class="text-xs text-rose-600"></p>
                                        <div class="flex justify-end">
                                            <button @click="submitItemReview(item)" :disabled="reviewDrafts[item.produk_id].submitting" type="button" class="rounded-xl bg-[#201A17] px-4 py-2 text-xs font-semibold text-white hover:bg-stone-800 disabled:opacity-60">
                                                <span x-show="!reviewDrafts[item.produk_id].submitting">Kirim Ulasan Produk Ini</span>
                                                <span x-show="reviewDrafts[item.produk_id].submitting">Mengirim...</span>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <div class="flex items-center justify-end gap-3 pt-2 border-t border-stone-100">
                            <button @click="closeReviewModal()" type="button" class="rounded-xl px-4 py-2 text-xs font-semibold text-stone-600 hover:bg-stone-100">Tutup</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <script>
        function pesananPage() {
            return {
                activeTab: 'semua',
                searchQuery: '',
                trackingModalOpen: false,
                detailModalOpen: false,
                reviewModalOpen: false,
                selectedOrder: null,
                reviewOrder: null,
                reviewItem: null,
                reviewDrafts: {},
                reviewTags: [
                    'Kualitas bahan sangat baik',
                    'Jahitan rapi',
                    'Warna sesuai foto',
                    'Ukuran pas di badan',
                    'Pengiriman cepat',
                    'Kemasan ramah lingkungan'
                ],
                orders: @json($ordersData),
                nowTime: Date.now(),

                init() {
                    setInterval(() => {
                        this.nowTime = Date.now();
                    }, 1000);
                },

                getBatasBayar(order) {
                    if (!order.deadlineTimestamp) {
                        return order.batasBayarText || 'Waktu pembayaran telah habis';
                    }
                    const diff = Math.floor((order.deadlineTimestamp - this.nowTime) / 1000);
                    if (diff <= 0) {
                        return 'Waktu pembayaran telah habis';
                    }
                    const hours = Math.floor(diff / 3600);
                    const minutes = Math.floor((diff % 3600) / 60);
                    const seconds = diff % 60;
                    if (hours > 0) {
                        return `${String(hours).padStart(2, '0')} jam ${String(minutes).padStart(2, '0')} menit`;
                    }
                    return `${String(minutes).padStart(2, '0')} menit ${String(seconds).padStart(2, '0')} detik`;
                },

                get filteredOrders() {
                    return this.orders.filter(order => {
                        const matchTab = (this.activeTab === 'semua') || (order.status === this.activeTab);
                        const q = this.searchQuery.trim().toLowerCase();
                        if (!q) return matchTab;
                        const matchId = (order.id || '').toLowerCase().includes(q);
                        const matchName = (order.nama || '').toLowerCase().includes(q);
                        return matchTab && (matchId || matchName);
                    });
                },

                get counts() {
                    return {
                        semua: this.orders.length,
                        menunggu_pembayaran: this.orders.filter(o => o.status === 'menunggu_pembayaran').length,
                        menunggu_diproses: this.orders.filter(o => o.status === 'menunggu_diproses').length,
                        diproses: this.orders.filter(o => o.status === 'diproses').length,
                        dikirim: this.orders.filter(o => o.status === 'dikirim').length,
                        selesai: this.orders.filter(o => o.status === 'selesai').length,
                        dibatalkan: this.orders.filter(o => o.status === 'dibatalkan').length
                    };
                },

                formatRupiah(num) {
                    return 'Rp ' + Number(num).toLocaleString('id-ID');
                },

                copyText(txt) {
                    if (!txt) return;
                    navigator.clipboard.writeText(txt);
                    window.dispatchEvent(new CustomEvent('show-toast', { detail: 'Berhasil disalin: ' + txt }));
                },

                showToast(msg) {
                    if (!msg) return;
                    window.dispatchEvent(new CustomEvent('show-toast', { detail: msg }));
                },

                openTracking(order) {
                    this.selectedOrder = order;
                    this.trackingModalOpen = true;
                },

                openDetail(order) {
                    this.selectedOrder = order;
                    this.detailModalOpen = true;
                },

                openReview(order, item) {
                    this.reviewOrder = order;
                    this.reviewItem = item;
                    this.reviewDrafts = {
                        [item.produk_id]: {
                            rating: 5,
                            comment: '',
                            tags: [],
                            photos: [],
                            photoPreviews: [],
                            submitting: false,
                            error: ''
                        }
                    };
                    this.reviewModalOpen = true;
                },

                closeReviewModal() {
                    this.reviewModalOpen = false;
                    Object.values(this.reviewDrafts || {}).forEach(draft => {
                        if (draft && Array.isArray(draft.photoPreviews)) {
                            draft.photoPreviews.forEach(url => URL.revokeObjectURL(url));
                        }
                    });
                },

                addReviewPhotos(produkId, event) {
                    const draft = this.reviewDrafts[produkId];
                    if (!draft) return;
                    if (!Array.isArray(draft.photos)) draft.photos = [];
                    if (!Array.isArray(draft.photoPreviews)) draft.photoPreviews = [];

                    const inputFiles = Array.from(event?.target?.files || []);
                    if (!inputFiles.length) return;

                    const remainingSlots = 3 - draft.photos.length;
                    if (remainingSlots <= 0) {
                        event.target.value = '';
                        return;
                    }

                    draft.error = '';
                    const toAdd = inputFiles.slice(0, remainingSlots);
                    for (const file of toAdd) {
                        if (!file.type.startsWith('image/')) {
                            draft.error = 'Hanya file gambar (JPG, PNG, WebP) yang diizinkan.';
                            continue;
                        }
                        if (file.size > 5 * 1024 * 1024) {
                            draft.error = `Ukuran foto ${file.name} melebihi 5 MB.`;
                            continue;
                        }
                        draft.photos.push(file);
                        draft.photoPreviews.push(URL.createObjectURL(file));
                    }
                    event.target.value = '';
                },

                removeReviewPhoto(produkId, photoIndex) {
                    const draft = this.reviewDrafts[produkId];
                    if (!draft || !Array.isArray(draft.photos)) return;

                    if (draft.photoPreviews && draft.photoPreviews[photoIndex]) {
                        URL.revokeObjectURL(draft.photoPreviews[photoIndex]);
                    }
                    draft.photos.splice(photoIndex, 1);
                    draft.photoPreviews.splice(photoIndex, 1);
                },

                toggleReviewTag(produkId, tag) {
                    const draft = this.reviewDrafts[produkId];
                    if (!draft) return;
                    if (!Array.isArray(draft.tags)) draft.tags = [];
                    const idx = draft.tags.indexOf(tag);
                    if (idx > -1) {
                        draft.tags.splice(idx, 1);
                    } else {
                        draft.tags.push(tag);
                    }
                },

                async submitItemReview(item) {
                    const draft = this.reviewDrafts[item.produk_id];
                    if (!draft || draft.submitting) return;
                    draft.error = '';
                    if (!draft.comment || draft.comment.trim().length < 3) {
                        draft.error = 'Komentar minimal 3 karakter.';
                        return;
                    }
                    draft.submitting = true;
                    const form = new FormData();
                    form.append('produk_id', item.produk_id);
                    form.append('order_code', this.reviewOrder.id);
                    form.append('rating', draft.rating);
                    form.append('comment', draft.comment.trim());

                    if (Array.isArray(draft.tags) && draft.tags.length > 0) {
                        draft.tags.forEach(t => {
                            form.append('tags[]', t);
                        });
                    }

                    if (Array.isArray(draft.photos) && draft.photos.length > 0) {
                        draft.photos.forEach(file => {
                            form.append('photos[]', file);
                        });
                        // Kompatibilitas field single 'image'
                        form.append('image', draft.photos[0]);
                    }

                    try {
                        const res = await fetch(@json(route('ulasan.store')), {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': @json(csrf_token()),
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: form,
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok || data.success === false) {
                            draft.error = data.message || 'Gagal mengirim ulasan. Coba lagi.';
                            return;
                        }

                        // Bebaskan memory ObjectURL
                        if (Array.isArray(draft.photoPreviews)) {
                            draft.photoPreviews.forEach(url => URL.revokeObjectURL(url));
                        }

                        item.reviewed = true;
                        item.review = {
                            rating: draft.rating,
                            comment: draft.comment.trim(),
                            tags: Array.isArray(draft.tags) ? [...draft.tags] : []
                        };
                        delete this.reviewDrafts[item.produk_id];
                        window.dispatchEvent(new CustomEvent('show-toast', { detail: data.message || 'Ulasan berhasil dikirim.' }));
                        this.reviewModalOpen = false;
                    } catch (e) {
                        draft.error = 'Tidak bisa terhubung. Periksa koneksi lalu coba lagi.';
                    } finally {
                        draft.submitting = false;
                    }
                },

                submitReview() {
                    const firstPending = (this.reviewOrder?.items || []).find(i => !i.reviewed && this.reviewDrafts[i.produk_id]);
                    if (firstPending) this.submitItemReview(firstPending);
                }
            };
        }

        document.addEventListener('alpine:init', () => {
            Alpine.data('pesananPage', pesananPage);
        });
    </script>
</x-storefront-layout>
