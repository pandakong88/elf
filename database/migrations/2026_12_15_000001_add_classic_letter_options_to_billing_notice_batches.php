<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_notice_batches', function (Blueprint $table) {
            if (!Schema::hasColumn('billing_notice_batches', 'table_note')) {
                $table->text('table_note')->nullable()->after('payment_notes');
            }
            if (!Schema::hasColumn('billing_notice_batches', 'show_payment_box')) {
                $table->boolean('show_payment_box')->default(true)->after('table_note');
            }
            if (!Schema::hasColumn('billing_notice_batches', 'show_qr_code')) {
                $table->boolean('show_qr_code')->default(true)->after('show_payment_box');
            }
            if (!Schema::hasColumn('billing_notice_batches', 'show_cutoff_note')) {
                $table->boolean('show_cutoff_note')->default(true)->after('show_qr_code');
            }
            if (!Schema::hasColumn('billing_notice_batches', 'primary_signature_path')) {
                $table->string('primary_signature_path')->nullable()->after('secondary_signatory_name');
            }
            if (!Schema::hasColumn('billing_notice_batches', 'secondary_signature_path')) {
                $table->string('secondary_signature_path')->nullable()->after('primary_signature_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('billing_notice_batches', function (Blueprint $table) {
            $cols = array_filter([
                'table_note',
                'show_payment_box',
                'show_qr_code',
                'show_cutoff_note',
                'primary_signature_path',
                'secondary_signature_path',
            ], fn($c) => Schema::hasColumn('billing_notice_batches', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
