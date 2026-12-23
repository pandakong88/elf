<?php

namespace App\Exports;

use App\Modules\Koperasi\Models\KoperasiCategory;
use App\Modules\Koperasi\Models\KoperasiProduct;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KoperasiValidCategoriesSheet implements FromArray, WithTitle, WithHeadings, ShouldAutoSize, WithStyles
{
    public function title(): string
    {
        return 'Daftar Fan Ilmu Valid';
    }

    public function headings(): array
    {
        return ['Nama Fan Ilmu / Kategori', 'Kode Prefix', 'Keterangan'];
    }

    public function array(): array
    {
        $rows = KoperasiCategory::orderBy('sort_order')->orderBy('name')->get();
        if ($rows->isEmpty()) {
            return array_map(fn ($category) => [$category, '-', 'Kategori Fan Ilmu Kitab'], KoperasiProduct::defaultCategories());
        }

        return $rows->map(fn ($row) => [$row->name, $row->code_prefix ?: '-', $row->description ?: '-'])->toArray();
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        $sheet->getStyle('A1:C1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE2E8F0');
    }
}
