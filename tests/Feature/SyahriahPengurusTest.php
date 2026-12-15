<?php

namespace Tests\Feature;

use App\Livewire\Keuangan\BillingManager;
use App\Livewire\Keuangan\PengurusBillingManager;
use App\Livewire\WaliPortal\DashboardTagihan;
use App\Models\User;
use App\Modules\Core\Models\Organization;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Models\PersonRole;
use App\Modules\Keuangan\Models\Bill;
use App\Modules\Keuangan\Models\BillPayment;
use App\Modules\Keuangan\Models\BillingConfiguration;
use App\Modules\Keuangan\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SyahriahPengurusTest extends TestCase
{
    use RefreshDatabase;

    private Organization $pondok;
    private Organization $orgPutra;
    private Organization $orgPutri;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->pondok = Organization::create([
            'id' => Str::uuid()->toString(),
            'name' => 'Pondok Pesantren Al-Fithroh',
            'slug' => 'ponpes-al-fithroh',
            'type' => 'pondok',
            'is_active' => true,
        ]);

        $this->orgPutra = Organization::create([
            'id' => Str::uuid()->toString(),
            'parent_id' => $this->pondok->id,
            'name' => 'Kepengurusan Putra',
            'slug' => 'kepengasuhan-putra',
            'type' => 'unit',
            'is_active' => true,
        ]);

        $this->orgPutri = Organization::create([
            'id' => Str::uuid()->toString(),
            'parent_id' => $this->pondok->id,
            'name' => 'Kepengurusan Putri',
            'slug' => 'kepengasuhan-putri',
            'type' => 'unit',
            'is_active' => true,
        ]);

        Permission::firstOrCreate(['name' => 'view-tagihan-pengurus', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage-tagihan-pengurus', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'void-tagihan-pengurus', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'view-laporan-keuangan', 'guard_name' => 'web']);

        $superRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superRole->givePermissionTo(['view-tagihan-pengurus', 'manage-tagihan-pengurus', 'void-tagihan-pengurus', 'view-laporan-keuangan']);

        $this->superAdmin = User::factory()->create(['is_active' => true]);
        $this->superAdmin->assignRole($superRole);
    }

    public function test_unauthorized_user_gets_403_and_view_only_user_cannot_mutate(): void
    {
        $ordinaryUser = User::factory()->create(['is_active' => true]);

        $this->actingAs($ordinaryUser)
            ->get(route('keuangan.syahriah-pengurus'))
            ->assertForbidden();

        $viewerRole = Role::firstOrCreate(['name' => 'pengurus-viewer', 'guard_name' => 'web']);
        $viewerRole->givePermissionTo('view-tagihan-pengurus');
        $viewerPerson = Person::create(['id' => Str::uuid()->toString(), 'name' => 'Viewer Putra', 'gender' => 'L']);
        $viewer = User::factory()->create(['is_active' => true, 'person_id' => $viewerPerson->id]);
        $viewer->assignRole($viewerRole);

        $this->actingAs($viewer)
            ->get(route('keuangan.syahriah-pengurus'))
            ->assertOk();

        Livewire::actingAs($viewer)
            ->test(PengurusBillingManager::class)
            ->set('tariffAmountPutra', 50000)
            ->call('saveTariff', 'L')
            ->assertForbidden();
    }

    public function test_inactive_login_user_can_be_curated_and_billed_as_pengurus(): void
    {
        $inactiveUser = User::factory()->create([
            'name' => 'Ustadz Ahmad Belum Aktif',
            'email' => 'ahmad.pengurus@elvith.id',
            'is_active' => false,
            'person_id' => null,
        ]);

        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('setTab', 'pengurus')
            ->assertSee('Ustadz Ahmad Belum Aktif')
            ->call('openCurateFromUser', $inactiveUser->id)
            ->set('curateGender', 'L')
            ->set('curateValidFrom', '2026-11-01')
            ->set('curateBillingStatus', 'wajib')
            ->call('saveCuratedPengurus');

        $inactiveUser->refresh();
        $this->assertFalse((bool) $inactiveUser->is_active, 'Status login user tetap non-aktif');
        $this->assertNotNull($inactiveUser->person_id, 'User terhubung ke Person baru');
        $this->assertTrue($inactiveUser->person->isActivePengurus('2026-11-30'));

        // Atur tarif Putra & generate bulan 11/2026
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('setTab', 'generate')
            ->set('tariffAmountPutra', 25000)
            ->call('saveTariff', 'L')
            ->set('genMonth', 11)
            ->set('genYear', 2026)
            ->set('genGender', 'L')
            ->call('generatePengurusBills');

        $this->assertDatabaseHas('bills', [
            'person_id' => $inactiveUser->person_id,
            'bill_type' => 'syahriah_pengurus',
            'period_month' => 11,
            'period_year' => 2026,
            'amount' => 25000.00,
            'status' => 'unpaid',
        ]);
    }

    public function test_separate_tariffs_for_putra_and_putri_with_waived_pengurus_and_gender_scope(): void
    {
        $service = new BillingService();
        $configs = $service->ensurePengurusTariffConfigs($this->superAdmin->id);
        $configs['L']->update(['amount' => 25000]);
        $configs['P']->update(['amount' => 30000]);

        $putraWajib = $service->registerPengurus(null, null, 'Pengurus Putra Wajib', 'L', null, '2026-10-01', 'wajib', null, false, $this->superAdmin->id)['person'];
        $putraBebas = $service->registerPengurus(null, null, 'Pengurus Putra Inti Bebas', 'L', null, '2026-10-01', 'bebas', 'Pengurus Inti', false, $this->superAdmin->id)['person'];
        $putriWajib = $service->registerPengurus(null, null, 'Pengurus Putri Wajib', 'P', null, '2026-10-01', 'wajib', null, false, $this->superAdmin->id)['person'];

        // Login sebagai bendahara-putra dengan izin kelola pengurus -> hanya boleh menagih & melihat Putra
        $bendaharaPutraRole = Role::firstOrCreate(['name' => 'bendahara-putra', 'guard_name' => 'web']);
        $bendaharaPutraRole->givePermissionTo(['view-tagihan-pengurus', 'manage-tagihan-pengurus']);
        $bendaharaPutra = User::factory()->create(['is_active' => true]);
        $bendaharaPutra->assignRole($bendaharaPutraRole);

        Livewire::actingAs($bendaharaPutra)
            ->test(PengurusBillingManager::class)
            ->assertSee('Pengurus Putra Wajib')
            ->assertDontSee('Pengurus Putri Wajib')
            ->call('setTab', 'generate')
            ->set('genMonth', 11)
            ->set('genYear', 2026)
            ->call('generatePengurusBills');

        $this->assertDatabaseHas('bills', [
            'person_id' => $putraWajib->id,
            'bill_type' => 'syahriah_pengurus',
            'period_month' => 11,
            'period_year' => 2026,
            'amount' => 25000.00,
            'status' => 'unpaid',
        ]);

        $this->assertDatabaseHas('bills', [
            'person_id' => $putraBebas->id,
            'bill_type' => 'syahriah_pengurus',
            'period_month' => 11,
            'period_year' => 2026,
            'amount' => 0.00,
            'status' => 'exempt',
        ]);

        // Tagihan putri belum terbuat oleh bendahara-putra
        $this->assertDatabaseMissing('bills', [
            'person_id' => $putriWajib->id,
            'bill_type' => 'syahriah_pengurus',
            'period_month' => 11,
            'period_year' => 2026,
        ]);

        // Sekarang generate oleh super-admin untuk Putri -> nominal 30.000
        $this->actingAs($this->superAdmin);
        $service->generateBillsFromConfig($configs['P']->id, 11, 2026, $this->superAdmin->id);
        $this->assertDatabaseHas('bills', [
            'person_id' => $putriWajib->id,
            'bill_type' => 'syahriah_pengurus',
            'period_month' => 11,
            'period_year' => 2026,
            'amount' => 30000.00,
            'status' => 'unpaid',
        ]);
    }

    public function test_santri_promoted_to_pengurus_keeps_old_arrears_switches_current_month_and_avoids_double_billing(): void
    {
        $service = new BillingService();

        // Tarif santri umum (exclude_active_pengurus = true)
        $santriConfig = BillingConfiguration::create([
            'id' => Str::uuid()->toString(),
            'type' => 'syahriah_pondok',
            'label' => 'Syahriah Pondok Santri',
            'amount' => 50000,
            'effective_from' => '2026-01-01',
            'interval' => 'monthly',
            'due_day_type' => 'fixed_day',
            'due_day_value' => 10,
            'target_type' => 'all',
            'target_filters' => ['genders' => ['L', 'P'], 'residence' => ['mukim', 'laju']],
            'target_audience' => 'santri',
            'is_visible_to_wali' => true,
            'exclude_active_pengurus' => true,
            'is_active' => true,
            'created_by' => $this->superAdmin->id,
        ]);

        // Tarif pengurus Putra
        $pengurusConfigs = $service->ensurePengurusTariffConfigs($this->superAdmin->id);
        $pengurusConfigs['L']->update(['amount' => 20000]);

        // Buat Santri aktif
        $santri = Person::create([
            'id' => Str::uuid()->toString(),
            'name' => 'Santri Dilantik Jadi Pengurus',
            'gender' => 'L',
        ]);
        PersonRole::create([
            'id' => Str::uuid()->toString(),
            'person_id' => $santri->id,
            'organization_id' => $this->orgPutra->id,
            'role_type' => 'santri',
            'valid_from' => '2025-07-01',
            'is_active' => true,
            'enrollment_status' => 'aktif',
            'presence_status' => 'mukim',
        ]);

        // Buat pengurus lama agar ada batch tagihan syahriah_pengurus yang sudah terbit untuk Des 2026
        $pengurusSenior = $service->registerPengurus(null, null, 'Pengurus Senior', 'L', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];
        $service->generateBillsFromConfig($pengurusConfigs['L']->id, 12, 2026, $this->superAdmin->id);

        // Generate tagihan santri:
        // - Okt 2026 (tunggakan lama) -> harus TETAP UNPAID
        // - Nov 2026 (bulan pelantikan) -> harus CANCELLED
        // - Des 2026 & Jan 2027 (bulan depan yg sudah terlanjur terbit) -> harus CANCELLED
        // - Feb 2027 (sudah terlanjur dibayar di muka oleh wali) -> harus TETAP PAID (dilindungi!)
        $service->generateBillsFromConfig($santriConfig->id, 10, 2026, $this->superAdmin->id);
        $service->generateBillsFromConfig($santriConfig->id, 11, 2026, $this->superAdmin->id);
        $service->generateBillsFromConfig($santriConfig->id, 12, 2026, $this->superAdmin->id);
        $service->generateBillsFromConfig($santriConfig->id, 1, 2027, $this->superAdmin->id);
        $service->generateBillsFromConfig($santriConfig->id, 2, 2027, $this->superAdmin->id);

        $paidUpfrontBill = Bill::where('person_id', $santri->id)
            ->where('bill_type', 'syahriah_pondok')
            ->where('period_year', 2027)
            ->where('period_month', 2)
            ->firstOrFail();
        $service->recordPayment($paidUpfrontBill->id, 50000, 'cash', 'Bayar di muka', $this->superAdmin->id, null, null, null, 0.0, false);

        // Dilantik jadi pengurus per 5 November 2026 dengan switchCurrentMonthBill = true
        $userAkun = User::factory()->create(['name' => 'Santri Dilantik Jadi Pengurus', 'is_active' => false]);
        $res = $service->registerPengurus(
            userId: $userAkun->id,
            existingPersonId: $santri->id,
            name: $santri->name,
            gender: 'L',
            phone: null,
            validFrom: '2026-11-05',
            billingStatus: 'wajib',
            waivedNotes: null,
            switchCurrentMonthBill: true,
            createdByUserId: $this->superAdmin->id
        );

        $this->assertEquals($santri->id, $res['person']->id, 'Tetap menggunakan 1 Person yang sama');
        $this->assertEquals(3, $res['switched_santri_bills'], 'Nov 2026, Des 2026, Jan 2027 dialihkan');
        $this->assertEquals(1, $res['already_paid_future_bills'], 'Feb 2027 yg sudah dibayar dilindungi');
        $this->assertEquals(2, $res['generated_pengurus_bill'], 'Nov 2026 (pelantikan) & Des 2026 (batch sudah ada) otomatis dibuat');

        // 1. Tunggakan lama bulan 10 TETAP UNPAID (tidak boleh hilang!)
        $this->assertDatabaseHas('bills', [
            'person_id' => $santri->id,
            'bill_type' => 'syahriah_pondok',
            'period_month' => 10,
            'period_year' => 2026,
            'status' => 'unpaid',
            'amount' => 50000.00,
        ]);

        // 2. Tagihan santri Nov 2026, Des 2026, Jan 2027 dialihkan (cancelled)
        foreach ([[11, 2026], [12, 2026], [1, 2027]] as [$m, $y]) {
            $this->assertDatabaseHas('bills', [
                'person_id' => $santri->id,
                'bill_type' => 'syahriah_pondok',
                'period_month' => $m,
                'period_year' => $y,
                'status' => 'cancelled',
            ]);
        }

        // 3. Tagihan Feb 2027 yang sudah dibayar di muka TETAP PAID & tidak digandakan jadi tagihan pengurus
        $this->assertDatabaseHas('bills', [
            'id' => $paidUpfrontBill->id,
            'status' => 'paid',
            'amount_paid' => 50000.00,
        ]);
        $this->assertDatabaseMissing('bills', [
            'person_id' => $santri->id,
            'bill_type' => 'syahriah_pengurus',
            'period_month' => 2,
            'period_year' => 2027,
        ]);

        // 4. Tagihan syahriah_pengurus Nov 2026 & Des 2026 sudah otomatis terbit
        $this->assertDatabaseHas('bills', [
            'person_id' => $santri->id,
            'bill_type' => 'syahriah_pengurus',
            'period_month' => 11,
            'period_year' => 2026,
            'status' => 'unpaid',
            'amount' => 20000.00,
        ]);
        $this->assertDatabaseHas('bills', [
            'person_id' => $santri->id,
            'bill_type' => 'syahriah_pengurus',
            'period_month' => 12,
            'period_year' => 2026,
            'status' => 'unpaid',
            'amount' => 20000.00,
        ]);

        // 5. Generate syahriah santri bulan depan (Mar 2027) TIDAK membuat tagihan santri untuk pengurus ini
        $service->generateBillsFromConfig($santriConfig->id, 3, 2027, $this->superAdmin->id);
        $this->assertDatabaseMissing('bills', [
            'person_id' => $santri->id,
            'bill_type' => 'syahriah_pondok',
            'period_month' => 3,
            'period_year' => 2027,
        ]);

        // Tapi generate syahriah pengurus Mar 2027 BERHASIL dibuat
        $service->generateBillsFromConfig($pengurusConfigs['L']->id, 3, 2027, $this->superAdmin->id);
        $this->assertDatabaseHas('bills', [
            'person_id' => $santri->id,
            'bill_type' => 'syahriah_pengurus',
            'period_month' => 3,
            'period_year' => 2027,
            'amount' => 20000.00,
        ]);
    }

    public function test_pengurus_bills_and_payments_are_hidden_from_portal_wali_even_if_still_santri(): void
    {
        $service = new BillingService();
        $pengurusConfigs = $service->ensurePengurusTariffConfigs($this->superAdmin->id);
        $pengurusConfigs['L']->update(['amount' => 25000]);

        $santriConfig = BillingConfiguration::create([
            'id' => Str::uuid()->toString(),
            'type' => 'syahriah_pondok',
            'label' => 'Syahriah Pondok Santri',
            'amount' => 50000,
            'effective_from' => '2026-01-01',
            'interval' => 'monthly',
            'target_type' => 'all',
            'target_audience' => 'santri',
            'is_visible_to_wali' => true,
            'exclude_active_pengurus' => true,
            'is_active' => true,
            'created_by' => $this->superAdmin->id,
        ]);

        $person = Person::create([
            'id' => Str::uuid()->toString(),
            'name' => 'Ahmad Rangkap Santri Pengurus',
            'gender' => 'L',
        ]);
        PersonRole::create([
            'id' => Str::uuid()->toString(),
            'person_id' => $person->id,
            'organization_id' => $this->orgPutra->id,
            'role_type' => 'santri',
            'valid_from' => '2025-07-01',
            'is_active' => true,
            'enrollment_status' => 'aktif',
            'presence_status' => 'mukim',
        ]);

        // Tagihan lama santri (harus tampil di Portal Wali)
        $oldSantriBill = Bill::create([
            'id' => Str::uuid()->toString(),
            'person_id' => $person->id,
            'bill_type' => 'syahriah_pondok',
            'billing_config_id' => $santriConfig->id,
            'period_month' => 10,
            'period_year' => 2026,
            'amount' => 50000,
            'amount_paid' => 0,
            'status' => 'unpaid',
            'created_by' => $this->superAdmin->id,
        ]);

        // Jadikan pengurus + buat 2 tagihan pengurus (1 unpaid, 1 sudah dibayar kasir)
        $service->registerPengurus(null, $person->id, $person->name, 'L', null, '2026-11-01', 'wajib', null, false, $this->superAdmin->id);
        $service->generateBillsFromConfig($pengurusConfigs['L']->id, 11, 2026, $this->superAdmin->id, null, $person->id);
        $service->generateBillsFromConfig($pengurusConfigs['L']->id, 12, 2026, $this->superAdmin->id, null, $person->id);

        $paidPengurusBill = Bill::where('person_id', $person->id)
            ->where('bill_type', 'syahriah_pengurus')
            ->where('period_month', 11)
            ->firstOrFail();

        $service->recordPayment(
            billId: $paidPengurusBill->id,
            amount: 25000,
            method: 'cash',
            notes: 'Bayar pengurus nov',
            loggedByUserId: $this->superAdmin->id,
            triggerGroupNotification: false
        );

        // Buka Portal Wali untuk person tersebut
        $component = Livewire::test(DashboardTagihan::class, ['personId' => $person->id]);
        $component->assertSee('Syahriah Pondok Santri')
            ->assertDontSee('Syahriah Pengurus Putra')
            ->assertDontSee('syahriah_pengurus');

        // Verifikasi total tunggakan di Portal Wali hanya 50.000 (bukan 75.000)
        $this->assertEquals(50000.0, (float) $component->get('totalTunggakan'));

        // Verifikasi riwayat pembayaran Portal Wali juga tidak menampilkan pembayaran syahriah pengurus
        $component->call('setPortalTab', 'riwayat')
            ->assertDontSee('Syahriah Pengurus Putra');

        // Verifikasi scope langsung
        $visibleIds = Bill::where('person_id', $person->id)->visibleToWali()->pluck('id')->all();
        $this->assertEquals([$oldSantriBill->id], $visibleIds);
    }

    public function test_kasir_payment_generates_receipt_and_settlement_respects_permission_and_gender_scope(): void
    {
        $service = new BillingService();
        $configs = $service->ensurePengurusTariffConfigs($this->superAdmin->id);
        $configs['L']->update(['amount' => 25000]);
        $configs['P']->update(['amount' => 30000]);

        $putra = $service->registerPengurus(null, null, 'Pengurus Putra Bayar', 'L', null, '2026-12-01', 'wajib', null, false, $this->superAdmin->id)['person'];
        $putri = $service->registerPengurus(null, null, 'Pengurus Putri Bayar', 'P', null, '2026-12-01', 'wajib', null, false, $this->superAdmin->id)['person'];

        $service->generateBillsFromConfig($configs['L']->id, 12, 2026, $this->superAdmin->id);
        $service->generateBillsFromConfig($configs['P']->id, 12, 2026, $this->superAdmin->id);

        // Bayar lewat Kasir Livewire PengurusBillingManager
        $kasirComponent = Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('selectPengurus', $putra->id)
            ->set('payMethod', 'cash')
            ->set('payNotes', 'Lunas Desember')
            ->call('processPayment');

        $receiptNo = $kasirComponent->get('lastReceiptNo');
        $this->assertNotNull($receiptNo);
        $this->assertStringStartsWith('KSR-', $receiptNo);

        $this->assertDatabaseHas('bills', [
            'person_id' => $putra->id,
            'bill_type' => 'syahriah_pengurus',
            'status' => 'paid',
            'amount_paid' => 25000.00,
        ]);

        // Bayar juga pengurus putri
        $billPutri = Bill::where('person_id', $putri->id)->where('bill_type', 'syahriah_pengurus')->firstOrFail();
        $service->recordPayment($billPutri->id, 30000, 'transfer', 'TF Putri', $this->superAdmin->id, null, null, null, 0.0, false);

        // 1. Super-admin (punya izin pengurus) melihat Putra + Putri = 55.000 di Settlement
        $settlementSuper = Livewire::actingAs($this->superAdmin)
            ->test(BillingManager::class)
            ->set('settlementDateFrom', now()->startOfMonth()->toDateString())
            ->set('settlementDateTo', now()->endOfMonth()->toDateString())
            ->get('settlementReport');

        $this->assertEquals(55000.0, (float) $settlementSuper['total_net']);

        // 2. Bendahara biasa TANPA izin view-tagihan-pengurus TIDAK melihat pemasukan pengurus di Settlement
        $santriOnlyRole = Role::firstOrCreate(['name' => 'bendahara-santri-only', 'guard_name' => 'web']);
        $santriOnlyRole->givePermissionTo('view-laporan-keuangan');
        $santriOnlyUser = User::factory()->create(['is_active' => true]);
        $santriOnlyUser->assignRole($santriOnlyRole);

        $settlementNoPerm = Livewire::actingAs($santriOnlyUser)
            ->test(BillingManager::class)
            ->set('settlementDateFrom', now()->startOfMonth()->toDateString())
            ->set('settlementDateTo', now()->endOfMonth()->toDateString())
            ->get('settlementReport');

        $this->assertEquals(0.0, (float) $settlementNoPerm['total_net']);

        // 3. Bendahara Putra DENGAN izin view-tagihan-pengurus HANYA melihat pengurus Putra (25.000)
        $bpRole = Role::firstOrCreate(['name' => 'bendahara-putra', 'guard_name' => 'web']);
        $bpRole->givePermissionTo(['view-tagihan-pengurus', 'view-laporan-keuangan']);
        $bpUser = User::factory()->create(['is_active' => true]);
        $bpUser->assignRole($bpRole);

        $settlementPutra = Livewire::actingAs($bpUser)
            ->test(BillingManager::class)
            ->set('settlementDateFrom', now()->startOfMonth()->toDateString())
            ->set('settlementDateTo', now()->endOfMonth()->toDateString())
            ->get('settlementReport');

        $this->assertEquals(25000.0, (float) $settlementPutra['total_net']);
    }

    public function test_multi_month_range_generation_and_safe_bulk_and_batch_deletion(): void
    {
        $service = new BillingService();
        $configs = $service->ensurePengurusTariffConfigs($this->superAdmin->id);
        $configs['L']->update(['amount' => 25000]);
        $configs['P']->update(['amount' => 30000]);

        $putra1 = $service->registerPengurus(null, null, 'Pengurus Putra 1', 'L', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];
        $putra2 = $service->registerPengurus(null, null, 'Pengurus Putra 2', 'L', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];
        $putri1 = $service->registerPengurus(null, null, 'Pengurus Putri 1', 'P', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];

        // 1. Generate rentang 6 bulan (Sem 1: Jan-Jun 2026) sekaligus untuk Putra & Putri
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('setTab', 'generate')
            ->call('setGenPreset', 'sem1')
            ->set('genYear', 2026)
            ->set('genGender', 'all')
            ->call('generatePengurusBills');

        // 3 pengurus x 6 bulan = 18 tagihan
        $this->assertEquals(18, Bill::where('bill_type', 'syahriah_pengurus')->where('period_year', 2026)->count());

        // Bayar 1 tagihan (Putra 1 bulan 1) -> harus DILINDUNGI dari hapus massal!
        $paidBill = Bill::where('person_id', $putra1->id)
            ->where('bill_type', 'syahriah_pengurus')
            ->where('period_month', 1)
            ->firstOrFail();

        $service->recordPayment($paidBill->id, 25000, 'cash', 'Lunas Jan', $this->superAdmin->id, null, null, null, 0.0, false);

        // 2. Uji hapus massal Checkbox (pilih 2 tagihan belum dibayar + 1 tagihan yang sudah lunas)
        $unpaidBillA = Bill::where('person_id', $putra1->id)->where('bill_type', 'syahriah_pengurus')->where('period_month', 2)->firstOrFail();
        $unpaidBillB = Bill::where('person_id', $putra2->id)->where('bill_type', 'syahriah_pengurus')->where('period_month', 2)->firstOrFail();

        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('setTab', 'generate')
            ->set('selectedRekapBillIds', [$unpaidBillA->id, $unpaidBillB->id, $paidBill->id])
            ->call('openBulkDeleteSelectedModal')
            ->assertSet('showBulkDeleteModal', true)
            ->assertSet('bulkDeletePreview.deletable_count', 2)
            ->assertSet('bulkDeletePreview.protected_count', 1)
            ->call('executeBulkDelete')
            ->assertSet('showBulkDeleteModal', false);

        // 2 unpaid terhapus, 1 paid tetap utuh
        $this->assertSoftDeleted('bills', ['id' => $unpaidBillA->id]);
        $this->assertSoftDeleted('bills', ['id' => $unpaidBillB->id]);
        $this->assertDatabaseHas('bills', ['id' => $paidBill->id, 'deleted_at' => null, 'status' => 'paid']);

        // 3. Uji Hapus Massal Batch Periode (Jan-Jun 2026) oleh bendahara-putra -> HANYA hapus tagihan Putra yang belum dibayar!
        $bpRole = Role::firstOrCreate(['name' => 'bendahara-putra', 'guard_name' => 'web']);
        $bpRole->givePermissionTo(['view-tagihan-pengurus', 'manage-tagihan-pengurus']);
        $bpUser = User::factory()->create(['is_active' => true]);
        $bpUser->assignRole($bpRole);

        Livewire::actingAs($bpUser)
            ->test(PengurusBillingManager::class)
            ->call('setTab', 'generate')
            ->set('rekapMonth', 1)
            ->set('rekapMonthEnd', 6)
            ->set('rekapYear', 2026)
            ->call('openBatchDeletePeriodModal')
            ->assertSet('showBulkDeleteModal', true)
            ->assertSet('bulkDeletePreview.deletable_count', 9) // 12 awal - 2 dihapus - 1 paid = 9
            ->assertSet('bulkDeletePreview.protected_count', 1)
            ->call('executeBulkDelete');

        // Tagihan paid Putra 1 bulan 1 tetap ada, semua unpaid Putra terhapus, dan seluruh 6 tagihan Putri tetap utuh!
        $this->assertEquals(1, Bill::whereIn('person_id', [$putra1->id, $putra2->id])->where('bill_type', 'syahriah_pengurus')->count());
        $this->assertEquals(6, Bill::where('person_id', $putri1->id)->where('bill_type', 'syahriah_pengurus')->count());
    }

    public function test_lembar_kolektif_enforces_fifo_and_records_separate_receipts_per_pengurus(): void
    {
        $service = new BillingService();
        $configs = $service->ensurePengurusTariffConfigs($this->superAdmin->id);
        $configs['L']->update(['amount' => 25000]);

        $p1 = $service->registerPengurus(null, null, 'Pengurus Kolektif 1', 'L', null, '2025-12-01', 'wajib', null, false, $this->superAdmin->id)['person'];
        $p2 = $service->registerPengurus(null, null, 'Pengurus Kolektif 2', 'L', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];

        // p1 punya tunggakan tahun 2025 (Des 2025) + Jan-Mar 2026
        $service->generateBillsFromConfig($configs['L']->id, 12, 2025, $this->superAdmin->id, null, $p1->id);
        foreach ([1, 2, 3] as $m) {
            $service->generateBillsFromConfig($configs['L']->id, $m, 2026, $this->superAdmin->id);
        }

        $p1Jan2026 = Bill::where('person_id', $p1->id)->where('period_year', 2026)->where('period_month', 1)->firstOrFail();
        $p2Jan2026 = Bill::where('person_id', $p2->id)->where('period_year', 2026)->where('period_month', 1)->firstOrFail();
        $p2Feb2026 = Bill::where('person_id', $p2->id)->where('period_year', 2026)->where('period_month', 2)->firstOrFail();
        $p2Mar2026 = Bill::where('person_id', $p2->id)->where('period_year', 2026)->where('period_month', 3)->firstOrFail();

        // 1. Cross-year FIFO guard: p1 tidak boleh mencentang Jan 2026 karena Des 2025 masih unpaid
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->set('kolektifYear', 2026)
            ->call('toggleKolektifBill', $p1Jan2026->id)
            ->assertSet('kolektifSelectedBillIds', []);

        // 2. Auto-FIFO check & uncheck untuk p2: klik Maret -> otomatis centang Jan, Feb, Mar; lalu klik Feb -> otomatis lepas Feb & Mar (tinggal Jan)
        $comp = Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->set('kolektifYear', 2026)
            ->call('toggleKolektifBill', $p2Mar2026->id);

        $selectedAfterMar = $comp->get('kolektifSelectedBillIds');
        $this->assertEqualsCanonicalizing([$p2Jan2026->id, $p2Feb2026->id, $p2Mar2026->id], $selectedAfterMar);

        $comp->call('toggleKolektifBill', $p2Feb2026->id);
        $this->assertEquals([$p2Jan2026->id], $comp->get('kolektifSelectedBillIds'));

        // 3. Server-side Hard FIFO guard: memaksa kirim hanya [Mar] tanpa [Jan, Feb] harus ditolak
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->set('kolektifYear', 2026)
            ->set('kolektifSelectedBillIds', [$p2Mar2026->id])
            ->call('processKolektifPayment');

        $this->assertDatabaseHas('bills', ['id' => $p2Mar2026->id, 'status' => 'unpaid']);

        // 4. Lunasi Des 2025 p1 dulu, lalu proses kolektif serentak: p1 (Jan) + p2 (Jan, Feb)
        $p1Des2025 = Bill::where('person_id', $p1->id)->where('period_year', 2025)->where('period_month', 12)->firstOrFail();
        $service->recordPayment($p1Des2025->id, 25000, 'cash', 'Lunas 2025', $this->superAdmin->id, null, null, null, 0.0, false);

        $payComp = Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->set('kolektifYear', 2026)
            ->call('toggleKolektifBill', $p1Jan2026->id)
            ->call('toggleKolektifBill', $p2Feb2026->id) // Auto-FIFO: Jan & Feb p2
            ->set('kolektifPayMethod', 'transfer')
            ->set('kolektifNotes', 'Setoran Rapat Pengurus')
            ->call('processKolektifPayment');

        $result = $payComp->get('kolektifLastResult');
        $this->assertNotNull($result);
        $this->assertEquals(3, $result['count_bills']);
        $this->assertEquals(2, $result['count_persons']);
        $this->assertEquals(75000.0, (float) $result['total_amount']);

        // Pastikan tiap pengurus mendapat nomor kuitansi berbeda
        $receiptNumbers = collect($result['receipts'])->pluck('receipt_no')->unique()->all();
        $this->assertCount(2, $receiptNumbers);

        $this->assertDatabaseHas('bills', ['id' => $p1Jan2026->id, 'status' => 'paid']);
        $this->assertDatabaseHas('bills', ['id' => $p2Jan2026->id, 'status' => 'paid']);
        $this->assertDatabaseHas('bills', ['id' => $p2Feb2026->id, 'status' => 'paid']);
        $this->assertDatabaseHas('bills', ['id' => $p2Mar2026->id, 'status' => 'unpaid']);
    }

    public function test_paid_bill_can_be_edited_voided_and_then_deleted_with_proper_authorization(): void
    {
        $service = new BillingService();
        $configs = $service->ensurePengurusTariffConfigs($this->superAdmin->id);
        $configs['L']->update(['amount' => 25000]);

        $person = $service->registerPengurus(null, null, 'Pengurus Uji Void', 'L', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];
        $service->generateBillsFromConfig($configs['L']->id, 1, 2026, $this->superAdmin->id);
        $service->generateBillsFromConfig($configs['L']->id, 2, 2026, $this->superAdmin->id);

        $billJan = Bill::where('person_id', $person->id)->where('period_month', 1)->firstOrFail();
        $billFeb = Bill::where('person_id', $person->id)->where('period_month', 2)->firstOrFail();

        // Catat pembayaran lunas oleh super-admin
        $payment = $service->recordPayment($billJan->id, 25000, 'cash', 'Bayar awal', $this->superAdmin->id, null, null, null, 0.0, false);
        $this->assertEquals('paid', $billJan->fresh()->status);

        // 1. User bendahara-putra TANPA izin void-tagihan-pengurus (bahkan jika dia penginput asli) ditolak 403 saat coba edit/void
        $bpNoVoidRole = Role::firstOrCreate(['name' => 'bendahara-putra', 'guard_name' => 'web']);
        $bpNoVoidRole->syncPermissions(['view-tagihan-pengurus', 'manage-tagihan-pengurus']);
        $bpNoVoid = User::factory()->create(['is_active' => true]);
        $bpNoVoid->assignRole($bpNoVoidRole);

        $payment->update(['logged_by' => $bpNoVoid->id]);

        Livewire::actingAs($bpNoVoid)
            ->test(PengurusBillingManager::class)
            ->call('openManageBillModal', $billJan->id)
            ->call('startVoidPayment', $payment->id)
            ->assertForbidden();

        // 2. Setelah role bendahara-putra diberi izin void-tagihan-pengurus -> BOLEH edit pembayaran Putra (ubah metode cash -> transfer & nominal 25000 -> 15000)
        $bpNoVoidRole->givePermissionTo('void-tagihan-pengurus');
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        Livewire::actingAs($bpNoVoid->fresh())
            ->test(PengurusBillingManager::class)
            ->call('openManageBillModal', $billJan->id)
            ->call('startEditPayment', $payment->id)
            ->set('editPaymentAmount', 15000)
            ->set('editPaymentMethod', 'transfer')
            ->set('editPaymentNotes', 'Koreksi transfer parsial')
            ->call('savePaymentEdit');

        $this->assertDatabaseHas('bill_payments', [
            'id'             => $payment->id,
            'amount_paid'    => 15000.00,
            'payment_method' => 'transfer',
        ]);
        $this->assertDatabaseHas('bills', [
            'id'          => $billJan->id,
            'status'      => 'partial',
            'amount_paid' => 15000.00,
        ]);

        // 3. Selama masih ada pembayaran, deleteManagedBill tidak menghapus tagihan
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('openManageBillModal', $billJan->id)
            ->call('deleteManagedBill');
        $this->assertDatabaseHas('bills', ['id' => $billJan->id, 'deleted_at' => null]);

        // 4. Batalkan (Void) pembayaran -> BillPayment terhapus, tagihan kembali UNPAID, lalu langsung bisa dihapus!
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('openManageBillModal', $billJan->id)
            ->call('startVoidPayment', $payment->id)
            ->set('voidReason', 'Salah centang orang')
            ->call('executeVoidPayment')
            ->call('deleteManagedBill');

        $this->assertDatabaseMissing('bill_payments', ['id' => $payment->id]);
        $this->assertSoftDeleted('bills', ['id' => $billJan->id]);

        // 5. Edit nominal tagihan unpaid (Feb: 25000 -> 15000)
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('openManageBillModal', $billFeb->id)
            ->set('editBillAmount', 15000)
            ->set('editBillNotes', 'Tarif khusus')
            ->call('saveBillEdit');

        $this->assertDatabaseHas('bills', [
            'id'     => $billFeb->id,
            'amount' => 15000.00,
            'status' => 'unpaid',
            'notes'  => 'Tarif khusus',
        ]);
    }

    public function test_add_pengurus_modal_from_any_tab_filters_santri_and_uncurated_users_by_gender(): void
    {
        $santriPutra = Person::create(['id' => Str::uuid()->toString(), 'name' => 'Santri Putra Calon', 'gender' => 'L']);
        PersonRole::create(['id' => Str::uuid()->toString(), 'person_id' => $santriPutra->id, 'organization_id' => $this->orgPutra->id, 'role_type' => 'santri', 'is_active' => true, 'enrollment_status' => 'aktif']);

        $santriPutri = Person::create(['id' => Str::uuid()->toString(), 'name' => 'Santri Putri Calon', 'gender' => 'P']);
        PersonRole::create(['id' => Str::uuid()->toString(), 'person_id' => $santriPutri->id, 'organization_id' => $this->orgPutri->id, 'role_type' => 'santri', 'is_active' => true, 'enrollment_status' => 'aktif']);

        $sudahPengurus = Person::create(['id' => Str::uuid()->toString(), 'name' => 'Santri Sudah Pengurus', 'gender' => 'L']);
        PersonRole::create(['id' => Str::uuid()->toString(), 'person_id' => $sudahPengurus->id, 'organization_id' => $this->orgPutra->id, 'role_type' => 'santri', 'is_active' => true, 'enrollment_status' => 'aktif']);
        PersonRole::create(['id' => Str::uuid()->toString(), 'person_id' => $sudahPengurus->id, 'organization_id' => $this->orgPutra->id, 'role_type' => 'pengurus', 'is_active' => true, 'enrollment_status' => 'aktif']);

        // Akun user dengan role putri tidak boleh tampil di daftar kurasi bendahara-putra
        $rolePutri = Role::firstOrCreate(['name' => 'bendahara-putri', 'guard_name' => 'web']);
        User::factory()->create(['name' => 'Akun Pengurus Putri Lain', 'is_active' => false])->assignRole($rolePutri);

        $bpRole = Role::firstOrCreate(['name' => 'bendahara-putra', 'guard_name' => 'web']);
        $bpRole->syncPermissions(['view-tagihan-pengurus', 'manage-tagihan-pengurus']);
        $bpUser = User::factory()->create(['is_active' => true]);
        $bpUser->assignRole($bpRole);

        // Buka modal "+ Tambah Pengurus" langsung dari Tab default (kolektif), pindah ke "Tautkan ke Santri"
        Livewire::actingAs($bpUser)
            ->test(PengurusBillingManager::class)
            ->call('openManualPengurusModal')
            ->set('curateLinkMode', 'link_santri')
            ->assertViewHas('santriLinkOptions', function ($options) use ($santriPutra, $santriPutri, $sudahPengurus) {
                $ids = $options->pluck('id')->all();
                return in_array($santriPutra->id, $ids, true)
                    && !in_array($santriPutri->id, $ids, true)
                    && !in_array($sudahPengurus->id, $ids, true);
            })
            ->call('closeCurateModal')
            ->call('setTab', 'pengurus')
            ->assertDontSee('Akun Pengurus Putri Lain');
    }

    public function test_security_isolation_in_billing_manager_settlement_exports_and_receipt_privacy(): void
    {
        $service = new BillingService();
        $configs = $service->ensurePengurusTariffConfigs($this->superAdmin->id);
        $configs['L']->update(['amount' => 25000]);

        // Santri yang juga pengurus
        $person = Person::create(['id' => Str::uuid()->toString(), 'name' => 'Rangkap Santri Pengurus', 'gender' => 'L']);
        PersonRole::create(['id' => Str::uuid()->toString(), 'person_id' => $person->id, 'organization_id' => $this->orgPutra->id, 'role_type' => 'santri', 'is_active' => true, 'enrollment_status' => 'aktif']);
        $service->registerPengurus(null, $person->id, $person->name, 'L', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id);

        $service->generateBillsFromConfig($configs['L']->id, 1, 2026, $this->superAdmin->id, null, $person->id);
        $service->generateBillsFromConfig($configs['L']->id, 2, 2026, $this->superAdmin->id, null, $person->id);

        $billJan = Bill::where('person_id', $person->id)->where('bill_type', 'syahriah_pengurus')->where('period_month', 1)->firstOrFail();
        $payment = $service->recordPayment($billJan->id, 25000, 'cash', 'Bayar Jan', $this->superAdmin->id, null, null, null, 0.0, false);

        // 1. BillingManager Kasir Santri TIDAK menampilkan tagihan syahriah_pengurus milik eks-santri
        $bm = Livewire::actingAs($this->superAdmin)
            ->test(BillingManager::class)
            ->set('selectedSantriId', $person->id);
        $this->assertCount(0, $bm->get('unpaidBills')->where('bill_type', 'syahriah_pengurus'));

        // 2. BillingManager::confirmVoidPayment() menolak void pembayaran syahriah_pengurus (tidak bisa bypass izin!)
        $bm->call('confirmVoidPayment', $payment->id)
            ->assertSet('showVoidModal', false);

        // 3. Privasi Kuitansi: tamu publik tanpa login -> 403; bendahara santri tanpa izin pengurus -> 403; bendahara-putri (beda gender) -> 403; super-admin -> 200
        auth()->logout();
        $this->get(route('bukti-bayar.kuitansi', $payment->receipt_no))->assertForbidden();

        $santriOnly = User::factory()->create(['is_active' => true]);
        $this->actingAs($santriOnly)->get(route('bukti-bayar.kuitansi', $payment->receipt_no))->assertForbidden();

        $bPutriRole = Role::firstOrCreate(['name' => 'bendahara-putri', 'guard_name' => 'web']);
        $bPutriRole->syncPermissions(['view-tagihan-pengurus', 'manage-tagihan-pengurus']);
        $bPutri = User::factory()->create(['is_active' => true]);
        $bPutri->assignRole($bPutriRole);
        $this->actingAs($bPutri)->get(route('bukti-bayar.kuitansi', $payment->receipt_no))->assertForbidden();

        $this->actingAs($this->superAdmin)->get(route('bukti-bayar.kuitansi', $payment->receipt_no))->assertOk();

        // 4. SettlementReportController Slip Kategori: user tanpa izin pengurus -> 403; super-admin -> 200
        $this->actingAs($santriOnly)
            ->get(route('keuangan.settlement.slip-kategori', 'syahriah_pengurus_putra'))
            ->assertForbidden();

        $req = \Illuminate\Http\Request::create('/keuangan/settlement/export-excel', 'GET', [
            'date_from' => now()->startOfMonth()->toDateString(),
            'date_to'   => now()->endOfMonth()->toDateString(),
        ]);
        $ctrl = app(\App\Http\Controllers\SettlementReportController::class);

        $this->actingAs($santriOnly);
        $keysNoPerm = $ctrl->getActiveSettlementCategoryKeys($req);
        $this->assertNotContains('syahriah_pengurus_putra', $keysNoPerm);

        $this->actingAs($this->superAdmin);
        $keysSuper = $ctrl->getActiveSettlementCategoryKeys($req);
        $this->assertContains('syahriah_pengurus_putra', $keysSuper);
    }

    public function test_gender_change_cleans_waived_exception_demisioner_cancels_future_bills_and_kasir_enforces_fifo(): void
    {
        $service = new BillingService();
        $configs = $service->ensurePengurusTariffConfigs($this->superAdmin->id);
        $configs['L']->update(['amount' => 25000]);
        $configs['P']->update(['amount' => 30000]);

        // 1. Ganti Gender pada pengurus Bebas Syahriah (L -> P): exception lama pada tarif L harus dibersihkan
        $person = $service->registerPengurus(null, null, 'Pengurus Koreksi Gender', 'L', null, '2026-01-01', 'bebas', 'Inti', false, $this->superAdmin->id)['person'];
        $this->assertEquals(1, \App\Modules\Keuangan\Models\BillingException::where('person_id', $person->id)->count());

        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('openEditPengurusModal', $person->id)
            ->set('editGender', 'P')
            ->set('editStatus', 'bebas')
            ->call('saveEditPengurus');

        $this->assertEquals(1, \App\Modules\Keuangan\Models\BillingException::where('person_id', $person->id)->count());
        $this->assertDatabaseMissing('billing_exceptions', ['person_id' => $person->id, 'billing_config_id' => $configs['L']->id]);
        $this->assertDatabaseHas('billing_exceptions', ['person_id' => $person->id, 'billing_config_id' => $configs['P']->id, 'exception_type' => 'waived']);

        // 2. Demisioner membatalkan tagihan masa depan yang unpaid & menjaga tunggakan sebelum demisioner
        $p2 = $service->registerPengurus(null, null, 'Pengurus Demisioner', 'L', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];
        foreach ([5, 6, 7, 8] as $m) {
            $service->generateBillsFromConfig($configs['L']->id, $m, 2026, $this->superAdmin->id, null, $p2->id);
        }

        // Uji Kasir Detail Auto-FIFO & guard FIFO:
        $billMei = Bill::where('person_id', $p2->id)->where('period_month', 5)->firstOrFail();
        $billJun = Bill::where('person_id', $p2->id)->where('period_month', 6)->firstOrFail();
        $billJul = Bill::where('person_id', $p2->id)->where('period_month', 7)->firstOrFail();

        // Checklist pintar: lepas bulan 6 otomatis melepas 6, 7, 8 (hanya sisa 5); lalu centang bulan 7 otomatis mencentang 5, 6, 7
        $kasirFifo = Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('selectPengurus', $p2->id)
            ->call('toggleBillSelection', $billJun->id);
        $this->assertEquals([$billMei->id], $kasirFifo->get('selectedBillIds'));

        $kasirFifo->call('toggleBillSelection', $billJul->id);
        $this->assertEqualsCanonicalizing([$billMei->id, $billJun->id, $billJul->id], $kasirFifo->get('selectedBillIds'));

        // Guard modal konfirmasi & server: coba paksa bayar bulan 6 sambil melewati bulan 5 -> ditolak (modal tidak terbuka & tetap unpaid)!
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('selectPengurus', $p2->id)
            ->set('selectedBillIds', [$billJun->id])
            ->call('openKasirConfirmModal')
            ->assertSet('showKasirConfirmModal', false)
            ->call('processPayment');
        $this->assertDatabaseHas('bills', ['id' => $billJun->id, 'status' => 'unpaid']);

        // Buka modal konfirmasi dengan urutan FIFO valid (Mei & Jun) -> modal terbuka dengan total Rp 50.000
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('selectPengurus', $p2->id)
            ->set('selectedBillIds', [$billMei->id, $billJun->id])
            ->call('openKasirConfirmModal')
            ->assertSet('showKasirConfirmModal', true)
            ->assertSet('kasirConfirmSummary.count', 2)
            ->assertSet('kasirConfirmSummary.total_amount', 50000.0);

        // Sekarang tetapkan Demisioner efektif Juni 2026 -> Mei & Jun tetap unpaid, Jul & Agu jadi cancelled!
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('openEditPengurusModal', $p2->id)
            ->set('editStatus', 'demisioner')
            ->set('editDemisionerDate', '2026-06-20')
            ->set('editCancelFutureBills', true)
            ->call('saveEditPengurus');

        $this->assertDatabaseHas('bills', ['person_id' => $p2->id, 'period_month' => 5, 'status' => 'unpaid']);
        $this->assertDatabaseHas('bills', ['person_id' => $p2->id, 'period_month' => 6, 'status' => 'unpaid']);
        $this->assertDatabaseHas('bills', ['person_id' => $p2->id, 'period_month' => 7, 'status' => 'cancelled']);
        $this->assertDatabaseHas('bills', ['person_id' => $p2->id, 'period_month' => 8, 'status' => 'cancelled']);
    }

    public function test_pengurus_event_creation_copy_from_santri_prevents_duplicates_and_enforces_isolation(): void
    {
        $service = new BillingService();
        $configs = $service->ensurePengurusTariffConfigs($this->superAdmin->id);
        $configs['L']->update(['amount' => 25000]);
        $configs['P']->update(['amount' => 30000]);

        // 3 Pengurus: 1 eks-santri Putra (wajib), 1 Putra bebas syahriah bulanan, 1 Putri wajib
        $eksSantri = Person::create(['id' => Str::uuid()->toString(), 'name' => 'Ahmad Eks Santri', 'gender' => 'L']);
        PersonRole::create(['id' => Str::uuid()->toString(), 'person_id' => $eksSantri->id, 'organization_id' => $this->orgPutra->id, 'role_type' => 'santri', 'is_active' => true, 'enrollment_status' => 'aktif']);
        $service->registerPengurus(null, $eksSantri->id, $eksSantri->name, 'L', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id);

        $putraBebas = $service->registerPengurus(null, null, 'Ustadz Bebas Bulanan', 'L', null, '2026-01-01', 'bebas', 'Pengurus Inti', false, $this->superAdmin->id)['person'];
        $putriWajib = $service->registerPengurus(null, null, 'Ustadzah Putri', 'P', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];

        // Event Santri Akhirussanah 2026 (belum exclude pengurus -> eksSantri sempat tertagih sebagai santri)
        $santriEventCfg = BillingConfiguration::create([
            'id'                      => Str::uuid()->toString(),
            'type'                    => 'event_iuran',
            'label'                   => 'Akhirussanah 2026',
            'amount'                  => 150000,
            'effective_from'          => '2026-01-01',
            'interval'                => 'once',
            'target_type'             => 'all',
            'target_audience'         => 'santri',
            'is_visible_to_wali'      => true,
            'exclude_active_pengurus' => false,
            'is_active'               => true,
            'created_by'              => $this->superAdmin->id,
        ]);

        $dupSantriBill = Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $eksSantri->id,
            'bill_type'         => 'event_iuran',
            'billing_config_id' => $santriEventCfg->id,
            'period_month'      => 5,
            'period_year'       => 2026,
            'amount'            => 150000,
            'amount_paid'       => 0,
            'status'            => 'unpaid',
            'created_by'        => $this->superAdmin->id,
        ]);

        // 1. Buat Event Pengurus via UI dengan Salin Cepat dari Event Santri, nominal beda Putra (100rb) & Putri (120rb), mode all_active (termasuk yg bebas bulanan!)
        $comp = Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('setTab', 'event')
            ->call('openCreateEventModal')
            ->set('newEventSourceSantriId', $santriEventCfg->id)
            ->assertSet('newEventLabel', 'Akhirussanah 2026 (Pengurus)')
            ->set('newEventSameAmount', false)
            ->set('newEventAmountPutra', 100000)
            ->set('newEventAmountPutri', 120000)
            ->set('newEventTargetMode', 'all_active')
            ->set('newEventExcludeSourceSantri', true)
            ->call('createPengurusEvent');

        $eventCfgId = $comp->get('selectedEventConfigId');
        $this->assertNotNull($eventCfgId);

        // Pastikan due_day_value TIDAK pernah null (menghindari MySQL NOT NULL error 1048)
        $createdEventCfg = BillingConfiguration::findOrFail($eventCfgId);
        $this->assertNotNull($createdEventCfg->due_day_value);
        $this->assertGreaterThanOrEqual(1, (int) $createdEventCfg->due_day_value);

        // Pastikan Event Santri sumber otomatis mengaktifkan exclude_active_pengurus & membatalkan tagihan santri ganda eksSantri
        $this->assertTrue((bool) $santriEventCfg->fresh()->exclude_active_pengurus);
        $this->assertEquals('cancelled', $dupSantriBill->fresh()->status);

        // Pastikan 3 pengurus (termasuk putraBebas!) mendapat tagihan event sesuai nominal gender
        $this->assertDatabaseHas('bills', ['billing_config_id' => $eventCfgId, 'person_id' => $eksSantri->id, 'bill_type' => 'event_pengurus', 'amount' => 100000.00, 'status' => 'unpaid']);
        $this->assertDatabaseHas('bills', ['billing_config_id' => $eventCfgId, 'person_id' => $putraBebas->id, 'bill_type' => 'event_pengurus', 'amount' => 100000.00, 'status' => 'unpaid']);
        $this->assertDatabaseHas('bills', ['billing_config_id' => $eventCfgId, 'person_id' => $putriWajib->id, 'bill_type' => 'event_pengurus', 'amount' => 120000.00, 'status' => 'unpaid']);

        // 2. Uji mode wajib_only pada event kedua -> putraBebas TIDAK ikut tertagih, lalu bisa ditambahkan susulan secara manual dengan status Bebas Event
        $comp2 = Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('setTab', 'event')
            ->call('openCreateEventModal')
            ->set('newEventLabel', 'Haul Akbar 2026')
            ->set('newEventAmountPutra', 50000)
            ->set('newEventTargetMode', 'wajib_only')
            ->call('createPengurusEvent');

        $haulCfgId = $comp2->get('selectedEventConfigId');
        $this->assertDatabaseHas('bills', ['billing_config_id' => $haulCfgId, 'person_id' => $eksSantri->id]);
        $this->assertDatabaseMissing('bills', ['billing_config_id' => $haulCfgId, 'person_id' => $putraBebas->id]);

        // Tambahkan susulan putraBebas dengan status Bebas Event (Rp 0)
        $comp2->call('openAddEventMemberModal')
            ->set('addEventPersonId', $putraBebas->id)
            ->set('addEventIsExempt', true)
            ->set('addEventNotes', 'Panitia Inti')
            ->call('saveAddEventMember');

        $this->assertDatabaseHas('bills', ['billing_config_id' => $haulCfgId, 'person_id' => $putraBebas->id, 'amount' => 0.00, 'status' => 'exempt']);

        // 3. Uji event khusus Putri saja (single-gender P + due date fixed_date -> due_day_value terisi tanggal jatuh tempo)
        $compPutriOnly = Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('setTab', 'event')
            ->call('openCreateEventModal')
            ->set('newEventLabel', 'Event Putri Khusus')
            ->set('newEventDueDate', '2026-08-15')
            ->call('toggleNewEventGender', 'L') // Matikan Putra -> tersisa ['P']
            ->set('newEventAmountPutri', 65000)
            ->call('createPengurusEvent');

        $putriOnlyCfgId = $compPutriOnly->get('selectedEventConfigId');
        $putriOnlyCfg   = BillingConfiguration::findOrFail($putriOnlyCfgId);
        $this->assertEquals(15, (int) $putriOnlyCfg->due_day_value);
        $this->assertEquals(['P'], $putriOnlyCfg->target_filters['genders']);
        $this->assertDatabaseHas('bills', ['billing_config_id' => $putriOnlyCfgId, 'person_id' => $putriWajib->id, 'amount' => 65000.00]);
        $this->assertDatabaseMissing('bills', ['billing_config_id' => $putriOnlyCfgId, 'person_id' => $eksSantri->id]);

        // 4. Isolasi Portal Wali & BillingManager Santri: event_pengurus milik eksSantri tidak boleh muncul di visibleToWali() atau BillingManager!
        $this->assertEquals(0, Bill::visibleToWali()->where('person_id', $eksSantri->id)->where('bill_type', 'event_pengurus')->count());

        $bm = Livewire::actingAs($this->superAdmin)
            ->test(BillingManager::class)
            ->set('selectedSantriId', $eksSantri->id);
        $this->assertCount(0, $bm->get('unpaidBills')->where('bill_type', 'event_pengurus'));
    }

    public function test_pengurus_event_kolektif_payment_kasir_independent_of_fifo_settlement_and_void_guard(): void
    {
        $service = new BillingService();
        $configs = $service->ensurePengurusTariffConfigs($this->superAdmin->id);
        $configs['L']->update(['amount' => 25000]);

        $p1 = $service->registerPengurus(null, null, 'Pengurus Event Satu', 'L', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];
        $p2 = $service->registerPengurus(null, null, 'Pengurus Event Dua', 'L', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];

        // p1 punya tunggakan bulanan Jan 2026 yang BELUM lunas
        $service->generateBillsFromConfig($configs['L']->id, 1, 2026, $this->superAdmin->id, null, $p1->id);
        $monthlyJanP1 = Bill::where('person_id', $p1->id)->where('bill_type', 'syahriah_pengurus')->firstOrFail();

        // Buat Event Pengurus untuk p1 & p2 (Rp 75.000)
        $ev = $service->createPengurusEvent(
            label:                         'Ziarah Pengurus 2026',
            year:                          2026,
            amountPutra:                   75000,
            amountPutri:                   75000,
            genders:                       ['L'],
            dueDate:                       '2026-08-01',
            targetMode:                    'all_active',
            manualPersonIds:               [],
            sourceSantriConfigId:          null,
            excludePengurusOnSourceSantri: false,
            createdByUserId:               $this->superAdmin->id,
        );

        $evBillP1 = Bill::where('billing_config_id', $ev['config']->id)->where('person_id', $p1->id)->firstOrFail();
        $evBillP2 = Bill::where('billing_config_id', $ev['config']->id)->where('person_id', $p2->id)->firstOrFail();

        // 1. Di Kasir Detail, p1 boleh bayar tagihan EVENT saja walaupun syahriah bulanan Jan masih UNPAID (independen dari FIFO bulanan!)
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('setTab', 'kasir')
            ->call('selectPengurus', $p1->id)
            ->call('toggleBillSelection', $monthlyJanP1->id) // lepas bulanan Jan
            ->call('toggleBillSelection', $evBillP1->id)     // centang event saja
            ->call('openKasirConfirmModal')
            ->assertSet('showKasirConfirmModal', true)
            ->assertSet('kasirConfirmSummary.total_amount', 75000.0)
            ->call('processPayment');

        $this->assertDatabaseHas('bills', ['id' => $evBillP1->id, 'status' => 'paid', 'amount_paid' => 75000.00]);
        $this->assertDatabaseHas('bills', ['id' => $monthlyJanP1->id, 'status' => 'unpaid']);

        // 2. Di Tab Event (Checklist Kolektif Event), bayar p2 via konfirmasi modal -> lunas + dapat kuitansi privat
        $evComp = Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('setTab', 'event')
            ->call('selectEventConfig', $ev['config']->id)
            ->call('toggleEventBillSelection', $evBillP2->id)
            ->call('openEventPayConfirmModal')
            ->assertSet('showEventPayConfirmModal', true)
            ->call('processEventKolektifPayment');

        $res = $evComp->get('eventLastPayResult');
        $this->assertNotNull($res);
        $this->assertEquals(1, $res['count_persons']);
        $this->assertEquals(75000.0, (float) $res['total_amount']);
        $this->assertDatabaseHas('bills', ['id' => $evBillP2->id, 'status' => 'paid']);

        // 3. Privasi Kuitansi & Settlement Export Gating untuk event_pengurus
        $evPaymentP1 = \App\Modules\Keuangan\Models\BillPayment::where('bill_id', $evBillP1->id)->firstOrFail();
        auth()->logout();
        $this->get(route('bukti-bayar.kuitansi', $evPaymentP1->receipt_no))->assertForbidden();

        $santriOnly = User::factory()->create(['is_active' => true]);
        $this->actingAs($santriOnly)->get(route('bukti-bayar.kuitansi', $evPaymentP1->receipt_no))->assertForbidden();
        $this->actingAs($santriOnly)->get(route('keuangan.settlement.slip-kategori', 'event_pengurus'))->assertForbidden();

        $req = \Illuminate\Http\Request::create('/keuangan/settlement/export-excel', 'GET', [
            'date_from' => now()->startOfMonth()->toDateString(),
            'date_to'   => now()->endOfMonth()->toDateString(),
        ]);
        $ctrl = app(\App\Http\Controllers\SettlementReportController::class);

        $this->actingAs($santriOnly);
        $this->assertNotContains('event_pengurus', $ctrl->getActiveSettlementCategoryKeys($req));

        $this->actingAs($this->superAdmin);
        $this->assertContains('event_pengurus', $ctrl->getActiveSettlementCategoryKeys($req));
        $this->get(route('bukti-bayar.kuitansi', $evPaymentP1->receipt_no))->assertOk();

        // 4. Void guard untuk event_pengurus: bendahara tanpa void-tagihan-pengurus ditolak 403; super-admin bisa void & hapus!
        $bpRole = Role::firstOrCreate(['name' => 'bendahara-putra', 'guard_name' => 'web']);
        $bpRole->syncPermissions(['view-tagihan-pengurus', 'manage-tagihan-pengurus']);
        $bpNoVoid = User::factory()->create(['is_active' => true]);
        $bpNoVoid->assignRole($bpRole);

        Livewire::actingAs($bpNoVoid)
            ->test(PengurusBillingManager::class)
            ->call('openManageBillModal', $evBillP1->id)
            ->call('startVoidPayment', $evPaymentP1->id)
            ->assertForbidden();

        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('openManageBillModal', $evBillP1->id)
            ->call('startVoidPayment', $evPaymentP1->id)
            ->set('voidReason', 'Batal ikut ziarah')
            ->call('executeVoidPayment')
            ->call('deleteManagedBill');

        $this->assertSoftDeleted('bills', ['id' => $evBillP1->id]);
    }

    public function test_pengurus_print_checklists_enforce_permissions_gender_scope_and_kolektif_event_reminder(): void
    {
        $service = new BillingService();
        $configs = $service->ensurePengurusTariffConfigs($this->superAdmin->id);
        $configs['L']->update(['amount' => 25000]);
        $configs['P']->update(['amount' => 30000]);

        $putra = $service->registerPengurus(null, null, 'Ahmad Cetak Putra', 'L', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];
        $putri = $service->registerPengurus(null, null, 'Fatimah Cetak Putri', 'P', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];

        $evPutra = $service->createPengurusEvent('Bhukoren Putra', 2026, 50000, 50000, ['L'], '2026-08-15', 'all_active', [], null, false, $this->superAdmin->id)['config'];
        $evPutri = $service->createPengurusEvent('Bhukoren Putri', 2026, 60000, 60000, ['P'], '2026-08-15', 'all_active', [], null, false, $this->superAdmin->id)['config'];

        // 1. User tanpa izin pengurus -> 403 untuk kedua route cetak
        $noPermUser = User::factory()->create(['is_active' => true]);
        $this->actingAs($noPermUser)->get(route('print.checklist-pengurus-bulanan'))->assertForbidden();
        $this->actingAs($noPermUser)->get(route('print.checklist-pengurus-event', $evPutra->id))->assertForbidden();

        // 2. Bendahara Putra -> 200 untuk cetak bulanan (hanya menampilkan Putra) & 403 untuk cetak event khusus Putri
        $bpRole = Role::firstOrCreate(['name' => 'bendahara-putra', 'guard_name' => 'web']);
        $bpRole->syncPermissions(['view-tagihan-pengurus', 'manage-tagihan-pengurus']);
        $bpUser = User::factory()->create(['is_active' => true]);
        $bpUser->assignRole($bpRole);

        $this->actingAs($bpUser)
            ->get(route('print.checklist-pengurus-bulanan', ['year' => 2026, 'period' => 'sem1', 'paper_size' => 'f4']))
            ->assertOk()
            ->assertSee('Ahmad Cetak Putra')
            ->assertDontSee('Fatimah Cetak Putri');

        $this->actingAs($bpUser)
            ->get(route('print.checklist-pengurus-event', $evPutra->id))
            ->assertOk()
            ->assertSee('Bhukoren Putra')
            ->assertSee('Ahmad Cetak Putra');

        $this->actingAs($bpUser)
            ->get(route('print.checklist-pengurus-event', $evPutri->id))
            ->assertForbidden();

        // 3. Super-admin: cetak mode blank OK, dan Tab Kolektif menampilkan pengingat event + openKasirForPerson melompat ke Kasir
        $this->actingAs($this->superAdmin)
            ->get(route('print.checklist-pengurus-event', ['configId' => $evPutri->id, 'print_mode' => 'blank', 'extra_rows' => 5]))
            ->assertOk()
            ->assertSee('Fatimah Cetak Putri');

        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->assertSee('Bhukoren Putra')
            ->call('openKasirForPerson', $putra->id)
            ->assertSet('activeTab', 'kasir')
            ->assertSet('selectedPersonId', $putra->id);
    }

    public function test_config_event_edit_archive_delete_guard_and_kolektif_event_partial_payment(): void
    {
        $service = new BillingService();
        $service->ensurePengurusTariffConfigs($this->superAdmin->id);

        $p1 = $service->registerPengurus(null, null, 'Pengurus Uji Event Config', 'L', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];

        $ev1 = $service->createPengurusEvent('Bhukoren Typo', 2026, 50000, 50000, ['L'], '2026-08-10', 'all_active', [], null, false, $this->superAdmin->id)['config'];
        $ev2 = $service->createPengurusEvent('Event Salah Buat', 2026, 25000, 25000, ['L'], null, 'all_active', [], null, false, $this->superAdmin->id)['config'];

        $ev1Bill = Bill::where('billing_config_id', $ev1->id)->where('person_id', $p1->id)->firstOrFail();

        // 1. Edit Event (perbaiki typo Bhukoren Typo -> Bukhorian 2026, ubah jatuh tempo -> 2026-08-20)
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('setTab', 'config_event')
            ->call('openEditEventModal', $ev1->id)
            ->set('editEventLabel', 'Bukhorian 2026')
            ->set('editEventYear', 2026)
            ->set('editEventDueDate', '2026-08-20')
            ->call('saveEditEvent');

        $ev1->refresh();
        $this->assertEquals('Bukhorian 2026', $ev1->label);
        $this->assertEquals(20, (int) $ev1->due_day_value);
        $this->assertEquals('2026-08-20', $ev1Bill->fresh()->due_date?->format('Y-m-d'));

        // 2. Bayar cicilan langsung di Kolektif Event (Rp 30.000 dari Rp 50.000 -> status partial, sisa Rp 20.000)
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('openEventInKolektif', $ev1->id)
            ->assertSet('activeTab', 'event')
            ->call('toggleEventBillSelection', $ev1Bill->id)
            ->set("eventCustomAmounts.{$ev1Bill->id}", 30000)
            ->call('openEventPayConfirmModal')
            ->assertSet('showEventPayConfirmModal', true)
            ->call('processEventKolektifPayment');

        $this->assertDatabaseHas('bills', [
            'id'          => $ev1Bill->id,
            'status'      => 'partial',
            'amount_paid' => 30000.00,
        ]);

        // 3. Guard hapus event: ev1 sudah ada pembayaran -> TIDAK boleh terhapus; tapi boleh diarsipkan!
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('setTab', 'config_event')
            ->call('deleteEmptyEventConfig', $ev1->id)
            ->call('toggleEventArchive', $ev1->id);

        $this->assertDatabaseHas('billing_configurations', ['id' => $ev1->id, 'is_active' => false]);

        // 4. Event kosong / belum ada pembayaran sama sekali (ev2) -> BOLEH dihapus beserta tagihan unpaid-nya
        Livewire::actingAs($this->superAdmin)
            ->test(PengurusBillingManager::class)
            ->call('setTab', 'config_event')
            ->call('deleteEmptyEventConfig', $ev2->id);

        $this->assertDatabaseMissing('billing_configurations', ['id' => $ev2->id]);
        $this->assertEquals(0, Bill::where('billing_config_id', $ev2->id)->count());
    }

    public function test_strict_pengurus_gender_isolation_only_super_admin_sees_both_genders_and_fail_closed(): void
    {
        $service = new BillingService();
        $configs = $service->ensurePengurusTariffConfigs($this->superAdmin->id);
        $configs['L']->update(['amount' => 25000]);
        $configs['P']->update(['amount' => 30000]);

        $pPutra = $service->registerPengurus(null, null, 'Pengurus Putra Rahasia', 'L', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];
        $pPutri = $service->registerPengurus(null, null, 'Pengurus Putri Rahasia', 'P', null, '2026-01-01', 'wajib', null, false, $this->superAdmin->id)['person'];

        $service->generateBillsFromConfig($configs['L']->id, 1, 2026, $this->superAdmin->id, null, $pPutra->id);
        $service->generateBillsFromConfig($configs['P']->id, 1, 2026, $this->superAdmin->id, null, $pPutri->id);

        $billL = Bill::where('person_id', $pPutra->id)->where('bill_type', 'syahriah_pengurus')->firstOrFail();
        $billP = Bill::where('person_id', $pPutri->id)->where('bill_type', 'syahriah_pengurus')->firstOrFail();

        $payL = $service->recordPayment($billL->id, 25000, 'cash', 'Bayar L', $this->superAdmin->id, null, null, null, 0.0, false);
        $payP = $service->recordPayment($billP->id, 30000, 'cash', 'Bayar P', $this->superAdmin->id, null, null, null, 0.0, false);

        // 1. Role pusat (bendahara-pondok) TANPA profil gender -> FAIL-CLOSED (403 di halaman pengurus, cetak, kuitansi, & disembunyikan dari Settlement)
        $bpPusatRole = Role::firstOrCreate(['name' => 'bendahara-pondok', 'guard_name' => 'web']);
        $bpPusatRole->syncPermissions(['view-tagihan-pengurus', 'manage-tagihan-pengurus', 'view-laporan-keuangan']);
        $bpNoGender = User::factory()->create(['is_active' => true, 'person_id' => null]);
        $bpNoGender->assignRole($bpPusatRole);

        $this->assertTrue($bpNoGender->isPengurusGenderBlocked());
        $this->actingAs($bpNoGender)->get(route('keuangan.syahriah-pengurus'))->assertForbidden();
        $this->actingAs($bpNoGender)->get(route('print.checklist-pengurus-bulanan'))->assertForbidden();
        $this->actingAs($bpNoGender)->get(route('bukti-bayar.kuitansi', $payL->receipt_no))->assertForbidden();
        $this->actingAs($bpNoGender)->get(route('keuangan.settlement.slip-kategori', 'syahriah_pengurus_putra'))->assertForbidden();

        // 2. Role pusat (bendahara-pondok) DENGAN profil gender 'L' -> HANYA melihat Putra, DILARANG melihat Putri (halaman, kuitansi, Settlement, Slip Kategori!)
        $profileL = Person::create(['id' => Str::uuid()->toString(), 'name' => 'Bendahara Pusat L', 'gender' => 'L']);
        $bpMale = User::factory()->create(['is_active' => true, 'person_id' => $profileL->id]);
        $bpMale->assignRole($bpPusatRole);

        $this->assertEquals('L', $bpMale->pengurusGenderScope());
        Livewire::actingAs($bpMale)
            ->test(PengurusBillingManager::class)
            ->assertSee('Pengurus Putra Rahasia')
            ->assertDontSee('Pengurus Putri Rahasia')
            ->call('selectPengurus', $pPutri->id)
            ->assertForbidden();

        $this->actingAs($bpMale)->get(route('bukti-bayar.kuitansi', $payL->receipt_no))->assertOk();
        $this->actingAs($bpMale)->get(route('bukti-bayar.kuitansi', $payP->receipt_no))->assertForbidden();
        $this->actingAs($bpMale)->get(route('keuangan.settlement.slip-kategori', 'syahriah_pengurus_putri'))->assertForbidden();

        // Settlement untuk bendahara-pondok gender L hanya boleh memuat syahriah_pengurus_putra (TIDAK boleh ada syahriah_pengurus_putri)
        $req = \Illuminate\Http\Request::create('/keuangan/settlement/export-excel', 'GET', [
            'date_from' => now()->startOfMonth()->toDateString(),
            'date_to'   => now()->endOfMonth()->toDateString(),
        ]);
        $ctrl = app(\App\Http\Controllers\SettlementReportController::class);
        $this->actingAs($bpMale);
        $keysMale = $ctrl->getActiveSettlementCategoryKeys($req);
        $this->assertContains('syahriah_pengurus_putra', $keysMale);
        $this->assertNotContains('syahriah_pengurus_putri', $keysMale);

        // 3. Role custom baru apa pun yang mengandung kata 'putri' (misal 'panitia-keuangan-putri') -> otomatis terkunci ke Putri ('P')
        $customPutriRole = Role::firstOrCreate(['name' => 'panitia-keuangan-putri', 'guard_name' => 'web']);
        $customPutriRole->syncPermissions(['view-tagihan-pengurus']);
        $customPutriUser = User::factory()->create(['is_active' => true, 'person_id' => null]);
        $customPutriUser->assignRole($customPutriRole);

        $this->assertEquals('P', $customPutriUser->pengurusGenderScope());
        Livewire::actingAs($customPutriUser)
            ->test(PengurusBillingManager::class)
            ->assertSee('Pengurus Putri Rahasia')
            ->assertDontSee('Pengurus Putra Rahasia');

        // 4. HANYA super-admin yang dapat melihat Putra & Putri sekaligus
        $this->assertNull($this->superAdmin->pengurusGenderScope());
        $this->actingAs($this->superAdmin);
        $keysSuper = $ctrl->getActiveSettlementCategoryKeys($req);
        $this->assertContains('syahriah_pengurus_putra', $keysSuper);
        $this->assertContains('syahriah_pengurus_putri', $keysSuper);
    }
}
