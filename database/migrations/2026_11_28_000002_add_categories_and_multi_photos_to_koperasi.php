<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Master Kategori / Fan Ilmu Kitab Koperasi
        Schema::create('koperasi_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 100)->unique();
            $table->string('code_prefix', 20)->nullable();
            $table->string('description', 255)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        // 2. Tambahkan dukungan hingga 3 foto sampul/halaman per kitab di koperasi_products
        Schema::table('koperasi_products', function (Blueprint $table) {
            $table->string('photo_path_2', 255)->nullable()->after('photo_path');
            $table->string('photo_path_3', 255)->nullable()->after('photo_path_2');
        });

        // 3. Seed kategori default Fan Ilmu Pondok Pesantren
        $defaults = [
            ['name' => 'Fiqih',                  'code_prefix' => 'FQH', 'description' => 'Kitab hukum Islam, ibadah, muamalah, dan syariah.', 'sort_order' => 1],
            ['name' => 'Nahwu & Shorof',         'code_prefix' => 'NHW', 'description' => 'Kitab tata bahasa Arab, qowaid, i\'rob, dan tashrif.', 'sort_order' => 2],
            ['name' => 'Tauhid / Aqidah',        'code_prefix' => 'THD', 'description' => 'Kitab ushuluddin, keimanan, dan aqidah Ahlussunnah wal Jama\'ah.', 'sort_order' => 3],
            ['name' => 'Akhlak & Tasawuf',       'code_prefix' => 'AKH', 'description' => 'Kitab adab penuntut ilmu, tazkiyatun nafs, dan akhlakul karimah.', 'sort_order' => 4],
            ['name' => 'Hadits & Ulumul Hadits', 'code_prefix' => 'HDT', 'description' => 'Kitab matan hadits, syarah hadits, dan mustholah hadits.', 'sort_order' => 5],
            ['name' => 'Tafsir & Ulumul Quran',  'code_prefix' => 'TFS', 'description' => 'Kitab tafsir Al-Qur\'an dan kaidah ilmu Al-Qur\'an.', 'sort_order' => 6],
            ['name' => 'Tarikh / Sejarah',       'code_prefix' => 'TRK', 'description' => 'Kitab sirah nabawiyah dan sejarah peradaban Islam.', 'sort_order' => 7],
            ['name' => 'Bahasa Arab & Lughoh',   'code_prefix' => 'ARB', 'description' => 'Kitab muhadatsah, mufrodat, balaghoh, dan sastra Arab.', 'sort_order' => 8],
            ['name' => 'Tajwid & Qiroah',        'code_prefix' => 'TJW', 'description' => 'Kitab kaidah tajwid, makharijul huruf, dan nadhom qiroah.', 'sort_order' => 9],
            ['name' => 'Kitab Umum & Buku Ajar', 'code_prefix' => 'UMM', 'description' => 'Buku panduan madrasah, doa-doa, wirid, dan bahan ajar umum.', 'sort_order' => 10],
        ];

        $now = now();
        foreach ($defaults as $cat) {
            DB::table('koperasi_categories')->insertOrIgnore([
                'id'          => Str::uuid()->toString(),
                'name'        => $cat['name'],
                'code_prefix' => $cat['code_prefix'],
                'description' => $cat['description'],
                'sort_order'  => $cat['sort_order'],
                'is_active'   => true,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('koperasi_products', function (Blueprint $table) {
            $table->dropColumn(['photo_path_2', 'photo_path_3']);
        });

        Schema::dropIfExists('koperasi_categories');
    }
};
