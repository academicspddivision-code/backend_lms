<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Fasilitator</title>
    <style>
        body { font-family: Helvetica, sans-serif; font-size: 9px; color: #1e293b; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        h2 { font-size: 12px; margin: 18px 0 6px; color: #4f46e5; }
        .meta { color: #64748b; margin: 0; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th { background: #eef2ff; text-align: left; }
        th, td { border: 1px solid #e2e8f0; padding: 4px 5px; vertical-align: top; }
    </style>
</head>
<body>
    <h1>Laporan Fasilitator</h1>
    <p class="meta">{{ $mentor }} · {{ $periode }} · Dicetak {{ now()->locale('id')->translatedFormat('j F Y H:i') }}</p>
    @foreach ($sections as $s)
        <h2>{{ $s['title'] }}</h2>
        <table>
            <thead><tr>@foreach ($s['header'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse ($s['rows'] as $row)
                    <tr>@foreach ($row as $v)<td>{{ $v ?? '-' }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($s['header']) }}">Tidak ada data pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach
</body>
</html>
