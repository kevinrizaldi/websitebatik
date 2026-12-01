<x-app-layout>
    <div class="space-y-8">
        {{-- HEADER BREADCRUMB & TITLE --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                {{-- Title & Subtitle --}}
                <h1 class="font-serif text-2xl sm:text-3xl font-extrabold text-[#1E1B18] tracking-tight">
                    Manajemen Pelanggan
                </h1>
                <p class="mt-1 text-xs sm:text-sm text-[#5A544E] max-w-2xl leading-relaxed">
                    Pantau daftar pelanggan terdaftar, riwayat transaksi belanja, status pesanan, dan kontak pelanggan.
                </p>
            </div>
        </div>



        {{-- SEARCH BAR --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <form action="{{ route('admin.pelanggan.index') }}" method="GET" class="flex-1 max-w-md relative">
                <input type="hidden" name="sort" value="{{ $sort }}">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="search" name="search" value="{{ $search }}" maxlength="100"
                       placeholder="Cari nama pelanggan, nomor WhatsApp, kota, atau ID Pelanggan..."
                       class="w-full rounded-2xl border border-[#E8E4DC] bg-[#FAF0E4]/30 py-2.5 pl-10 pr-4 text-xs placeholder:text-stone-400 focus:border-[#C59A53] focus:outline-none focus:ring-1 focus:ring-[#C59A53]/30 shadow-2xs">
            </form>
            <span class="rounded-full bg-[#FAF0E4] border border-[#E9DFD0] px-3.5 py-1.5 text-xs font-bold text-[#8C5E28] self-start sm:self-auto">
                Total: {{ $totalPelanggan }} Pelanggan
            </span>
        </div>

        {{-- TABLE PELANGGAN --}}
        <div class="rounded-2xl border border-[#EFECE6] bg-white shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#EFECE6] bg-[#FAF7F2]/60 text-[10px] font-bold uppercase tracking-wider text-stone-400">
                            <th class="py-3.5 px-6">ID PELANGGAN</th>
                            <th class="py-3.5 px-6">NAMA &amp; WILAYAH</th>
                            <th class="py-3.5 px-6">KONTAK &amp; SALURAN</th>
                            <th class="py-3.5 px-6 text-center">PESANAN</th>
                            <th class="py-3.5 px-6 text-right">TOTAL AKUMULASI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE6]/70">
                        @forelse ($patrons as $p)
                            <tr class="hover:bg-[#FAF7F2] transition">
                                {{-- ID PATRON --}}
                                <td class="py-4 px-6 font-mono font-bold text-[#1E1B18]">
                                    {{ $p->patron_code }}
                                </td>

                                {{-- NAMA & WILAYAH --}}
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#FAF0E4] text-[#A86544] font-extrabold text-xs">
                                            {{ $p->initials }}
                                        </div>
                                        <div>
                                            <p class="font-bold text-xs text-[#1E1B18]">{{ $p->name }}</p>
                                            <p class="text-[11px] text-stone-400 flex items-center gap-1">
                                                
                                                <span>{{ $p->city }}</span>
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                {{-- KONTAK & SALURAN --}}
                                <td class="py-4 px-6 font-mono text-[11px]">
                                    <p class="text-stone-500">{{ $p->email }}</p>
                                    <a href="https://wa.me/{{ $p->clean_phone }}" target="_blank" class="inline-flex items-center gap-1 text-[#A86544] hover:underline font-bold mt-0.5">
                                        
                                        <span>{{ $p->phone }}</span>
                                    </a>
                                </td>

                                {{-- PESANAN --}}
                                <td class="py-4 px-6 text-center">
                                    <p class="text-sm font-extrabold text-[#1E1B18]">{{ $p->orders_count }}</p>
                                    @if ($p->has_pending)
                                        <p class="text-[10px] text-[#A86544] font-bold">1 Menunggu Bayar</p>
                                    @else
                                        <p class="text-[10px] text-stone-400">Semua Selesai</p>
                                    @endif
                                </td>

                                {{-- TOTAL AKUMULASI --}}
                                <td class="py-4 px-6 text-right">
                                    <p class="text-xs font-bold text-[#1E1B18]">
                                        Rp {{ number_format($p->total_spent, 0, ',', '.') }}
                                    </p>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-xs text-stone-400">
                                    Tidak ada data pelanggan yang cocok dengan pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Table Footer --}}
            <div class="p-4 sm:p-5 border-t border-[#EFECE6] bg-[#FAF7F2]/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <span class="text-stone-500">
                    Menampilkan {{ $patrons->count() }} dari {{ $totalPelanggan }} pelanggan terdaftar
                </span>
            </div>
        </div>
    </div>
</x-app-layout>

