<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
    <title>Lembar Checklist Syahriah Pengurus — {{ $year }}</title>
    @php
        $unitLabel = match ($effectiveGender) {
            'L' => 'PUTRA',
            'P' => 'PUTRI',
            default => 'PUTRA & PUTRI',
        };
        $periodLabel = match ($period) {
            'sem1' => 'Semester 1 (Jan - Jun)',
            'sem2' => 'Semester 2 (Jul - Des)',
            default => '12 Bulan (Jan - Des)',
        };
        $showGenderCol = ($effectiveGender === '');
        $mCount = max(1, count($months));
        $noW    = 3.2;
        $nameW  = $period === 'full' ? ($showGenderCol ? 19.5 : 22.5) : ($showGenderCol ? 26 : 29);
        $lpW    = $showGenderCol ? 3.5 : 0;
        $arrW   = 8.5;
        $ketW   = 9.5;
        $mW     = round((100 - $noW - $nameW - $lpW - $arrW - $ketW) / $mCount, 2);
        $colspanTotal = 4 + $mCount + ($showGenderCol ? 1 : 0);
    @endphp
    <style>
        @page { margin: 10mm 10mm 11mm 10mm; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 7.5pt;
            color: #1e293b;
            margin: 0;
            padding: 0;
            line-height: 1.25;
        }
        p, div, table, tr, td, th { box-sizing: border-box; }
        .header {
            text-align: center;
            border-bottom: 2pt double #0f172a;
            padding-bottom: 4pt;
            margin-bottom: 7pt;
        }
        .header h1 {
            margin: 0 0 1.5pt 0;
            font-size: 13.5pt;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 1pt;
        }
        .header p { margin: 0; font-size: 8pt; color: #475569; font-weight: bold; }
        .meta-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8pt;
            border: 0.7pt solid #94a3b8;
            background-color: #f8fafc;
        }
        .meta-box td { padding: 3pt 7pt; font-size: 7.4pt; vertical-align: top; }
        .meta-label { font-weight: bold; color: #475569; text-transform: uppercase; font-size: 6.4pt; width: 76pt; white-space: nowrap; }
        .meta-val { font-weight: bold; color: #0f172a; }
        table.grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 8pt;
        }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        table.grid th {
            border: 0.6pt solid #475569;
            background-color: #f1f5f9;
            color: #0f172a;
            font-size: 6.5pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            padding: 4pt 2pt;
        }
        table.grid td {
            border: 0.5pt solid #94a3b8;
            padding: 4pt 2.5pt;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        table.grid tbody tr.zebra td { background-color: #f8fafc; }
        .bd { border-right: 1pt solid #475569 !important; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .muted { color: #94a3b8; }
        .danger { color: #be123c; font-weight: bold; }
        .badge-exempt {
            font-size: 5.8pt;
            font-weight: bold;
            color: #6b21a8;
            background-color: #f3e8ff;
            border: 0.5pt solid #d8b4fe;
            padding: 0.5pt 2.5pt;
        }
        .badge-partial {
            font-size: 5.8pt;
            font-weight: bold;
            color: #b45309;
            background-color: #fef3c7;
            border: 0.5pt solid #fcd34d;
            padding: 0.5pt 2.5pt;
        }
        .box {
            display: inline-block;
            width: 10pt;
            height: 10pt;
            line-height: 10pt;
            border: 0.8pt solid #475569;
            text-align: center;
            font-size: 7.5pt;
            font-weight: bold;
        }
        .box-ok {
            border-color: #15803d;
            background-color: #dcfce7;
            color: #15803d;
        }
        .legend { font-size: 6.5pt; color: #475569; margin-bottom: 8pt; }
        .sig-table { width: 100%; border-collapse: collapse; margin-top: 10pt; page-break-inside: avoid; }
        .sig-table td { width: 33.33%; text-align: center; vertical-align: top; padding: 0 10pt; }
        .sig-role { font-size: 7pt; color: #64748b; margin: 0; }
        .sig-title { font-size: 7.8pt; font-weight: bold; color: #0f172a; text-transform: uppercase; margin: 1.5pt 0 0 0; }
        .sig-space { height: 34pt; }
        .sig-name { font-size: 7.2pt; font-weight: bold; color: #334155; margin: 0; }
        .footer-note { margin-top: 5pt; text-align: right; font-size: 6pt; color: #64748b; font-style: italic; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Pondok Pesantren Al-Fithroh</h1>
        <p>Lembar Checklist Pembayaran Syahriah Pengurus {{ $unitLabel }} &mdash; Tahun {{ $year }}</p>
    </div>

    <table class="meta-box">
        <tr>
            <td class="meta-label">Unit</td>
            <td class="meta-val" style="width: 42%;">: Pengurus {{ $unitLabel }}</td>
            <td class="meta-label">Periode</td>
            <td class="meta-val">: {{ $periodLabel }} ({{ $year }})</td>
        </tr>
        <tr>
            <td class="meta-label">Tarif Standar</td>
            <td class="meta-val">:
                @if($effectiveGender === 'L')
                    Rp {{ number_format($tariffL, 0, ',', '.') }} / bln
                @elseif($effectiveGender === 'P')
                    Rp {{ number_format($tariffP, 0, ',', '.') }} / bln
                @else
                    Putra Rp {{ number_format($tariffL, 0, ',', '.') }} &bull; Putri Rp {{ number_format($tariffP, 0, ',', '.') }} / bln
                @endif
            </td>
            <td class="meta-label">Mode / Kertas</td>
            <td class="meta-val">: {{ $printMode === 'history' ? 'Histori Sistem' : 'Blangko Kosong' }} &bull; {{ strtoupper($paperSize) }} Landscape</td>
        </tr>
        <tr>
            <td class="meta-label">Jumlah Pengurus</td>
            <td class="meta-val">: {{ $rows->count() }} orang</td>
            <td class="meta-label">Tgl Cetak</td>
            <td class="meta-val">: {{ now()->locale('id')->translatedFormat('d F Y') }}</td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th style="width: {{ $noW }}%;">No</th>
                <th style="width: {{ $nameW }}%; text-align: left;" class="bd">Nama Pengurus</th>
                @if($showGenderCol)
                    <th style="width: {{ $lpW }}%;">L/P</th>
                @endif
                <th style="width: {{ $arrW }}%;" class="bd">Tunggakan &lt;{{ $year }}</th>
                @foreach($months as $mNum => $mLabel)
                    <th style="width: {{ $mW }}%;">{{ $mLabel }}</th>
                @endforeach
                <th style="width: {{ $ketW }}%;">Ket / Paraf</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $row)
                <tr class="{{ $idx % 2 === 1 ? 'zebra' : '' }}">
                    <td class="center muted bold">{{ $idx + 1 }}</td>
                    <td class="bold bd">
                        {{ $row['person']->name }}
                        @if($row['is_waived'])
                            <span class="badge-exempt">Bebas</span>
                        @endif
                    </td>
                    @if($showGenderCol)
                        <td class="center bold">{{ $row['person']->gender }}</td>
                    @endif
                    <td class="center bd {{ ($row['prior_arrears'] > 0 && $printMode === 'history') ? 'danger' : 'muted' }}">
                        @if($printMode === 'history' && $row['prior_arrears'] > 0)
                            Rp {{ number_format($row['prior_arrears'], 0, ',', '.') }}
                        @else
                            &mdash;
                        @endif
                    </td>
                    @foreach($months as $mNum => $mLabel)
                        @php $b = $row['bills'][$mNum] ?? null; @endphp
                        <td class="center">
                            @if($printMode === 'blank')
                                @if($row['is_waived'])
                                    <span class="badge-exempt">Bebas</span>
                                @else
                                    <span class="box">&nbsp;</span>
                                @endif
                            @else
                                @if($b && $b->status === 'paid')
                                    <span class="box box-ok">V</span>
                                @elseif(($b && $b->status === 'exempt') || $row['is_waived'])
                                    <span class="badge-exempt">Bebas</span>
                                @elseif($b && $b->status === 'partial')
                                    <span class="badge-partial">Cicil</span>
                                @else
                                    <span class="box">&nbsp;</span>
                                @endif
                            @endif
                        </td>
                    @endforeach
                    <td>&nbsp;</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $colspanTotal }}" class="center muted" style="padding: 14pt;">
                        Belum ada data pengurus aktif pada unit ini.
                    </td>
                </tr>
            @endforelse

            @for($e = 1; $e <= $extraBlankRows; $e++)
                <tr>
                    <td class="center muted">{{ $rows->count() + $e }}</td>
                    <td class="bd" style="height: 16pt;">&nbsp;</td>
                    @if($showGenderCol)<td>&nbsp;</td>@endif
                    <td class="bd">&nbsp;</td>
                    @foreach($months as $mNum => $mLabel)
                        <td class="center"><span class="box">&nbsp;</span></td>
                    @endforeach
                    <td>&nbsp;</td>
                </tr>
            @endfor
        </tbody>
    </table>

    <div class="legend">
        <strong>Keterangan:</strong>
        <span class="box box-ok" style="width:8pt;height:8pt;line-height:8pt;font-size:6pt;">V</span> = Lunas di sistem &nbsp;|&nbsp;
        <span class="box" style="width:8pt;height:8pt;line-height:8pt;">&nbsp;</span> = Belum lunas (centang offline) &nbsp;|&nbsp;
        <span class="badge-partial">Cicil</span> = Baru sebagian &nbsp;|&nbsp;
        <span class="badge-exempt">Bebas</span> = Dibebaskan
    </div>

    <table class="sig-table">
        <tr>
            <td>
                <p class="sig-role">Pencatat Offline,</p>
                <p class="sig-title">Sekretaris / Petugas</p>
                <div class="sig-space"></div>
                <p class="sig-name">( .................................... )</p>
            </td>
            <td>
                <p class="sig-role">Mengetahui,</p>
                <p class="sig-title">Lurah / Ketua Pengurus</p>
                <div class="sig-space"></div>
                <p class="sig-name">( .................................... )</p>
            </td>
            <td>
                <p class="sig-role">Diterima &amp; Diverifikasi,</p>
                <p class="sig-title">Bendahara {{ $effectiveGender === 'P' ? 'Putri' : ($effectiveGender === 'L' ? 'Putra' : 'Pondok') }}</p>
                <div class="sig-space"></div>
                <p class="sig-name">( .................................... )</p>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dicetak oleh ELF System &bull; {{ now()->locale('id')->translatedFormat('d M Y H:i') }} WIB &bull; Skala terkunci {{ strtoupper($paperSize) }} Landscape
    </div>
</body>
</html>
