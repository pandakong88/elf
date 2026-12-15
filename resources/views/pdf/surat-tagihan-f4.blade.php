<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
    <title>Surat Pemberitahuan Administrasi — {{ $batch->title }}</title>
    <style>
        @page {
            margin: 10mm 19mm 9mm 19mm;
        }
        body {
            font-family: "DejaVu Serif", "Times New Roman", Georgia, serif;
            font-size: 9.8pt;
            line-height: 1.40;
            color: #000000;
            background: #ffffff;
        }
        p, div, table, tr, td, th {
            box-sizing: border-box;
        }
        .letter-page {
            width: 100%;
            page-break-after: always;
        }
        .letter-page:last-child {
            page-break-after: auto;
        }

        /* ── 1. KOP SURAT RESMI AL-FITHROH (PERSIS PROPORSI CONTOH RESMI) ── */
        .kop-wrapper {
            border-bottom: 1.8pt solid #000000;
            padding-bottom: 4pt;
            margin-bottom: 9pt;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-logo-cell {
            width: 86pt;
            vertical-align: middle;
            text-align: center;
            padding-right: 4pt;
        }
        .kop-logo {
            width: 82pt;
            height: auto;
            display: block;
            margin: 0 auto;
        }
        .kop-text-cell {
            vertical-align: middle;
            text-align: center;
            padding-right: 6pt;
        }
        .kop-subtitle {
            font-size: 12.5pt;
            font-weight: bold;
            letter-spacing: 0.4pt;
            color: #000000;
            text-transform: uppercase;
            line-height: 1.12;
        }
        .kop-title {
            font-size: 34pt;
            font-weight: bold;
            letter-spacing: 1.2pt;
            color: #000000;
            text-transform: uppercase;
            line-height: 0.98;
            margin-top: 1pt;
        }
        .kop-title.long-name {
            font-size: 16.5pt;
            letter-spacing: 0.3pt;
            line-height: 1.15;
        }
        .kop-address {
            font-size: 8.9pt;
            color: #000000;
            margin-top: 2.5pt;
            line-height: 1.2;
        }

        /* ── 2. NOMOR, HAL & TANGGAL ── */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 9pt;
            font-size: 9.6pt;
        }
        .meta-table td {
            vertical-align: top;
            padding: 0.6pt 0;
        }
        .meta-label {
            width: 34pt;
        }
        .meta-colon {
            width: 10pt;
            text-align: center;
        }
        .meta-date {
            text-align: right;
            width: 165pt;
            white-space: nowrap;
        }

        /* ── 3. TUJUAN SURAT (POLOS RESMI TANPA KOTAK) ── */
        .recipient-block {
            margin-bottom: 8pt;
            font-size: 9.6pt;
            line-height: 1.34;
        }
        .recipient-name {
            font-weight: bold;
            text-transform: uppercase;
        }
        .recipient-loc {
            font-size: 8.6pt;
            color: #222222;
        }

        /* ── 4. SALAM ARAB (TENGAH) & PARAGRAF RESMI MENJOROK ── */
        .salam-wrap {
            text-align: center;
            margin: 4pt 0 7pt 0;
        }
        .salam-img {
            height: 15.5pt;
            width: auto;
        }
        .salam-fallback {
            font-style: italic;
            font-weight: bold;
            font-size: 9.6pt;
        }
        .paragraph {
            text-align: justify;
            text-indent: 28pt;
            margin: 0 0 6pt 0;
            font-size: 9.6pt;
            line-height: 1.42;
        }

        /* ── 5. TABEL 4 KOLOM HITAM-PUTIH KLASIK BERSIH ── */
        .bill-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4pt;
            margin-bottom: 3.5pt;
            font-size: 8.9pt;
        }
        .bill-table th {
            border: 0.8pt solid #000000;
            background: #ffffff;
            color: #000000;
            padding: 4.4pt 5.5pt;
            text-align: center;
            font-weight: bold;
            line-height: 1.2;
        }
        .bill-table td {
            border: 0.7pt solid #000000;
            padding: 3.2pt 5.5pt;
            vertical-align: middle;
            color: #000000;
        }
        .bill-table td.center {
            text-align: center;
        }
        .bill-table td.right {
            text-align: right;
            white-space: nowrap;
        }
        .section-row td {
            background: #f5f5f5;
            font-weight: bold;
            font-size: 8.7pt;
            padding: 3pt 5.5pt;
            text-align: left;
        }
        .section-note {
            font-weight: normal;
            font-style: italic;
            font-size: 8pt;
        }
        .subtotal-row td {
            background: #ffffff;
            font-weight: bold;
            font-size: 8.7pt;
            padding: 3pt 5.5pt;
        }
        .empty-lunas-row td {
            font-style: italic;
            font-size: 8.7pt;
        }
        .grand-total-row td {
            font-weight: bold;
            font-size: 9.5pt;
            padding: 4.2pt 5.5pt;
            background: #ffffff;
            border-top: 1.1pt solid #000000;
            border-bottom: 1.1pt solid #000000;
        }
        .terbilang-line {
            font-size: 8.2pt;
            font-style: italic;
            margin-top: 2pt;
            margin-bottom: 3.5pt;
            color: #111111;
        }
        .table-ket {
            font-size: 8.5pt;
            line-height: 1.35;
            margin-bottom: 6pt;
            text-align: justify;
        }

        /* ── 6. BAGIAN BAWAH: INFO PEMBAYARAN (KIRI) & QR PENGESAHAN (KANAN) ── */
        .bottom-area {
            margin-top: 6pt;
            page-break-inside: avoid;
        }
        .bottom-table {
            width: 100%;
            border-collapse: collapse;
        }
        .bottom-left {
            width: 65%;
            vertical-align: top;
            padding-right: 12pt;
            font-size: 8pt;
            line-height: 1.36;
            color: #111111;
        }
        .bottom-right {
            width: 35%;
            vertical-align: top;
            text-align: center;
            font-size: 9pt;
            color: #000000;
        }
        .pay-title {
            font-weight: bold;
            font-size: 8.2pt;
            margin-bottom: 2pt;
            text-decoration: underline;
        }
        .pay-row {
            margin-bottom: 1.5pt;
        }
        .cutoff-line {
            margin-top: 3pt;
            font-size: 7.4pt;
            font-style: italic;
            color: #333333;
            line-height: 1.3;
        }
        .auth-hormat {
            font-size: 9pt;
            margin-bottom: 0.5pt;
        }
        .auth-role {
            font-weight: bold;
            font-size: 9.1pt;
            margin-bottom: 4pt;
        }
        .qr-img {
            width: 54pt;
            height: 54pt;
            display: block;
            margin: 0 auto 2.5pt auto;
        }
        .qr-caption {
            font-size: 7pt;
            line-height: 1.2;
            color: #111111;
        }

        /* ── 7. CATATAN RESMI CETAK OTOMATIS ── */
        .auto-footer {
            margin-top: 7pt;
            padding-top: 3.5pt;
            border-top: 0.6pt solid #999999;
            text-align: center;
            font-size: 7.2pt;
            font-style: italic;
            color: #333333;
            line-height: 1.28;
        }

        /* ── MODE TIGHT (4–6 baris rincian) ── */
        .letter-page.tight .kop-wrapper { padding-bottom: 3.5pt; margin-bottom: 6pt; }
        .letter-page.tight .kop-logo-cell { width: 76pt; }
        .letter-page.tight .kop-logo { width: 72pt; }
        .letter-page.tight .kop-subtitle { font-size: 11.5pt; }
        .letter-page.tight .kop-title { font-size: 30pt; }
        .letter-page.tight .kop-title.long-name { font-size: 15pt; }
        .letter-page.tight .kop-address { font-size: 8.4pt; margin-top: 2pt; }
        .letter-page.tight .meta-table { margin-bottom: 6pt; font-size: 9.2pt; }
        .letter-page.tight .recipient-block { margin-bottom: 5.5pt; font-size: 9.2pt; line-height: 1.28; }
        .letter-page.tight .salam-wrap { margin: 3pt 0 4.5pt 0; }
        .letter-page.tight .salam-img { height: 14pt; }
        .letter-page.tight .paragraph { margin-bottom: 4.5pt; font-size: 9.2pt; line-height: 1.35; }
        .letter-page.tight .bill-table { font-size: 8.4pt; margin-top: 3.5pt; margin-bottom: 2.5pt; }
        .letter-page.tight .bill-table th { padding: 3.2pt 5pt; }
        .letter-page.tight .bill-table td { padding: 2.3pt 5pt; }
        .letter-page.tight .section-row td,
        .letter-page.tight .subtotal-row td { padding: 2.2pt 5pt; font-size: 8.2pt; }
        .letter-page.tight .grand-total-row td { padding: 3.2pt 5pt; font-size: 8.9pt; }
        .letter-page.tight .table-ket { font-size: 8pt; margin-bottom: 4pt; line-height: 1.28; }
        .letter-page.tight .bottom-area { margin-top: 4pt; }
        .letter-page.tight .bottom-left { font-size: 7.6pt; line-height: 1.3; }
        .letter-page.tight .qr-img { width: 48pt; height: 48pt; }
        .letter-page.tight .auto-footer { margin-top: 5pt; padding-top: 3pt; font-size: 7pt; }

        /* ── MODE COMPACT (7–9 baris rincian) ── */
        .letter-page.compact .kop-wrapper { padding-bottom: 3pt; margin-bottom: 5pt; }
        .letter-page.compact .kop-logo-cell { width: 66pt; }
        .letter-page.compact .kop-logo { width: 62pt; }
        .letter-page.compact .kop-subtitle { font-size: 10.5pt; }
        .letter-page.compact .kop-title { font-size: 26pt; }
        .letter-page.compact .kop-title.long-name { font-size: 14pt; }
        .letter-page.compact .kop-address { font-size: 8pt; margin-top: 1.5pt; }
        .letter-page.compact .meta-table { margin-bottom: 4.5pt; font-size: 8.8pt; }
        .letter-page.compact .recipient-block { margin-bottom: 4.5pt; font-size: 8.8pt; line-height: 1.24; }
        .letter-page.compact .salam-wrap { margin: 2.5pt 0 3.5pt 0; }
        .letter-page.compact .salam-img { height: 12.5pt; }
        .letter-page.compact .paragraph { margin-bottom: 3.5pt; font-size: 8.7pt; line-height: 1.3; }
        .letter-page.compact .bill-table { font-size: 7.9pt; margin-top: 3pt; margin-bottom: 2pt; }
        .letter-page.compact .bill-table th { padding: 2.6pt 4.5pt; }
        .letter-page.compact .bill-table td { padding: 1.8pt 4.5pt; }
        .letter-page.compact .section-row td,
        .letter-page.compact .subtotal-row td { padding: 1.8pt 4.5pt; font-size: 7.7pt; }
        .letter-page.compact .grand-total-row td { padding: 2.6pt 4.5pt; font-size: 8.4pt; }
        .letter-page.compact .terbilang-line { font-size: 7.6pt; margin-bottom: 2pt; }
        .letter-page.compact .table-ket { font-size: 7.6pt; margin-bottom: 3pt; line-height: 1.24; }
        .letter-page.compact .bottom-area { margin-top: 3.5pt; }
        .letter-page.compact .bottom-left { font-size: 7.2pt; line-height: 1.25; }
        .letter-page.compact .cutoff-line { font-size: 6.8pt; margin-top: 2pt; }
        .letter-page.compact .auth-hormat,
        .letter-page.compact .auth-role { font-size: 8.4pt; }
        .letter-page.compact .qr-img { width: 44pt; height: 44pt; }
        .letter-page.compact .qr-caption { font-size: 6.5pt; }
        .letter-page.compact .auto-footer { margin-top: 4pt; padding-top: 2.5pt; font-size: 6.7pt; }

        /* ── MODE ULTRA-COMPACT (>= 10 baris rincian) ── */
        .letter-page.ultra-compact .kop-wrapper { padding-bottom: 2.5pt; margin-bottom: 4pt; }
        .letter-page.ultra-compact .kop-logo-cell { width: 56pt; }
        .letter-page.ultra-compact .kop-logo { width: 52pt; }
        .letter-page.ultra-compact .kop-subtitle { font-size: 9.5pt; }
        .letter-page.ultra-compact .kop-title { font-size: 22pt; }
        .letter-page.ultra-compact .kop-address { font-size: 7.6pt; }
        .letter-page.ultra-compact .meta-table,
        .letter-page.ultra-compact .recipient-block { margin-bottom: 3.5pt; font-size: 8.3pt; line-height: 1.2; }
        .letter-page.ultra-compact .salam-wrap { margin: 2pt 0 2.5pt 0; }
        .letter-page.ultra-compact .salam-img { height: 11.5pt; }
        .letter-page.ultra-compact .paragraph { margin-bottom: 2.5pt; font-size: 8.2pt; line-height: 1.24; }
        .letter-page.ultra-compact .bill-table { font-size: 7.4pt; }
        .letter-page.ultra-compact .bill-table th,
        .letter-page.ultra-compact .bill-table td { padding: 1.4pt 4pt; }
        .letter-page.ultra-compact .bottom-left { font-size: 6.9pt; line-height: 1.22; }
        .letter-page.ultra-compact .qr-img { width: 38pt; height: 38pt; }
        .letter-page.ultra-compact .auto-footer { margin-top: 3pt; font-size: 6.4pt; }
    </style>
</head>
<body>
@php
    $letterDateFmt = $batch->letter_date
        ? $batch->letter_date->locale('id')->translatedFormat('d F Y')
        : now()->locale('id')->translatedFormat('d F Y');
    $dueDateFmt = $batch->due_date
        ? $batch->due_date->locale('id')->translatedFormat('d F Y')
        : null;
    $cutoffAtFmt = $batch->cutoff_at
        ? $batch->cutoff_at->locale('id')->translatedFormat('d F Y \p\u\k\u\l H:i') . ' WIB'
        : now()->locale('id')->translatedFormat('d F Y \p\u\k\u\l H:i') . ' WIB';
    $showPaymentBox = (bool) ($batch->show_payment_box ?? true);
    $showQrCode     = (bool) ($batch->show_qr_code ?? true);
    $showCutoffNote = (bool) ($batch->show_cutoff_note ?? true);

    /**
     * Helper sopan untuk kolom Periode Tagihan (Opsi 2A):
     * Otomatis membersihkan arsip lama yang sempat menyimpan teks "BELUM PERNAH" / "BELUM LUNAS"
     * dengan menampilkan rentang periode tagihannya secara sopan & jelas (misal "OKT – DES 2026").
     */
    $formatPeriodCell = function (array $item): string {
        $rawPeriod = trim((string) ($item['period_desc'] ?? ''));
        $cleanedPeriod = preg_replace('/\s*\(\d+\s*bln\)/i', '', $rawPeriod);
        $cleanedPeriod = trim((string) $cleanedPeriod);

        if ($cleanedPeriod !== '' && $cleanedPeriod !== '-') {
            return strtoupper($cleanedPeriod);
        }

        $fallback = trim((string) ($item['last_paid_label'] ?? ''));
        if ($fallback === '' || in_array(strtoupper($fallback), ['BELUM PERNAH', 'BELUM LUNAS'], true)) {
            return '-';
        }
        return strtoupper($fallback);
    };
@endphp

@foreach($notices as $notice)
    @php
        $arrearsItems  = (array) ($notice->arrears_summary ?? []);
        $upcomingItems = (array) ($notice->upcoming_summary ?? []);
        $arrearsTotal  = (float) $notice->arrears_total;
        $upcomingTotal = (float) $notice->upcoming_total;
        $grandTotal    = (float) $notice->grand_total;
        $terbilangText = \App\Modules\Keuangan\Services\BillingNoticeService::terbilang($grandTotal);
        $payInfo       = (array) ($notice->payment_info ?? []);
        $banks         = (array) ($payInfo['banks'] ?? []);
        $waBendahara   = $payInfo['wa_number'] ?? '';
        $waName        = $payInfo['wa_name'] ?? 'Bendahara';
        $qrUri         = $showQrCode ? ($qrMap[$notice->id] ?? null) : null;

        // Otomatis tampilkan "Bendahara Putra" / "Bendahara Putri" tanpa nama personal
        $rawTitle = trim((string) ($batch->signatory_title ?? ''));
        if ($rawTitle !== '' && (stripos($rawTitle, 'putra') !== false || stripos($rawTitle, 'putri') !== false)) {
            $unitBendaharaLabel = $rawTitle;
        } elseif ($notice->santri_gender === 'L') {
            $unitBendaharaLabel = 'Bendahara Putra';
        } elseif ($notice->santri_gender === 'P') {
            $unitBendaharaLabel = 'Bendahara Putri';
        } else {
            $unitBendaharaLabel = $rawTitle !== '' ? $rawTitle : 'Bendahara Pondok';
        }

        $openingRendered = \App\Modules\Keuangan\Services\BillingNoticeService::renderPlaceholders((string) $batch->opening_text, $notice, $batch);
        $openingParagraphs = array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $openingRendered))));
        $closingRendered = \App\Modules\Keuangan\Services\BillingNoticeService::renderPlaceholders((string) $batch->closing_text, $notice, $batch);
        $tableNoteRendered = !empty($batch->table_note)
            ? \App\Modules\Keuangan\Services\BillingNoticeService::renderPlaceholders((string) $batch->table_note, $notice, $batch)
            : '';

        $totalTableRows = count($arrearsItems) + count($upcomingItems);
        $densityClass = match (true) {
            $totalTableRows >= 10 => 'ultra-compact',
            $totalTableRows >= 7  => 'compact',
            $totalTableRows >= 4 || ($totalTableRows >= 3 && !empty($tableNoteRendered)) => 'tight',
            default => '',
        };

        $upperName = strtoupper((string) $notice->santri_name);

        $locParts = [];
        if (!empty($notice->dormitory_name) && $notice->dormitory_name !== 'Tanpa Komplek') {
            $locParts[] = $notice->dormitory_name
                . (!empty($notice->room_name) && $notice->room_name !== '-' ? ' — ' . $notice->room_name : '');
        }
        if (!empty($notice->kelas_name) && $notice->kelas_name !== '-') {
            $locParts[] = 'Kelas ' . $notice->kelas_name;
        }
    @endphp
    <div class="letter-page {{ $densityClass }}">
        {{-- 1. KOP SURAT RESMI GLOBAL AL-FITHROH (Otomatis Telp. Putra / Putri) --}}
        @include('pdf.components.kop-resmi-alfithroh', [
            'unit'       => $notice->santri_gender,
            'logoBase64' => $logoBase64,
            'subtitle'   => $batch->institution_subtitle,
            'name'       => $batch->institution_name,
            'address'    => $batch->institution_address,
        ])

        {{-- 2. NOMOR, HAL & TANGGAL --}}
        <table class="meta-table">
            <tr>
                <td class="meta-label">No</td>
                <td class="meta-colon">:</td>
                <td>{{ $batch->letter_number }}</td>
                <td class="meta-date">{{ $batch->signatory_city }}, {{ $letterDateFmt }}</td>
            </tr>
            <tr>
                <td class="meta-label">Hal</td>
                <td class="meta-colon">:</td>
                <td colspan="2">{{ $batch->subject }}</td>
            </tr>
        </table>

        {{-- 3. TUJUAN SURAT --}}
        <div class="recipient-block">
            <div>Kepada Yth.</div>
            <div>Orang Tua/Wali</div>
            <div>Dari <span class="recipient-name">{{ $upperName }}</span></div>
            @if(!empty($locParts))
                <div class="recipient-loc">{{ implode(' • ', $locParts) }}</div>
            @endif
            <div>Di Tempat</div>
        </div>

        {{-- 4. SALAM PEMBUKA ARAB --}}
        <div class="salam-wrap">
            @if(!empty($salamPembukaBase64))
                <img src="{{ $salamPembukaBase64 }}" alt="Assalamu'alaikum Warahmatullahi Wabarakatuh" class="salam-img">
            @else
                <div class="salam-fallback">Assalamu'alaikum Warahmatullahi Wabarakatuh</div>
            @endif
        </div>

        {{-- 5. PARAGRAF PENGANTAR --}}
        @foreach($openingParagraphs as $para)
            @php
                $safePara = e($para);
                if ($upperName !== '') {
                    $safePara = str_replace(e($upperName), '<strong>' . e($upperName) . '</strong>', $safePara);
                }
            @endphp
            <p class="paragraph">{!! nl2br($safePara) !!}</p>
        @endforeach

        {{-- 6. TABEL 4 KOLOM HITAM-PUTIH KLASIK (BAGIAN A & B TERPISAH, KOLOM TENGAH: PERIODE TAGIHAN) --}}
        <table class="bill-table">
            <thead>
                <tr>
                    <th style="width: 42%;">Tunggakan / Kewajiban</th>
                    <th style="width: 26%;">Periode Tagihan</th>
                    <th style="width: 12%;">Jumlah</th>
                    <th style="width: 20%;">Total</th>
                </tr>
            </thead>
            <tbody>
                {{-- BAGIAN A: KEKURANGAN / TUNGGAKAN --}}
                <tr class="section-row">
                    <td colspan="4">A. Kekurangan / Tunggakan s.d. {{ $batch->cutoff_period_label }}</td>
                </tr>
                @if(empty($arrearsItems))
                    <tr class="empty-lunas-row">
                        <td colspan="3">Alhamdulillah — tidak ada tunggakan s.d. {{ $batch->cutoff_period_label }} (Lunas)</td>
                        <td class="right">Rp 0</td>
                    </tr>
                @else
                    @foreach($arrearsItems as $item)
                        @php
                            $tariff = !empty($item['unit_tariff']) ? ' (Rp ' . number_format((float)$item['unit_tariff'], 0, ',', '.') . ')' : '';
                            $periodCell = $formatPeriodCell($item);
                            $countLbl = $item['count_label'] ?? ($item['count'] ?? 1);
                        @endphp
                        <tr>
                            <td>{{ $item['label'] }}{{ $tariff }}</td>
                            <td class="center">{{ $periodCell }}</td>
                            <td class="center">{{ $countLbl }}</td>
                            <td class="right">Rp {{ number_format((float)$item['amount'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr class="subtotal-row">
                        <td colspan="3" class="center">Subtotal Kekurangan s.d. {{ $batch->cutoff_period_label }}</td>
                        <td class="right">Rp {{ number_format($arrearsTotal, 0, ',', '.') }}</td>
                    </tr>
                @endif

                {{-- BAGIAN B: KEWAJIBAN LANJUTAN --}}
                @if(!empty($upcomingItems))
                    <tr class="section-row">
                        <td colspan="4">
                            B. Kewajiban Lanjutan s.d. {{ $batch->target_period_label }}
                            <span class="section-note">(Tagihan Mendatang — Bukan Tunggakan)</span>
                        </td>
                    </tr>
                    @foreach($upcomingItems as $item)
                        @php
                            $tariff = !empty($item['unit_tariff']) ? ' (Rp ' . number_format((float)$item['unit_tariff'], 0, ',', '.') . ')' : '';
                            $periodCell = $formatPeriodCell($item);
                            $countLbl = $item['count_label'] ?? ($item['count'] ?? 1);
                        @endphp
                        <tr>
                            <td>{{ $item['label'] }}{{ $tariff }}</td>
                            <td class="center">{{ $periodCell }}</td>
                            <td class="center">{{ $countLbl }}</td>
                            <td class="right">Rp {{ number_format((float)$item['amount'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr class="subtotal-row">
                        <td colspan="3" class="center">Subtotal Kewajiban Lanjutan s.d. {{ $batch->target_period_label }}</td>
                        <td class="right">Rp {{ number_format($upcomingTotal, 0, ',', '.') }}</td>
                    </tr>
                @endif

                {{-- TOTAL KESELURUHAN --}}
                <tr class="grand-total-row">
                    <td colspan="3" class="center">TOTAL KESELURUHAN</td>
                    <td class="right">Rp {{ number_format($grandTotal, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <div class="terbilang-line">
            Terbilang: {{ $terbilangText }}
        </div>

        @if(!empty($tableNoteRendered))
            <div class="table-ket">
                <strong>Ket:</strong> {!! nl2br(e($tableNoteRendered)) !!}
            </div>
        @endif

        {{-- 7. PARAGRAF PENUTUP & SALAM PENUTUP --}}
        <p class="paragraph">{!! nl2br(e($closingRendered)) !!}</p>

        <div class="salam-wrap" style="margin-bottom: 3pt;">
            @if(!empty($salamPenutupBase64))
                <img src="{{ $salamPenutupBase64 }}" alt="Wassalamu'alaikum Warahmatullahi Wabarakatuh" class="salam-img">
            @else
                <div class="salam-fallback">Wassalamu'alaikum Warahmatullahi Wabarakatuh</div>
            @endif
        </div>

        {{-- 8. BAGIAN BAWAH: INFORMASI PEMBAYARAN (KIRI) & QR PENGESAHAN PENGGANTI TTD (KANAN) --}}
        <div class="bottom-area">
            <table class="bottom-table">
                <tr>
                    <td class="bottom-left">
                        @if($showPaymentBox)
                            <div class="pay-title">Informasi Pembayaran</div>
                            @if($dueDateFmt)
                                <div class="pay-row"><strong>Batas Pelunasan:</strong> {{ $dueDateFmt }}</div>
                            @endif
                            @if(!empty($batch->payment_notes))
                                <div class="pay-row">{!! nl2br(e($batch->payment_notes)) !!}</div>
                            @endif
                            @if(!empty($banks))
                                @foreach($banks as $bank)
                                    <div class="pay-row">
                                        <strong>Rekening Resmi:</strong> {{ $bank['bank'] }} <strong>{{ $bank['account'] }}</strong>
                                        @if(!empty($bank['holder'])) (a.n. {{ $bank['holder'] }}) @endif
                                    </div>
                                @endforeach
                            @endif
                            @if(!empty($waBendahara))
                                <div class="pay-row">
                                    <strong>Konfirmasi WA {{ $waName }}:</strong> {{ $waBendahara }}
                                </div>
                            @endif
                        @endif

                        @if($showCutoffNote)
                            <div class="cutoff-line">
                                Catatan: Data per {{ $cutoffAtFmt }}. Apabila Bapak/Ibu telah melunasi setelah waktu tersebut, mohon abaikan surat ini atau konfirmasi ke Bendahara.
                            </div>
                        @endif
                    </td>

                    <td class="bottom-right">
                        <div class="auth-hormat">Hormat kami,</div>
                        <div class="auth-role">{{ $unitBendaharaLabel }}</div>
                        @if($qrUri)
                            <img src="{{ $qrUri }}" alt="QR Portal Wali" class="qr-img">
                            <div class="qr-caption">Scan QR untuk Cek Real-Time<br>&amp; Bayar Online</div>
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        {{-- 9. KETERANGAN RESMI CETAK OTOMATIS --}}
        <div class="auto-footer">
            *Surat pemberitahuan ini dicetak secara otomatis oleh sistem administrasi PP. Putra-Putri Al-Fithroh dan sah tanpa memerlukan tanda tangan basah.
        </div>
    </div>
@endforeach
</body>
</html>
