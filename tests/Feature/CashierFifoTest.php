<?php

namespace Tests\Feature;

use App\Livewire\Keuangan\BillingManager;
use App\Models\User;
use App\Modules\Core\Models\Organization;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Models\PersonRole;
use App\Modules\Keuangan\Models\Bill;
use App\Modules\Keuangan\Models\BillingConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CashierFifoTest extends TestCase
{
    use RefreshDatabase;

    private Organization $pondok;
    private User $superAdmin;
    private BillingConfiguration $syahriahConfig;
    private Person $santri;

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
        $this->superAdmin = User::factory()->create(['email' => 'kasir@alfithroh.test']);
        $this->superAdmin->assignRole($superRole);

        $this->syahriahConfig = BillingConfiguration::create([
            'id'                 => Str::uuid()->toString(),
            'type'               => 'syahriah_pondok',
            'label'              => 'Syahriah Pondok',
            'amount'             => 50000,
            'effective_from'     => now()->subYears(2)->toDateString(),
            'interval'           => 'monthly',
            'target_audience'    => 'santri',
            'is_visible_to_wali' => true,
            'is_active'          => true,
            'created_by'         => $this->superAdmin->id,
        ]);

        $this->santri = Person::create([
            'id'     => Str::uuid()->toString(),
            'name'   => 'Santri Uji Kasir',
            'gender' => 'L',
        ]);

        PersonRole::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $this->santri->id,
            'organization_id'   => $this->pondok->id,
            'role_type'         => 'santri',
            'enrollment_status' => 'aktif',
            'presence_status'   => 'mukim',
            'is_active'         => true,
            'valid_from'        => now()->subYears(2)->toDateString(),
        ]);
    }

    public function test_cross_year_fifo_and_toggle_free_mode(): void
    {
        $now = now();
        $prevYear = (int) $now->format('Y') - 1;
        $currYear = (int) $now->format('Y');

        $oldBill = Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $this->santri->id,
            'bill_type'         => 'syahriah_pondok',
            'billing_config_id' => $this->syahriahConfig->id,
            'period_month'      => 12,
            'period_year'       => $prevYear,
            'amount'            => 50000,
            'amount_paid'       => 0,
            'status'            => 'unpaid',
            'created_by'        => $this->superAdmin->id,
        ]);

        $newBill = Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $this->santri->id,
            'bill_type'         => 'syahriah_pondok',
            'billing_config_id' => $this->syahriahConfig->id,
            'period_month'      => 1,
            'period_year'       => $currYear,
            'amount'            => 50000,
            'amount_paid'       => 0,
            'status'            => 'unpaid',
            'created_by'        => $this->superAdmin->id,
        ]);

        $this->actingAs($this->superAdmin);

        // 1. Mode FIFO ON (default): pilih bulan Jan tahun ini -> otomatis ikut memilih Des tahun lalu!
        $test = Livewire::test(BillingManager::class)
            ->call('selectSantri', $this->santri->id)
            ->set('selectedBillIds', [$newBill->id]);

        $selected = $test->get('selectedBillIds');
        $this->assertContains($oldBill->id, $selected);
        $this->assertContains($newBill->id, $selected);
        $this->assertEquals(100000.0, (float) $test->get('payAmount'));

        // Uncheck tunggakan lama -> otomatis ikut membatalkan bulan baru
        $test->set('selectedBillIds', [$newBill->id]);
        $this->assertEmpty($test->get('selectedBillIds'));

        // 2. Toggle Mode Bebas (FIFO OFF): boleh pilih bulan baru saja tanpa menarik tunggakan lama
        $test->call('toggleCashierFifo')
            ->assertSet('cashierFifoEnabled', false)
            ->set('selectedBillIds', [$newBill->id]);

        $this->assertSame([$newBill->id], $test->get('selectedBillIds'));
        $this->assertEquals(50000.0, (float) $test->get('payAmount'));
    }

    public function test_auto_fifo_budget_allocation_quick_modes_and_year_jump(): void
    {
        $now = now();
        $currM = (int) $now->format('m');
        $currY = (int) $now->format('Y');
        $prevY = $currY - 1;
        $next1 = $now->copy()->addMonth();

        $oldBill = Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $this->santri->id,
            'bill_type'         => 'syahriah_pondok',
            'billing_config_id' => $this->syahriahConfig->id,
            'period_month'      => 12,
            'period_year'       => $prevY,
            'amount'            => 50000,
            'amount_paid'       => 0,
            'status'            => 'unpaid',
            'created_by'        => $this->superAdmin->id,
        ]);

        $currBill = Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $this->santri->id,
            'bill_type'         => 'syahriah_pondok',
            'billing_config_id' => $this->syahriahConfig->id,
            'period_month'      => $currM,
            'period_year'       => $currY,
            'amount'            => 50000,
            'amount_paid'       => 0,
            'status'            => 'unpaid',
            'created_by'        => $this->superAdmin->id,
        ]);

        $futureBill = Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $this->santri->id,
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

        $test = Livewire::test(BillingManager::class)
            ->call('selectSantri', $this->santri->id);

        // 1. Auto-FIFO Budget Rp 75.000 -> otomatis pilih oldBill (50k Lunas) + currBill (25k Cicilan, sisa 25k)
        $test->set('cashierFifoBudget', '75000')
            ->call('applyCashierFifoBudget');

        $this->assertEquals([$oldBill->id, $currBill->id], $test->get('selectedBillIds'));
        $this->assertEquals(75000.0, (float) $test->get('payAmount'));

        $alloc = $test->instance()->cashierAllocationPreview;
        $this->assertSame(1, $alloc['full_count']);
        $this->assertSame(1, $alloc['partial_count']);
        $this->assertEquals(25000.0, $alloc['partial_remaining']);

        // 2. Quick Mode: due_now (hanya oldBill + currBill, tanpa futureBill)
        $test->call('selectCashierQuickMode', 'due_now');
        $this->assertCount(2, $test->get('selectedBillIds'));
        $this->assertNotContains($futureBill->id, $test->get('selectedBillIds'));

        // 3. Quick Mode: all_with_future (semua 3 tagihan)
        $test->call('selectCashierQuickMode', 'all_with_future');
        $this->assertCount(3, $test->get('selectedBillIds'));
        $this->assertContains($futureBill->id, $test->get('selectedBillIds'));

        // 4. Quick-Jump Tahun Tunggakan & Kembali ke Tahun Asal
        $test->call('jumpCashierToYear', $prevY)
            ->assertSet('cashierYear', $prevY)
            ->assertSet('cashierOriginYear', $currY)
            ->call('jumpCashierBackToOriginYear')
            ->assertSet('cashierYear', $currY)
            ->assertSet('cashierOriginYear', null);
    }
}
