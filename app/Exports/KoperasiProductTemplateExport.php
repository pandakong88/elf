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

class KoperasiValidCategoriesSheet implements FromArray, WithTitle, WithHeadings, ShouldAutoSize, WithStyles
{
    public function title(): string
    {
        return 'Daftar Fan Ilmu Valid';
    }

    public function headings(): array
    {
        return [
            'Nama Fan Ilmu / Kategori',
            'Kode Prefix',
            'Keterangan',
        ];
    }

    public function array(): array
    {
        $rows = KoperasiCategory::orderBy('sort_order')->orderBy('name')->get();
        if ($rows->isEmpty()) {
            return array_map(fn($c) => [$c, '-', 'Kategori Fan Ilmu Kitab'], KoperasiProduct::defaultCategories());
        }

        return $rows->map(fn($r) => [
            $r->name,
            $r->code_prefix ?: '-',
            $r->description ?: '-',
        ])->toArray();
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        $sheet->getStyle('A1:C1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE2E8F0');
    }
}

class KoperasiInstructionSheet implements FromArray, WithTitle, WithHeadings, ShouldAutoSize, WithStyles
{
    public function title(): string
    {
        return 'Petunjuk Pengisian';
    }

    public function headings(): array
    {
        return [
            'Kolom',
            'Wajib / Opsional',
            'Penjelasan & Aturan Pengisian',
        ];
    }

    public function array(): array
    {
        return [
            ['1. Kode Kitab / SKU', 'WAJIB', 'Kode unik untuk setiap kitab (misal: KTB-001, FQH-01). Jika SKU sudah ada di database, maka sistem akan melakukan UPDATE data kitab tersebut. Selain itu, kode SKU ini dipakai untuk menamai file foto saat Batch Upload Foto (misal: KTB-001.jpg, KTB-001_2.jpg, KTB-001_3.jpg).'],
            ['2. Nama Kitab', 'WAJIB', 'Judul lengkap kitab yang dijual di koperasi (misal: Fathul Qorib Al-Mujib).'],
            ['3. Muallif / Penulis', 'OPSIONAL', 'Nama pengarang kitab atau keterangan cetakan.'],
            ['4. Fan Ilmu / Kategori', 'WAJIB', 'Pilih dari dropdown Fan Ilmu (Fiqih, Nahwu & Shorof, dll.) atau ketik kategori baru. Jika kategori belum ada di Master Fan Ilmu, sistem otomatis menambahkannya.'],
            ['5. Biaya Cetak / Modal (Rp)', 'OPSIONAL', 'Tulis angka saja tanpa titik/Rp (misal: 14000). Hanya dilihat oleh Admin Koperasi.'],
            ['6. Harga Jual (Rp)', 'WAJIB', 'Tulis angka saja tanpa titik/Rp (misal: 20000). Harga jual standar di katalog dan kasir.'],
            ['7. Stok Fisik', 'OPSIONAL', 'Jumlah stok kitab di rak (angka bulat, misal: 45).'],
            ['8. Batas Alert Stok Menipis', 'OPSIONAL', 'Jika stok menyentuh atau di bawah angka ini (default: 10), sistem memberi peringatan "Stok Menipis - Perlu Cetak".'],
            ['9. Satuan', 'OPSIONAL', 'Misal: Eks, Pcs, Jilid, atau Paket (Default: Eks).'],
            ['10. Deskripsi Kitab', 'OPSIONAL', 'Penjelasan singkat kitab (kertas, jumlah halaman, peruntukan kelas, dll.).'],
            ['11. Status Aktif', 'OPSIONAL', 'Isi YA agar tampil di katalog publik & kasir, atau TIDAK untuk menyembunyikan kitab.'],
            ['---', '---', '---'],
            ['TIPS BATCH FOTO KITAB', 'INFO', 'Untuk mengunggah foto ~100 kitab sekaligus, beri nama file foto sesuai SKU kitab: KTB-001.jpg (Foto 1/Utama), KTB-001_2.jpg (Foto 2), KTB-001_3.jpg (Foto 3). Lalu unggah file-file foto tersebut atau satukan dalam file .ZIP di tab Import & Export Massal.'],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        $sheet->getStyle('A1:C1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFFEF3C7');
    }
}
