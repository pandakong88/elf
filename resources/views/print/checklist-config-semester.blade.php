<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checklist Keuangan — {{ $config->label }}</title>
    @php
        $blankRowsCount = isset($extraBlankRows) ? max(0, (int)$extraBlankRows) : 0;
        $mode = $printMode ?? 'blank';
        $blankRowsPlacement = $blankRowsPlacement ?? 'group';
        $pageBreakMode = $pageBreakMode ?? ($pageBreakRoom ? 'room' : 'none');
        $roomHeaderColspan = 4 + count($periods);
    @endphp
    <style>
        @page {
            size: {{ $paperSize === 'f4' ? '215mm 330mm' : 'A4 portrait' }};
            margin: 15mm 20mm;
        }
        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
            padding: 0;
            line-height: 1.4;
            background-color: #fff;
        }
        .page-container {
            {{ $pageBreakMode !== 'none' ? 'page-break-after: always; break-after: page;' : '' }}
        }
        .page-container:last-child {
            page-break-after: avoid;
            break-after: avoid;
        }
        
        /* Premium Header Kop */
        .header {
            text-align: center;
            margin-bottom: 15px;
            border-bottom: 3px double #0f172a;
            padding-bottom: 8px;
            position: relative;
        }
        .header h1 {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 3px 0;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }
        .header p {
            margin: 0;
            font-size: 10px;
            color: #475569;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        
        /* Structured Meta Container */
        .meta-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px 30px;
            margin-bottom: 15px;
            border: 1px solid #cbd5e1;
            padding: 10px 18px;
            background-color: #f8fafc;
            border-radius: 6px;
        }
        .meta-item {
            display: flex;
            align-items: center;
            font-size: 9.5px;
        }
        .meta-label {
            font-weight: 800;
            color: #475569;
            text-transform: uppercase;
            font-size: 8px;
            width: 110px;
            letter-spacing: 0.5px;
            flex-shrink: 0;
        }
        .meta-value {
            font-weight: 700;
            color: #0f172a;
        }

        /* Table Design */
        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }
        table.grid th {
            border: 1px solid #475569;
            background-color: #f1f5f9;
            color: #0f172a;
            text-transform: uppercase;
            font-size: 8.5px;
            font-weight: 800;
            text-align: center;
            padding: 8px 6px;
            letter-spacing: 0.5px;
        }
        table.grid td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            color: #334155;
            vertical-align: middle;
        }
        table.grid th.border-dark, table.grid td.border-dark {
            border-right: 1.5px solid #475569;
        }
        table.grid th.border-left-dark, table.grid td.border-left-dark {
            border-left: 1.5px solid #475569;
        }
        table.grid td.center, table.grid th.center {
            text-align: center;
        }
        table.grid tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        table.grid tr.room-header td {
            background-color: #e2e8f0 !important;
            color: #0f172a;
            font-weight: 800;
            font-size: 10px;
            text-align: left;
            padding: 8px 12px;
            letter-spacing: 0.5px;
            border: 1.5px solid #475569;
        }

        /* Write lines for manual handwriting */
        .write-lines {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 2px 0;
        }
        .write-line {
            border-bottom: 1.5px dotted #cbd5e1;
            height: 11px;
        }

        /* Checkbox Design */
        .checkbox-box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 14px;
            height: 14px;
            border: 1.5px solid #334155;
            border-radius: 3px;
            background-color: #fff;
            vertical-align: middle;
            box-sizing: border-box;
        }
        .checkbox-box.checked {
            border-color: #16a34a;
            background-color: #dcfce7;
        }
        .checkbox-box.checked::after {
            content: "✓";
            font-size: 11px;
            color: #15803d;
            font-weight: 900;
            line-height: 1;
            margin-top: -0.5px;
        }

        /* Repeat headers */
        thead {
            display: table-header-group;
        }
        tr {
            page-break-inside: avoid;
        }

        /* Premium Signatures */
        .signature-container {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 30px;
            margin-top: 25px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .signature-box {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .signature-role {
            font-size: 9px;
            color: #64748b;
            margin: 0;
        }
        .signature-title {
            font-size: 10px;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            margin: 2px 0 0 0;
            letter-spacing: 0.5px;
        }
        .signature-line {
            height: 48px;
        }
        .signature-name {
            font-size: 9.5px;
            color: #334155;
            font-weight: bold;
            margin: 0;
        }

        @media print {
            .no-print { display: none; }
            body {
                background: #fff;
            }
            .meta-container {
                border: 1px solid #475569 !important;
                background-color: #f8fafc !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            table.grid th {
                background-color: #f1f5f9 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            table.grid tr.room-header td {
                background-color: #e2e8f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px; text-align: right; padding: 12px 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; font-family: sans-serif;">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between;">
            <span style="font-size: 12px; font-weight: bold; color: #475569;">Mode Cetak Kertas Checklist Keuangan (Semesteran)</span>
            <div style="display: inline-flex; align-items: center; gap: 8px; padding: 6px; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 2px 6px rgba(15,23,42,.06);">
                <label style="font: 600 12px Arial,sans-serif; color: #475569; padding-left: 6px;">Orientasi</label>
                <select aria-label="Orientasi PDF" onchange="const url = new URL(window.location.href); url.searchParams.set('orientation', this.value); window.location.href = url.toString();" style="padding: 8px 28px 8px 10px; border: 1px solid #cbd5e1; border-radius: 7px; background: #f8fafc; color: #0f172a; font-weight: 600; cursor: pointer;"><option value="portrait" @selected(request()->query('orientation', 'portrait') === 'portrait')>Portrait</option><option value="landscape" @selected(request()->query('orientation') === 'landscape')>Landscape</option></select>
                <button onclick="window.location.href='{{ route('print.checklist-pdf', ['type' => 'config', 'id' => $config->id] + request()->query()) }}'" style="padding: 9px 15px; font-size: 11px; font-weight: bold; cursor: pointer; background: #059669; color: #fff; border: 0; border-radius: 7px; box-shadow: 0 2px 4px rgba(5,150,105,.2);">Unduh PDF</button>
            </div>
        </div>
    </div>

    @if($pageBreakMode !== 'none')
        {{-- Group by dormitory and room name, render separate sheets --}}
        @php
            $grouped = collect($gridData)->groupBy(function ($item) use ($pageBreakMode) {
                if ($pageBreakMode === 'dormitory') return ($item['dormitory_name'] ?? 'Tanpa Komplek') . '|__ALL__';
                if ($pageBreakMode === 'class') return ($item['kelas_name'] ?? 'Tanpa Kelas') . '|__ALL__';
                return ($item['dormitory_name'] ?? 'Tanpa Komplek') . '|' . ($item['room_name'] ?? 'Tanpa Kamar');
            });
        @endphp
        @foreach($grouped as $key => $rows)
            @php
                [$dormName, $roomName] = explode('|', $key, 2);
            @endphp
            <div class="page-container" style="{{ !$loop->first ? 'margin-top: 20px;' : '' }}">
                <div class="header">
                    <h1>Pondok Pesantren Al-Fithroh</h1>
                    <p>Buku Pedoman Keuangan Santri — Lembar Checklist Tagihan Semesteran</p>
                </div>

                <div class="meta-container">
                    <div class="meta-item">
                        <span class="meta-label">{{ $pageBreakMode === 'class' ? 'Kelas' : 'Komplek' }}</span>
                        <span class="meta-value">: {{ $pageBreakMode === 'class' ? $dormName : ($dormName . ($pageBreakMode === 'dormitory' ? ' (SEMUA KAMAR)' : ' (KAMAR: ' . strtoupper($roomName) . ')')) }}</span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Nama Iuran</span>
                        <span class="meta-value">: {{ $config->label }}</span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Tipe Tagihan</span>
                        <span class="meta-value">: {{ strtoupper(str_replace('_', ' ', $config->type)) }}</span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Tarif Tagihan</span>
                        <span class="meta-value" style="color: #047857; font-weight: 800;">: Rp {{ number_format($config->amount, 0, ',', '.') }} / Semester (Setara Rp {{ number_format($config->amount/6, 0, ',', '.') }}/bln)</span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Tahun Buku</span>
                        <span class="meta-value">: {{ $year }}</span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Tgl Cetak</span>
                        <span class="meta-value">: {{ now()->translatedFormat('d F Y') }}</span>
                    </div>
                </div>

                <table class="grid">
                    <thead>
                        <tr>
                            <th style="width: 6%;" class="center">No</th>
                            <th style="width: 33%; text-align: left;" class="border-dark">Nama Lengkap Santri</th>
                            <th class="center border-dark" style="width: 15%;">Tunggakan</th>
                            @foreach($periods as $periodKey => $periodLabel)
                                <th class="center" style="width: 18%;">
                                    <div>{{ $periodLabel }}</div>
                                    <div style="font-size: 7.5px; font-weight: 700; color: #047857; margin-top: 1px;">(Rp {{ number_format($config->amount, 0, ',', '.') }})</div>
                                </th>
                            @endforeach
                            <th class="center border-left-dark" style="width: 10%;">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $currentRoom = null; @endphp
                        @foreach($rows as $i => $row)
                            @if($pageBreakMode === 'dormitory' && $currentRoom !== ($row['room_name'] ?? 'Tanpa Kamar'))
                                <tr class="room-header"><td colspan="{{ $roomHeaderColspan }}">KAMAR: {{ strtoupper($row['room_name'] ?? 'Tanpa Kamar') }}</td></tr>
                                @php $currentRoom = $row['room_name'] ?? 'Tanpa Kamar'; @endphp
                            @endif
                            <tr>
                                <td class="center" style="color: #64748b; font-weight: bold;">{{ $i + 1 }}</td>
                                <td style="font-weight: bold; font-size: 10px; color: #0f172a; white-space: nowrap;" class="border-dark">{{ $row['person']->name }}</td>
                                <td class="center font-bold border-dark" style="color: #b91c1c;">
                                    @if($row['tunggakanLamaSum'] > 0)
                                        Rp {{ number_format($row['tunggakanLamaSum'], 0, ',', '.') }}
                                    @else
                                        <span style="color: #cbd5e1;">—</span>
                                    @endif
                                </td>
                                @foreach($row['bills'] as $periodKey => $bill)
                                    <td class="center font-bold" style="padding: 5px 6px;">
                                        @if($mode === 'history')
                                            @if($bill)
                                                @if($bill->status === 'paid')
                                                    <div style="display: inline-flex; align-items: center; justify-content: center; gap: 3px;">
                                                        <span class="checkbox-box checked"></span>
                                                        <span style="color: #15803d; font-size: 8px; font-weight: 800;">LUNAS</span>
                                                    </div>
                                                @elseif($bill->status === 'exempt')
                                                    <span style="color: #7c3aed; font-size: 8.5px; font-weight: 800; background: #f3e8ff; padding: 1px 4px; border-radius: 3px; border: 1px solid #d8b4fe;">CUTI</span>
                                                @else
                                                    @php
                                                        $remaining = (float)$bill->amount - (float)$bill->amount_paid;
                                                    @endphp
                                                    <div style="display: inline-flex; align-items: center; justify-content: center; gap: 4px;">
                                                        <span class="checkbox-box"></span>
                                                        <span style="font-size: 9px; font-weight: 800; color: #0f172a; white-space: nowrap;">
                                                            Rp {{ number_format($remaining, 0, ',', '.') }}
                                                        </span>
                                                    </div>
                                                @endif
                                            @else
                                                <span style="color: #cbd5e1; font-weight: normal;">—</span>
                                            @endif
                                        @else
                                            <span class="checkbox-box"></span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="center border-left-dark" style="color: #15803d; font-weight: bold; font-size: 8.5px;">
                                    @if(isset($row['lunasDiMukaLabel']) && $row['lunasDiMukaLabel'])
                                        {{ $row['lunasDiMukaLabel'] }}
                                    @else
                                        <span style="color: #cbd5e1; font-weight: normal;">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach

                        {{-- Extra Blank Rows --}}
                        @if($blankRowsCount > 0 && ($blankRowsPlacement === 'group' || $loop->last))
                            @for($b = 1; $b <= $blankRowsCount; $b++)
                                <tr>
                                    <td class="center" style="color: #94a3b8; font-weight: bold;">{{ count($rows) + $b }}</td>
                                    <td class="border-dark">&nbsp;</td>
                                    <td class="center border-dark" style="color: #cbd5e1;">—</td>
                                    @foreach($periods as $periodKey => $periodLabel)
                                        <td class="center">&nbsp;</td>
                                    @endforeach
                                    <td class="center border-left-dark">&nbsp;</td>
                                </tr>
                            @endfor
                        @endif
                    </tbody>
                </table>

                <div class="signature-container">
                    <div class="signature-box">
                        <span class="signature-role">Diserahkan Oleh,</span>
                        <span class="signature-title">Bendahara Komplek</span>
                        <div class="signature-line"></div>
                        <p class="signature-name">( .................................... )</p>
                    </div>
                    <div class="signature-box">
                        <span class="signature-role">Diperiksa Oleh,</span>
                        <span class="signature-title">Musyrif Komplek</span>
                        <div class="signature-line"></div>
                        <p class="signature-name">( .................................... )</p>
                    </div>
                    <div class="signature-box">
                        <span class="signature-role">Diterima Oleh,</span>
                        <span class="signature-title">Bendahara Pusat</span>
                        <div class="signature-line"></div>
                        <p class="signature-name">( .................................... )</p>
                    </div>
                </div>
            </div>
        @endforeach
    @else
        {{-- Unified page layout --}}
        <div class="page-container">
            <div class="header">
                <h1>Pondok Pesantren Al-Fithroh</h1>
                <p>Buku Pedoman Keuangan Santri — Lembar Checklist Tagihan Semesteran</p>
            </div>

            <div class="meta-container">
                @if($config->target_type === 'kelas')
                    <div class="meta-item">
                        <span class="meta-label">Kelas</span>
                        <span class="meta-value">: {{ $kelasList->pluck('name')->implode(', ') }}</span>
                    </div>
                @else
                    <div class="meta-item">
                        <span class="meta-label">Komplek</span>
                        <span class="meta-value">: {{ $dormitories->pluck('name')->implode(', ') }}</span>
                    </div>
                @endif
                <div class="meta-item">
                    <span class="meta-label">Nama Iuran</span>
                    <span class="meta-value">: {{ $config->label }}</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label">Tipe Tagihan</span>
                    <span class="meta-value">: {{ strtoupper(str_replace('_', ' ', $config->type)) }}</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label">Tarif Tagihan</span>
                    <span class="meta-value" style="color: #047857; font-weight: 800;">: Rp {{ number_format($config->amount, 0, ',', '.') }} / Semester (Setara Rp {{ number_format($config->amount/6, 0, ',', '.') }}/bln)</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label">Tahun Buku</span>
                    <span class="meta-value">: {{ $year }}</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label">Tgl Cetak</span>
                    <span class="meta-value">: {{ now()->translatedFormat('d F Y') }}</span>
                </div>
            </div>

            <table class="grid">
                <thead>
                    <tr>
                        <th style="width: 5%;" class="center">No</th>
                        <th style="width: 28%; text-align: left;" class="border-dark">Nama Lengkap Santri</th>
                        <th class="center border-dark" style="width: 15%;">Tunggakan</th>
                        @foreach($periods as $periodKey => $periodLabel)
                            <th class="center" style="width: 18%;">
                                <div>{{ $periodLabel }}</div>
                                <div style="font-size: 7.5px; font-weight: 700; color: #047857; margin-top: 1px;">(Rp {{ number_format($config->amount, 0, ',', '.') }})</div>
                            </th>
                        @endforeach
                        <th class="center border-left-dark" style="width: 13%;">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @php $currentGroup = null; $counter = 1; @endphp
                    @foreach($gridData as $i => $row)
                        @php 
                            if ($config->target_type === 'kelas') {
                                $groupKey = $row['kelas_name'] ?? 'Tanpa Kelas';
                                $groupLabel = "🏫 KELAS: " . strtoupper($groupKey) . ($row['kelas_jenjang'] ? " (" . strtoupper($row['kelas_jenjang']) . ")" : "");
                            } else {
                                $roomName = $row['room_name'] ?? 'Tanpa Kamar'; 
                                $dormName = $row['dormitory_name'] ?? '';
                                $groupKey = $dormName . ' - ' . $roomName;
                                $groupLabel = "🏢 " . strtoupper($dormName) . " — KAMAR: " . strtoupper($roomName);
                            }
                        @endphp
                        @if($currentGroup !== $groupKey)
                            @if($currentGroup !== null && $blankRowsCount > 0 && $blankRowsPlacement === 'group')
                                @for($b = 1; $b <= $blankRowsCount; $b++)
                                    <tr>
                                        <td class="center" style="color: #94a3b8; font-weight: bold;">{{ $counter++ }}</td>
                                        <td class="border-dark">&nbsp;</td>
                                        <td class="center border-dark" style="color: #cbd5e1;">—</td>
                                        @foreach($periods as $periodKey => $periodLabel)
                                            <td class="center">&nbsp;</td>
                                        @endforeach
                                        <td class="center border-left-dark">&nbsp;</td>
                                    </tr>
                                @endfor
                            @endif

                            <tr class="room-header">
                                <td colspan="{{ 4 + count($periods) }}">
                                    {{ $groupLabel }}
                                </td>
                            </tr>
                            @php $currentGroup = $groupKey; @endphp
                        @endif
                        <tr>
                            <td class="center" style="color: #64748b; font-weight: bold;">{{ $counter++ }}</td>
                            <td style="font-weight: bold; font-size: 10px; color: #0f172a; white-space: nowrap;" class="border-dark">{{ $row['person']->name }}</td>
                            <td class="center font-bold border-dark" style="color: #b91c1c;">
                                @if($row['tunggakanLamaSum'] > 0)
                                    Rp {{ number_format($row['tunggakanLamaSum'], 0, ',', '.') }}
                                @else
                                    <span style="color: #cbd5e1;">—</span>
                                @endif
                            </td>
                            @foreach($row['bills'] as $periodKey => $bill)
                                <td class="center font-bold" style="padding: 5px 6px;">
                                    @if($mode === 'history')
                                        @if($bill)
                                            @if($bill->status === 'paid')
                                                <div style="display: inline-flex; align-items: center; justify-content: center; gap: 3px;">
                                                    <span class="checkbox-box checked"></span>
                                                    <span style="color: #15803d; font-size: 8px; font-weight: 800;">LUNAS</span>
                                                </div>
                                            @elseif($bill->status === 'exempt')
                                                <span style="color: #7e22ce; font-size: 8px; font-weight: 800; background: #f3e8ff; padding: 1px 4px; border-radius: 3px; border: 1px solid #d8b4fe;">CUTI</span>
                                            @else
                                                @php
                                                    $remaining = (float)$bill->amount - (float)$bill->amount_paid;
                                                @endphp
                                                <div style="display: inline-flex; align-items: center; justify-content: center; gap: 4px;">
                                                    <span class="checkbox-box"></span>
                                                    <span style="font-size: 9px; font-weight: 800; color: #0f172a; white-space: nowrap;">
                                                        Rp {{ number_format($remaining, 0, ',', '.') }}
                                                    </span>
                                                </div>
                                            @endif
                                        @else
                                            <span style="color: #cbd5e1; font-weight: normal;">—</span>
                                        @endif
                                    @else
                                        <span class="checkbox-box"></span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="center border-left-dark" style="color: #15803d; font-weight: bold; font-size: 8.5px;">
                                @if(isset($row['lunasDiMukaLabel']) && $row['lunasDiMukaLabel'])
                                    {{ $row['lunasDiMukaLabel'] }}
                                @else
                                    <span style="color: #cbd5e1; font-weight: normal;">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    @if($blankRowsCount > 0)
                        @for($b = 1; $b <= $blankRowsCount; $b++)
                            <tr>
                                <td class="center" style="color: #94a3b8; font-weight: bold;">{{ $counter++ }}</td>
                                <td class="border-dark">&nbsp;</td>
                                <td class="center border-dark" style="color: #cbd5e1;">—</td>
                                @foreach($periods as $periodKey => $periodLabel)
                                    <td class="center">&nbsp;</td>
                                @endforeach
                                <td class="center border-left-dark">&nbsp;</td>
                            </tr>
                        @endfor
                    @endif
                </tbody>
            </table>

            <div class="signature-container">
                <div class="signature-box">
                    <span class="signature-role">Diserahkan Oleh,</span>
                    <span class="signature-title">Bendahara Komplek</span>
                    <div class="signature-line"></div>
                    <p class="signature-name">( .................................... )</p>
                </div>
                <div class="signature-box">
                    <span class="signature-role">Diperiksa Oleh,</span>
                    <span class="signature-title">Musyrif Komplek</span>
                    <div class="signature-line"></div>
                    <p class="signature-name">( .................................... )</p>
                </div>
                <div class="signature-box">
                    <span class="signature-role">Diterima Oleh,</span>
                    <span class="signature-title">Bendahara Pusat</span>
                    <div class="signature-line"></div>
                    <p class="signature-name">( .................................... )</p>
                </div>
            </div>
        </div>
    @endif
</body>
</html>
