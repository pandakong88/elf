<?php

namespace Tests\Feature;

use App\Livewire\Keuangan\SuratTagihanManager;
use App\Models\User;
use App\Modules\Core\Models\Organization;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Models\PersonRole;
use App\Modules\Keuangan\Models\Bill;
use App\Modules\Keuangan\Models\BillingConfiguration;
use App\Modules\Keuangan\Models\BillingNotice;
use App\Modules\Keuangan\Models\BillingNoticeBatch;
use App\Modules\Keuangan\Models\EventBill;
use App\Modules\Keuangan\Models\EventBillItem;
use App\Modules\Keuangan\Models\MajekRegistration;
use App\Modules\Keuangan\Models\SantriLoan;
use App\Modules\Keuangan\Services\BillingNoticeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BillingNoticeTest extends TestCase
{
    use RefreshDatabase;

    private Organization $pondok;
    private User $superAdmin;
    private BillingConfiguration $syahriahConfig;

    protected function setUp(): void
    {
        parent::setUp();

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->pondok = Organization::create([
            'id'        => Str::uuid()->toString(),
            'name'      => 'Pondok Pesantren Al-Fithroh',
            'slug'      => 'ponpes-al-fithroh',
            'type'      => 'pondok',
            'is_active' => true,
        ]);

        $superRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

        $this->superAdmin = User::factory()->create([
            'name'  => 'Bendahara Utama',
            'email' => 'bendahara@alfithroh.test',
        ]);
        $this->superAdmin->assignRole($superRole);

        $this->syahriahConfig = BillingConfiguration::create([
            'id'                 => Str::uuid()->toString(),
            'type'               => 'syahriah_pondok',
            'label'              => 'Syahriah Pondok',
            'amount'             => 50000,
            'effective_from'     => now()->subYear()->toDateString(),
            'interval'           => 'monthly',
            'target_audience'    => 'santri',
            'is_visible_to_wali' => true,
            'is_active'          => true,
            'created_by'         => $this->superAdmin->id,
        ]);
    }

    private function createSantri(string $name, string $gender = 'L', string $enrollmentStatus = 'aktif'): Person
    {
        $person = Person::create([
            'id'     => Str::uuid()->toString(),
            'name'   => $name,
            'gender' => $gender,
        ]);

        PersonRole::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $person->id,
            'organization_id'   => $this->pondok->id,
            'role_type'         => 'santri',
            'enrollment_status' => $enrollmentStatus,
            'presence_status'   => 'mukim',
            'is_active'         => $enrollmentStatus === 'aktif',
            'valid_from'        => now()->subYear()->toDateString(),
        ]);

        return $person;
    }

    public function test_preview_separates_arrears_and_upcoming_bills_and_excludes_inactive_santri(): void
    {
        $now = now();
        $currM = (int) $now->format('m');
        $currY = (int) $now->format('Y');
        $next1 = $now->copy()->addMonth();
        $next2 = $now->copy()->addMonths(2);
        $next3 = $now->copy()->addMonths(3);

        $activeSantri = $this->createSantri('Ahmad Aktif', 'L', 'aktif');
        $boyongSantri = $this->createSantri('Budi Boyong', 'L', 'alumni');

        // 1. Tunggakan bulan berjalan (Bagian A)
        Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $activeSantri->id,
            'bill_type'         => 'syahriah_pondok',
            'billing_config_id' => $this->syahriahConfig->id,
            'period_month'      => $currM,
            'period_year'       => $currY,
            'amount'            => 50000,
            'amount_paid'       => 0,
            'status'            => 'unpaid',
            'created_by'        => $this->superAdmin->id,
        ]);

        // 2. Kewajiban lanjutan bulan +1 dan +2 (Bagian B — masuk target s.d. +2)
        foreach ([$next1, $next2] as $dt) {
            Bill::create([
                'id'                => Str::uuid()->toString(),
                'person_id'         => $activeSantri->id,
                'bill_type'         => 'syahriah_pondok',
                'billing_config_id' => $this->syahriahConfig->id,
                'period_month'      => (int) $dt->format('m'),
                'period_year'       => (int) $dt->format('Y'),
                'amount'            => 50000,
                'amount_paid'       => 0,
                'status'            => 'unpaid',
                'created_by'        => $this->superAdmin->id,
            ]);
        }

        // 3. Tagihan bulan +3 (LEWAT target +2 -> harus TIDAK ikut!)
        Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $activeSantri->id,
            'bill_type'         => 'syahriah_pondok',
            'billing_config_id' => $this->syahriahConfig->id,
            'period_month'      => (int) $next3->format('m'),
            'period_year'       => (int) $next3->format('Y'),
            'amount'            => 50000,
            'amount_paid'       => 0,
            'status'            => 'unpaid',
            'created_by'        => $this->superAdmin->id,
        ]);

        // 4. Event Bill (Bagian A)
        $event = EventBill::create([
            'id'             => Str::uuid()->toString(),
            'event_name'     => 'Iuran Akhirussanah',
            'event_date'     => $now->toDateString(),
            'default_amount' => 75000,
            'created_by'     => $this->superAdmin->id,
        ]);
        EventBillItem::create([
            'id'              => Str::uuid()->toString(),
            'event_bill_id'   => $event->id,
            'person_id'       => $activeSantri->id,
            'original_amount' => 75000,
            'discount_amount' => 0,
            'final_amount'    => 75000,
            'status'          => 'unpaid',
        ]);

        // 5. Pinjaman santri (1 tersinkron ke bills, 1 tidak tersinkron -> jangan sampai double-count!)
        $syncedBill = Bill::create([
            'id'           => Str::uuid()->toString(),
            'person_id'    => $activeSantri->id,
            'bill_type'    => 'pinjaman',
            'period_month' => $currM,
            'period_year'  => $currY,
            'amount'       => 30000,
            'amount_paid'  => 0,
            'status'       => 'unpaid',
            'created_by'   => $this->superAdmin->id,
        ]);
        SantriLoan::create([
            'loan_code'              => 'PINJ-SYNC-001',
            'person_id'              => $activeSantri->id,
            'gender'                 => 'L',
            'amount'                 => 30000,
            'amount_paid'            => 0,
            'status'                 => 'unpaid',
            'borrowed_at'            => $now->toDateString(),
            'reason'                 => 'Berobat',
            'is_visible_to_guardian' => true,
            'bill_id'                => $syncedBill->id,
            'created_by'             => $this->superAdmin->id,
        ]);
        SantriLoan::create([
            'loan_code'              => 'PINJ-PRIV-002',
            'person_id'              => $activeSantri->id,
            'gender'                 => 'L',
            'amount'                 => 20000,
            'amount_paid'            => 0,
            'status'                 => 'unpaid',
            'borrowed_at'            => $now->toDateString(),
            'reason'                 => 'Beli Kitab',
            'is_visible_to_guardian' => false,
            'bill_id'                => null,
            'created_by'             => $this->superAdmin->id,
        ]);

        // 6. Santri Boyong punya tagihan -> tidak boleh masuk karena target khusus santri aktif
        Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $boyongSantri->id,
            'bill_type'         => 'syahriah_pondok',
            'billing_config_id' => $this->syahriahConfig->id,
            'period_month'      => $currM,
            'period_year'       => $currY,
            'amount'            => 50000,
            'amount_paid'       => 0,
            'status'            => 'unpaid',
            'created_by'        => $this->superAdmin->id,
        ]);

        // Default: pinjaman privat (is_visible_to_guardian = false) TIDAK ikut masuk (privasi terjaga!)
        $service = app(BillingNoticeService::class);
        $candidatesDefault = $service->previewCandidates([
            'cutoff_month'               => $currM,
            'cutoff_year'                => $currY,
            'target_period_month'        => (int) $next2->format('m'),
            'target_period_year'         => (int) $next2->format('Y'),
            'included_config_ids'        => [$this->syahriahConfig->id],
            'include_event_bills'        => true,
            'include_majek'              => true,
            'include_loans'              => true,
            'include_private_loans'      => false,
            'include_unconfigured_bills' => true,
        ]);

        $this->assertCount(1, $candidatesDefault);
        $rowDefault = $candidatesDefault->first();
        $this->assertSame('Ahmad Aktif', $rowDefault['santri_name']);
        // Bagian A (default): 50k (syahriah) + 75k (event) + 30k (loan synced) = 155k (loan privat 20k TIDAK bocor!)
        $this->assertEquals(155000.0, $rowDefault['arrears_total']);
        $this->assertEquals(100000.0, $rowDefault['upcoming_total']);
        $this->assertEquals(255000.0, $rowDefault['grand_total']);
        $this->assertCount(1, $rowDefault['upcoming_summary']);
        $this->assertSame(2, $rowDefault['upcoming_summary'][0]['count']);

        // Jika bendahara sengaja mengaktifkan include_private_loans = true -> 20k ikut dihitung (tetap anti-dobel!)
        $candidatesWithPrivate = $service->previewCandidates([
            'cutoff_month'               => $currM,
            'cutoff_year'                => $currY,
            'target_period_month'        => (int) $next2->format('m'),
            'target_period_year'         => (int) $next2->format('Y'),
            'included_config_ids'        => [$this->syahriahConfig->id],
            'include_event_bills'        => true,
            'include_majek'              => true,
            'include_loans'              => true,
            'include_private_loans'      => true,
            'include_unconfigured_bills' => true,
        ]);
        $this->assertEquals(175000.0, $candidatesWithPrivate->first()['arrears_total']);
    }

    public function test_archive_snapshot_preserves_history_tracks_realization_and_renders_f4_pdf(): void
    {
        $now = now();
        $currM = (int) $now->format('m');
        $currY = (int) $now->format('Y');
        $next1 = $now->copy()->addMonth();

        $santri = $this->createSantri('Zaid Santri', 'L', 'aktif');

        $billNow = Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $santri->id,
            'bill_type'         => 'syahriah_pondok',
            'billing_config_id' => $this->syahriahConfig->id,
            'period_month'      => $currM,
            'period_year'       => $currY,
            'amount'            => 50000,
            'amount_paid'       => 0,
            'status'            => 'unpaid',
            'created_by'        => $this->superAdmin->id,
        ]);

        $billFuture = Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $santri->id,
            'bill_type'         => 'syahriah_pondok',
            'billing_config_id' => $this->syahriahConfig->id,
            'period_month'      => (int) $next1->format('m'),
            'period_year'       => (int) $next1->format('Y'),
            'amount'            => 50000,
            'amount_paid'       => 0,
            'status'            => 'unpaid',
            'created_by'        => $this->superAdmin->id,
        ]);

        $this->actingAs($this->superAdmin);

        // Simpan batch lewat Livewire SuratTagihanManager
        Livewire::test(SuratTagihanManager::class)
            ->set('targetMonth', (int) $next1->format('m'))
            ->set('targetYear', (int) $next1->format('Y'))
            ->call('loadPreview')
            ->set('title', 'Penagihan Akhirussanah Uji Coba')
            ->set('letterNumber', '001/BEND-AF/XII/2026')
            ->call('saveBatchArchive')
            ->assertHasNoErrors();

        $batch = BillingNoticeBatch::first();
        $this->assertNotNull($batch);
        $this->assertSame('001/BEND-AF/XII/2026', $batch->letter_number);
        $this->assertEquals(100000.0, (float) $batch->total_grand_amount);

        $notice = BillingNotice::where('batch_id', $batch->id)->first();
        $this->assertNotNull($notice);
        $this->assertEquals(50000.0, (float) $notice->arrears_total);
        $this->assertEquals(50000.0, (float) $notice->upcoming_total);

        // Simulasikan santri melunasi tagihan bulan berjalan -> snapshot tetap 100k, tapi realisasi live = 50k (50%)
        $billNow->update(['amount_paid' => 50000, 'status' => 'paid']);

        $service = app(BillingNoticeService::class);
        $realization = $service->computeBatchRealization($batch->fresh('notices'));
        $this->assertEquals(100000.0, $realization['total_snapshot']);
        $this->assertEquals(50000.0, $realization['total_collected']);
        $this->assertEquals(50000.0, $realization['total_remaining']);
        $this->assertSame(50, $realization['percent']);
        $this->assertSame('partial', $realization['per_notice'][$notice->id]['status']);

        // Uji render PDF F4 Massal & Satuan (valid binary %PDF-)
        $batchPdfResp = $this->get(route('keuangan.surat-tagihan.batch.pdf', $batch->id));
        $batchPdfResp->assertOk();
        $this->assertStringStartsWith('%PDF-', $batchPdfResp->getContent());

        $singlePdfResp = $this->get(route('keuangan.surat-tagihan.notice.pdf', $notice->id));
        $singlePdfResp->assertOk();
        $this->assertStringStartsWith('%PDF-', $singlePdfResp->getContent());

        $this->assertSame(2, $notice->fresh()->print_count);
    }

    public function test_generate_upcoming_bills_includes_registered_majek_and_terbilang_formats_properly(): void
    {
        $now = now();
        $next1 = $now->copy()->addMonth();
        $santri = $this->createSantri('Hasan Majek', 'L', 'aktif');

        MajekRegistration::create([
            'id'            => Str::uuid()->toString(),
            'person_id'     => $santri->id,
            'month'         => (int) $next1->format('m'),
            'year'          => (int) $next1->format('Y'),
            'session_pagi'  => true,
            'session_sore'  => false,
            'amount_pagi'   => 100000,
            'amount_sore'   => 100000,
            'registered_by' => $this->superAdmin->id,
        ]);

        $service = app(BillingNoticeService::class);
        $gen = $service->generateUpcomingBillsUpTo(
            configIds: [$this->syahriahConfig->id],
            targetMonth: (int) $next1->format('m'),
            targetYear: (int) $next1->format('Y'),
            includeMajek: true,
            createdByUserId: (string) $this->superAdmin->id,
        );

        $this->assertGreaterThanOrEqual(3, $gen['generated']); // 2 bulan syahriah + 1 majek pagi terdaftar
        $this->assertDatabaseHas('bills', [
            'person_id'    => $santri->id,
            'bill_type'    => 'majek_pagi',
            'period_month' => (int) $next1->format('m'),
            'period_year'  => (int) $next1->format('Y'),
        ]);

        $this->assertSame('Seratus Tujuh Puluh Lima Ribu Rupiah', BillingNoticeService::terbilang(175000));
        $this->assertSame('Satu Juta Dua Ratus Ribu Rupiah', BillingNoticeService::terbilang(1200000));

        // Uji QR Code generator menghasilkan data URI valid (PNG/SVG)
        $qrUri = BillingNoticeService::generateQrDataUri('https://elvith.id/portal-wali/123?show_future=1');
        $this->assertNotNull($qrUri);
        $this->assertStringStartsWith('data:image/', $qrUri);
    }

    public function test_wali_portal_tagihan_tab_displays_upcoming_bills_and_opens_future_payment_tab(): void
    {
        $next1 = now()->copy()->addMonth();
        $santri = $this->createSantri('Salim Tertib', 'L', 'aktif');

        Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $santri->id,
            'bill_type'         => 'syahriah_pondok',
            'billing_config_id' => $this->syahriahConfig->id,
            'period_month'      => (int) $next1->format('m'),
            'period_year'       => (int) $next1->format('Y'),
            'amount'            => 50000,
            'amount_paid'       => 0,
            'status'            => 'unpaid',
            'created_by'        => $this->superAdmin->id,
        ]);

        Livewire::test(\App\Livewire\WaliPortal\DashboardTagihan::class, ['personId' => $santri->id])
            ->assertSet('portalTab', 'tagihan')
            ->assertSee('Tagihan Periode Mendatang')
            ->assertSee('Bukan Tunggakan')
            ->assertSee('50.000')
            ->call('openFuturePaymentTab')
            ->assertSet('portalTab', 'bayar')
            ->assertSet('showFutureBills', true)
            ->call('selectQuickMode', 'all_with_future')
            ->assertCount('selectedBillIds', 1);
    }

    public function test_pending_transfer_detection_gender_scope_redaksi_edit_and_chunked_pdf(): void
    {
        $now = now();
        $currM = (int) $now->format('m');
        $currY = (int) $now->format('Y');
        $next1 = $now->copy()->addMonth();

        $santriPutra1 = $this->createSantri('Ali Putra', 'L', 'aktif');
        $santriPutra2 = $this->createSantri('Umar Putra', 'L', 'aktif');
        $santriPutri  = $this->createSantri('Fatimah Putri', 'P', 'aktif');

        // 1. Uji genderScope pada generateUpcomingBillsUpTo (hanya Putra yg ter-generate)
        $service = app(BillingNoticeService::class);
        $service->generateUpcomingBillsUpTo(
            configIds: [$this->syahriahConfig->id],
            targetMonth: (int) $next1->format('m'),
            targetYear: (int) $next1->format('Y'),
            includeMajek: false,
            createdByUserId: (string) $this->superAdmin->id,
            genderScope: 'L',
        );

        $this->assertGreaterThan(0, Bill::where('person_id', $santriPutra1->id)->count());
        $this->assertSame(0, Bill::where('person_id', $santriPutri->id)->count());

        // 2. Uji deteksi ManualTransferSubmission pending + clamp target < cutoff
        \App\Modules\Keuangan\Models\ManualTransferSubmission::create([
            'id'                    => Str::uuid()->toString(),
            'submission_code'       => 'TRF-PEND-001',
            'person_id'             => $santriPutra1->id,
            'bill_ids'              => Bill::where('person_id', $santriPutra1->id)->pluck('id')->all(),
            'bill_breakdown'        => [],
            'total_bills_amount'    => 50000,
            'pocket_money_amount'   => 0,
            'total_transfer_amount' => 50000,
            'bank_destination'      => 'BSI',
            'sender_bank'           => 'BRI',
            'sender_account_name'   => 'Wali Ali',
            'proof_image_path'      => 'dummy/proof.jpg',
            'status'                => 'pending',
        ]);

        $prevMonth = $now->copy()->subMonth();
        $clampedCandidates = $service->previewCandidates([
            'cutoff_month'        => $currM,
            'cutoff_year'         => $currY,
            'target_period_month' => (int) $prevMonth->format('m'),
            'target_period_year'  => (int) $prevMonth->format('Y'),
            'included_config_ids' => [$this->syahriahConfig->id],
            'gender_scope'        => 'L',
        ]);
        // Karena target di-clamp minimal = cutoff, tagihan bulan ini tetap muncul (tidak ter-exclude)
        $this->assertCount(2, $clampedCandidates);
        $aliRow = $clampedCandidates->firstWhere('person_id', $santriPutra1->id);
        $this->assertSame(1, $aliRow['pending_transfer_count']);
        $this->assertEquals(50000.0, $aliRow['pending_transfer_amount']);

        // 3. Simpan batch 2 santri Putra + uji Edit Redaksi + uji Chunked PDF (per_chunk=10 min)
        $this->actingAs($this->superAdmin);

        Livewire::test(SuratTagihanManager::class)
            ->set('genderFilter', 'L')
            ->call('loadPreview')
            ->call('deselectPendingTransferCandidates')
            ->assertCount('selectedPersonIds', 1)
            ->call('selectAllCandidates')
            ->set('title', 'Batch Putra Awal')
            ->set('letterNumber', '010/BEND-PA/XII/2026')
            ->call('saveBatchArchive')
            ->call('openEditBatchModal')
            ->set('editLetterNumber', '010-REV/BEND-PA/XII/2026')
            ->set('editSignatoryName', 'Ust. Bendahara Revisi')
            ->call('saveBatchEdits')
            ->assertHasNoErrors();

        $batch = BillingNoticeBatch::first();
        $this->assertSame('010-REV/BEND-PA/XII/2026', $batch->letter_number);
        $this->assertSame('Ust. Bendahara Revisi', $batch->signatory_name);
        $this->assertSame(2, $batch->total_recipients);

        // Uji chunk PDF bagian 1 valid, bagian 2 (kosong karena per_chunk min=10) 404
        $chunk1 = $this->get(route('keuangan.surat-tagihan.batch.pdf', ['batchId' => $batch->id, 'chunk' => 1, 'per_chunk' => 10]));
        $chunk1->assertOk();
        $this->assertStringStartsWith('%PDF-', $chunk1->getContent());

        $chunk2 = $this->get(route('keuangan.surat-tagihan.batch.pdf', ['batchId' => $batch->id, 'chunk' => 2, 'per_chunk' => 10]));
        $chunk2->assertNotFound();

        // 4. Uji Gender Guard: Bendahara Putri TIDAK boleh membuka arsip batch Putra
        $putriRole = Role::firstOrCreate(['name' => 'bendahara-putri', 'guard_name' => 'web']);
        $bendaharaPutri = User::factory()->create(['email' => 'bendahara.putri@alfithroh.test']);
        $bendaharaPutri->assignRole($putriRole);

        $this->actingAs($bendaharaPutri);
        Livewire::test(SuratTagihanManager::class)
            ->call('openBatchDetail', $batch->id)
            ->assertSet('selectedBatchId', null);

        $this->get(route('keuangan.surat-tagihan.batch.pdf', $batch->id))->assertForbidden();
    }

    public function test_upcoming_semester_bills_are_safely_excluded_by_default_and_can_be_opted_in(): void
    {
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 12, 15, 8, 0, 0));

        try {
            $santri = $this->createSantri('Umar Akhirussanah', 'L', 'aktif');

            $madrasahConfig = BillingConfiguration::create([
                'id'              => Str::uuid()->toString(),
                'type'            => 'syahriah_madrasah',
                'label'           => 'Syahriah Madrasah Per Semester',
                'amount'          => 150000,
                'effective_from'  => '2026-01-01',
                'interval'        => 'semester',
                'target_type'     => 'all',
                'target_filters'  => ['genders' => ['L', 'P']],
                'target_audience' => 'santri',
                'is_active'       => true,
                'created_by'      => $this->superAdmin->id,
            ]);

            // Tunggakan semester lama (Semester 2 / 2026) yang memang sudah ada
            Bill::create([
                'id'                => Str::uuid()->toString(),
                'person_id'         => $santri->id,
                'bill_type'         => 'syahriah_madrasah',
                'billing_config_id' => $madrasahConfig->id,
                'period_month'      => 7,
                'period_year'       => 2026,
                'period_sub'        => 2,
                'amount'            => 150000,
                'amount_paid'       => 0,
                'status'            => 'unpaid',
                'created_by'        => $this->superAdmin->id,
            ]);

            $service = app(BillingNoticeService::class);

            // 1. Default (includeUpcomingSemester = false): Generate s.d. Feb 2027 HANYA terbitkan bulanan, BUKAN Madrasah Sem 1/2027!
            $service->generateUpcomingBillsUpTo(
                configIds: [$this->syahriahConfig->id, $madrasahConfig->id],
                targetMonth: 2,
                targetYear: 2027,
                includeMajek: false,
                createdByUserId: $this->superAdmin->id,
                genderScope: 'L',
                includeUpcomingSemester: false,
            );

            $this->assertTrue(
                Bill::where('person_id', $santri->id)->where('bill_type', 'syahriah_pondok')->where('period_year', 2027)->where('period_month', 2)->exists()
            );
            $this->assertFalse(
                Bill::where('person_id', $santri->id)->where('bill_type', 'syahriah_madrasah')->where('period_year', 2027)->exists()
            );

            // 2. Meski tagihan Madrasah Sem 1/2027 sudah telanjur ada di DB, default preview TIDAK memasukkannya ke Bagian B,
            // sementara tunggakan Sem 2/2026 TETAP masuk Bagian A!
            Bill::create([
                'id'                => Str::uuid()->toString(),
                'person_id'         => $santri->id,
                'bill_type'         => 'syahriah_madrasah',
                'billing_config_id' => $madrasahConfig->id,
                'period_month'      => 1,
                'period_year'       => 2027,
                'period_sub'        => 1,
                'amount'            => 150000,
                'amount_paid'       => 0,
                'status'            => 'unpaid',
                'created_by'        => $this->superAdmin->id,
            ]);

            $defaultPreview = $service->previewCandidates([
                'cutoff_month'              => 12,
                'cutoff_year'               => 2026,
                'target_period_month'       => 2,
                'target_period_year'        => 2027,
                'included_config_ids'       => [$this->syahriahConfig->id, $madrasahConfig->id],
                'include_upcoming_semester' => false,
            ])->first();

            // Bagian A: Syahriah Des 2026 (50k) + Madrasah Sem 2 2026 (150k) = 200k
            $this->assertEquals(200000.0, $defaultPreview['arrears_total']);
            // Bagian B: Syahriah Jan+Feb 2027 (100k) saja — Madrasah Sem 1 2027 (150k) TIDAK ikut!
            $this->assertEquals(100000.0, $defaultPreview['upcoming_total']);

            // 3. Jika bendahara sengaja mengaktifkan include_upcoming_semester = true -> Sem 1/2027 ikut masuk Bagian B
            $optInPreview = $service->previewCandidates([
                'cutoff_month'              => 12,
                'cutoff_year'               => 2026,
                'target_period_month'       => 2,
                'target_period_year'        => 2027,
                'included_config_ids'       => [$this->syahriahConfig->id, $madrasahConfig->id],
                'include_upcoming_semester' => true,
            ])->first();

            $this->assertEquals(200000.0, $optInPreview['arrears_total']);
            $this->assertEquals(250000.0, $optInPreview['upcoming_total']);
        } finally {
            \Carbon\Carbon::setTestNow();
        }
    }
}
