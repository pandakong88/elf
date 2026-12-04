<?php

namespace App\Exports;

use App\Modules\Koperasi\Models\KoperasiProduct;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KoperasiProductExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new KoperasiProductFullCatalogSheet(),
            new KoperasiValidCategoriesSheet(),
            new KoperasiInstructionSheet(),
        ];
    }
}

class KoperasiProductFullCatalogSheet implements FromArray, WithTitle, WithHeadings, ShouldAutoSize, WithStyles
{
    public function title(): string
    {
        return 'Data Kitab Koperasi';
    }

    public function headings(): array
    {
        return [
            'Kode Kitab / SKU *',
            'Nama Kitab *',
            'Muallif / Penulis / Cetakan',
            'Fan Ilmu / Kategori *',
            'Biaya Cetak / Modal (Rp)',
            'Harga Jual (Rp) *',
            'Stok Fisik',
            'Batas Alert Stok Menipis',
            'Satuan',
            'Deskripsi Kitab (Opsional)',
            'Status Aktif (YA/TIDAK)',
            'Jumlah Foto Terpasang',
        ];
    }

    public function array(): array
    {
        $products = KoperasiProduct::query()
            ->orderBy('category')
            ->orderBy('sku')
            ->get();

        return $products->map(function (KoperasiProduct $p) {
            return [
                $p->sku,
                $p->name,
                $p->author ?? '',
                $p->category,
                (int) round((float) $p->cost_price),
                (int) round((float) $p->selling_price),
                (int) $p->stock,
                (int) $p->min_stock_alert,
                $p->unit ?: 'Eks',
                $p->description ?? '',
                $p->is_active ? 'YA' : 'TIDAK',
                count($p->all_photos) . ' Foto',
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
