<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
    <title>Lembar Checklist Keuangan — {{ $config->label }}</title>
    @php
        $blankRowsCount = isset($extraBlankRows) ? max(0, (int) $extraBlankRows) : 0;
        $mode           = $printMode ?? 'history';
        $is24Months     = ($layout === 'monthly') && isset($months) && count($months) > 12;
        $isKelasTarget  = ($config->target_type === 'kelas');
        $isLandscape    = in_array($layout, ['monthly', 'semester', 'installment'], true);
        $groupedData    = $pageBreakRoom
            ? collect($gridData)->groupBy(fn($item) => ($item['dormitory_name'] ?? 'Umum') . '|' . ($item['room_name'] ?? 'Tanpa Kamar'))
            : collect(['ALL|ALL' => collect($gridData)]);
    @endphp
    <style>
        @page {
            margin: 10mm 10mm 11mm 10mm;
        }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: {{ $is24Months ? '6.6pt' : ($isLandscape ? '7.6pt' : '8.2pt') }};
            color: #1e293b;
            margin: 0;
            padding: 0;
            line-height: 1.28;
        }
        p, div, table, tr, td, th {
            box-sizing: border-box;
        }
        .page-container {
            width: 100%;
            page-break-after: always;
        }
        .page-container:last-child {
            page-break-after: auto;
        }

        /* Header Kop */
        .header {
            text-align: center;
            border-bottom: 2pt double #0f172a;
            padding-bottom: 4pt;
            margin-bottom: 7pt;
        }
        .header h1 {
            margin: 0 0 1.5pt 0;
            font-size: {{ $is24Months ? '12.5pt' : '14pt' }};
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 1pt;
        }
        .header p {
            margin: 0;
            font-size: {{ $is24Months ? '7.5pt' : '8.2pt' }};
            color: #475569;
            font-weight: bold;
        }

        /* Meta Table (DomPDF-safe, menggantikan CSS Grid) */
        .meta-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8pt;
            border: 0.7pt solid #94a3b8;
            background-color: #f8fafc;
        }
        .meta-box td {
            padding: 3pt 7pt;
            font-size: {{ $is24Months ? '7pt' : '7.6pt' }};
            vertical-align: top;
            border: 0;
        }
        .meta-label {
            font-weight: bold;
            color: #475569;
            text-transform: uppercase;
            font-size: 6.5pt;
            width: 78pt;
            white-space: nowrap;
        }
        .meta-val {
            font-weight: bold;
            color: #0f172a;
        }

        /* Data Grid Table (table-layout: fixed agar mustahil melebar & tidak mengecilkan teks) */
        table.grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 10pt;
        }
        thead {
            display: table-header-group;
        }
        tr {
            page-break-inside: avoid;
        }
        table.grid th {
            border: 0.6pt solid #475569;
            background-color: #f1f5f9;
            color: #0f172a;
            font-size: {{ $is24Months ? '5.8pt' : '6.8pt' }};
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            padding: {{ $is24Months ? '3pt 1.5pt' : '4.5pt 3pt' }};
            vertical-align: middle;
            word-wrap: break-word;
        }
        table.grid td {
            border: 0.5pt solid #94a3b8;
            padding: {{ $is24Months ? '2.8pt 1.5pt' : ($layout === 'single' ? '4.5pt 4pt' : '3.8pt 3pt') }};
            vertical-align: middle;
            color: #1e293b;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        table.grid tbody tr.zebra td {
            background-color: #f8fafc;
        }
        table.grid th.bd,
        table.grid td.bd {
            border-right: 1pt solid #475569;
        }
        table.grid th.bld,
        table.grid td.bld {
            border-left: 1pt solid #475569;
        }
        table.grid th.yr-sep,
        table.grid td.yr-sep {
            border-right: 1.4pt solid #0f172a;
        }
        table.grid tr.group-header td {
            background-color: #e2e8f0 !important;
            color: #0f172a;
            font-weight: bold;
            font-size: {{ $is24Months ? '7pt' : '7.8pt' }};
            text-align: left;
            padding: 4pt 6pt;
            border: 0.8pt solid #475569;
        }
        .center { text-align: center; }
        .left { text-align: left; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .muted { color: #94a3b8; }
        .ok { color: #15803d; font-weight: bold; }
        .warn { color: #b45309; font-weight: bold; }
        .danger { color: #b91c1c; font-weight: bold; }
        .exempt {
            color: #6b21a8;
            font-weight: bold;
            font-size: {{ $is24Months ? '5pt' : '6pt' }};
        }
        .name-cell {
            font-weight: bold;
            color: #0f172a;
            font-size: {{ $is24Months ? '6.4pt' : ($layout === 'single' ? '8pt' : '7.2pt') }};
            line-height: 1.2;
        }
        .sub-note {
            font-size: 6pt;
            color: #b45309;
            font-weight: bold;
        }

        /* Signature 3 Columns (DomPDF-safe table) */
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12pt;
            page-break-inside: avoid;
        }
        .sig-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            padding: 0 10pt;
        }
        .sig-role {
            font-size: 7.2pt;
            color: #64748b;
            margin: 0;
        }
        .sig-title {
            font-size: 8pt;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            margin: 1.5pt 0 0 0;
        }
        .sig-space {
            height: 36pt;
        }
        .sig-name {
            font-size: 7.5pt;
            font-weight: bold;
            color: #334155;
            margin: 0;
        }
        .footer-note {
            margin-top: 6pt;
            text-align: right;
            font-size: 6.2pt;
            color: #64748b;
            font-style: italic;
        }
    </style>
</head>
<body>
@foreach($groupedData as $gKey => $rows)
    @php
        [$groupDorm, $groupRoom] = explode('|', $gKey);
        $scopeLabel = $isKelasTarget
            ? ($kelasList->pluck('name')->implode(', ') ?: '-')
            : ($pageBreakRoom ? "{$groupDorm} (KAMAR: " . strtoupper($groupRoom) . ')' : ($dormitories->pluck('name')->implode(', ') ?: '-'));
        $subtitleLabel = match ($layout) {
            'monthly'     => 'Lembar Checklist Tagihan Bulanan (' . ($is24Months ? '24 Bulan / 2 Tahun' : '12 Bulan / 1 Tahun') . ')',
            'semester'    => 'Lembar Checklist Tagihan Periodik / Semesteran',
            'installment' => 'Lembar Setoran Tagihan Cicilan / Termin',
            default       => 'Lembar Setoran Tagihan Khusus / Event',
        };
        $tariffSuffix = match ($layout) {
            'monthly'  => ' / Bulan',
            'semester' => ' / Periode',
            default    => '',
        };
        $yearLabel = ($layout === 'monthly' && $is24Months)
            ? $year . ' - ' . ($year + 1)
            : (string) $year;
        $modeLabel = $mode === 'history' ? 'Rekap Histori Terbayar' : 'Blangko Penagihan Kosong';
    @endphp

    <div class="page-container">
        <div class="header">
            <h1>Pondok Pesantren Al-Fithroh</h1>
            <p>Buku Pedoman Keuangan Santri &mdash; {{ $subtitleLabel }}</p>
        </div>

        <table class="meta-box">
            <tr>
                <td class="meta-label">{{ $isKelasTarget ? 'Kelas' : 'Komplek' }}</td>
                <td class="meta-val" style="width: 42%;">: {{ $scopeLabel }}</td>
                <td class="meta-label">Nama Iuran</td>
                <td class="meta-val">: {{ $config->label }}</td>
            </tr>
            <tr>
                <td class="meta-label">Tipe Tagihan</td>
                <td class="meta-val">: {{ strtoupper(str_replace('_', ' ', (string) $config->type)) }}</td>
                <td class="meta-label">Tarif Standar</td>
                <td class="meta-val" style="color: #047857;">: Rp {{ number_format((float) $config->amount, 0, ',', '.') }}{{ $tariffSuffix }}</td>
            </tr>
            <tr>
                <td class="meta-label">Tahun Buku</td>
                <td class="meta-val">: {{ $yearLabel }} &nbsp;|&nbsp; <span style="color:#475569;">{{ $modeLabel }}</span></td>
                <td class="meta-label">Tgl Cetak</td>
                <td class="meta-val">: {{ now()->locale('id')->translatedFormat('d F Y') }} &nbsp;({{ strtoupper($paperSize) }} {{ $isLandscape ? 'Landscape' : 'Portrait' }})</td>
            </tr>
        </table>

        @if($layout === 'single')
            {{-- ═══ LAYOUT 1: SINGLE / EVENT / INSIDENTAL (PORTRAIT) ═══ --}}
            <table class="grid">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 29%; text-align: left;" class="bd">Nama Lengkap Santri</th>
                        <th style="width: 14%;" class="bd">Tagihan</th>
                        <th style="width: 19%;" class="bd">Bayar I (Nominal &amp; Paraf)</th>
                        <th style="width: 19%;" class="bd">Bayar II / Pelunasan</th>
                        <th style="width: 14%;" class="bld">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @php $currentGroup = null; $counter = 1; @endphp
                    @foreach($rows as $row)
                        @php
                            $bill          = $row['bills']['single'] ?? $row['bills'][0] ?? null;
                            $expectedTotal = $bill ? (float) $bill->amount : (float) ($row['expectedAmount'] ?? $config->amount);
                            $paidAmount    = $bill ? (float) $bill->amount_paid : 0.0;
                            $rowGroupKey   = $isKelasTarget
                                ? ($row['kelas_name'] ?? 'Tanpa Kelas')
                                : (($row['dormitory_name'] ?? '') . ' - ' . ($row['room_name'] ?? 'Tanpa Kamar'));
                            $rowGroupLabel = $isKelasTarget
                                ? 'KELAS: ' . strtoupper($row['kelas_name'] ?? 'Tanpa Kelas') . (!empty($row['kelas_jenjang']) ? ' (' . strtoupper($row['kelas_jenjang']) . ')' : '')
                                : strtoupper($row['dormitory_name'] ?? '') . ' — KAMAR: ' . strtoupper($row['room_name'] ?? 'Tanpa Kamar');
                        @endphp

                        @if(!$pageBreakRoom && $currentGroup !== $rowGroupKey)
                            @if($currentGroup !== null && $blankRowsCount > 0)
                                @for($b = 1; $b <= $blankRowsCount; $b++)
                                    <tr>
                                        <td class="center muted">{{ $counter++ }}</td>
                                        <td class="bd">&nbsp;</td>
                                        <td class="center bd muted">&mdash;</td>
                                        <td class="bd">&nbsp;</td>
                                        <td class="bd">&nbsp;</td>
                                        <td class="bld">&nbsp;</td>
                                    </tr>
                                @endfor
                            @endif
                            <tr class="group-header">
                                <td colspan="6">{{ $rowGroupLabel }}</td>
                            </tr>
                            @php $currentGroup = $rowGroupKey; @endphp
                        @endif

                        <tr class="{{ $counter % 2 === 0 ? 'zebra' : '' }}">
                            <td class="center muted bold">{{ $counter++ }}</td>
                            <td class="bd name-cell">{{ $row['person']->name }}</td>
                            <td class="right bd bold">Rp {{ number_format($expectedTotal, 0, ',', '.') }}</td>
                            @if($mode === 'history')
                                <td class="center bd {{ $paidAmount > 0 ? 'ok' : 'muted' }}">
                                    @if($paidAmount > 0)
                                        Rp {{ number_format($paidAmount, 0, ',', '.') }}
                                        @if($bill && $bill->status === 'paid') [L] @endif
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                <td class="center bd">&nbsp;</td>
                            @else
                                <td class="center bd">&nbsp;</td>
                                <td class="center bd">&nbsp;</td>
                            @endif
                            <td class="center bld">
                                @if(!empty($row['exceptionNote']))
                                    <span class="sub-note">{{ \Illuminate\Support\Str::limit($row['exceptionNote'], 18) }}</span>
                                @else
                                    <span class="muted">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    @if($blankRowsCount > 0)
                        @for($b = 1; $b <= $blankRowsCount; $b++)
                            <tr>
                                <td class="center muted">{{ $counter++ }}</td>
                                <td class="bd">&nbsp;</td>
                                <td class="center bd muted">&mdash;</td>
                                <td class="bd">&nbsp;</td>
                                <td class="bd">&nbsp;</td>
                                <td class="bld">&nbsp;</td>
                            </tr>
                        @endfor
                    @endif
                </tbody>
            </table>

        @elseif($layout === 'monthly')
            {{-- ═══ LAYOUT 2: MONTHLY 12 / 24 BULAN (LANDSCAPE) ═══ --}}
            @php
                $totalMonthCols = count($months);
                $noW   = $is24Months ? 2.5 : 3.5;
                $nameW = $is24Months ? 16.5 : 22;
                $arrW  = $is24Months ? 6.5 : 8.5;
                $ketW  = $is24Months ? 6.5 : 8;
                $mW    = round((100 - $noW - $nameW - $arrW - $ketW) / max(1, $totalMonthCols), 2);
                $colspanTotal = 4 + $totalMonthCols;
            @endphp
            <table class="grid">
                <thead>
                    @if($is24Months)
                        @php $yLoop = 0; @endphp
                        <tr>
                            <th style="width: {{ $noW }}%;" rowspan="2">No</th>
                            <th style="width: {{ $nameW }}%; text-align: left;" class="bd" rowspan="2">Nama Lengkap Santri</th>
                            <th style="width: {{ $arrW }}%;" class="bd" rowspan="2">Tunggakan</th>
                            @foreach($yearsHeader as $yr => $colspan)
                                @php $yLoop++; @endphp
                                <th colspan="{{ $colspan }}" class="{{ $yLoop === 1 ? 'yr-sep' : '' }}"
                                    style="{{ $yLoop === 2 ? 'background-color:#e2e8f0;' : '' }}">
                                    TAHUN {{ $yr }}
                                </th>
                            @endforeach
                            <th style="width: {{ $ketW }}%;" class="bld" rowspan="2">Ket.</th>
                        </tr>
                        <tr>
                            @php $mIdx = 0; @endphp
                            @foreach($months as $periodKey => $periodLabel)
                                @php $mIdx++; @endphp
                                <th style="width: {{ $mW }}%; {{ $mIdx === 12 ? '' : '' }} {{ $mIdx > 12 ? 'background-color:#e2e8f0;' : '' }}"
                                    class="{{ $mIdx === 12 ? 'yr-sep' : '' }}">{{ $periodLabel }}</th>
                            @endforeach
                        </tr>
                    @else
                        <tr>
                            <th style="width: {{ $noW }}%;">No</th>
                            <th style="width: {{ $nameW }}%; text-align: left;" class="bd">Nama Lengkap Santri</th>
                            <th style="width: {{ $arrW }}%;" class="bd">Tunggakan</th>
                            @foreach($months as $periodKey => $periodLabel)
                                <th style="width: {{ $mW }}%;">{{ $periodLabel }}</th>
                            @endforeach
                            <th style="width: {{ $ketW }}%;" class="bld">Ket.</th>
                        </tr>
                    @endif
                </thead>
                <tbody>
                    @php $currentGroup = null; $counter = 1; @endphp
                    @foreach($rows as $row)
                        @php
                            $rowGroupKey   = $isKelasTarget
                                ? ($row['kelas_name'] ?? 'Tanpa Kelas')
                                : (($row['dormitory_name'] ?? '') . ' - ' . ($row['room_name'] ?? 'Tanpa Kamar'));
                            $rowGroupLabel = $isKelasTarget
                                ? 'KELAS: ' . strtoupper($row['kelas_name'] ?? 'Tanpa Kelas')
                                : strtoupper($row['dormitory_name'] ?? '') . ' — KAMAR: ' . strtoupper($row['room_name'] ?? 'Tanpa Kamar');
                        @endphp

                        @if(!$pageBreakRoom && $currentGroup !== $rowGroupKey)
                            @if($currentGroup !== null && $blankRowsCount > 0)
                                @for($b = 1; $b <= $blankRowsCount; $b++)
                                    <tr>
                                        <td class="center muted">{{ $counter++ }}</td>
                                        <td class="bd">&nbsp;</td>
                                        <td class="center bd muted">&mdash;</td>
                                        @php $bmIdx = 0; @endphp
                                        @foreach($months as $mk => $ml)
                                            @php $bmIdx++; @endphp
                                            <td class="{{ ($is24Months && $bmIdx === 12) ? 'yr-sep' : '' }}">&nbsp;</td>
                                        @endforeach
                                        <td class="bld">&nbsp;</td>
                                    </tr>
                                @endfor
                            @endif
                            <tr class="group-header">
                                <td colspan="{{ $colspanTotal }}">{{ $rowGroupLabel }}</td>
                            </tr>
                            @php $currentGroup = $rowGroupKey; @endphp
                        @endif

                        <tr class="{{ $counter % 2 === 0 ? 'zebra' : '' }}">
                            <td class="center muted bold">{{ $counter++ }}</td>
                            <td class="bd name-cell">
                                {{ $row['person']->name }}
                                @if(!empty($row['lunasDiMukaLabel']))
                                    <span style="color:#0369a1; font-size:5.5pt;">(s.d. {{ $row['lunasDiMukaLabel'] }})</span>
                                @endif
                            </td>
                            <td class="center bd {{ ($row['tunggakanLamaSum'] ?? 0) > 0 ? 'danger' : 'muted' }}">
                                @if(($row['tunggakanLamaSum'] ?? 0) > 0)
                                    {{ number_format((float) $row['tunggakanLamaSum'], 0, ',', '.') }}
                                @else
                                    &mdash;
                                @endif
                            </td>
                            @php $mIdx = 0; @endphp
                            @foreach($months as $periodKey => $periodLabel)
                                @php
                                    $mIdx++;
                                    $bill = $row['bills'][$periodKey] ?? null;
                                    $sepClass = ($is24Months && $mIdx === 12) ? 'yr-sep' : '';
                                @endphp
                                <td class="center {{ $sepClass }}">
                                    @if($mode === 'history' && $bill)
                                        @if($bill->status === 'exempt')
                                            <span class="exempt">CUTI</span>
                                        @elseif($bill->status === 'paid')
                                            <span class="ok">V</span>
                                        @elseif($bill->status === 'partial')
                                            <span class="warn">{{ number_format((float) $bill->amount_paid / 1000, 0) }}k</span>
                                        @else
                                            <span class="muted">&nbsp;</span>
                                        @endif
                                    @else
                                        &nbsp;
                                    @endif
                                </td>
                            @endforeach
                            <td class="center bld">
                                @if(!empty($row['exceptionNote']))
                                    <span class="sub-note">{{ \Illuminate\Support\Str::limit($row['exceptionNote'], 12) }}</span>
                                @else
                                    <span class="muted">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    @if($blankRowsCount > 0)
                        @for($b = 1; $b <= $blankRowsCount; $b++)
                            <tr>
                                <td class="center muted">{{ $counter++ }}</td>
                                <td class="bd">&nbsp;</td>
                                <td class="center bd muted">&mdash;</td>
                                @php $bmIdx = 0; @endphp
                                @foreach($months as $mk => $ml)
                                    @php $bmIdx++; @endphp
                                    <td class="{{ ($is24Months && $bmIdx === 12) ? 'yr-sep' : '' }}">&nbsp;</td>
                                @endforeach
                                <td class="bld">&nbsp;</td>
                            </tr>
                        @endfor
                    @endif
                </tbody>
            </table>

        @elseif($layout === 'semester')
            {{-- ═══ LAYOUT 3: SEMESTER / CATURWULAN / TRIWULAN (LANDSCAPE) ═══ --}}
            @php
                $pCount = max(1, count($periods));
                $pW = round(42 / $pCount, 2);
                $colspanTotal = 4 + $pCount;
            @endphp
            <table class="grid">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 28%; text-align: left;" class="bd">Nama Lengkap Santri</th>
                        <th style="width: 13%;" class="bd">Tunggakan</th>
                        @foreach($periods as $periodKey => $periodLabel)
                            <th style="width: {{ $pW }}%;">
                                {{ $periodLabel }}<br>
                                <span style="font-size:6pt; color:#047857;">(Rp {{ number_format((float) $config->amount, 0, ',', '.') }})</span>
                            </th>
                        @endforeach
                        <th style="width: 12%;" class="bld">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @php $currentGroup = null; $counter = 1; @endphp
                    @foreach($rows as $row)
                        @php
                            $rowGroupKey   = $isKelasTarget
                                ? ($row['kelas_name'] ?? 'Tanpa Kelas')
                                : (($row['dormitory_name'] ?? '') . ' - ' . ($row['room_name'] ?? 'Tanpa Kamar'));
                            $rowGroupLabel = $isKelasTarget
                                ? 'KELAS: ' . strtoupper($row['kelas_name'] ?? 'Tanpa Kelas') . (!empty($row['kelas_jenjang']) ? ' (' . strtoupper($row['kelas_jenjang']) . ')' : '')
                                : strtoupper($row['dormitory_name'] ?? '') . ' — KAMAR: ' . strtoupper($row['room_name'] ?? 'Tanpa Kamar');
                        @endphp

                        @if(!$pageBreakRoom && $currentGroup !== $rowGroupKey)
                            @if($currentGroup !== null && $blankRowsCount > 0)
                                @for($b = 1; $b <= $blankRowsCount; $b++)
                                    <tr>
                                        <td class="center muted">{{ $counter++ }}</td>
                                        <td class="bd">&nbsp;</td>
                                        <td class="center bd muted">&mdash;</td>
                                        @foreach($periods as $pk => $pl)<td>&nbsp;</td>@endforeach
                                        <td class="bld">&nbsp;</td>
                                    </tr>
                                @endfor
                            @endif
                            <tr class="group-header">
                                <td colspan="{{ $colspanTotal }}">{{ $rowGroupLabel }}</td>
                            </tr>
                            @php $currentGroup = $rowGroupKey; @endphp
                        @endif

                        <tr class="{{ $counter % 2 === 0 ? 'zebra' : '' }}">
                            <td class="center muted bold">{{ $counter++ }}</td>
                            <td class="bd name-cell">
                                {{ $row['person']->name }}
                                @if(!empty($row['lunasDiMukaLabel']))
                                    <span style="color:#0369a1; font-size:6pt;">(Lunas s.d. {{ $row['lunasDiMukaLabel'] }})</span>
                                @endif
                            </td>
                            <td class="center bd {{ ($row['tunggakanLamaSum'] ?? 0) > 0 ? 'danger' : 'muted' }}">
                                @if(($row['tunggakanLamaSum'] ?? 0) > 0)
                                    Rp {{ number_format((float) $row['tunggakanLamaSum'], 0, ',', '.') }}
                                @else
                                    &mdash;
                                @endif
                            </td>
                            @foreach($periods as $periodKey => $periodLabel)
                                @php $bill = $row['bills'][$periodKey] ?? null; @endphp
                                <td class="center">
                                    @if($mode === 'history' && $bill)
                                        @if($bill->status === 'exempt')
                                            <span class="exempt">CUTI</span>
                                        @elseif($bill->status === 'paid')
                                            <span class="ok">LUNAS</span>
                                        @elseif($bill->status === 'partial')
                                            <span class="warn">Rp {{ number_format((float) $bill->amount_paid, 0, ',', '.') }}</span>
                                        @else
                                            <span class="muted">&mdash;</span>
                                        @endif
                                    @else
                                        &nbsp;
                                    @endif
                                </td>
                            @endforeach
                            <td class="center bld">
                                @if(!empty($row['exceptionNote']))
                                    <span class="sub-note">{{ \Illuminate\Support\Str::limit($row['exceptionNote'], 16) }}</span>
                                @else
                                    <span class="muted">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    @if($blankRowsCount > 0)
                        @for($b = 1; $b <= $blankRowsCount; $b++)
                            <tr>
                                <td class="center muted">{{ $counter++ }}</td>
                                <td class="bd">&nbsp;</td>
                                <td class="center bd muted">&mdash;</td>
                                @foreach($periods as $pk => $pl)<td>&nbsp;</td>@endforeach
                                <td class="bld">&nbsp;</td>
                            </tr>
                        @endfor
                    @endif
                </tbody>
            </table>

        @elseif($layout === 'installment')
            {{-- ═══ LAYOUT 4: CICILAN / TERMIN (LANDSCAPE) ═══ --}}
            @php
                $tCount = max(1, count($terms));
                $tW = round(44 / $tCount, 2);
                $colspanTotal = 4 + $tCount;
            @endphp
            <table class="grid">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 26%; text-align: left;" class="bd">Nama Lengkap Santri</th>
                        <th style="width: 13%;" class="bd">Total Tagihan</th>
                        @foreach($terms as $term)
                            <th style="width: {{ $tW }}%;" class="bd">Termin {{ $term }}</th>
                        @endforeach
                        <th style="width: 12%;" class="bld">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @php $currentGroup = null; $counter = 1; @endphp
                    @foreach($rows as $row)
                        @php
                            $parent = $row['parentBill'] ?? null;
                            $total  = $parent ? (float) $parent->amount : (float) ($row['expectedAmount'] ?? $config->amount);
                            $rowGroupKey   = $isKelasTarget
                                ? ($row['kelas_name'] ?? 'Tanpa Kelas')
                                : (($row['dormitory_name'] ?? '') . ' - ' . ($row['room_name'] ?? 'Tanpa Kamar'));
                            $rowGroupLabel = $isKelasTarget
                                ? 'KELAS: ' . strtoupper($row['kelas_name'] ?? 'Tanpa Kelas')
                                : strtoupper($row['dormitory_name'] ?? '') . ' — KAMAR: ' . strtoupper($row['room_name'] ?? 'Tanpa Kamar');
                        @endphp

                        @if(!$pageBreakRoom && $currentGroup !== $rowGroupKey)
                            <tr class="group-header">
                                <td colspan="{{ $colspanTotal }}">{{ $rowGroupLabel }}</td>
                            </tr>
                            @php $currentGroup = $rowGroupKey; @endphp
                        @endif

                        <tr class="{{ $counter % 2 === 0 ? 'zebra' : '' }}">
                            <td class="center muted bold">{{ $counter++ }}</td>
                            <td class="bd name-cell">{{ $row['person']->name }}</td>
                            <td class="right bd bold">
                                {{ $total > 0 ? 'Rp ' . number_format($total, 0, ',', '.') : '—' }}
                            </td>
                            @foreach($terms as $term)
                                @php
                                    $bill = $row['bills'][$term] ?? null;
                                    $termPaid = $bill ? (float) $bill->amount_paid : 0.0;
                                @endphp
                                <td class="center bd">
                                    @if($mode === 'history' && $bill)
                                        @if(($bill->status ?? null) === 'exempt')
                                            <span class="exempt">CUTI</span>
                                        @elseif($termPaid > 0)
                                            <span class="ok">Rp {{ number_format($termPaid, 0, ',', '.') }}{{ ($bill->status ?? '') === 'paid' ? ' [L]' : '' }}</span>
                                        @else
                                            <span class="muted">&mdash;</span>
                                        @endif
                                    @else
                                        &nbsp;
                                    @endif
                                </td>
                            @endforeach
                            <td class="center bld">
                                @if(!empty($row['exceptionNote']))
                                    <span class="sub-note">{{ \Illuminate\Support\Str::limit($row['exceptionNote'], 16) }}</span>
                                @else
                                    <span class="muted">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    @if($blankRowsCount > 0)
                        @for($b = 1; $b <= $blankRowsCount; $b++)
                            <tr>
                                <td class="center muted">{{ $counter++ }}</td>
                                <td class="bd">&nbsp;</td>
                                <td class="center bd muted">&mdash;</td>
                                @foreach($terms as $term)<td class="bd">&nbsp;</td>@endforeach
                                <td class="bld">&nbsp;</td>
                            </tr>
                        @endfor
                    @endif
                </tbody>
            </table>
        @endif

        <table class="sig-table">
            <tr>
                <td>
                    <p class="sig-role">Diserahkan Oleh,</p>
                    <p class="sig-title">{{ $isKelasTarget ? 'Bendahara Kelas' : 'Bendahara Komplek' }}</p>
                    <div class="sig-space"></div>
                    <p class="sig-name">( .................................... )</p>
                </td>
                <td>
                    <p class="sig-role">Diperiksa Oleh,</p>
                    <p class="sig-title">{{ $isKelasTarget ? 'Wali Kelas' : 'Musyrif Komplek' }}</p>
                    <div class="sig-space"></div>
                    <p class="sig-name">( .................................... )</p>
                </td>
                <td>
                    <p class="sig-role">Diterima Oleh,</p>
                    <p class="sig-title">Bendahara Pusat</p>
                    <div class="sig-space"></div>
                    <p class="sig-name">( .................................... )</p>
                </td>
            </tr>
        </table>

        <div class="footer-note">
            Dicetak oleh ELF System &bull; {{ now()->locale('id')->translatedFormat('d M Y H:i') }} WIB &bull; Skala kertas terkunci {{ strtoupper($paperSize) }} {{ $isLandscape ? 'Landscape' : 'Portrait' }}
        </div>
    </div>
@endforeach
</body>
</html>
