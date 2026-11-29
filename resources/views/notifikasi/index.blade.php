<x-storefront-layout title="Notifikasi — Hamzah Style">
    <div class="bg-white border-b border-[#ECE4D8] py-8 sm:py-10">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="text-xs font-bold text-[#B58742] uppercase tracking-wider">Aktivitas &amp; Pesanan</span>
                </div>
                <h1 class="font-serif-title text-2xl sm:text-3xl font-bold text-stone-900">
                    Notifikasi Saya
                </h1>
                <p class="text-xs sm:text-sm text-stone-600 mt-1">
                    Pantau pembaruan status pesanan busana batik dan informasi penting akun Anda.
                </p>
            </div>

            @if($unreadCount > 0)
                <form action="{{ route('notifikasi.read-all') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-semibold rounded-xl transition flex items-center gap-1.5 shadow-2xs">
                        <svg class="w-3.5 h-3.5 text-stone-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                        <span>Tandai Semua Dibaca</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        @if($notifications->isEmpty())
            <div class="bg-white rounded-3xl p-10 border border-[#ECE4D8] text-center shadow-sm">
                <div class="w-16 h-16 bg-[#FAF7F2] text-stone-400 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-[#ECE4D8]">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                </div>
                <h3 class="font-bold text-stone-900 text-base mb-1">Belum Ada Notifikasi</h3>
                <p class="text-xs text-stone-500 max-w-sm mx-auto">
                    Semua riwayat pembaruan status transaksi batik Anda akan muncul di halaman ini.
                </p>
                <div class="mt-6">
                    <a href="{{ route('koleksi.index') }}" class="px-5 py-2.5 bg-[#201A17] text-white rounded-xl text-xs font-bold hover:bg-stone-800 transition">
                        Mulai Belanja Batik
                    </a>
                </div>
            </div>
        @else
            <div class="bg-white rounded-3xl border border-[#ECE4D8] divide-y divide-stone-100 shadow-sm overflow-hidden">
                @foreach($notifications as $notif)
                    @php
                        $data = $notif->data ?? [];
                        $isUnread = $notif->read_at === null;
                        $icon = $data['icon'] ?? 'info';
                    @endphp
                    <div class="p-4 sm:p-5 transition flex items-start gap-4 {{ $isUnread ? 'bg-[#FAF7F2]/60' : 'bg-white hover:bg-stone-50/50' }}">
                        {{-- Icon Avatar --}}
                        <div class="w-10 h-10 rounded-2xl flex items-center justify-center shrink-0 border {{ $isUnread ? 'bg-amber-100/70 border-amber-200 text-amber-800' : 'bg-stone-100 border-stone-200 text-stone-600' }}">
                            @if($icon === 'payment_success')
                                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @elseif($icon === 'processing')
                                <svg class="w-5 h-5 text-amber-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                            @elseif($icon === 'shipping')
                                <svg class="w-5 h-5 text-stone-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.25V4.875c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75"/></svg>
                            @elseif($icon === 'completed')
                                <svg class="w-5 h-5 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                            @else
                                <svg class="w-5 h-5 text-stone-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
                            @endif
                        </div>

                        {{-- Notification Content --}}
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-xs sm:text-sm font-bold text-stone-900 truncate">
                                    {{ $data['title'] ?? 'Pemberitahuan Pesanan' }}
                                </h4>
                                <span class="text-[10px] text-stone-400 shrink-0">
                                    {{ $notif->created_at?->diffForHumans() }}
                                </span>
                            </div>
                            <p class="text-xs text-stone-600 mt-0.5 leading-relaxed">
                                {{ $data['message'] ?? '' }}
                            </p>
                            @if(!empty($data['status']))
                                <div class="mt-2 flex items-center gap-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider
                                        {{ $data['status'] === 'Menunggu Diproses' ? 'bg-blue-100 text-blue-800' :
                                           ($data['status'] === 'Diproses' ? 'bg-amber-100 text-amber-800' :
                                           ($data['status'] === 'Dikirim' ? 'bg-stone-200 text-stone-800' :
                                           ($data['status'] === 'Selesai' ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-100 text-stone-600'))) }}">
                                        {{ $data['status'] }}
                                    </span>
                                    <a href="{{ route('pesanan.index') }}" class="text-[11px] font-semibold text-[#B58742] hover:underline">
                                        Lihat Pesanan &rarr;
                                    </a>
                                </div>
                            @endif
                        </div>

                        {{-- Unread Dot --}}
                        @if($isUnread)
                            <div class="h-2 w-2 rounded-full bg-[#B58742] shrink-0 mt-2"></div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-storefront-layout>
