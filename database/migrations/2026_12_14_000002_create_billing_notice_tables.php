<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('billing_notice_batches')) {
            Schema::create('billing_notice_batches', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('title');
                $table->string('letter_number', 120);
                $table->date('letter_date');
                $table->date('due_date')->nullable();
                $table->string('subject')->default('Pemberitahuan Penyelesaian Administrasi Akhir Tahun Ajaran');

                // Batas periode target pelunasan (misal s.d. habis Lebaran) & periode cut-off saat surat dibuat
                $table->unsignedTinyInteger('target_period_month');
                $table->unsignedSmallInteger('target_period_year');
                $table->unsignedTinyInteger('cutoff_month');
                $table->unsignedSmallInteger('cutoff_year');
                $table->timestamp('cutoff_at');

                // Ruang lingkup & sumber tagihan yang disertakan
                $table->string('gender_scope', 10)->nullable()->index(); // 'L', 'P', atau null (semua)
                $table->json('included_config_ids')->nullable();
                $table->boolean('include_event_bills')->default(true);
                $table->boolean('include_majek')->default(true);
                $table->boolean('include_loans')->default(true);
                $table->boolean('include_unconfigured_bills')->default(true);

                // Kop & Redaksi surat F4 (dapat diedit per gelombang)
                $table->string('institution_name')->default('PONDOK PESANTREN AL-FITHROH');
                $table->string('institution_subtitle')->nullable();
                $table->text('institution_address')->nullable();
                $table->text('opening_text');
                $table->text('closing_text');
                $table->text('payment_notes')->nullable();

                // Penandatangan
                $table->string('signatory_city', 100)->default('Kudus');
                $table->string('signatory_title', 150)->default('Bendahara Pondok');
                $table->string('signatory_name', 150)->default('Pengurus Keuangan');
                $table->string('secondary_signatory_title', 150)->nullable();
                $table->string('secondary_signatory_name', 150)->nullable();

                // Ringkasan angka snapshot gelombang
                $table->unsignedInteger('total_recipients')->default(0);
                $table->decimal('total_arrears_amount', 15, 2)->default(0);
                $table->decimal('total_upcoming_amount', 15, 2)->default(0);
                $table->decimal('total_grand_amount', 15, 2)->default(0);

                $table->uuid('created_by')->nullable()->index();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('billing_notices')) {
            Schema::create('billing_notices', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('batch_id')->index();
                $table->uuid('person_id')->index();

                // Snapshot identitas santri & wali saat surat diterbitkan
                $table->string('santri_name');
                $table->string('santri_nis', 60)->nullable();
                $table->string('santri_gender', 10)->nullable();
                $table->uuid('dormitory_id')->nullable()->index();
                $table->string('dormitory_name', 120)->nullable();
                $table->string('room_name', 120)->nullable();
                $table->string('kelas_name', 120)->nullable();
                $table->string('guardian_name', 150)->nullable();
                $table->string('guardian_phone', 40)->nullable();

                // Snapshot nominal (Bagian A: Tunggakan s.d. bulan berjalan, Bagian B: Kewajiban mendatang)
                $table->decimal('arrears_total', 15, 2)->default(0);
                $table->decimal('upcoming_total', 15, 2)->default(0);
                $table->decimal('grand_total', 15, 2)->default(0);

                // Snapshot ringkasan terkelompok per jenis untuk tabel 1 halaman F4
                $table->json('arrears_summary')->nullable();
                $table->json('upcoming_summary')->nullable();

                // Referensi ID tagihan asli untuk monitoring realisasi pelunasan live
                $table->json('source_bill_ids')->nullable();
                $table->json('source_event_item_ids')->nullable();
                $table->json('source_loan_ids')->nullable();

                // Snapshot info rekening pembayaran & WA bendahara
                $table->json('payment_info')->nullable();

                // Tracking cetak & kirim WA
                $table->unsignedInteger('print_count')->default(0);
                $table->timestamp('last_printed_at')->nullable();
                $table->timestamp('wa_sent_at')->nullable();

                $table->timestamps();

                $table->foreign('batch_id')
                    ->references('id')
                    ->on('billing_notice_batches')
                    ->onDelete('cascade');

                $table->foreign('person_id')
                    ->references('id')
                    ->on('persons')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_notices');
        Schema::dropIfExists('billing_notice_batches');
    }
};
