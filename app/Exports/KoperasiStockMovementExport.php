<?php

namespace App\Exports;

use App\Modules\Koperasi\Models\KoperasiStockMovement;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KoperasiStockMovementExport implements FromArray, WithTitle, WithHeadings, ShouldAutoSize, WithStyles
{
    public function __construct(
        protected string $typeFilter = 'all',
        protected string $productFilter = '',
        protected string $search = ''
    ) {}

    public function title(): string
    {
        return 'Kartu Stok & Biaya Cetak';
    }

    public function headings(): array
    {
        return [
            'Tanggal',
            'Kode Mutasi',
            'Kode SKU',
            'Nama Kitab',
            'Jenis Mutasi',
            'Perubahan Qty',
            'Stok Sebelum',
            'Stok Sesudah',
            'Biaya Cetak / Modal per Eks (Rp)',
            'Total Biaya Cetak / Pengeluaran (Rp)',
            'Catatan / Keterangan',
            'Dicatat Oleh',
        ];
    }

    public function array(): array
    {
        $query = KoperasiStockMovement::query()
            ->with(['product', 'creator'])
            ->orderByDesc('movement_date')
            ->orderByDesc('created_at');

        if ($this->typeFilter !== '' && $this->typeFilter !== 'all') {
            $query->where('type', $this->typeFilter);
        }

        if ($this->productFilter !== '') {
            $query->where('product_id', $this->productFilter);
        }

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('movement_code', 'like', $term)
                  ->orWhere('notes', 'like', $term)
                  ->orWhereHas('product', function ($pq) use ($term) {
                      $pq->where('name', 'like', $term)
                         ->orWhere('sku', 'like', $term);
                  });
            });
        }

        return $query->get()->map(function (KoperasiStockMovement $m) {
            $typeLabel = match ($m->type) {
                'restock_print'     => 'Masuk Selesai Cetak Kitab',
                'restock_buy'       => 'Masuk Kulakan / Beli Kitab',
                'initial'           => 'Stok Awal Katalog',
                'sale'              => 'Keluar Penjualan / Pesanan',
                'return_cancel'     => 'Kembali Pembatalan Pesanan',
                'adjustment_damage' => 'Koreksi Kitab Rusak / Retur Cetak',
                'adjustment_opname' => 'Penyesuaian Stok Opname',
                default             => $m->type,
            };

            return [
                $m->movement_date ? $m->movement_date->format('Y-m-d') : $m->created_at?->format('Y-m-d'),
                $m->movement_code,
                $m->product?->sku ?? '-',
                $m->product?->name ?? '(Kitab Dihapus)',
                $typeLabel,
                ($m->quantity > 0 ? '+' : '') . $m->quantity . ' ' . ($m->product?->unit ?? 'Eks'),
                (int) $m->stock_before,
                (int) $m->stock_after,
                (int) round((float) $m->unit_cost),
                (int) round((float) $m->total_cost),
                $m->notes ?? '-',
                $m->creator?->name ?? 'Sistem',
            ];
        })->toArray();
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:L1')->getFont()->setBold(true);
        $sheet->getStyle('A1:L1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFD1FAE5');
    }
}
