<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lembar Checklist Syahriah Pengurus {{ $year }}</title>
    <style>
        @page {
            size: {{ $paperSize === 'f4' ? '330mm 215mm' : '297mm 210mm' }};
            margin: 12mm 14mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            font-size: 9px;
            color: #1e293b;
            margin: 0;
            padding: 0;
            line-height: 1.3;
            background-color: #fff;
        }
        .toolbar {
            padding: 12px 18px;
            background: #f8fafc;
            border-bottom: 1px solid #cbd5e1;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 12px;
        }
        .toolbar-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .toolbar select {
            padding: 6px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #fff;
            font-size: 12px;
            font-weight: 600;
            color: #0f172a;
        }
        .btn-print {
            padding: 8px 18px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            background: #0891b2;
            color: #fff;
            border: 0;
            border-radius: 8px;
        }
        .btn-back {
            padding: 7px 14px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            background: #e2e8f0;
            color: #334155;
            border-radius: 8px;
        }
        .sheet {
            padding: 14px 18px;
            overflow-x: auto;
        }
        @media screen and (max-width: 640px) {
            .toolbar { padding: 10px 12px; }
            .toolbar-group { width: 100%; display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
            .toolbar-group:first-child { display: flex; align-items: center; }
            .toolbar select, .btn-print { width: 100%; padding: 8px 10px; font-size: 12px; }
            .btn-print { grid-column: span 2; }
            .sheet { padding: 10px 12px; }
        }
        .header {
            text-align: center;
            margin-bottom: 12px;
            border-bottom: 3px double #0f172a;
            padding-bottom: 7px;
        }
        .header h1 {
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 2px 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .header p {
            margin: 0;
            font-size: 10px;
            color: #475569;
            font-weight: 600;
        }
        .meta-container {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 4px 20px;
            margin-bottom: 12px;
            border: 1px solid #cbd5e1;
            padding: 8px 14px;
            background-color: #f8fafc;
            border-radius: 6px;
        }
        .meta-item {
            display: flex;
            align-items: center;
            font-size: 9px;
        }
        .meta-label {
            font-weight: 800;
            color: #475569;
            text-transform: uppercase;
            font-size: 7.5px;
            width: 90px;
            flex-shrink: 0;
        }
        .meta-value {
            font-weight: 700;
            color: #0f172a;
        }
        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.grid th {
            border: 1px solid #475569;
            background-color: #f1f5f9;
            color: #0f172a;
            text-transform: uppercase;
            font-size: 8px;
            font-weight: 800;
            text-align: center;
            padding: 6px 4px;
        }
        table.grid td {
            border: 1px solid #94a3b8;
            padding: 6px 5px;
            color: #1e293b;
            vertical-align: middle;
            font-size: 9px;
        }
        table.grid tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
        .border-dark { border-right: 1.5px solid #475569 !important; }
        .checkbox-box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 14px;
            height: 14px;
            border: 1.2px solid #334155;
            border-radius: 2px;
            background: #fff;
            vertical-align: middle;
        }
        .checkbox-box.checked {
            border-color: #15803d;
            background: #dcfce7;
            color: #15803d;
            font-weight: 900;
            font-size: 10px;
        }
        .badge-exempt {
            display: inline-block;
            font-size: 7px;
            font-weight: 800;
            padding: 1px 4px;
            border-radius: 3px;
            background: #e0e7ff;
            color: #3730a3;
            text-transform: uppercase;
        }
        .badge-partial {
            display: inline-block;
            font-size: 7px;
            font-weight: 800;
            padding: 1px 3px;
            border-radius: 3px;
            background: #fef3c7;
            color: #92400e;
        }
        .legend {
            font-size: 8px;
            color: #475569;
            margin-bottom: 14px;
        }
        .signature-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .signature-box { text-align: center; }
        .signature-role { font-size: 9px; color: #475569; margin: 0; }
        .signature-title { font-size: 10px; font-weight: 800; color: #0f172a; margin: 2px 0 0 0; text-transform: uppercase; }
        .signature-line { height: 46px; }
        .signature-name { font-size: 9.5px; font-weight: 700; color: #334155; margin: 0; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        @media print {
            .no-print { display: none !important; }
            .sheet { padding: 0; }
            .meta-container, table.grid th, .checkbox-box.checked, .badge-exempt, .badge-partial {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    @php
        $unitLabel = $effectiveGender === 'L' ? 'Pengurus Putra (L)' : ($effectiveGender === 'P' ? 'Pengurus Putri (P)' : 'Putra & Putri');
        $periodLabel = match ($period) {
            'sem1' => "Semester 1 (Jan–Jun {$year})",
            'sem2' => "Semester 2 (Jul–Des {$year})",
            default => "1 Tahun Penuh (Jan–Des {$year})",
        };
    @endphp

    <form method="GET" action="{{ route('print.checklist-pengurus-bulanan') }}" class="toolbar no-print">
        <div class="toolbar-group">
            <a href="{{ route('keuangan.syahriah-pengurus', ['tab' => 'kolektif']) }}" class="btn-back">← Kembali</a>
            <strong>Kertas Checklist Syahriah Bulanan Pengurus</strong>
        </div>
        <div class="toolbar-group">
            <select name="year" onchange="this.form.submit()">
                @for($y = now()->year - 1; $y <= now()->year + 2; $y++)
                    <option value="{{ $y }}" @selected($year === $y)>Tahun {{ $y }}</option>
                @endfor
            </select>
            <select name="period" onchange="this.form.submit()">
                <option value="full" @selected($period === 'full')>Full 12 Bulan</option>
                <option value="sem1" @selected($period === 'sem1')>Semester 1 (Jan–Jun)</option>
                <option value="sem2" @selected($period === 'sem2')>Semester 2 (Jul–Des)</option>
            </select>
            @if(!$isGenderScoped)
                <select name="gender" onchange="this.form.submit()">
                    <option value="" @selected($effectiveGender === '')>Semua Unit (L &amp; P)</option>
                    <option value="L" @selected($effectiveGender === 'L')>Putra (L)</option>
                    <option value="P" @selected($effectiveGender === 'P')>Putri (P)</option>
                </select>
            @endif
            <select name="print_mode" onchange="this.form.submit()">
                <option value="history" @selected($printMode === 'history')>Tampilkan Status Sistem</option>
                <option value="blank" @selected($printMode === 'blank')>Kosong (Manual Murni)</option>
            </select>
            <select name="paper_size" onchange="this.form.submit()">
                <option value="a4" @selected($paperSize === 'a4')>A4 Landscape</option>
                <option value="f4" @selected($paperSize === 'f4')>F4 Landscape</option>
            </select>
            <select name="extra_rows" onchange="this.form.submit()">
                <option value="0" @selected($extraBlankRows === 0)>0 Baris Cadangan</option>
                <option value="3" @selected($extraBlankRows === 3)>+3 Baris Cadangan</option>
                <option value="5" @selected($extraBlankRows === 5)>+5 Baris Cadangan</option>
                <option value="10" @selected($extraBlankRows === 10)>+10 Baris Cadangan</option>
            </select>
            <div style="display: inline-flex; align-items: center; gap: 8px; padding: 6px; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 2px 6px rgba(15,23,42,.06);">
                <label style="font: 600 12px Arial,sans-serif; color: #475569; padding-left: 6px;">Orientasi</label>
                <select name="orientation" aria-label="Orientasi PDF" onchange="this.form.submit()" style="padding: 8px 28px 8px 10px; border: 1px solid #cbd5e1; border-radius: 7px; background: #f8fafc; color: #0f172a; font-weight: 600; cursor: pointer;"><option value="portrait" @selected(request()->query('orientation') === 'portrait')>Portrait</option><option value="landscape" @selected(request()->query('orientation', 'landscape') === 'landscape')>Landscape</option></select>
                <button type="button" onclick="window.location.href='{{ route('print.checklist-pdf', ['type' => 'pengurus-bulanan'] + request()->query()) }}'" class="btn-print">Unduh PDF</button>
            </div>
        </div>
    </form>

    <div class="sheet">
        <div class="header">
            <h1>Pondok Pesantren Al-Fithroh</h1>
            <p>Lembar Kontrol &amp; Pencatatan Offline — Syahriah Bulanan Pengurus (Internal)</p>
        </div>

        <div class="meta-container">
            <div class="meta-item">
                <span class="meta-label">Unit</span>
                <span class="meta-value">: {{ $unitLabel }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Periode</span>
                <span class="meta-value">: {{ $periodLabel }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Jumlah Pengurus</span>
                <span class="meta-value">: {{ $rows->count() }} orang aktif</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Tarif Standar</span>
                <span class="meta-value">:
                    @if($effectiveGender === 'L')
                        Rp {{ number_format($tariffL, 0, ',', '.') }}/bln
                    @elseif($effectiveGender === 'P')
                        Rp {{ number_format($tariffP, 0, ',', '.') }}/bln
                    @else
                        L: Rp {{ number_format($tariffL, 0, ',', '.') }} • P: Rp {{ number_format($tariffP, 0, ',', '.') }}
                    @endif
                </span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Mode Cetak</span>
                <span class="meta-value">: {{ $printMode === 'blank' ? 'Kosong (Manual Offline)' : 'Sinkron Status Sistem' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Tanggal Cetak</span>
                <span class="meta-value">: {{ now()->locale('id')->translatedFormat('d F Y') }}</span>
            </div>
        </div>

        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 3%;" class="center">No</th>
                    <th style="width: {{ $period === 'full' ? '21%' : '28%' }}; text-align: left;" class="border-dark">Nama Pengurus</th>
                    @if($effectiveGender === '')
                        <th style="width: 3.5%;" class="center">L/P</th>
                    @endif
                    <th style="width: 9%;" class="center border-dark">Tunggakan &lt;{{ $year }}</th>
                    @foreach($months as $mNum => $mLabel)
                        <th class="center">{{ $mLabel }}</th>
                    @endforeach
                    <th style="width: 11%;" class="center">Ket / Paraf</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $idx => $row)
                    <tr>
                        <td class="center bold" style="color: #64748b;">{{ $idx + 1 }}</td>
                        <td class="bold border-dark" style="white-space: nowrap;">
                            {{ $row['person']->name }}
                            @if($row['is_waived'])
                                <span class="badge-exempt" style="margin-left: 4px;">Bebas</span>
                            @endif
                        </td>
                        @if($effectiveGender === '')
                            <td class="center bold">{{ $row['person']->gender }}</td>
                        @endif
                        <td class="center border-dark" style="font-size: 8px; {{ $row['prior_arrears'] > 0 && $printMode === 'history' ? 'color:#be123c; font-weight:800;' : 'color:#94a3b8;' }}">
                            @if($printMode === 'history' && $row['prior_arrears'] > 0)
                                Rp {{ number_format($row['prior_arrears'], 0, ',', '.') }}
                            @else
                                —
                            @endif
                        </td>
                        @foreach($months as $mNum => $mLabel)
                            @php
                                $b = $row['bills'][$mNum] ?? null;
                            @endphp
                            <td class="center">
                                @if($printMode === 'blank')
                                    @if($row['is_waived'])
                                        <span class="badge-exempt">Bebas</span>
                                    @else
                                        <span class="checkbox-box"></span>
                                    @endif
                                @else
                                    @if($b && $b->status === 'paid')
                                        <span class="checkbox-box checked">✓</span>
                                    @elseif(($b && $b->status === 'exempt') || $row['is_waived'])
                                        <span class="badge-exempt">Bebas</span>
                                    @elseif($b && $b->status === 'partial')
                                        <span class="badge-partial">Cicil</span>
                                    @else
                                        <span class="checkbox-box"></span>
                                    @endif
                                @endif
                            </td>
                        @endforeach
                        <td></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($months) + ($effectiveGender === '' ? 5 : 4) }}" class="center" style="padding: 16px; color: #64748b;">
                            Belum ada data pengurus aktif pada unit ini.
                        </td>
                    </tr>
                @endforelse

                @for($e = 1; $e <= $extraBlankRows; $e++)
                    <tr>
                        <td class="center" style="color: #94a3b8;">{{ $rows->count() + $e }}</td>
                        <td class="border-dark" style="height: 22px;"></td>
                        @if($effectiveGender === '')
                            <td></td>
                        @endif
                        <td class="border-dark"></td>
                        @foreach($months as $mNum => $mLabel)
                            <td class="center"><span class="checkbox-box"></span></td>
                        @endforeach
                        <td></td>
                    </tr>
                @endfor
            </tbody>
        </table>

        <div class="legend">
            <strong>Keterangan:</strong>
            <span class="checkbox-box checked" style="width:11px;height:11px;font-size:8px;">✓</span> = Lunas di sistem &nbsp;|&nbsp;
            <span class="checkbox-box" style="width:11px;height:11px;"></span> = Belum lunas (centang/tulis tgl bayar offline) &nbsp;|&nbsp;
            <span class="badge-exempt">Bebas</span> = Bebas Syahriah Bulanan &nbsp;|&nbsp;
            <em>Urutan baris (A–Z) identik dengan Tab Lembar Kolektif di elvith.id agar mudah dipindah ke sistem.</em>
        </div>

        <div class="signature-container">
            <div class="signature-box">
                <p class="signature-role">Mengetahui,</p>
                <p class="signature-title">Pengurus / Lurah Pondok</p>
                <div class="signature-line"></div>
                <p class="signature-name">( ................................................ )</p>
            </div>
            <div class="signature-box">
                <p class="signature-role">{{ now()->locale('id')->translatedFormat('d F Y') }}</p>
                <p class="signature-title">Bendahara {{ $effectiveGender === 'L' ? 'Putra' : ($effectiveGender === 'P' ? 'Putri' : 'Pondok') }}</p>
                <div class="signature-line"></div>
                <p class="signature-name">( {{ auth()->user()?->name ?? '................................................' }} )</p>
            </div>
        </div>
    </div>
</body>
</html>
