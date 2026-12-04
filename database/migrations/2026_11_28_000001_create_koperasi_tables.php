<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pengaturan Koperasi (WA Admin, QRIS, Rekening, dll.)
        Schema::create('koperasi_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // 2. Master Katalog Kitab / Produk Koperasi
        Schema::create('koperasi_products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('sku', 50)->unique();
            $table->string('name', 255);
            $table->string('author', 255)->nullable(); // Muallif / Penulis / Cetakan
            $table->string('category', 100)->default('Fiqih')->index(); // Fan Ilmu
            $table->text('description')->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->decimal('cost_price', 12, 2)->default(0.00); // Estimasi Biaya Cetak / HPP per eks
            $table->decimal('selling_price', 12, 2)->default(0.00); // Harga Jual Normal
            $table->integer('stock')->default(0); // Stok Fisik Tersedia di Rak
            $table->integer('min_stock_alert')->default(10); // Batas Pengingat Stok Menipis
            $table->string('unit', 30)->default('Eks');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        // 3. Header Nota Transaksi & Pesanan Koperasi
        Schema::create('koperasi_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('order_no', 50)->unique();
            $table->string('source', 20)->default('pos')->index(); // 'pos' | 'online'
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->string('buyer_name', 255);
            $table->string('buyer_type', 50)->default('santri_putra')->index(); // santri_putra | santri_putri | pengurus | umum
            $table->string('buyer_unit', 150)->nullable(); // Komplek / Kelas / Instansi
            $table->string('buyer_phone', 30)->nullable();
            $table->decimal('subtotal', 14, 2)->default(0.00);
            $table->decimal('discount_amount', 14, 2)->default(0.00); // Potongan manual oleh admin
            $table->string('discount_note', 255)->nullable();
            $table->decimal('grand_total', 14, 2)->default(0.00);
            $table->decimal('paid_amount', 14, 2)->default(0.00);
            $table->decimal('remaining_amount', 14, 2)->default(0.00);
            $table->string('order_status', 30)->default('pending_confirm')->index();
            // order_status: pending_confirm | waiting_print | ready_pickup | completed | cancelled
            $table->string('payment_status', 30)->default('unpaid')->index();
            // payment_status: unpaid | partial | paid
            $table->boolean('stock_deducted')->default(false);
            $table->timestamp('ordered_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->date('due_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignUuid('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['order_status', 'payment_status']);
        });

        // 4. Detail Item Kitab per Nota/Pesanan
        Schema::create('koperasi_order_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('koperasi_orders')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('koperasi_products')->restrictOnDelete();
            $table->string('product_name_snapshot', 255);
            $table->integer('quantity');
            $table->integer('deficit_qty')->default(0); // Kekurangan stok saat dipesan (butuh cetak)
            $table->decimal('cost_price', 12, 2)->default(0.00);
            $table->decimal('unit_price', 12, 2)->default(0.00);
            $table->decimal('subtotal', 14, 2)->default(0.00);
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });

        // 5. Mutasi Stok & Pencatatan Biaya Cetak Kitab
        Schema::create('koperasi_stock_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained('koperasi_products')->cascadeOnDelete();
            $table->string('movement_code', 50)->unique();
            $table->string('type', 40)->index();
            // type: initial | restock_print | restock_buy | sale | return_cancel | adjustment_damage | adjustment_opname
            $table->integer('quantity'); // + masuk, - keluar
            $table->integer('stock_before')->default(0);
            $table->integer('stock_after')->default(0);
            $table->decimal('unit_cost', 12, 2)->default(0.00);
            $table->decimal('total_cost', 14, 2)->default(0.00); // Total Biaya Cetak (Rp)
            $table->foreignUuid('reference_order_id')->nullable()->constrained('koperasi_orders')->nullOnDelete();
            $table->date('movement_date')->index();
            $table->text('notes')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 6. Riwayat Pembayaran & Multi-Cicilan Nota Koperasi
        Schema::create('koperasi_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('koperasi_orders')->cascadeOnDelete();
            $table->string('payment_no', 50)->unique();
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 30)->default('cash')->index(); // cash | qris | transfer
            $table->string('proof_path', 255)->nullable();
            $table->string('status', 30)->default('verified')->index(); // pending_verification | verified | rejected
            $table->date('payment_date')->index();
            $table->foreignUuid('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 7. Pastikan Permission & Role Koperasi terdaftar
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $koperasiPermissions = [
            'view-produk',
            'manage-produk',
            'manage-stok',
            'view-penjualan',
            'create-penjualan',
            'manage-supplier',
            'order-koperasi',
        ];

        foreach ($koperasiPermissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $pengurusKoperasi = Role::firstOrCreate(['name' => 'pengurus-koperasi', 'guard_name' => 'web']);
        $pengurusKoperasi->givePermissionTo($koperasiPermissions);

        $adminKoperasi = Role::firstOrCreate(['name' => 'admin-koperasi', 'guard_name' => 'web']);
        $adminKoperasi->givePermissionTo($koperasiPermissions);

        $pemesanKoperasi = Role::firstOrCreate(['name' => 'pemesan-koperasi', 'guard_name' => 'web']);
        $pemesanKoperasi->givePermissionTo(['view-produk', 'order-koperasi']);

        $superAdmin = Role::where('name', 'super-admin')->where('guard_name', 'web')->first();
        if ($superAdmin) {
            $superAdmin->givePermissionTo($koperasiPermissions);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('koperasi_payments');
        Schema::dropIfExists('koperasi_stock_movements');
        Schema::dropIfExists('koperasi_order_items');
        Schema::dropIfExists('koperasi_orders');
        Schema::dropIfExists('koperasi_products');
        Schema::dropIfExists('koperasi_settings');
    }
};
