<?php

namespace App\Exports;

use App\Modules\Koperasi\Models\KoperasiOrder;
use App\Modules\Koperasi\Models\KoperasiPayment;
use App\Modules\Koperasi\Models\KoperasiStockMovement;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class KoperasiFinancialReportExport implements WithMultipleSheets
{
    public function __construct(
        protected string $dateFrom,
        protected string $dateTo
    ) {}

    public function sheets(): array
    {
        return [
            new KoperasiFinancialSummarySheet($this->dateFrom, $this->dateTo),
            new KoperasiReceivableSheet(),
            new KoperasiPaymentsHistorySheet($this->dateFrom, $this->dateTo),
        ];
    }
}

class KoperasiFinancialSummarySheet implements
    \Maatwebsite\Excel\Concerns\FromArray,
    \Maatwebsite\Excel\Concerns\WithTitle,
    \Maatwebsite\Excel\Concerns\WithHeadings,
    \Maatwebsite\Excel\Concerns\ShouldAutoSize,
    \Maatwebsite\Excel\Concerns\WithStyles
{
    public function __construct(
        protected string $dateFrom,
        protected string $dateTo
    ) {}

    public function title(): string
    {
        return 'Ringkasan Kas & Laba';
    }

    public function headings(): array
    {
        return [
            ['LAPORAN KAS BERSIH, PENJUALAN & PIUTANG KOPERASI KITAB'],
            ['Periode Laporan: ' . $this->dateFrom . ' s/d ' . $this->dateTo],
            ['Dicetak pada: ' . now()->format('d/m/Y H:i')],
            [],
            ['Kategori Indikator', 'Keterangan', 'Nominal (Rp)'],
        ];
    }

    public function array(): array
    {
        $verifiedPayments = KoperasiPayment::query()
            ->where('status', 'verified')
            ->whereBetween('payment_date', [$this->dateFrom, $this->dateTo])
            ->get();

        $cashInTotal = (float) $verifiedPayments->sum('amount');
        $cashInTunai = (float) $verifiedPayments->where('payment_method', 'cash')->sum('amount');
        $cashInQris = (float) $verifiedPayments->where('payment_method', 'qris')->sum('amount');
        $cashInTransfer = (float) $verifiedPayments->where('payment_method', 'transfer')->sum('amount');

        $printMovements = KoperasiStockMovement::query()
            ->whereIn('type', ['restock_print', 'restock_buy'])
            ->whereBetween('movement_date', [$this->dateFrom, $this->dateTo])
            ->get();

        $printCostOut = (float) $printMovements->sum('total_cost');
        $netCashFlow = $cashInTotal - $printCostOut;

        $activeOrdersInPeriod = KoperasiOrder::query()
            ->with('items')
            ->where('order_status', '!=', 'cancelled')
            ->whereBetween('ordered_at', [$this->dateFrom . ' 00:00:00', $this->dateTo . ' 23:59:59'])
            ->get();

        $grossOrderSubtotal = (float) $activeOrdersInPeriod->sum('subtotal');
        $totalDiscountGiven = (float) $activeOrdersInPeriod->sum('discount_amount');
        $netOrderRevenue = (float) $activeOrdersInPeriod->sum('grand_total');

        $estimatedCogs = 0.0;
        foreach ($activeOrdersInPeriod as $ord) {
            foreach ($ord->items as $it) {
                $estimatedCogs += ((int) $it->quantity) * ((float) $it->cost_price);
            }
        }
        $estimatedGrossProfit = $netOrderRevenue - $estimatedCogs;

        $allUnpaidOrders = KoperasiOrder::query()
            ->where('order_status', '!=', 'cancelled')
            ->where('remaining_amount', '>', 0)
            ->get();

        $totalReceivables = (float) $allUnpaidOrders->sum('remaining_amount');
        $completedUnpaidAmount = (float) $allUnpaidOrders->where('order_status', 'completed')->sum('remaining_amount');

        return [
            ['1. ARUS KAS MASUK (PEMBAYARAN TERVERIFIKASI)', 'Total Uang Masuk Nyata (Tunai + QRIS + Transfer)', $cashInTotal],
            ['   - Kas Masuk Tunai (Cash)', 'Pembayaran tunai di loket koperasi', $cashInTunai],
            ['   - Kas Masuk QRIS', 'Pembayaran via scan QRIS koperasi', $cashInQris],
            ['   - Kas Masuk Transfer Bank', 'Pembayaran via transfer rekening koperasi', $cashInTransfer],
            ['2. ARUS KAS KELUAR (BIAYA CETAK & KULAKAN)', 'Total Pengeluaran Cetak Mandiri & Kulakan Kitab', $printCostOut],
            ['3. SALDO KAS BERSIH PERIODE INI', 'Total Uang Masuk dikurangi Total Biaya Cetak/Kulakan', $netCashFlow],
            ['', '', ''],
            ['4. OMZET & LABA PENJUALAN NOTA TERBIT', 'Subtotal Harga Jual Kitab Sebelum Diskon', $grossOrderSubtotal],
            ['   - Total Potongan / Diskon Manual', 'Akumulasi diskon manual yang diberikan admin', $totalDiscountGiven],
            ['   - Total Tagihan Bersih (Grand Total Nota)', 'Nilai bersih pesanan yang diterbitkan pada periode ini', $netOrderRevenue],
            ['   - Estimasi HPP (Modal Cetak Kitab Terjual)', 'Berdasarkan harga modal cetak masing-masing kitab', $estimatedCogs],
            ['   - Estimasi Laba Kotor Penjualan', 'Grand Total Nota dikurangi Estimasi HPP Kitab Terjual', $estimatedGrossProfit],
            ['', '', ''],
            ['5. BUKU PIUTANG AKTIF (SELURUH WAKTU)', 'Total Sisa Tagihan Belum Lunas (' . $allUnpaidOrders->count() . ' Nota)', $totalReceivables],
            ['   - Piutang Kitab Sudah Diambil', 'Kitab sudah diserahkan ke pemesan tapi pembayaran belum lunas', $completedUnpaidAmount],
        ];
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 13]],
            2 => ['font' => ['italic' => true]],
            5 => ['font' => ['bold' => true]],
        ];
    }
}

class KoperasiReceivableSheet implements
    \Maatwebsite\Excel\Concerns\FromArray,
    \Maatwebsite\Excel\Concerns\WithTitle,
    \Maatwebsite\Excel\Concerns\WithHeadings,
    \Maatwebsite\Excel\Concerns\ShouldAutoSize,
    \Maatwebsite\Excel\Concerns\WithStyles
{
    public function title(): string
    {
        return 'Buku Piutang (Belum Lunas)';
    }

    public function headings(): array
    {
        return [
            'No. Nota',
            'Tanggal Pesan',
            'Jatuh Tempo',
            'Nama Pemesan',
            'Kategori Pemesan',
            'Asrama / Kelas / Unit',
            'No. WhatsApp',
            'Status Barang / Kitab',
            'Status Bayar',
            'Total Tagihan (Rp)',
            'Sudah Dibayar (Rp)',
            'Sisa Hutang / Piutang (Rp)',
            'Rincian Kitab',
            'Catatan',
        ];
    }

    public function array(): array
    {
        $orders = KoperasiOrder::query()
            ->with('items')
            ->where('order_status', '!=', 'cancelled')
            ->where('remaining_amount', '>', 0)
            ->orderByRaw("CASE WHEN order_status = 'completed' THEN 0 ELSE 1 END ASC")
            ->orderBy('ordered_at')
            ->get();

        $rows = [];
        foreach ($orders as $o) {
            $itemsSummary = $o->items->map(fn($i) => $i->product_name_snapshot . ' (' . $i->quantity . ' Eks)')->implode(', ');
            $statusBarang = match ($o->order_status) {
                'pending_confirm' => 'Menunggu Konfirmasi',
                'waiting_print'   => 'Menunggu Cetak (Pre-Order)',
                'ready_pickup'    => 'Siap Diambil',
                'completed'       => 'SUDAH DIAMBIL',
                default           => $o->order_status,
            };
            $statusBayar = $o->payment_status === 'partial' ? 'Cicilan / DP' : 'Belum Bayar';

            $rows[] = [
                $o->order_no,
                $o->ordered_at ? $o->ordered_at->format('d/m/Y H:i') : '-',
                $o->due_date ? $o->due_date->format('d/m/Y') : '-',
                $o->buyer_name,
                strtoupper(str_replace('_', ' ', (string) $o->buyer_type)),
                $o->buyer_unit ?: '-',
                $o->buyer_phone ?: '-',
                $statusBarang,
                $statusBayar,
                (float) $o->grand_total,
                (float) $o->paid_amount,
                (float) $o->remaining_amount,
                $itemsSummary,
                $o->notes ?: '-',
            ];
        }

        return $rows;
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

class KoperasiPaymentsHistorySheet implements
    \Maatwebsite\Excel\Concerns\FromArray,
    \Maatwebsite\Excel\Concerns\WithTitle,
    \Maatwebsite\Excel\Concerns\WithHeadings,
    \Maatwebsite\Excel\Concerns\ShouldAutoSize,
    \Maatwebsite\Excel\Concerns\WithStyles
{
    public function __construct(
        protected string $dateFrom,
        protected string $dateTo
    ) {}

    public function title(): string
    {
        return 'Riwayat Pembayaran Masuk';
    }

    public function headings(): array
    {
        return [
            'No. Kuitansi Bayar',
            'Tanggal Bayar',
            'No. Nota Pesanan',
            'Nama Pemesan',
            'Asrama / Unit',
            'Metode Pembayaran',
            'Status Verifikasi',
            'Nominal Masuk (Rp)',
            'Diterima / Diverifikasi Oleh',
            'Catatan Pembayaran',
        ];
    }

    public function array(): array
    {
        $payments = KoperasiPayment::query()
            ->with(['order', 'receiver'])
            ->whereBetween('payment_date', [$this->dateFrom, $this->dateTo])
            ->orderByDesc('payment_date')
            ->orderByDesc('created_at')
            ->get();

        $rows = [];
        foreach ($payments as $p) {
            $rows[] = [
                $p->payment_no,
                $p->payment_date ? $p->payment_date->format('d/m/Y') : '-',
                $p->order?->order_no ?? '-',
                $p->order?->buyer_name ?? '-',
                $p->order?->buyer_unit ?: '-',
                strtoupper((string) $p->payment_method),
                strtoupper((string) $p->status),
                (float) $p->amount,
                $p->receiver?->name ?? 'Sistem / Admin',
                $p->notes ?: '-',
            ];
        }

        return $rows;
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
