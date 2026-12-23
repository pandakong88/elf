<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
    <title>Lembar Checklist Event Pengurus — {{ $config->label }}</title>
    @php
        $unitLabel = match ($effectiveGender) {
            'L' => 'PUTRA',
            'P' => 'PUTRI',
            default => 'PUTRA & PUTRI',
        };
        $showGenderCol = ($effectiveGender === '');
        $colspanTotal  = $showGenderCol ? 7 : 6;
        $totalTagihan  = $bills->where('status', '!=', 'exempt')->sum(fn($b) => (float) $b->amount);
        $totalTerbayar = $bills->sum(fn($b) => (float) $b->amount_paid);
        $totalSisa     = max(0.0, $totalTagihan - $totalTerbayar);
    @endphp
    <style>
        @page { margin: 10mm 11mm 11mm 11mm; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 8pt;
            color: #1e293b;
            margin: 0;
            padding: 0;
            line-height: 1.28;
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
            margin-bottom: 7pt;
            border: 0.7pt solid #94a3b8;
            background-color: #f8fafc;
        }
        .meta-box td { padding: 3pt 7pt; font-size: 7.5pt; vertical-align: top; }
        .meta-label { font-weight: bold; color: #475569; text-transform: uppercase; font-size: 6.5pt; width: 78pt; white-space: nowrap; }
        .meta-val { font-weight: bold; color: #0f172a; }
        .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 8pt; }
        .summary-table td {
            width: 33.33%;
            border: 0.6pt solid #cbd5e1;
            background-color: #f8fafc;
            text-align: center;
            padding: 4pt 6pt;
        }
        .sum-label { display: block; font-size: 6.2pt; color: #64748b; text-transform: uppercase; font-weight: bold; }
        .sum-val { display: block; font-size: 9pt; color: #0f172a; font-weight: bold; margin-top: 1pt; }
        table.grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 10pt;
        }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        table.grid th {
            border: 0.6pt solid #475569;
            background-color: #f1f5f9;
            color: #0f172a;
            font-size: 6.8pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            padding: 4.5pt 3pt;
        }
        table.grid td {
            border: 0.5pt solid #94a3b8;
            padding: 4.5pt 3.5pt;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        table.grid tbody tr.zebra td { background-color: #f8fafc; }
        .bd { border-right: 1pt solid #475569 !important; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .muted { color: #94a3b8; }
        .badge-paid {
            font-size: 6.2pt; font-weight: bold; color: #15803d;
            background-color: #dcfce7; border: 0.5pt solid #86efac; padding: 1pt 3.5pt;
        }
        .badge-partial {
            font-size: 6.2pt; font-weight: bold; color: #b45309;
            background-color: #fef3c7; border: 0.5pt solid #fcd34d; padding: 1pt 3.5pt;
        }
        .badge-exempt {
            font-size: 6.2pt; font-weight: bold; color: #6b21a8;
            background-color: #f3e8ff; border: 0.5pt solid #d8b4fe; padding: 1pt 3.5pt;
        }
        .sig-table { width: 100%; border-collapse: collapse; margin-top: 12pt; page-break-inside: avoid; }
        .sig-table td { width: 33.33%; text-align: center; vertical-align: top; padding: 0 10pt; }
        .sig-role { font-size: 7pt; color: #64748b; margin: 0; }
        .sig-title { font-size: 7.8pt; font-weight: bold; color: #0f172a; text-transform: uppercase; margin: 1.5pt 0 0 0; }
        .sig-space { height: 34pt; }
        .sig-name { font-size: 7.2pt; font-weight: bold; color: #334155; margin: 0; }
        .footer-note { margin-top: 6pt; text-align: right; font-size: 6pt; color: #64748b; font-style: italic; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Pondok Pesantren Al-Fithroh</h1>
        <p>Lembar Checklist Event / Insidental Pengurus {{ $unitLabel }} &mdash; {{ $config->label }}</p>
    </div>

    <table class="meta-box">
        <tr>
            <td class="meta-label">Nama Event</td>
            <td class="meta-val" style="width: 42%;">: {{ $config->label }}</td>
            <td class="meta-label">Tahun Event</td>
            <td class="meta-val">: {{ $eventYear }}</td>
        </tr>
        <tr>
            <td class="meta-label">Unit</td>
            <td class="meta-val">: Pengurus {{ $unitLabel }}</td>
            <td class="meta-label">Jatuh Tempo</td>
            <td class="meta-val">: {{ $config->due_date_specific ? $config->due_date_specific->locale('id')->translatedFormat('d F Y') : '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Jumlah Tagihan</td>
            <td class="meta-val">: {{ $bills->count() }} pengurus</td>
            <td class="meta-label">Tgl Cetak</td>
            <td class="meta-val">: {{ now()->locale('id')->translatedFormat('d F Y') }} &nbsp;({{ strtoupper($paperSize) }} Portrait)</td>
        </tr>
    </table>

    @if($printMode === 'history')
        <table class="summary-table">
            <tr>
                <td>
                    <span class="sum-label">Total Tagihan</span>
                    <span class="sum-val">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</span>
                </td>
                <td>
                    <span class="sum-label">Total Terbayar</span>
                    <span class="sum-val" style="color: #15803d;">Rp {{ number_format($totalTerbayar, 0, ',', '.') }}</span>
                </td>
                <td>
                    <span class="sum-label">Sisa Kekurangan</span>
                    <span class="sum-val" style="color: #be123c;">Rp {{ number_format($totalSisa, 0, ',', '.') }}</span>
                </td>
            </tr>
        </table>
    @endif

    <table class="grid">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: {{ $showGenderCol ? '26%' : '30%' }}; text-align: left;" class="bd">Nama Pengurus</th>
                @if($showGenderCol)
                    <th style="width: 5%;">L/P</th>
                @endif
                <th style="width: 14%;" class="right bd">Tagihan</th>
                <th style="width: 19%;" class="bd">Bayar I (Nominal / Tgl)</th>
                <th style="width: 19%;" class="bd">Bayar II / Pelunasan</th>
                <th style="width: 12%;">Paraf / Ket</th>
            </tr>
        </thead>
        <tbody>
            @forelse($bills as $idx => $bill)
                @php $rem = max(0.0, (float) $bill->amount - (float) $bill->amount_paid); @endphp
                <tr class="{{ $idx % 2 === 1 ? 'zebra' : '' }}">
                    <td class="center muted bold">{{ $idx + 1 }}</td>
                    <td class="bold bd">
                        {{ $bill->person?->name ?? '-' }}
                        @if($bill->notes)
                            <div style="font-size: 6.2pt; color: #64748b; font-weight: normal;">{{ $bill->notes }}</div>
                        @endif
                    </td>
                    @if($showGenderCol)
                        <td class="center bold">{{ $bill->person?->gender }}</td>
                    @endif
                    <td class="right bold bd">
                        @if($bill->status === 'exempt')
                            <span class="badge-exempt">BEBAS</span>
                        @else
                            Rp {{ number_format((float) $bill->amount, 0, ',', '.') }}
                        @endif
                    </td>
                    @if($printMode === 'history')
                        <td class="center bd">
                            @if($bill->status === 'paid')
                                <span class="badge-paid">LUNAS</span>
                                @if($bill->payments->isNotEmpty())
                                    <div style="font-size: 6pt; color: #15803d; margin-top: 1pt;">
                                        {{ $bill->payments->last()->payment_date?->format('d/m/Y') }}
                                    </div>
                                @endif
                            @elseif($bill->status === 'exempt')
                                <span class="muted">&mdash;</span>
                            @elseif($bill->status === 'partial')
                                <span class="badge-partial">Rp {{ number_format((float) $bill->amount_paid, 0, ',', '.') }}</span>
                            @else
                                &nbsp;
                            @endif
                        </td>
                        <td class="center bd">
                            @if($bill->status === 'partial')
                                <span style="font-size: 6.5pt; color: #be123c; font-weight: bold;">Sisa Rp {{ number_format($rem, 0, ',', '.') }}</span>
                            @elseif($bill->status === 'paid' || $bill->status === 'exempt')
                                <span class="muted">&mdash;</span>
                            @else
                                &nbsp;
                            @endif
                        </td>
                    @else
                        <td class="center bd">{!! $bill->status === 'exempt' ? '<span class="muted">&mdash;</span>' : '&nbsp;' !!}</td>
                        <td class="center bd">{!! $bill->status === 'exempt' ? '<span class="muted">&mdash;</span>' : '&nbsp;' !!}</td>
                    @endif
                    <td>&nbsp;</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $colspanTotal }}" class="center muted" style="padding: 14pt;">
                        Belum ada tagihan pada event ini.
                    </td>
                </tr>
            @endforelse

            @for($e = 1; $e <= $extraBlankRows; $e++)
                <tr>
                    <td class="center muted">{{ $bills->count() + $e }}</td>
                    <td class="bd" style="height: 17pt;">&nbsp;</td>
                    @if($showGenderCol)<td>&nbsp;</td>@endif
                    <td class="bd">&nbsp;</td>
                    <td class="bd">&nbsp;</td>
                    <td class="bd">&nbsp;</td>
                    <td>&nbsp;</td>
                </tr>
            @endfor
        </tbody>
    </table>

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
        Dicetak oleh ELF System &bull; {{ now()->locale('id')->translatedFormat('d M Y H:i') }} WIB &bull; Skala terkunci {{ strtoupper($paperSize) }} Portrait
    </div>
</body>
</html>
