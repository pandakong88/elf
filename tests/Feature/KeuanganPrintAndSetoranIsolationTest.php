<?php

namespace Tests\Feature;

use App\Livewire\Keuangan\LembarSetoranKolektif;
use App\Models\User;
use App\Modules\Core\Models\Organization;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Models\PersonRole;
use App\Modules\Kepengasuhan\Models\Dormitory;
use App\Modules\Kepengasuhan\Models\Room;
use App\Modules\Kepengasuhan\Models\RoomAssignment;
use App\Modules\Keuangan\Models\Bill;
use App\Modules\Keuangan\Models\BillingConfiguration;
use App\Modules\Keuangan\Models\BillingException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KeuanganPrintAndSetoranIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private Dormitory $dormPutra;
    private Room $roomA1;
    private Person $santriNormal;
    private Person $santriKakakAdek;
    private BillingConfiguration $bukhorenConfig;
    private BillingConfiguration $akhirussanahConfig;

    protected function setUp(): void
    {
        parent::setUp();

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $pondok = Organization::create([
            'id'        => Str::uuid()->toString(),
            'name'      => 'Pondok Pesantren Al-Fithroh',
            'slug'      => 'ponpes-al-fithroh',
            'type'      => 'pondok',
            'is_active' => true,
        ]);

        $superRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $this->superAdmin = User::factory()->create([
            'name'  => 'Super Admin',
            'email' => 'admin@alfithroh.test',
        ]);
        $this->superAdmin->assignRole($superRole);

        $this->dormPutra = Dormitory::create([
            'id'              => Str::uuid()->toString(),
            'organization_id' => $pondok->id,
            'name'            => 'Komplek A Putra',
            'gender'          => 'L',
            'is_active'       => true,
        ]);

        $this->roomA1 = Room::create([
            'id'           => Str::uuid()->toString(),
            'dormitory_id' => $this->dormPutra->id,
            'name'         => 'A1',
            'capacity'     => 10,
            'is_active'    => true,
        ]);

        $this->santriNormal = $this->createSantri($pondok, 'Ahmad Normal', 'L');
        $this->santriKakakAdek = $this->createSantri($pondok, 'Budi Kakak Adek', 'L');

        // Config lama: Tabaruk Bhukhoren 2026 (event_iuran, 85k / 75k kakak adek)
        $this->bukhorenConfig = BillingConfiguration::create([
            'id'                 => Str::uuid()->toString(),
            'type'               => 'event_iuran',
            'label'              => 'Tabaruk Bhukhoren 2026',
            'amount'             => 85000,
            'effective_from'     => '2026-08-01',
            'interval'           => 'once',
            'due_day_type'       => 'fixed_day',
            'due_day_value'      => 10,
            'target_type'        => 'dormitory',
            'target_filters'     => ['ids' => [$this->dormPutra->id], 'genders' => ['L']],
            'target_audience'    => 'santri',
            'is_visible_to_wali' => true,
            'is_active'          => true,
            'created_by'         => $this->superAdmin->id,
        ]);

        // Config salinan baru: Iuran Haflah Akhirussanah 2027 (event_iuran, 125k / 115k kakak adek)
        $this->akhirussanahConfig = BillingConfiguration::create([
            'id'                 => Str::uuid()->toString(),
            'type'               => 'event_iuran',
            'label'              => 'Iuran Haflah Akhirussanah 2027',
            'amount'             => 125000,
            'effective_from'     => '2026-12-20',
            'interval'           => 'once',
            'due_day_type'       => 'fixed_day',
            'due_day_value'      => 10,
            'target_type'        => 'dormitory',
            'target_filters'     => ['ids' => [$this->dormPutra->id], 'genders' => ['L']],
            'target_audience'    => 'santri',
            'is_visible_to_wali' => true,
            'is_active'          => true,
            'created_by'         => $this->superAdmin->id,
        ]);

        // Dispensasi kakak adek pada masing-masing event
        BillingException::create([
            'id'                => Str::uuid()->toString(),
            'billing_config_id' => $this->bukhorenConfig->id,
            'person_id'         => $this->santriKakakAdek->id,
            'exception_type'    => 'custom_rate',
            'amount'            => 75000,
            'notes'             => 'Potongan Kakak Adek Tabaruk Bhukhoren 2026',
            'created_by'        => $this->superAdmin->id,
        ]);
        BillingException::create([
            'id'                => Str::uuid()->toString(),
            'billing_config_id' => $this->akhirussanahConfig->id,
            'person_id'         => $this->santriKakakAdek->id,
            'exception_type'    => 'custom_rate',
            'amount'            => 115000,
            'notes'             => 'Potongan Kakak Adek Iuran Haflah Akhirussanah 2027',
            'created_by'        => $this->superAdmin->id,
        ]);

        // Tagihan Bukhoren 2026 (sudah LUNAS 85k / 75k)
        Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $this->santriNormal->id,
            'bill_type'         => 'event_iuran',
            'billing_config_id' => $this->bukhorenConfig->id,
            'period_month'      => 8,
            'period_year'       => 2026,
            'amount'            => 85000,
            'amount_paid'       => 85000,
            'status'            => 'paid',
            'created_by'        => $this->superAdmin->id,
        ]);
        Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $this->santriKakakAdek->id,
            'bill_type'         => 'event_iuran',
            'billing_config_id' => $this->bukhorenConfig->id,
            'period_month'      => 8,
            'period_year'       => 2026,
            'amount'            => 75000,
            'amount_paid'       => 75000,
            'status'            => 'paid',
            'created_by'        => $this->superAdmin->id,
        ]);

        // Tagihan Akhirussanah 2027 (belum bayar 125k / 115k) + 1 cancelled yang harus diabaikan
        Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $this->santriNormal->id,
            'bill_type'         => 'event_iuran',
            'billing_config_id' => $this->akhirussanahConfig->id,
            'period_month'      => 12,
            'period_year'       => 2026,
            'amount'            => 99999,
            'amount_paid'       => 0,
            'status'            => 'cancelled',
            'created_by'        => $this->superAdmin->id,
        ]);
        Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $this->santriNormal->id,
            'bill_type'         => 'event_iuran',
            'billing_config_id' => $this->akhirussanahConfig->id,
            'period_month'      => 12,
            'period_year'       => 2026,
            'amount'            => 125000,
            'amount_paid'       => 0,
            'status'            => 'unpaid',
            'created_by'        => $this->superAdmin->id,
        ]);
        Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $this->santriKakakAdek->id,
            'bill_type'         => 'event_iuran',
            'billing_config_id' => $this->akhirussanahConfig->id,
            'period_month'      => 12,
            'period_year'       => 2026,
            'amount'            => 115000,
            'amount_paid'       => 0,
            'status'            => 'unpaid',
            'created_by'        => $this->superAdmin->id,
        ]);
    }

    private function createSantri(Organization $pondok, string $name, string $gender): Person
    {
        $person = Person::create([
            'id'     => Str::uuid()->toString(),
            'name'   => $name,
            'gender' => $gender,
        ]);

        PersonRole::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $person->id,
            'organization_id'   => $pondok->id,
            'role_type'         => 'santri',
            'enrollment_status' => 'aktif',
            'presence_status'   => 'mukim',
            'is_active'         => true,
            'valid_from'        => now()->subYear()->toDateString(),
        ]);

        RoomAssignment::create([
            'id'         => Str::uuid()->toString(),
            'room_id'    => $this->roomA1->id,
            'person_id'  => $person->id,
            'valid_from' => now()->subYear()->toDateString(),
            'is_active'  => true,
        ]);

        return $person;
    }

    public function test_print_checklist_isolates_copied_event_iuran_configs_and_ignores_cancelled(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('print.checklist-config', [
            'id'           => $this->akhirussanahConfig->id,
            'dormitory_id' => $this->dormPutra->id,
            'year'         => 2026,
            'print_mode'   => 'history',
        ]));

        $response->assertOk();
        $response->assertSee('Iuran Haflah Akhirussanah 2027');
        $response->assertSee('125.000');
        $response->assertSee('115.000');
        $response->assertDontSee('85.000');
        $response->assertDontSee('75.000');
        $response->assertDontSee('99.999');
    }

    public function test_lembar_setoran_kolektif_excludes_pengurus_configs_and_uses_active_config_id_for_print(): void
    {
        BillingConfiguration::create([
            'id'                 => Str::uuid()->toString(),
            'type'               => 'syahriah_pengurus',
            'label'              => 'Syahriah Pengurus Putra',
            'amount'             => 25000,
            'effective_from'     => now()->subMonths(2)->toDateString(),
            'interval'           => 'monthly',
            'due_day_type'       => 'fixed_day',
            'due_day_value'      => 10,
            'target_type'        => 'all',
            'target_filters'     => ['genders' => ['L']],
            'target_audience'    => 'pengurus',
            'is_visible_to_wali' => false,
            'is_active'          => true,
            'created_by'         => $this->superAdmin->id,
        ]);

        BillingConfiguration::create([
            'id'                 => Str::uuid()->toString(),
            'type'               => 'event_pengurus',
            'label'              => 'Iuran Haflah Akhirussanah 2027 (Pengurus)',
            'amount'             => 80000,
            'effective_from'     => now()->toDateString(),
            'interval'           => 'event',
            'due_day_type'       => 'fixed_day',
            'due_day_value'      => 10,
            'target_type'        => 'all',
            'target_filters'     => ['genders' => ['L']],
            'target_audience'    => 'pengurus',
            'is_visible_to_wali' => false,
            'is_active'          => true,
            'created_by'         => $this->superAdmin->id,
        ]);

        $component = Livewire::actingAs($this->superAdmin)
            ->test(LembarSetoranKolektif::class);

        $component->assertSee('Iuran Haflah Akhirussanah 2027')
            ->assertSee('Tabaruk Bhukhoren 2026')
            ->assertDontSee('Syahriah Pengurus Putra')
            ->assertDontSee('Iuran Haflah Akhirussanah 2027 (Pengurus)');

        // Pilih sheet Iuran Haflah Akhirussanah 2027 -> config & printUrl harus mengarah ke Akhirussanah (BUKAN Bukhoren!)
        $component->call(
            'selectSheet',
            'komplek',
            $this->dormPutra->id,
            'event_iuran',
            'once',
            'Iuran Haflah Akhirussanah 2027 — Komplek A Putra',
            $this->akhirussanahConfig->id
        );

        $this->assertSame($this->akhirussanahConfig->id, $component->instance()->config->id);
        $this->assertStringContainsString($this->akhirussanahConfig->id, (string) $component->instance()->printUrl);
        $this->assertStringNotContainsString($this->bukhorenConfig->id, (string) $component->instance()->printUrl);

        // Pastikan grid data memuat tagihan 125k (unpaid, bukan 99.999 cancelled dan bukan 85k Bukhoren)
        $grid = $component->instance()->getGridData();
        $normalRow = $grid->firstWhere('person.id', $this->santriNormal->id);
        $bill = collect($normalRow['bills'])->first()['bill'] ?? null;
        $this->assertNotNull($bill);
        $this->assertEquals(125000.0, (float) $bill->amount);
        $this->assertSame('unpaid', $bill->status);
    }
}
