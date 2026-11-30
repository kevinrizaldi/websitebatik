<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
</head>
<body>
    <table>
        <thead>
            <tr>
                <th colspan="{{ count($columns) }}" style="font-size: 14px; font-weight: bold; text-align: left;">
                    {{ $title }} ({{ $startDate ?? 'Awal' }} s.d. {{ $endDate ?? 'Hari ini' }})
                </th>
            </tr>
            <tr>
                @foreach ($columns as $column)
                    <th>{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($columns as $column)
                        @php($value = $row[$column['key']] ?? '')
                        @if (is_string($value) && preg_match('/^[=+@\-\t\r]/u', $value))
                            @php($value = "'".$value)
                        @endif
                        <td>{{ $value }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) }}">Belum ada data untuk laporan ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($totalRevenue !== null && $recordCount > 0)
            <tfoot>
                <tr>
                    <th colspan="{{ count($columns) - 1 }}" style="text-align: right;">Total Pendapatan</th>
                    <th>{{ $totalRevenue }}</th>
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
