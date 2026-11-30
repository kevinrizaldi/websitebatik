<x-app-layout>
    <div class="space-y-6">

        {{-- Top Header Section --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-serif font-bold text-[#1E1B18] tracking-tight">
                    Laporan Penjualan &amp; Operasional
                </h1>
                <p class="text-sm text-[#7A7269] mt-1">
                    Rekapitulasi transaksi, produk terlaris, metode pembayaran, stok inventori, dan arsip laporan Hamzah Style.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-[#ECE5D8] text-xs font-semibold text-[#1E1B18] shadow-xs">
                    <span>Jenis:</span>
                    <strong class="font-bold text-[#1E1B18]">{{ $title }}</strong>
                </span>
                <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-[#ECE5D8] text-xs font-semibold text-[#1E1B18] shadow-xs">
                    <span>Total Baris:</span>
                    <strong class="font-bold text-[#B85D3B]">{{ $recordCount }}</strong>
                </span>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        {{-- KPI Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-[#ECE5D8] p-4 sm:p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#8C827A]">Pendapatan Bersih</p>
                <p class="mt-2 text-xl sm:text-2xl font-serif font-bold text-[#B85D3B]">
                    Rp {{ number_format((float) ($summary['total_revenue'] ?? 0), 0, ',', '.') }}
                </p>
                <p class="mt-1 text-[11px] text-[#7A7269]">Tidak termasuk pesanan batal</p>
            </div>

            <div class="bg-white rounded-2xl border border-[#ECE5D8] p-4 sm:p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#8C827A]">Total Pesanan</p>
                <p class="mt-2 text-xl sm:text-2xl font-serif font-bold text-[#1E1B18]">
                    {{ number_format((int) ($summary['total_orders'] ?? 0), 0, ',', '.') }}
                </p>
                <p class="mt-1 text-[11px] text-[#7A7269]">Tidak termasuk pesanan dibatalkan</p>
            </div>

            <div class="bg-white rounded-2xl border border-[#ECE5D8] p-4 sm:p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#8C827A]">Item Terjual</p>
                <p class="mt-2 text-xl sm:text-2xl font-serif font-bold text-[#1E1B18]">
                    {{ number_format((int) ($summary['items_sold'] ?? 0), 0, ',', '.') }}
                </p>
                <p class="mt-1 text-[11px] text-[#7A7269]">Total unit produk pesanan valid</p>
            </div>

            <div class="bg-white rounded-2xl border border-[#ECE5D8] p-4 sm:p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#8C827A]">Rata-rata Order (AOV)</p>
                <p class="mt-2 text-xl sm:text-2xl font-serif font-bold text-[#1E1B18]">
                    Rp {{ number_format((float) ($summary['average_order_value'] ?? 0), 0, ',', '.') }}
                </p>
                <p class="mt-1 text-[11px] text-[#7A7269]">Rata-rata nilai per pesanan valid</p>
            </div>
        </div>

        {{-- Filter & Export Controls Card --}}
        <div class="bg-white rounded-2xl border border-[#ECE5D8] p-5 sm:p-6 shadow-xs space-y-4">
            <form id="laporan-filter-form" action="{{ route('admin.laporan.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                <div>
                    <label for="report" class="block text-xs font-bold text-[#1E1B18] mb-1.5">Jenis Laporan</label>
                    <select name="report" id="report"
                            class="w-full py-2.5 px-3.5 rounded-xl border border-[#ECE5D8] bg-[#FAF7F2] text-xs text-[#1E1B18] font-medium focus:outline-none focus:ring-2 focus:ring-[#8C6D58] focus:bg-white transition">
                        @foreach ($reportOptions as $groupLabel => $options)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach ($options as $key => $label)
                                    <option value="{{ $key }}" @selected($reportType === $key)>{{ $label }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="start_date" class="block text-xs font-bold text-[#1E1B18] mb-1.5">Tanggal Mulai</label>
                    <input type="date" name="start_date" id="start_date" value="{{ $startDate }}" max="{{ date('Y-m-d') }}"
                           class="w-full py-2.5 px-3.5 rounded-xl border border-[#ECE5D8] bg-[#FAF7F2] text-xs text-[#1E1B18] font-medium focus:outline-none focus:ring-2 focus:ring-[#8C6D58] focus:bg-white transition">
                </div>

                <div>
                    <label for="end_date" class="block text-xs font-bold text-[#1E1B18] mb-1.5">Tanggal Akhir</label>
                    <input type="date" name="end_date" id="end_date" value="{{ $endDate }}" min="{{ $startDate }}" max="{{ date('Y-m-d') }}"
                           class="w-full py-2.5 px-3.5 rounded-xl border border-[#ECE5D8] bg-[#FAF7F2] text-xs text-[#1E1B18] font-medium focus:outline-none focus:ring-2 focus:ring-[#8C6D58] focus:bg-white transition">
                </div>

                <div>
                    <label for="status" class="block text-xs font-bold text-[#1E1B18] mb-1.5">Status Pesanan</label>
                    <select name="status" id="status"
                            class="w-full py-2.5 px-3.5 rounded-xl border border-[#ECE5D8] bg-[#FAF7F2] text-xs text-[#1E1B18] font-medium focus:outline-none focus:ring-2 focus:ring-[#8C6D58] focus:bg-white transition">
                        <option value="">Semua Status</option>
                        @foreach ($statusOptions as $statusOption)
                            <option value="{{ $statusOption }}" @selected($status === $statusOption)>{{ $statusOption }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#1E1B18] hover:bg-black text-xs font-semibold text-white transition shadow-xs w-full sm:w-auto">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Tampilkan</span>
                    </button>
                    <a href="{{ route('admin.laporan.index') }}" class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-[#D9D0C5] bg-[#FAF7F2] hover:bg-white text-xs font-semibold text-[#5A544E] transition">
                        Reset
                    </a>
                </div>
            </form>

            <div class="pt-3 border-t border-[#F3EDE6] flex flex-wrap items-center justify-between gap-3">
                <span class="text-[11px] font-bold text-[#8C827A] uppercase tracking-wider">Ekspor &amp; Cetak:</span>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.laporan.print', request()->query()) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 text-xs font-semibold transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Cetak / Simpan PDF</span>
                    </a>
                    <a href="{{ route('admin.laporan.export', array_merge(request()->query(), ['format' => 'excel'])) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Export Excel</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Tabel Data Laporan --}}
        <div class="bg-white rounded-2xl border border-[#ECE5D8] shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-[#ECE5D8] bg-[#FAF7F2] text-[10px] font-bold uppercase tracking-wider text-[#8C827A]">
                            @foreach ($columns as $column)
                                @php($colType = $column['type'] ?? 'text')
                                <th scope="col" class="py-3.5 px-5 {{ in_array($colType, ['currency', 'number'], true) ? 'text-right' : 'text-left' }}">
                                    {{ $column['label'] }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EDE6] text-[#1E1B18]">
                        @forelse ($rows as $row)
                            <tr class="hover:bg-[#FCFAF7] transition">
                                @foreach ($columns as $column)
                                    @php($value = $row[$column['key']] ?? '')
                                    @php($colType = $column['type'] ?? 'text')
                                    <td class="py-3.5 px-5 {{ in_array($colType, ['currency', 'number'], true) ? 'text-right font-semibold' : 'text-left' }} {{ $colType === 'currency' ? 'font-bold whitespace-nowrap' : '' }}">
                                        @if ($colType === 'currency')
                                            Rp {{ number_format((float) $value, 0, ',', '.') }}
                                        @elseif ($colType === 'number')
                                            {{ number_format((int) $value, 0, ',', '.') }}
                                        @else
                                            {{ $value }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($columns) }}" class="py-12 text-center text-[#7A7269]">
                                    Belum ada data untuk laporan {{ strtolower($title) }} pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($totalRevenue !== null && $recordCount > 0)
                        <tfoot class="border-t-2 border-[#ECE5D8] bg-[#FAF7F2]">
                            <tr>
                                <th colspan="{{ count($columns) - 1 }}" class="py-4 px-5 text-right text-xs font-bold text-[#1E1B18] uppercase tracking-wider">
                                    Total Pendapatan:
                                </th>
                                <th class="py-4 px-5 text-right text-base font-serif font-bold text-[#B85D3B] whitespace-nowrap">
                                    Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                                </th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        {{-- Riwayat & Arsip Laporan Tersimpan --}}
        <div class="bg-white rounded-2xl border border-[#ECE5D8] shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-[#ECE5D8] bg-[#FAF7F2] flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-serif font-bold text-[#1E1B18]">Riwayat &amp; Arsip Laporan</h2>
                    <p class="text-[11px] text-[#7A7269]">Catatan otomatis setiap kali laporan dicetak atau diekspor.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-[#ECE5D8] text-[10px] font-bold uppercase tracking-wider text-[#8C827A]">
                            <th class="py-3 px-5">Kode</th>
                            <th class="py-3 px-5">Judul Laporan</th>
                            <th class="py-3 px-5">Periode</th>
                            <th class="py-3 px-5">Format</th>
                            <th class="py-3 px-5 text-right">Baris / Order</th>
                            <th class="py-3 px-5 text-right">Total Pendapatan</th>
                            <th class="py-3 px-5">Dibuat Oleh</th>
                            <th class="py-3 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EDE6] text-[#1E1B18]">
                        @forelse ($riwayatLaporan ?? [] as $arsip)
                            <tr class="hover:bg-[#FCFAF7] transition">
                                <td class="py-3 px-5 font-mono text-[11px] text-[#7A7269]">{{ $arsip->kode_laporan }}</td>
                                <td class="py-3 px-5 font-semibold">
                                    {{ $arsip->judul }}
                                    @if ($arsip->filter_status)
                                        <span class="ml-1 inline-block px-2 py-0.5 rounded-md bg-[#FAF7F2] border border-[#ECE5D8] text-[10px] text-[#5A544E]">{{ $arsip->filter_status }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-5 text-[#5A544E]">
                                    {{ $arsip->tanggal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $arsip->tanggal_akhir?->format('d/m/Y') ?? '-' }}
                                </td>
                                <td class="py-3 px-5 uppercase text-[11px] font-bold text-[#8C6D58]">{{ $arsip->format }}</td>
                                <td class="py-3 px-5 text-right">{{ $arsip->total_baris }} / {{ $arsip->total_pesanan }}</td>
                                <td class="py-3 px-5 text-right font-bold text-[#B85D3B] whitespace-nowrap">
                                    Rp {{ number_format((float) $arsip->total_pendapatan, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-5 text-[#5A544E]">
                                    {{ $arsip->user?->name ?? 'Admin' }}
                                    <div class="text-[10px] text-[#8C827A]">{{ $arsip->created_at?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td class="py-3 px-5 text-right">
                                    <form action="{{ route('admin.laporan.destroy', $arsip) }}" method="POST" onsubmit="return confirm('Hapus riwayat laporan ini?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-semibold">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-[#7A7269]">
                                    Belum ada riwayat laporan tersimpan. Ekspor atau cetak laporan untuk mencatat riwayat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('laporan-filter-form');
            const reportSelect = document.getElementById('report');
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            const statusSelect = document.getElementById('status');

            const formatLocalDate = function(date) {
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            };

            const defaultStartForReport = function(reportType) {
                const now = new Date();
                if (reportType === 'sales_weekly') {
                    const day = now.getDay();
                    const diff = day === 0 ? -6 : 1 - day;
                    now.setDate(now.getDate() + diff);
                    return formatLocalDate(now);
                }
                if (['sales_monthly', 'transactions_detail', 'products_best_selling', 'payment_methods'].includes(reportType)) {
                    now.setDate(1);
                    return formatLocalDate(now);
                }
                if (reportType === 'sales_yearly') {
                    now.setMonth(0, 1);
                    return formatLocalDate(now);
                }
                return formatLocalDate(now);
            };

            const syncFilterState = function() {
                if (!reportSelect || !startDateInput || !endDateInput || !statusSelect) {
                    return;
                }

                const isStock = reportSelect.value === 'stock_inventory';
                [startDateInput, endDateInput, statusSelect].forEach(function(el) {
                    el.disabled = isStock;
                    el.classList.toggle('opacity-50', isStock);
                    el.classList.toggle('cursor-not-allowed', isStock);
                });
            };

            if (startDateInput && endDateInput) {
                if (startDateInput.value) {
                    endDateInput.min = startDateInput.value;
                }

                startDateInput.addEventListener('change', function() {
                    endDateInput.min = this.value;
                    if (endDateInput.value && endDateInput.value < this.value) {
                        endDateInput.value = this.value;
                    }
                });
            }

            if (reportSelect && form) {
                syncFilterState();

                reportSelect.addEventListener('change', function() {
                    const nextType = this.value;
                    syncFilterState();

                    if (nextType !== 'stock_inventory' && startDateInput && endDateInput) {
                        const nextStart = defaultStartForReport(nextType);
                        const today = formatLocalDate(new Date());
                        startDateInput.value = nextStart;
                        endDateInput.min = nextStart;
                        endDateInput.value = today;
                    }

                    form.submit();
                });
            }
        });
    </script>
</x-app-layout>
