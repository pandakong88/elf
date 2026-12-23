<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KoperasiInstructionSheet implements FromArray, WithTitle, WithHeadings, ShouldAutoSize, WithStyles
{
    public function title(): string
    {
        return 'Petunjuk Pengisian';
    }

    public function headings(): array
    {
        return ['Kolom', 'Wajib / Opsional', 'Penjelasan & Aturan Pengisian'];
    }

    public function array(): array
    {
        return [
            ['1. Kode Kitab / SKU', 'WAJIB', 'Kode unik untuk setiap kitab. Jika SKU sudah ada, sistem memperbarui data kitab tersebut. SKU juga dipakai untuk nama file foto, misalnya KTB-001.jpg, KTB-001_2.jpg, dan KTB-001_3.jpg.'],
            ['2. Nama Kitab', 'WAJIB', 'Judul lengkap kitab yang dijual di koperasi.'],
            ['3. Muallif / Penulis', 'OPSIONAL', 'Nama pengarang kitab atau keterangan cetakan.'],
            ['4. Fan Ilmu / Kategori', 'WAJIB', 'Pilih kategori atau ketik kategori baru. Sistem menambahkannya ke Master Fan Ilmu jika belum tersedia.'],
            ['5. Biaya Cetak / Modal (Rp)', 'OPSIONAL', 'Isi angka tanpa titik atau simbol Rp, misalnya 14000.'],
            ['6. Harga Jual (Rp)', 'WAJIB', 'Isi angka tanpa titik atau simbol Rp, misalnya 20000.'],
            ['7. Stok Fisik', 'OPSIONAL', 'Jumlah stok kitab di rak. Jika kosong, sistem mengimpor stok 0.'],
            ['8. Batas Alert Stok Menipis', 'OPSIONAL', 'Batas stok untuk peringatan. Nilai bawaan 10.'],
            ['9. Satuan', 'OPSIONAL', 'Misalnya Eks, Pcs, Jilid, atau Paket. Nilai bawaan Eks.'],
            ['10. Deskripsi Kitab', 'OPSIONAL', 'Keterangan singkat kitab.'],
            ['11. Status Aktif', 'OPSIONAL', 'Isi YA untuk menampilkan kitab di katalog publik dan kasir, atau TIDAK untuk menyembunyikannya.'],
            ['Batch foto kitab', 'INFO', 'Nama file foto mengikuti SKU, misalnya KTB-001.jpg, KTB-001_2.jpg, dan KTB-001_3.jpg. File foto atau ZIP dapat diunggah melalui tab Import & Export Massal.'],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        $sheet->getStyle('A1:C1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFEF3C7');
    }
}
