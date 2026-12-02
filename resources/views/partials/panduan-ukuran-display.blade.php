@php
    $rawGuide = trim((string) ($panduanUkuran ?? ''));
    $sizeOrderMap = ['XS' => 1, 'S' => 2, 'M' => 3, 'L' => 4, 'XL' => 5, 'XXL' => 6, '2XL' => 6, '3XL' => 7, '4XL' => 8, '5XL' => 9, 'ALL SIZE' => 99];
    $parsedRows = [];

    if ($rawGuide !== '') {
        foreach (preg_split('/\r?\n/', $rawGuide) as $line) {
            $line = trim((string) $line);
            if ($line === '' || ! preg_match('/^([^:]+):\s*(.+)$/', $line, $m)) {
                continue;
            }
            $sizeLabel = trim($m[1]);
            $detail = trim($m[2]);
            $ld = preg_match('/LD\s+(\d+(?:[.,]\d+)?)\s*(?:cm)?/i', $detail, $lm) ? $lm[1].' cm' : '-';
            $pb = preg_match('/PB\s+(\d+(?:[.,]\d+)?)\s*(?:cm)?/i', $detail, $pm) ? $pm[1].' cm' : '-';
            $pl = preg_match('/PL\s+(\d+(?:[.,]\d+)?)\s*(?:cm)?/i', $detail, $alm) ? $alm[1].' cm' : '-';
            if ($ld === '-' && $pb === '-' && $pl === '-') {
                continue;
            }
            $parsedRows[] = [
                'size' => $sizeLabel,
                'ld' => $ld,
                'pb' => $pb,
                'pl' => $pl,
            ];
        }

        usort($parsedRows, static function (array $a, array $b) use ($sizeOrderMap): int {
            $oa = $sizeOrderMap[strtoupper(trim($a['size']))] ?? 50;
            $ob = $sizeOrderMap[strtoupper(trim($b['size']))] ?? 50;
            return $oa <=> $ob;
        });
    }

    $kainMatch = null;
    if (empty($parsedRows) && $rawGuide !== '' && preg_match('/Panjang\s+(\d+)\s*cm(?:\s*[x×]\s*Lebar\s+(\d+)\s*cm)?/i', $rawGuide, $km)) {
        $kainMatch = ['panjang' => $km[1], 'lebar' => $km[2] ?? null];
    }

    $defaultRows = [
        ['size' => 'S', 'ld' => '104 cm', 'pb' => '72 cm', 'pl' => '60 cm'],
        ['size' => 'M', 'ld' => '108 cm', 'pb' => '74 cm', 'pl' => '61 cm'],
        ['size' => 'L', 'ld' => '112 cm', 'pb' => '76 cm', 'pl' => '62 cm'],
        ['size' => 'XL', 'ld' => '116 cm', 'pb' => '78 cm', 'pl' => '63 cm'],
        ['size' => 'XXL', 'ld' => '120 cm', 'pb' => '80 cm', 'pl' => '64 cm'],
    ];

    $tableRows = ! empty($parsedRows) ? $parsedRows : ($rawGuide === '' ? $defaultRows : []);
    $showPl = empty($parsedRows) || collect($parsedRows)->contains(fn (array $r): bool => $r['pl'] !== '-');
@endphp

@if(! empty($tableRows))
    <div class="overflow-x-auto text-xs sm:text-sm">
        <div class="text-[11px] font-semibold text-stone-500 uppercase tracking-wider mb-2">Panduan Ukuran Baju (cm)</div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-stone-200 text-stone-500 font-semibold">
                    <th class="py-2.5">Ukuran</th>
                    <th class="py-2.5">Lingkar Dada</th>
                    <th class="py-2.5">Panjang Baju</th>
                    @if($showPl)
                        <th class="py-2.5">Panjang Lengan</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 text-stone-700">
                @foreach($tableRows as $row)
                    <tr>
                        <td class="py-2.5 font-bold">{{ $row['size'] }}</td>
                        <td>{{ $row['ld'] }}</td>
                        <td>{{ $row['pb'] }}</td>
                        @if($showPl)
                            <td>{{ $row['pl'] }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@elseif($kainMatch)
    <div class="overflow-x-auto text-xs sm:text-sm">
        <div class="text-[11px] font-semibold text-stone-500 uppercase tracking-wider mb-2">Dimensi Kain Batik (cm)</div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-stone-200 text-stone-500 font-semibold">
                    <th class="py-2.5">Panjang</th>
                    @if(! empty($kainMatch['lebar']))
                        <th class="py-2.5">Lebar</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 text-stone-700">
                <tr>
                    <td class="py-2.5 font-bold">{{ $kainMatch['panjang'] }} cm</td>
                    @if(! empty($kainMatch['lebar']))
                        <td>{{ $kainMatch['lebar'] }} cm</td>
                    @endif
                </tr>
            </tbody>
        </table>
    </div>
@else
    <div class="bg-[#FAF7F2] border border-[#ECE5D8] rounded-xl p-4 text-xs sm:text-sm text-stone-700 whitespace-pre-line leading-relaxed font-sans">
        {{ $rawGuide }}
    </div>
@endif

<div class="mt-4 bg-[#FAF7F2] border border-[#ECE5D8] rounded-xl px-3.5 py-2.5 text-[11px] sm:text-xs text-stone-500 flex items-center gap-2">
    <svg class="w-4 h-4 shrink-0 text-[#8C6D58]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <span>Toleransi perbedaan jahitan 1–2 cm karena proses pembuatan handmade batik pengrajin.</span>
</div>
