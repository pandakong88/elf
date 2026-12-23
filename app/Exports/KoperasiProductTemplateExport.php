<?php

namespace App\Exports;

use App\Modules\Koperasi\Models\KoperasiCategory;
use App\Modules\Koperasi\Models\KoperasiProduct;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KoperasiProductTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new KoperasiProductDataSheet(),
            new KoperasiValidCategoriesSheet(),
            new KoperasiInstructionSheet(),
        ];
    }
}

class KoperasiProductDataSheet implements FromArray, WithTitle, WithHeadings, ShouldAutoSize, WithStyles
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
        ];
    }

    public function array(): array
    {
        return [
            [
                'KTB-001',
                'Safinatun Najah (Kuning / Kosongan)',
                'Syaikh Salim bin Sumair Al-Hadhrami',
                'Fiqih',
                6000,
                9000,
                45,
                15,
                'Eks',
                'Kitab fiqih dasar cetakan kertas kuning kosongan untuk dimaknai santri.',
                'YA',
            ],
            [
                'KTB-002',
                'Fathul Qorib Al-Mujib (Taqrib)',
                'Syaikh Ibnu Qosim Al-Ghozzi',
                'Fiqih',
                14000,
                20000,
                25,
                15,
                'Eks',
                'Kitab syarah taqrib bahan ajar kelas Wustho.',
                'YA',
            ],
            [
                'KTB-003',
                'Matan Al-Jurumiyah & Nadzom Imrithi',
                'Syaikh Ash-Shonhaji',
                'Nahwu & Shorof',
                8500,
                13000,
                50,
                20,
                'Eks',
                'Cetakan pondok ukuran saku.',
                'YA',
            ],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
        $sheet->getStyle('A1:K1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFD1FAE5'); // Emerald light

        $categories = KoperasiProduct::defaultCategories();
        $catFormula = '"' . implode(',', array_slice($categories, 0, 25)) . '"';

        for ($i = 2; $i <= 200; $i++) {
            if (strlen($catFormula) < 250) {
                $valCat = $sheet->getCell('D' . $i)->getDataValidation();
                $valCat->setType(DataValidation::TYPE_LIST);
                $valCat->setFormula1($catFormula);
                $valCat->setShowDropDown(true);
            }

            $valStatus = $sheet->getCell('K' . $i)->getDataValidation();
            $valStatus->setType(DataValidation::TYPE_LIST);
            $valStatus->setFormula1('"YA,TIDAK"');
            $valStatus->setShowDropDown(true);
        }
    }
}