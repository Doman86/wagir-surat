<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    <style>
        @page { margin: 15mm 12mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #111827; }
        .kop { text-align: center; border-bottom: 2px solid #1d4ed8; padding-bottom: 6px; margin-bottom: 10px; }
        .kop h1 { font-size: 13px; margin: 0; text-transform: uppercase; }
        .kop h2 { font-size: 11px; margin: 2px 0 0; text-transform: uppercase; font-weight: normal; }
        h3 { font-size: 12px; margin: 12px 0 2px; }
        .periode { color: #4b5563; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; vertical-align: top; }
        th { background: #dbeafe; text-align: left; font-size: 8.5px; }
        tr:nth-child(even) td { background: #f8fafc; }
        .ringkasan { margin-top: 10px; }
        .ringkasan td { border: 0; padding: 2px 0; font-size: 9px; }
        .ringkasan td.value { text-align: right; font-weight: bold; }
        .ttd { margin-top: 26px; text-align: right; font-size: 9px; }
        .space { height: 42px; }
        .footer { margin-top: 14px; border-top: 1px solid #e5e7eb; padding-top: 4px; color: #6b7280; font-size: 8px; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>Pemerintah Kabupaten {{ $kabupaten ?? config('wagir.kabupaten') }}</h1>
        <h2>Kantor Kecamatan {{ $kecamatan ?? config('wagir.kecamatan') }}</h2>
    </div>

    <h3>{{ $judul }}</h3>
    <div class="periode">Periode: {{ $periode }} &middot; Dicetak: {{ now()->format('d/m/Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                <th style="width: 4%">No</th>
                @foreach ($headings as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    @foreach ($row as $value)
                        <td>{{ $value }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headings) + 1 }}">Tidak ada data pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if (! empty($ringkasan))
        <table class="ringkasan">
            @foreach ($ringkasan as $label => $value)
                <tr>
                    <td>{{ $label }}</td>
                    <td class="value">{{ $value }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <div class="ttd">
        <div>Wagir, {{ now()->format('d/m/Y') }}</div>
        <div>Camat {{ $kecamatan ?? config('wagir.kecamatan') }}</div>
        <div class="space"></div>
        <div>................................</div>
    </div>

    <div class="footer">Dokumen dibuat otomatis oleh WAGIR DIGITAL dari data surat yang tersimpan.</div>
</body>
</html>
