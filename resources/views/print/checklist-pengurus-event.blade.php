<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lembar Checklist Event Pengurus — {{ $config->label }}</title>
    <style>
        @page {
            size: {{ $paperSize === 'f4' ? '215mm 330mm' : 'A4 portrait' }};
            margin: 14mm 16mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
            padding: 0;
            line-height: 1.35;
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
            background: #4f46e5;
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
            max-width: 960px;
            margin: 0 auto;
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
            margin-bottom: 14px;
            border-bottom: 3px double #0f172a;
            padding-bottom: 8px;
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
            grid-template-columns: 1fr 1fr;
            gap: 5px 24px;
            margin-bottom: 14px;
            border: 1px solid #cbd5e1;
            padding: 9px 14px;
            background-color: #f8fafc;
            border-radius: 6px;
        }
        .meta-item { display: flex; align-items: center; font-size: 9.5px; }
        .meta-label {
            font-weight: 800;
            color: #475569;
            text-transform: uppercase;
            font-size: 8px;
            width: 105px;
            flex-shrink: 0;
        }
        .meta-value { font-weight: 700; color: #0f172a; }
        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.grid th {
            border: 1px solid #475569;
            background-color: #f1f5f9;
            color: #0f172a;
            text-transform: uppercase;
            font-size: 8.5px;
            font-weight: 800;
            text-align: center;
            padding: 7px 6px;
        }
        table.grid td {
            border: 1px solid #94a3b8;
            padding: 7px 8px;
            color: #1e293b;
            vertical-align: middle;
            font-size: 9.5px;
        }
        table.grid tbody tr:nth-child(even) { background-color: #f8fafc; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
        .border-dark { border-right: 1.5px solid #475569 !important; }
        .badge-paid {
            display: inline-block;
            font-size: 8px;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 4px;
            background: #dcfce7;
            color: #15803d;
        }
        .badge-exempt {
            display: inline-block;
            font-size: 8px;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 4px;
            background: #e0e7ff;
            color: #3730a3;
        }
        .badge-partial {
            display: inline-block;
            font-size: 8px;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 4px;
            background: #fef3c7;
            color: #92400e;
        }
        .summary-bar {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 14px;
            font-size: 9px;
        }
        .summary-box {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 6px 10px;
            background: #f8fafc;
        }
        .summary-box span { display: block; font-size: 7.5px; color: #64748b; text-transform: uppercase; font-weight: 700; }
        .summary-box strong { font-size: 10.5px; color: #0f172a; }
        .legend { font-size: 8.5px; color: #475569; margin-bottom: 14px; }
        .signature-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 20px;
            page-break-inside: avoid;
        }
        .signature-box { text-align: center; }
        .signature-role { font-size: 9px; color: #475569; margin: 0; }
        .signature-title { font-size: 10px; font-weight: 800; color: #0f172a; margin: 2px 0 0 0; text-transform: uppercase; }
        .signature-line { height: 48px; }
        .signature-name { font-size: 9.5px; font-weight: 700; color: #334155; margin: 0; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        @media print {
            .no-print { display: none !important; }
            .sheet { padding: 0; max-width: none; }
            .meta-container, .summary-box, table.grid th, .badge-paid, .badge-exempt, .badge-partial {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    @php
        $unitLabel   = $effectiveGender === 'L' ? 'Pengurus Putra (L)' : ($effectiveGender === 'P' ? 'Pengurus Putri (P)' : 'Putra & Putri');
        $totalBilled = (float) $bills->sum('amount');
        $totalPaid   = (float) $bills->sum('amount_paid');
        $totalRem    = max(0.0, $totalBilled - $totalPaid);
        $countPaid   = $bills->where('status', 'paid')->count();
        $countUnpaid = $bills->whereIn('status', ['unpaid', 'partial'])->count();
        $countExempt = $bills->where('status', 'exempt')->count();
    @endphp

    <form method="GET" action="{{ route('print.checklist-pengurus-event', $config->id) }}" class="toolbar no-print">
        <div class="toolbar-group">
            <a href="{{ route('keuangan.syahriah-pengurus', ['tab' => 'event']) }}" class="btn-back">← Kembali</a>
            <strong>Kertas Checklist Event Pengurus — {{ $config->label }}</strong>
        </div>
        <div class="toolbar-group">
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
                <option value="a4" @selected($paperSize === 'a4')>A4 Portrait</option>
                <option value="f4" @selected($paperSize === 'f4')>F4 Portrait</option>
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
                <button type="button" onclick="window.location.href='{{ route('print.checklist-pdf', ['type' => 'pengurus-event', 'id' => $config->id] + request()->query()) }}'" class="btn-print">Unduh PDF</button>
            </div>
        </div>
    </form>

    <div class="sheet">
        <div class="header">
            <h1>Pondok Pesantren Al-Fithroh</h1>
            <p>Lembar Kontrol &amp; Pencatatan Offline — Iuran Event / Insidental Pengurus (Internal)</p>
        </div>

        <div class="meta-container">
            <div class="meta-item">
                <span class="meta-label">Nama Event</span>
                <span class="meta-value">: {{ $config->label }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Unit Target</span>
                <span class="meta-value">: {{ $unitLabel }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Tahun / Tempo</span>
                <span class="meta-value">: {{ $eventYear }} {{ $config->due_date_specific ? '• Jatuh Tempo ' . $config->due_date_specific->locale('id')->translatedFormat('d M Y') : '' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Tanggal Cetak</span>
                <span class="meta-value">: {{ now()->locale('id')->translatedFormat('d F Y') }}</span>
            </div>
        </div>

        @if($printMode === 'history')
            <div class="summary-bar">
                <div class="summary-box">
                    <span>Total Peserta</span>
                    <strong>{{ $bills->count() }} orang ({{ $countExempt }} bebas)</strong>
                </div>
                <div class="summary-box">
                    <span>Total Tagihan</span>
                    <strong>Rp {{ number_format($totalBilled, 0, ',', '.') }}</strong>
                </div>
                <div class="summary-box">
                    <span>Sudah Masuk ({{ $countPaid }} lunas)</span>
                    <strong style="color: #15803d;">Rp {{ number_format($totalPaid, 0, ',', '.') }}</strong>
                </div>
                <div class="summary-box">
                    <span>Sisa Belum Lunas ({{ $countUnpaid }} org)</span>
                    <strong style="color: #be123c;">Rp {{ number_format($totalRem, 0, ',', '.') }}</strong>
                </div>
            </div>
        @endif

        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 4%;" class="center">No</th>
                    <th style="width: 28%; text-align: left;" class="border-dark">Nama Pengurus</th>
                    @if($effectiveGender === '')
                        <th style="width: 5%;" class="center">L/P</th>
                    @endif
                    <th style="width: 14%;" class="right border-dark">Tagihan</th>
                    <th style="width: 19%;" class="center border-dark">Bayar I (Nominal / Tgl)</th>
                    <th style="width: 19%;" class="center border-dark">Bayar II / Pelunasan</th>
                    <th style="width: 11%;" class="center">Paraf / Ket</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bills as $idx => $bill)
                    @php
                        $rem = max(0.0, (float) $bill->amount - (float) $bill->amount_paid);
                    @endphp
                    <tr>
                        <td class="center bold" style="color: #64748b;">{{ $idx + 1 }}</td>
                        <td class="bold border-dark">
                            {{ $bill->person?->name ?? '-' }}
                            @if($bill->notes)
                                <div style="font-size: 8px; color: #64748b; font-weight: 500;">{{ $bill->notes }}</div>
                            @endif
                        </td>
                        @if($effectiveGender === '')
                            <td class="center bold">{{ $bill->person?->gender }}</td>
                        @endif
                        <td class="right bold border-dark">
                            @if($bill->status === 'exempt')
                                <span class="badge-exempt">BEBAS</span>
                            @else
                                Rp {{ number_format((float)$bill->amount, 0, ',', '.') }}
                            @endif
                        </td>
                        @if($printMode === 'history')
                            <td class="center border-dark">
                                @if($bill->status === 'paid')
                                    <span class="badge-paid">LUNAS ✓</span>
                                    @if($bill->payments->isNotEmpty())
                                        <div style="font-size: 7.5px; color: #15803d; margin-top: 2px;">
                                            {{ $bill->payments->last()->payment_date?->format('d/m/Y') }}
                                        </div>
                                    @endif
                                @elseif($bill->status === 'exempt')
                                    <span style="color: #94a3b8;">—</span>
                                @elseif($bill->status === 'partial')
                                    <span class="badge-partial">Rp {{ number_format((float)$bill->amount_paid, 0, ',', '.') }}</span>
                                @else
                                    &nbsp;
                                @endif
                            </td>
                            <td class="center border-dark">
                                @if($bill->status === 'partial')
                                    <span style="font-size: 8px; color: #be123c; font-weight: 700;">Sisa Rp {{ number_format($rem, 0, ',', '.') }}</span>
                                @elseif($bill->status === 'paid' || $bill->status === 'exempt')
                                    <span style="color: #94a3b8;">—</span>
                                @else
                                    &nbsp;
                                @endif
                            </td>
                        @else
                            <td class="center border-dark">
                                @if($bill->status === 'exempt')
                                    <span style="color: #94a3b8;">—</span>
                                @endif
                            </td>
                            <td class="center border-dark">
                                @if($bill->status === 'exempt')
                                    <span style="color: #94a3b8;">—</span>
                                @endif
                            </td>
                        @endif
                        <td class="center"></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $effectiveGender === '' ? 7 : 6 }}" class="center" style="padding: 18px; color: #64748b;">
                            Belum ada tagihan pada event ini.
                        </td>
                    </tr>
                @endforelse

                @for($e = 1; $e <= $extraBlankRows; $e++)
                    <tr>
                        <td class="center" style="color: #94a3b8;">{{ $bills->count() + $e }}</td>
                        <td class="border-dark" style="height: 24px;"></td>
                        @if($effectiveGender === '')
                            <td></td>
                        @endif
                        <td class="border-dark"></td>
                        <td class="border-dark"></td>
                        <td class="border-dark"></td>
                        <td></td>
                    </tr>
                @endfor
            </tbody>
        </table>

        <div class="legend">
            <em>Urutan baris (A–Z) identik dengan Lembar Kolektif Event di Tab Event Pengurus <strong>elvith.id</strong> agar bendahara cepat memindahkan setoran offline ke sistem.</em>
        </div>

        <div class="signature-container">
            <div class="signature-box">
                <p class="signature-role">Mengetahui,</p>
                <p class="signature-title">Ketua Panitia / Lurah Pondok</p>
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
