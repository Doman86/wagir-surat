<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Lembar Disposisi {{ $surat->nomor_agenda }}</title>
    <style>
        @page { margin: 18mm 16mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #1f2937; }
        .kop { text-align: center; border-bottom: 2px solid #1d4ed8; padding-bottom: 8px; margin-bottom: 12px; }
        .kop h1 { font-size: 14px; margin: 0; text-transform: uppercase; letter-spacing: .5px; }
        .kop h2 { font-size: 12px; margin: 2px 0 0; font-weight: normal; text-transform: uppercase; }
        .kop p { margin: 2px 0 0; font-size: 9px; color: #4b5563; }
        .judul { text-align: center; margin: 10px 0 14px; }
        .judul h3 { margin: 0; font-size: 13px; text-decoration: underline; letter-spacing: 1px; }
        table { width: 100%; border-collapse: collapse; }
        .data td { border: 1px solid #cbd5e1; padding: 5px 7px; vertical-align: top; }
        .data td.label { width: 27%; background: #eff6ff; font-weight: bold; }
        .flags span { display: inline-block; margin-right: 14px; }
        .box { width: 10px; height: 10px; border: 1px solid #1f2937; display: inline-block; vertical-align: middle; margin-right: 4px; }
        .box.checked { background: #1d4ed8; }
        .section-title { background: #dbeafe; border: 1px solid #93c5fd; padding: 5px 7px; font-weight: bold; margin-top: 12px; }
        .instruksi { border: 1px solid #cbd5e1; border-top: 0; padding: 7px; min-height: 34px; white-space: pre-line; }
        .meta { color: #4b5563; font-size: 8px; margin-top: 4px; }
        .penerima td { border: 1px solid #cbd5e1; padding: 4px 6px; }
        .penerima th { background: #eff6ff; border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
        .ttd { width: 100%; margin-top: 26px; }
        .ttd td { width: 50%; vertical-align: top; font-size: 10px; }
        .ttd .space { height: 44px; }
        .muted { color: #6b7280; }
        .status { text-transform: capitalize; }
        .footer { margin-top: 16px; font-size: 8px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>Pemerintah Kabupaten {{ $kabupaten }}</h1>
        <h2>Kantor Kecamatan {{ $kecamatan }}</h2>
        @if (config('wagir.alamat'))
            <p>{{ config('wagir.alamat') }}@if (config('wagir.telepon')) &middot; Telp. {{ config('wagir.telepon') }}@endif</p>
        @endif
    </div>

    <div class="judul">
        <h3>LEMBAR DISPOSISI</h3>
    </div>

    @php
        $camat = $surat->disposisi?->tahapan->firstWhere('tahap', 'camat');
        $sekcam = $surat->disposisi?->tahapan->firstWhere('tahap', 'sekcam');
    @endphp

    <table class="data">
        <tr>
            <td class="label">Indeks</td>
            <td style="width: 23%">{{ $surat->disposisi->indeks ?? $surat->indeks ?? '-' }}</td>
            <td class="label" style="width: 20%">Kode</td>
            <td>{{ $surat->disposisi->kode ?? $surat->kode ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Sifat Surat</td>
            <td colspan="3" class="flags">
                <span><span class="box {{ $surat->is_rahasia ? 'checked' : '' }}"></span>Rahasia</span>
                <span><span class="box {{ $surat->is_penting ? 'checked' : '' }}"></span>Penting</span>
                <span><span class="box {{ $surat->is_rutin ? 'checked' : '' }}"></span>Rutin</span>
            </td>
        </tr>
        <tr>
            <td class="label">Tanggal Penyelesaian</td>
            <td colspan="3">{{ $surat->disposisi?->tanggal_penyelesaian?->format('d/m/Y') ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Nomor Surat</td>
            <td colspan="3">{{ $surat->nomor_surat ?? '-' }} <span class="muted">(No. Agenda: {{ $surat->nomor_agenda }})</span></td>
        </tr>
        <tr>
            <td class="label">Asal Surat</td>
            <td colspan="3">{{ $surat->asal_surat }}</td>
        </tr>
        <tr>
            <td class="label">Isi Ringkas</td>
            <td colspan="3">{{ $surat->isi_ringkas ?: $surat->perihal }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Diterima Pengolah</td>
            <td colspan="3">{{ $surat->tanggal_diterima?->format('d/m/Y') }}</td>
        </tr>
    </table>

    <div class="section-title">I. Instruksi / Informasi Camat</div>
    <div class="instruksi">
        {{ $camat?->instruksi ?? 'Belum ada disposisi Camat.' }}
        @if ($camat)
            <div class="meta">{{ $camat->nama_pengguna }}@if ($camat->jabatan) &middot; {{ $camat->jabatan }}@endif &middot; {{ $camat->acted_at?->format('d/m/Y H:i') ?? $camat->created_at?->format('d/m/Y H:i') }}</div>
        @endif
    </div>

    <div class="section-title">II. Instruksi / Informasi Sekretaris Camat</div>
    <div class="instruksi">
        {{ $sekcam?->instruksi ?? 'Belum ada disposisi Sekcam.' }}
        @if ($sekcam)
            <div class="meta">{{ $sekcam->nama_pengguna }}@if ($sekcam->jabatan) &middot; {{ $sekcam->jabatan }}@endif &middot; {{ $sekcam->acted_at?->format('d/m/Y H:i') ?? $sekcam->created_at?->format('d/m/Y H:i') }}</div>
        @endif
    </div>

    <div class="section-title">III. Diteruskan Kepada</div>
    <table class="penerima">
        <thead>
            <tr>
                <th style="width: 6%">No</th>
                <th style="width: 30%">Nama / Jabatan</th>
                <th>Instruksi Khusus</th>
                <th style="width: 18%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($surat->penerima as $index => $penerima)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $penerima->kasi?->name ?? '-' }}</td>
                    <td>{{ $penerima->instruksi_khusus ?? '-' }}</td>
                    <td class="status">{{ str_replace('_', ' ', $penerima->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">Belum diteruskan kepada Kasi.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="data" style="margin-top: 10px">
        <tr>
            <td class="label">Kepada</td>
            <td>{{ $sekcam?->kepada ?? $camat?->kepada ?? '-' }}</td>
            <td class="label" style="width: 20%">Unit</td>
            <td>{{ $sekcam?->unit ?? $camat?->unit ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Kembali</td>
            <td colspan="3">{{ $sekcam?->tanggal_kembali?->format('d/m/Y') ?? $camat?->tanggal_kembali?->format('d/m/Y') ?? '-' }}</td>
        </tr>
    </table>

    <table class="ttd">
        <tr>
            <td>
                <div class="muted">Pelayanan</div>
                <div class="space"></div>
                <div>{{ $surat->creator?->name ?? '........................' }}</div>
            </td>
            <td style="text-align: right">
                <div>Wagir, {{ now()->format('d/m/Y') }}</div>
                <div class="muted">Camat {{ $kecamatan }}</div>
                <div class="space"></div>
                <div>{{ $camat?->nama_pengguna ?? '........................' }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dicetak dari WAGIR DIGITAL pada {{ now()->format('d/m/Y H:i') }}.
        Status surat: {{ \App\Support\SuratStatus::label($surat->status) }}.
    </div>
</body>
</html>
