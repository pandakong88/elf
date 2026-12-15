<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_configurations', function (Blueprint $table) {
            if (!Schema::hasColumn('billing_configurations', 'target_audience')) {
                $table->string('target_audience', 20)->default('santri')->index();
            }
            if (!Schema::hasColumn('billing_configurations', 'is_visible_to_wali')) {
                $table->boolean('is_visible_to_wali')->default(true);
            }
            if (!Schema::hasColumn('billing_configurations', 'exclude_active_pengurus')) {
                $table->boolean('exclude_active_pengurus')->default(false);
            }
        });

        // Default: tarif syahriah_pondok otomatis mengecualikan pengurus aktif agar tidak tertagih dobel
        DB::table('billing_configurations')
            ->where('type', 'syahriah_pondok')
            ->update(['exclude_active_pengurus' => true]);

        // Daftarkan Spatie Permissions baru untuk Syahriah Pengurus
        if (Schema::hasTable('permissions')) {
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

            $permissions = [
                'view-tagihan-pengurus',
                'manage-tagihan-pengurus',
                'void-tagihan-pengurus',
            ];

            foreach ($permissions as $perm) {
                Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            }

            $superAdmin = Role::where('name', 'super-admin')->where('guard_name', 'web')->first();
            if ($superAdmin) {
                $superAdmin->givePermissionTo($permissions);
            }

            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::table('billing_configurations', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('billing_configurations', 'target_audience')) {
                $cols[] = 'target_audience';
            }
            if (Schema::hasColumn('billing_configurations', 'is_visible_to_wali')) {
                $cols[] = 'is_visible_to_wali';
            }
            if (Schema::hasColumn('billing_configurations', 'exclude_active_pengurus')) {
                $cols[] = 'exclude_active_pengurus';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
