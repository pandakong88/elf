<?php

namespace App\Livewire\Keuangan;

use App\Livewire\Concerns\SendsToast;
use App\Models\User;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Models\PersonRole;
use App\Modules\Keuangan\Models\Bill;
use App\Modules\Keuangan\Models\BillPayment;
use App\Modules\Keuangan\Models\BillingConfiguration;
use App\Modules\Keuangan\Models\BillingException;
use App\Modules\Keuangan\Services\BillingService;
use App\Traits\HasGenderScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class PengurusBillingManager extends Component
{
    use WithPagination, HasGenderScope, SendsToast;

    #[Url(as: 'tab')]
    public string $activeTab = 'kolektif'; // 'kolektif' | 'event' | 'kasir' | 'generate' | 'config_event' | 'pengurus'

    // ── Tab 0: Kolektif Syahriah 12 Bulan (FIFO) ─────────────────────────────
    public int     $kolektifYear;
    public string  $kolektifSearch = '';
    public string  $kolektifGenderFilter = ''; // '' | 'L' | 'P'
    public string  $kolektifPayMethod = 'cash'; // 'cash' | 'transfer'
    public string  $kolektifNotes = '';
    public array   $kolektifSelectedBillIds = [];
    public bool    $showKolektifConfirmModal = false;
    public ?array  $kolektifLastResult = null;

    // ── Tab Kolektif Event & Config Event Pengurus ───────────────────────────
    public ?string $selectedEventConfigId = null;
    public string  $eventYearFilter = ''; // '' = semua tahun
    public bool    $eventOnlyActive = true;
    public string  $eventSearch = '';
    public string  $eventStatusFilter = ''; // '' | 'unpaid' | 'partial' | 'paid' | 'exempt'
    public string  $eventGenderFilter = ''; // '' | 'L' | 'P'
    public array   $eventSelectedBillIds = [];
    public array   $eventCustomAmounts = []; // [bill_id => nominal cicilan opsional]
    public string  $eventPayMethod = 'cash'; // 'cash' | 'transfer'
    public string  $eventPayNotes = '';
    public bool    $showEventPayConfirmModal = false;
    public ?array  $eventLastPayResult = null;

    // Filter Tab Config Event
    public string  $configEventSearch = '';
    public string  $configEventYearFilter = '';
    public string  $configEventStatusFilter = 'active'; // 'active' | 'archived' | 'all'

    // Modal Edit / Arsip Event Pengurus
    public bool    $showEditEventModal = false;
    public ?string $editEventConfigId = null;
    public string  $editEventLabel = '';
    public int     $editEventYear = 2026;
    public string  $editEventDueDate = '';
    public bool    $editEventIsActive = true;
    public bool    $editEventHasPayments = false;

    // Modal Buat Event Pengurus
    public bool              $showCreateEventModal = false;
    public string            $newEventSourceSantriId = '';
    public string            $newEventLabel = '';
    public int               $newEventYear;
    public string            $newEventDueDate = '';
    public bool              $newEventSameAmount = true;
    public float|int|string  $newEventAmountPutra = 0;
    public float|int|string  $newEventAmountPutri = 0;
    public array             $newEventGenders = ['L', 'P'];
    public string            $newEventTargetMode = 'all_active'; // 'all_active' | 'wajib_only' | 'manual'
    public string            $newEventManualSearch = '';
    public array             $newEventManualPersonIds = [];
    public bool              $newEventExcludeSourceSantri = true;

    // Modal Tambah Pengurus Susulan ke Event
    public bool              $showAddEventMemberModal = false;
    public string            $addEventPersonId = '';
    public string            $addEventCustomAmount = '';
    public bool              $addEventIsExempt = false;
    public string            $addEventNotes = '';

    // ── Tab 1: Kasir & Tagihan Pengurus ──────────────────────────────────────
    public string $kasirSearch = '';
    public string $kasirGenderFilter = ''; // '' | 'L' | 'P'
    public string $kasirStatusFilter = 'all'; // 'all' | 'unpaid' | 'paid' | 'bebas'
    public bool   $kasirShowDemisioner = false;

    public ?string $selectedPersonId = null;
    public array   $selectedBillIds = [];
    public array   $customAmounts = [];
    public string  $payMethod = 'cash'; // 'cash' | 'transfer'
    public string  $payNotes = '';
    public bool    $showKasirConfirmModal = false;
    public array   $kasirConfirmSummary = [];
    public ?string $lastReceiptNo = null;
    public ?array  $lastReceiptSummary = null;

    // ── Tab 2: Tarif & Generate Bulanan ──────────────────────────────────────
    public float|int|string $tariffAmountPutra = 0;
    public int|string       $tariffDueDayPutra = 10;
    public float|int|string $tariffAmountPutri = 0;
    public int|string       $tariffDueDayPutri = 10;

    public int    $genMonth;
    public int    $genMonthEnd;
    public int    $genYear;
    public string $genGender = 'all'; // 'all' | 'L' | 'P'

    public int    $rekapMonth;
    public int    $rekapMonthEnd;
    public int    $rekapYear;
    public string $rekapGenderFilter = ''; // '' | 'L' | 'P'
    public string $rekapStatusFilter = ''; // '' | 'unpaid' | 'partial' | 'paid' | 'exempt'
    public string $rekapSearch = '';

    // Hapus Massal (Checkbox & Batch Periode)
    public array  $selectedRekapBillIds = [];
    public bool   $showBulkDeleteModal = false;
    public string $bulkDeleteMode = 'selected'; // 'selected' | 'batch'
    public array  $bulkDeletePreview = [
        'label'           => '',
        'deletable_count' => 0,
        'protected_count' => 0,
        'total_amount'    => 0.0,
    ];

    // ── Tab 3: Data & Kurasi Pengurus ────────────────────────────────────────
    public string $pengurusSearch = '';
    public string $pengurusGenderFilter = '';
    public string $pengurusStatusFilter = 'aktif'; // 'aktif' | 'bebas' | 'demisioner' | 'all'

    public string $userSearch = '';
    public string $userActiveFilter = 'all'; // 'all' | 'active' | 'inactive'

    // Modal Kurasi / Angkat Pengurus (dari User atau Manual)
    public bool    $showCurateModal = false;
    public string  $curateSource = 'user'; // 'user' | 'manual'
    public ?string $curateUserId = null;
    public string  $curateName = '';
    public string  $curateEmail = '';
    public bool    $curateUserIsActive = false;
    public string  $curateGender = 'L';
    public string  $curatePhone = '';
    public string  $curateValidFrom = '';
    public string  $curateBillingStatus = 'wajib'; // 'wajib' | 'bebas'
    public string  $curateWaivedNotes = '';
    public string  $curateLinkMode = 'new'; // 'new' | 'link_santri'
    public string  $curateSantriSearch = '';
    public ?string $curateSelectedSantriId = null;
    public bool    $curateSwitchCurrentMonth = true;

    // Modal Edit Pengurus Terdaftar
    public bool    $showEditModal = false;
    public ?string $editPersonId = null;
    public string  $editName = '';
    public string  $editGender = 'L';
    public string  $editPhone = '';
    public string  $editValidFrom = '';
    public string  $editStatus = 'wajib'; // 'wajib' | 'bebas' | 'demisioner'
    public string  $editWaivedNotes = '';
    public string  $editDemisionerDate = '';
    public bool    $editCancelFutureBills = true;

    // Modal Kelola Tagihan & Pembayaran (Edit Nominal, Edit Pembayaran, Void/Batal, Hapus)
    public bool              $showManageBillModal = false;
    public ?string           $manageBillId = null;
    public float|int|string  $editBillAmount = 0;
    public string            $editBillStatus = 'unpaid'; // 'unpaid' | 'exempt'
    public string            $editBillNotes = '';

    public ?string           $editingPaymentId = null;
    public float|int|string  $editPaymentAmount = 0;
    public string            $editPaymentMethod = 'cash';
    public string            $editPaymentDate = '';
    public string            $editPaymentNotes = '';

    public ?string           $voidingPaymentId = null;
    public string            $voidReason = '';

    /**
     * Strict gender scope khusus Syahriah & Event Pengurus:
     * HANYA super-admin yang boleh melihat Putra & Putri sekaligus.
     */
    protected function genderScope(): ?string
    {
        return $this->pengurusGenderScope();
    }

    public function mount(BillingService $billingService): void
    {
        $user = auth()->user();
        if (!$user || (!$user->hasRole('super-admin') && !$user->can('view-tagihan-pengurus') && !$user->can('manage-tagihan-pengurus'))) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman Syahriah Pengurus.');
        }

        if ($this->isPengurusGenderBlocked()) {
            abort(403, 'Akses Syahriah Pengurus dibatasi ketat berdasarkan unit Putra/Putri (hanya Super Admin yang dapat melihat keduanya). Akun Anda belum ditautkan ke profil gender (L/P) atau role unit Putra/Putri.');
        }

        $now = now();
        $this->kolektifYear  = (int) $now->year;
        $this->newEventYear  = (int) $now->year;
        $this->genMonth      = (int) $now->month;
        $this->genMonthEnd   = (int) $now->month;
        $this->genYear       = (int) $now->year;
        $this->rekapMonth    = (int) $now->month;
        $this->rekapMonthEnd = (int) $now->month;
        $this->rekapYear     = (int) $now->year;

        $scope = $this->genderScope();
        if ($scope !== null) {
            $this->kolektifGenderFilter = $scope;
            $this->eventGenderFilter    = $scope;
            $this->newEventGenders      = [$scope];
            $this->kasirGenderFilter    = $scope;
            $this->pengurusGenderFilter = $scope;
            $this->rekapGenderFilter    = $scope;
            $this->genGender            = $scope;
            $this->curateGender         = $scope;
        }

        $this->loadTariffFields($billingService);
    }

    public function canManage(): bool
    {
        $user = auth()->user();
        if (!$user || $user->isPengurusGenderBlocked()) {
            return false;
        }
        return $user->hasRole('super-admin') || $user->can('manage-tagihan-pengurus');
    }

    public function canVoidOrEditPayment(?BillPayment $payment = null): bool
    {
        $user = auth()->user();
        if (!$user || $user->isPengurusGenderBlocked()) {
            return false;
        }
        return $user->hasRole('super-admin') || $user->can('void-tagihan-pengurus');
    }

    public function isGenderScoped(): bool
    {
        return $this->genderScope() !== null;
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['kolektif', 'event', 'kasir', 'generate', 'config_event', 'pengurus'], true) ? $tab : 'kolektif';
        $this->resetPage();
    }

    public function openEventInKolektif(string $configId): void
    {
        $this->selectedEventConfigId = $configId;
        $this->eventSelectedBillIds  = [];
        $this->eventCustomAmounts    = [];
        $this->eventLastPayResult    = null;
        $this->activeTab             = 'event';
        $this->resetPage('eventPage');
    }

    public function openEventInConfig(string $configId): void
    {
        $this->selectedEventConfigId = $configId;
        $this->activeTab             = 'config_event';
        $this->resetPage('eventPage');
    }

    public function openKasirForPerson(string $personId): void
    {
        $this->activeTab = 'kasir';
        $this->selectPengurus($personId);
    }

    // -------------------------------------------------------------------------
    // Tab 0: Lembar Kolektif 12 Bulan (Wajib Urut FIFO)
    // -------------------------------------------------------------------------

    public function updatedKolektifSearch(): void
    {
        $this->resetPage('kolektifPage');
    }

    public function updatedKolektifGenderFilter(): void
    {
        $this->kolektifSelectedBillIds = [];
        $this->resetPage('kolektifPage');
    }

    public function updatedKolektifYear(): void
    {
        $this->kolektifSelectedBillIds = [];
        $this->kolektifLastResult      = null;
        $this->resetPage('kolektifPage');
    }

    public function incrementKolektifYear(): void
    {
        $this->kolektifYear++;
        $this->kolektifSelectedBillIds = [];
        $this->resetPage('kolektifPage');
    }

    public function decrementKolektifYear(): void
    {
        $this->kolektifYear--;
        $this->kolektifSelectedBillIds = [];
        $this->resetPage('kolektifPage');
    }

    public function jumpKolektifYear(int $year): void
    {
        $this->kolektifYear            = $year;
        $this->kolektifSelectedBillIds = [];
        $this->resetPage('kolektifPage');
    }

    public function clearKolektifSelection(): void
    {
        $this->kolektifSelectedBillIds = [];
    }

    /**
     * Toggle centang satu kotak bulan dengan aturan wajib urut FIFO:
     * - Menolak centang jika masih ada tunggakan di tahun sebelumnya.
     * - Saat mencentang bulan N, otomatis ikut mencentang bulan belum lunas < N.
     * - Saat melepas centang bulan N, otomatis ikut melepas bulan > N.
     */
    public function toggleKolektifBill(string $billId): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mencatat pembayaran syahriah pengurus.');

        $bill = Bill::with('person')
            ->where('id', $billId)
            ->where('bill_type', 'syahriah_pengurus')
            ->whereIn('status', ['unpaid', 'partial'])
            ->first();

        if (!$bill) {
            return;
        }

        if ($this->genderScope() && $bill->person?->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        // Cek tunggakan tahun sebelumnya (Cross-year FIFO guard)
        $earlierYearBill = Bill::where('person_id', $bill->person_id)
            ->where('bill_type', 'syahriah_pengurus')
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('period_year', '<', $bill->period_year)
            ->orderBy('period_year')
            ->first();

        if ($earlierYearBill) {
            $this->toastError("Wajib urut (FIFO): {$bill->person?->name} masih memiliki tunggakan tahun {$earlierYearBill->period_year}. Lunasi tahun {$earlierYearBill->period_year} terlebih dahulu.");
            return;
        }

        $yearUnpaidBills = Bill::where('person_id', $bill->person_id)
            ->where('bill_type', 'syahriah_pengurus')
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('period_year', $bill->period_year)
            ->orderBy('period_month')
            ->get();

        $billIdStr  = (string) $bill->id;
        $isSelected = in_array($billIdStr, $this->kolektifSelectedBillIds, true);

        if ($isSelected) {
            // Lepas bulan ini dan semua bulan setelahnya agar tidak ada celah urutan
            $toRemove = $yearUnpaidBills
                ->filter(fn($b) => (int) $b->period_month >= (int) $bill->period_month)
                ->pluck('id')
                ->map('strval')
                ->all();

            $this->kolektifSelectedBillIds = array_values(array_diff($this->kolektifSelectedBillIds, $toRemove));
        } else {
            // Centang bulan ini beserta seluruh bulan sebelumnya yang belum lunas (Auto-FIFO)
            $toAdd = $yearUnpaidBills
                ->filter(fn($b) => (int) $b->period_month <= (int) $bill->period_month)
                ->pluck('id')
                ->map('strval')
                ->all();

            $beforeCount = count($this->kolektifSelectedBillIds);
            $this->kolektifSelectedBillIds = array_values(array_unique(array_merge($this->kolektifSelectedBillIds, $toAdd)));
            $addedCount = count($this->kolektifSelectedBillIds) - $beforeCount;

            if ($addedCount > 1) {
                $this->toastInfo("Auto-FIFO: {$addedCount} bulan hingga periode ini otomatis dicentang berurutan.");
            }
        }
    }

    /**
     * Centang / lepas satu kolom bulan sekaligus untuk pengurus yang tampil (tetap patuh FIFO).
     */
    public function toggleKolektifMonthColumn(int $month): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mencatat pembayaran syahriah pengurus.');

        if ($month < 1 || $month > 12) {
            return;
        }

        $scope           = $this->genderScope();
        $effectiveGender = $scope ?: $this->kolektifGenderFilter;

        $personIds = Person::activePengurus()
            ->when($effectiveGender, fn($q, $g) => $q->where('gender', $g))
            ->when(trim($this->kolektifSearch) !== '', fn($q) => $q->where('name', 'like', '%' . trim($this->kolektifSearch) . '%'))
            ->pluck('id')
            ->all();

        if (empty($personIds)) {
            return;
        }

        // Cari person yang punya tunggakan tahun sebelumnya (tidak boleh dicentang di tahun ini)
        $blockedPersonIds = Bill::whereIn('person_id', $personIds)
            ->where('bill_type', 'syahriah_pengurus')
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('period_year', '<', $this->kolektifYear)
            ->pluck('person_id')
            ->unique()
            ->all();

        $eligiblePersonIds = array_values(array_diff($personIds, $blockedPersonIds));

        $monthBills = Bill::whereIn('person_id', $eligiblePersonIds)
            ->where('bill_type', 'syahriah_pengurus')
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('period_year', $this->kolektifYear)
            ->where('period_month', $month)
            ->get();

        if ($monthBills->isEmpty()) {
            if (!empty($blockedPersonIds)) {
                $this->toastWarning('Pengurus pada filter ini masih memiliki tunggakan tahun sebelumnya (wajib urut FIFO).');
            }
            return;
        }

        $monthBillIds = $monthBills->pluck('id')->map('strval')->all();
        $allSelected  = count(array_intersect($monthBillIds, $this->kolektifSelectedBillIds)) === count($monthBillIds);

        $targetPersonIds = $monthBills->pluck('person_id')->unique()->all();

        if ($allSelected) {
            // Lepas bulan ini dan semua bulan setelahnya bagi pengurus tersebut
            $toRemove = Bill::whereIn('person_id', $targetPersonIds)
                ->where('bill_type', 'syahriah_pengurus')
                ->whereIn('status', ['unpaid', 'partial'])
                ->where('period_year', $this->kolektifYear)
                ->where('period_month', '>=', $month)
                ->pluck('id')
                ->map('strval')
                ->all();

            $this->kolektifSelectedBillIds = array_values(array_diff($this->kolektifSelectedBillIds, $toRemove));
        } else {
            // Centang semua bulan <= $month bagi pengurus tersebut (patuh FIFO)
            $toAdd = Bill::whereIn('person_id', $targetPersonIds)
                ->where('bill_type', 'syahriah_pengurus')
                ->whereIn('status', ['unpaid', 'partial'])
                ->where('period_year', $this->kolektifYear)
                ->where('period_month', '<=', $month)
                ->pluck('id')
                ->map('strval')
                ->all();

            $this->kolektifSelectedBillIds = array_values(array_unique(array_merge($this->kolektifSelectedBillIds, $toAdd)));

            if (!empty($blockedPersonIds)) {
                $this->toastWarning(count($blockedPersonIds) . ' pengurus dilewati karena masih punya tunggakan tahun sebelumnya (FIFO).');
            }
        }
    }

    public function openKolektifConfirmModal(): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mencatat pembayaran syahriah pengurus.');

        if (empty($this->kolektifSelectedBillIds)) {
            $this->toastWarning('Centang minimal satu kotak bulan terlebih dahulu.');
            return;
        }

        $this->showKolektifConfirmModal = true;
    }

    public function closeKolektifConfirmModal(): void
    {
        $this->showKolektifConfirmModal = false;
    }

    public function processKolektifPayment(BillingService $billingService): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mencatat pembayaran syahriah pengurus.');

        $this->validate([
            'kolektifPayMethod' => 'required|in:cash,transfer',
            'kolektifNotes'     => 'nullable|string|max:255',
        ]);

        if (empty($this->kolektifSelectedBillIds)) {
            $this->toastError('Tidak ada tagihan yang dicentang.');
            return;
        }

        $scope = $this->genderScope();

        $selectedBills = Bill::with('person')
            ->where('bill_type', 'syahriah_pengurus')
            ->whereIn('id', $this->kolektifSelectedBillIds)
            ->whereIn('status', ['unpaid', 'partial'])
            ->when($scope, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
            ->orderBy('period_year')
            ->orderBy('period_month')
            ->get();

        if ($selectedBills->isEmpty()) {
            $this->showKolektifConfirmModal = false;
            $this->kolektifSelectedBillIds  = [];
            $this->toastError('Tagihan yang dipilih sudah lunas atau tidak valid.');
            return;
        }

        // HARD FIFO VALIDATION per pengurus: pilihan harus berupa prefix berurutan dari tunggakan paling lama
        $groupedByPerson = $selectedBills->groupBy('person_id');
        foreach ($groupedByPerson as $personId => $personSelectedBills) {
            $allUnpaidOrderedIds = Bill::where('person_id', $personId)
                ->where('bill_type', 'syahriah_pengurus')
                ->whereIn('status', ['unpaid', 'partial'])
                ->orderBy('period_year')
                ->orderBy('period_month')
                ->pluck('id')
                ->map('strval')
                ->all();

            $selectedIdsForPerson = $personSelectedBills->pluck('id')->map('strval')->values()->all();
            $expectedPrefix       = array_slice($allUnpaidOrderedIds, 0, count($selectedIdsForPerson));

            if ($selectedIdsForPerson !== $expectedPrefix) {
                $personName = $personSelectedBills->first()?->person?->name ?? 'Pengurus';
                $this->showKolektifConfirmModal = false;
                $this->toastError("Validasi FIFO gagal untuk {$personName}: pembayaran wajib berurutan mulai dari bulan tunggakan paling lama.");
                return;
            }
        }

        $totalAmount = 0.0;
        $totalBills  = 0;
        $receipts    = [];

        try {
            DB::transaction(function () use ($groupedByPerson, $billingService, &$totalAmount, &$totalBills, &$receipts) {
                foreach ($groupedByPerson as $personId => $personBills) {
                    $receiptNo = $billingService->generateReceiptNumber();
                    $groupId   = (string) Str::uuid();
                    $personSum = 0.0;

                    foreach ($personBills as $bill) {
                        $remaining = max(0.0, (float) $bill->amount - (float) $bill->amount_paid);
                        if ($remaining <= 0) {
                            continue;
                        }

                        $billingService->recordPayment(
                            billId:                   $bill->id,
                            amount:                   $remaining,
                            method:                   $this->kolektifPayMethod,
                            notes:                    $this->kolektifNotes ?: "Setoran Kolektif Syahriah Pengurus {$this->kolektifYear}",
                            loggedByUserId:           (string) auth()->id(),
                            receiptNo:                $receiptNo,
                            paymentGroupId:           $groupId,
                            tenderedAmount:           null,
                            changeAmount:             0.0,
                            triggerGroupNotification: false,
                        );

                        $personSum   += $remaining;
                        $totalAmount += $remaining;
                        $totalBills++;
                    }

                    if ($personSum > 0) {
                        $receipts[] = [
                            'person_name' => $personBills->first()?->person?->name ?? '-',
                            'receipt_no'  => $receiptNo,
                            'count'       => $personBills->count(),
                            'amount'      => $personSum,
                        ];
                    }
                }
            });

            $this->showKolektifConfirmModal = false;
            $this->kolektifSelectedBillIds  = [];
            $this->kolektifNotes            = '';
            $this->kolektifLastResult       = [
                'count_bills'   => $totalBills,
                'count_persons' => count($receipts),
                'total_amount'  => $totalAmount,
                'method'        => strtoupper($this->kolektifPayMethod),
                'receipts'      => $receipts,
            ];

            $this->toastSuccess("Setoran kolektif berhasil: {$totalBills} bulan (" . count($receipts) . " pengurus) senilai Rp " . number_format($totalAmount, 0, ',', '.') . " telah dicatat.");
        } catch (\Throwable $e) {
            $this->toastError('Gagal memproses setoran kolektif: ' . $e->getMessage());
        }
    }

    // -------------------------------------------------------------------------
    // Tab Event / Insidental Pengurus
    // -------------------------------------------------------------------------

    public function selectEventConfig(string $configId): void
    {
        $this->selectedEventConfigId = $configId;
        $this->eventSelectedBillIds  = [];
        $this->eventCustomAmounts    = [];
        $this->eventLastPayResult    = null;
        $this->resetPage('eventPage');
    }

    public function updatedSelectedEventConfigId(): void
    {
        $this->eventSelectedBillIds = [];
        $this->eventCustomAmounts   = [];
        $this->eventLastPayResult   = null;
        $this->resetPage('eventPage');
    }

    public function updatedEventYearFilter(): void
    {
        $this->selectedEventConfigId = null;
        $this->eventSelectedBillIds  = [];
        $this->eventCustomAmounts    = [];
        $this->resetPage('eventPage');
    }

    public function updatedEventOnlyActive(): void
    {
        $this->selectedEventConfigId = null;
        $this->eventSelectedBillIds  = [];
        $this->eventCustomAmounts    = [];
        $this->resetPage('eventPage');
    }

    public function updatedEventSearch(): void
    {
        $this->eventSelectedBillIds = [];
        $this->eventCustomAmounts   = [];
        $this->resetPage('eventPage');
    }

    public function updatedEventStatusFilter(): void
    {
        $this->eventSelectedBillIds = [];
        $this->eventCustomAmounts   = [];
        $this->resetPage('eventPage');
    }

    public function updatedEventGenderFilter(): void
    {
        $this->eventSelectedBillIds = [];
        $this->eventCustomAmounts   = [];
        $this->resetPage('eventPage');
    }

    public function openEditEventModal(string $configId): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mengedit event pengurus.');

        $cfg = BillingConfiguration::forPengurus()
            ->where('type', 'event_pengurus')
            ->findOrFail($configId);

        $scope = $this->genderScope();
        $cfgGenders = is_array($cfg->target_filters) ? (array) ($cfg->target_filters['genders'] ?? ['L', 'P']) : ['L', 'P'];
        if ($scope !== null && !empty($cfgGenders) && !in_array($scope, $cfgGenders, true)) {
            abort(403, 'Event ini berada di luar cakupan gender Anda.');
        }

        $this->resetValidation();
        $this->editEventConfigId    = $cfg->id;
        $this->editEventLabel       = (string) $cfg->label;
        $this->editEventYear        = (int) (($cfg->target_filters['event_year'] ?? null)
            ?: ($cfg->due_date_specific ? $cfg->due_date_specific->year : now()->year));
        $this->editEventDueDate     = $cfg->due_date_specific ? $cfg->due_date_specific->format('Y-m-d') : '';
        $this->editEventIsActive    = (bool) $cfg->is_active;
        $this->editEventHasPayments = BillPayment::whereHas('bill', fn($q) => $q->where('billing_config_id', $cfg->id))->exists()
            || Bill::where('billing_config_id', $cfg->id)->where('amount_paid', '>', 0)->exists();
        $this->showEditEventModal   = true;
    }

    public function closeEditEventModal(): void
    {
        $this->showEditEventModal = false;
        $this->editEventConfigId  = null;
    }

    public function saveEditEvent(): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mengedit event pengurus.');

        if (!$this->editEventConfigId) {
            return;
        }

        $this->validate([
            'editEventLabel'   => 'required|string|max:120',
            'editEventYear'    => 'required|integer|min:2020|max:2100',
            'editEventDueDate' => 'nullable|date',
        ], [
            'editEventLabel.required' => 'Nama event wajib diisi.',
        ]);

        $cfg = BillingConfiguration::forPengurus()
            ->where('type', 'event_pengurus')
            ->findOrFail($this->editEventConfigId);

        $scope = $this->genderScope();
        $cfgGenders = is_array($cfg->target_filters) ? (array) ($cfg->target_filters['genders'] ?? ['L', 'P']) : ['L', 'P'];
        if ($scope !== null && !empty($cfgGenders) && !in_array($scope, $cfgGenders, true)) {
            abort(403, 'Event ini berada di luar cakupan gender Anda.');
        }

        $oldLabel = $cfg->label;
        $dueDate  = $this->editEventDueDate ?: null;
        $filters  = is_array($cfg->target_filters) ? $cfg->target_filters : [];
        $filters['event_year'] = (int) $this->editEventYear;

        DB::transaction(function () use ($cfg, $dueDate, $filters) {
            $cfg->update([
                'label'             => trim($this->editEventLabel),
                'due_day_type'      => $dueDate ? 'fixed_date' : 'none',
                'due_day_value'     => $dueDate ? (int) \Carbon\Carbon::parse($dueDate)->day : 10,
                'due_date_specific' => $dueDate,
                'is_active'         => (bool) $this->editEventIsActive,
                'target_filters'    => $filters,
            ]);

            // Sinkronkan tanggal jatuh tempo & tahun pada tagihan yang belum lunas
            Bill::where('billing_config_id', $cfg->id)
                ->whereIn('status', ['unpaid', 'partial', 'exempt'])
                ->update([
                    'due_date'    => $dueDate,
                    'period_year' => (int) $this->editEventYear,
                ]);
        });

        activity('keuangan')
            ->performedOn($cfg)
            ->causedBy(auth()->user())
            ->log("Mengedit Event Pengurus '{$oldLabel}' → '{$cfg->fresh()->label}' (Status: " . ($this->editEventIsActive ? 'Aktif' : 'Diarsipkan') . ").");

        $this->showEditEventModal = false;
        $this->toastSuccess("Event '{$cfg->fresh()->label}' berhasil diperbarui.");
    }

    public function toggleEventArchive(string $configId): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mengubah status arsip event.');

        $cfg = BillingConfiguration::forPengurus()
            ->where('type', 'event_pengurus')
            ->findOrFail($configId);

        $scope = $this->genderScope();
        $cfgGenders = is_array($cfg->target_filters) ? (array) ($cfg->target_filters['genders'] ?? ['L', 'P']) : ['L', 'P'];
        if ($scope !== null && !empty($cfgGenders) && !in_array($scope, $cfgGenders, true)) {
            abort(403, 'Event ini berada di luar cakupan gender Anda.');
        }

        $newState = !$cfg->is_active;
        $cfg->update(['is_active' => $newState]);

        activity('keuangan')
            ->performedOn($cfg)
            ->causedBy(auth()->user())
            ->log(($newState ? 'Mengaktifkan kembali' : 'Mengarsipkan') . " Event Pengurus '{$cfg->label}'.");

        $this->toastSuccess("Event '{$cfg->label}' " . ($newState ? 'diaktifkan kembali.' : 'berhasil diarsipkan.'));
    }

    public function deleteEmptyEventConfig(string $configId): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin menghapus event pengurus.');

        $cfg = BillingConfiguration::forPengurus()
            ->where('type', 'event_pengurus')
            ->findOrFail($configId);

        $scope = $this->genderScope();
        $cfgGenders = is_array($cfg->target_filters) ? (array) ($cfg->target_filters['genders'] ?? ['L', 'P']) : ['L', 'P'];
        if ($scope !== null && !empty($cfgGenders) && !in_array($scope, $cfgGenders, true)) {
            abort(403, 'Event ini berada di luar cakupan gender Anda.');
        }

        $hasPayments = BillPayment::whereHas('bill', fn($q) => $q->where('billing_config_id', $cfg->id))->exists()
            || Bill::where('billing_config_id', $cfg->id)->where('amount_paid', '>', 0)->exists();

        if ($hasPayments) {
            $this->toastError('Event ini sudah memiliki pembayaran aktif sehingga tidak dapat dihapus. Anda dapat mengarsipkannya atau membatalkan (Void) pembayarannya terlebih dahulu.');
            return;
        }

        $label = $cfg->label;

        DB::transaction(function () use ($cfg, $label) {
            Bill::where('billing_config_id', $cfg->id)
                ->where('amount_paid', '<=', 0)
                ->whereDoesntHave('payments')
                ->get()
                ->each(fn($b) => $b->delete());

            activity('keuangan')
                ->performedOn($cfg)
                ->causedBy(auth()->user())
                ->log("Menghapus Event Pengurus '{$label}' beserta seluruh tagihan belum dibayarnya.");

            $cfg->delete();
        });

        if ($this->selectedEventConfigId === $configId) {
            $this->selectedEventConfigId = null;
        }
        $this->showEditEventModal = false;
        $this->toastSuccess("Event '{$label}' berhasil dihapus.");
    }

    public function openCreateEventModal(): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin membuat event pengurus.');

        $this->resetValidation();
        $scope = $this->genderScope();

        $this->newEventSourceSantriId      = '';
        $this->newEventLabel               = '';
        $this->newEventYear                = (int) now()->year;
        $this->newEventDueDate             = '';
        $this->newEventSameAmount          = true;
        $this->newEventAmountPutra         = 0;
        $this->newEventAmountPutri         = 0;
        $this->newEventGenders             = $scope ? [$scope] : ['L', 'P'];
        $this->newEventTargetMode          = 'all_active';
        $this->newEventManualSearch        = '';
        $this->newEventManualPersonIds     = [];
        $this->newEventExcludeSourceSantri = true;
        $this->showCreateEventModal        = true;
    }

    public function closeCreateEventModal(): void
    {
        $this->showCreateEventModal = false;
    }

    public function updatedNewEventSourceSantriId(string $value): void
    {
        if (trim($value) === '') {
            return;
        }

        $src = BillingConfiguration::forSantri()->find($value);
        if (!$src) {
            return;
        }

        $this->newEventLabel               = trim($src->label) . ' (Pengurus)';
        $this->newEventSameAmount          = true;
        $this->newEventAmountPutra         = (float) $src->amount;
        $this->newEventAmountPutri         = (float) $src->amount;
        $this->newEventDueDate             = $src->due_date_specific ? $src->due_date_specific->format('Y-m-d') : '';
        if ($src->due_date_specific) {
            $this->newEventYear = (int) $src->due_date_specific->year;
        }
        $this->newEventExcludeSourceSantri = true;

        // Sinkronkan gender target jika event santri sumber dikhususkan untuk Putra atau Putri saja
        if ($this->genderScope() === null) {
            $srcFilters = is_array($src->target_filters) ? $src->target_filters : [];
            $srcGenders = array_values(array_intersect(['L', 'P'], (array) ($srcFilters['genders'] ?? [])));
            if (!empty($srcGenders)) {
                $this->newEventGenders = $srcGenders;
                $this->pruneManualEventPersonsByGender();
            }
        }
    }

    public function updatedNewEventSameAmount(bool $value): void
    {
        if (!$value && (float) $this->newEventAmountPutri <= 0 && (float) $this->newEventAmountPutra > 0) {
            $this->newEventAmountPutri = $this->newEventAmountPutra;
        }
    }

    public function toggleNewEventGender(string $gender): void
    {
        if ($this->genderScope() !== null) {
            return;
        }

        $g = strtoupper($gender) === 'P' ? 'P' : 'L';
        if (in_array($g, $this->newEventGenders, true)) {
            if (count($this->newEventGenders) <= 1) {
                return;
            }
            $this->newEventGenders = array_values(array_diff($this->newEventGenders, [$g]));
        } else {
            $this->newEventGenders[] = $g;
            $this->newEventGenders = array_values(array_unique($this->newEventGenders));
        }

        // Pastikan nominal Putri terisi wajar saat berpindah dari Putra saja ke Putri
        if (in_array('P', $this->newEventGenders, true) && (float) $this->newEventAmountPutri <= 0 && (float) $this->newEventAmountPutra > 0) {
            $this->newEventAmountPutri = $this->newEventAmountPutra;
        } elseif (in_array('L', $this->newEventGenders, true) && (float) $this->newEventAmountPutra <= 0 && (float) $this->newEventAmountPutri > 0) {
            $this->newEventAmountPutra = $this->newEventAmountPutri;
        }

        $this->pruneManualEventPersonsByGender();
    }

    protected function pruneManualEventPersonsByGender(): void
    {
        if (empty($this->newEventManualPersonIds)) {
            return;
        }

        $genders = $this->genderScope() ? [$this->genderScope()] : $this->newEventGenders;
        $validIds = Person::activePengurus()
            ->whereIn('id', $this->newEventManualPersonIds)
            ->whereIn('gender', $genders)
            ->pluck('id')
            ->map('strval')
            ->all();

        $this->newEventManualPersonIds = array_values($validIds);
    }

    public function toggleNewEventManualPerson(string $personId): void
    {
        $personId = (string) $personId;
        if (in_array($personId, $this->newEventManualPersonIds, true)) {
            $this->newEventManualPersonIds = array_values(array_diff($this->newEventManualPersonIds, [$personId]));
        } else {
            $this->newEventManualPersonIds[] = $personId;
        }
    }

    public function selectAllManualEventPengurus(array $ids): void
    {
        $ids = array_values(array_unique(array_map('strval', $ids)));
        $this->newEventManualPersonIds = array_values(array_unique(array_merge($this->newEventManualPersonIds, $ids)));
    }

    public function clearManualEventPengurus(): void
    {
        $this->newEventManualPersonIds = [];
    }

    public function createPengurusEvent(BillingService $billingService): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin membuat event pengurus.');

        $scope = $this->genderScope();
        $genders = $scope
            ? [$scope]
            : array_values(array_intersect(['L', 'P'], $this->newEventGenders));
        if (empty($genders)) {
            $genders = ['L', 'P'];
        }

        $hasL = in_array('L', $genders, true);
        $hasP = in_array('P', $genders, true);
        $bothGenders = $hasL && $hasP;

        $rules = [
            'newEventLabel'      => 'required|string|max:120',
            'newEventYear'       => 'required|integer|min:2020|max:2100',
            'newEventDueDate'    => 'nullable|date',
            'newEventTargetMode' => 'required|in:all_active,wajib_only,manual',
        ];

        if ($bothGenders) {
            $rules['newEventAmountPutra'] = 'required|numeric|min:0';
            if (!$this->newEventSameAmount) {
                $rules['newEventAmountPutri'] = 'required|numeric|min:0';
            }
        } elseif ($hasL) {
            $rules['newEventAmountPutra'] = 'required|numeric|min:0';
        } else {
            $rules['newEventAmountPutri'] = 'required|numeric|min:0';
        }

        $this->validate($rules, [
            'newEventLabel.required' => 'Nama event pengurus wajib diisi.',
        ]);

        $manualIds = [];
        if ($this->newEventTargetMode === 'manual') {
            $manualIds = Person::activePengurus()
                ->whereIn('id', $this->newEventManualPersonIds)
                ->whereIn('gender', $genders)
                ->pluck('id')
                ->map('strval')
                ->all();

            if (empty($manualIds)) {
                $this->toastError('Pilih minimal satu pengurus yang sesuai unit pada mode Pilih Manual.');
                return;
            }
        }

        if ($bothGenders) {
            $amountPutra = (float) $this->newEventAmountPutra;
            $amountPutri = $this->newEventSameAmount ? $amountPutra : (float) $this->newEventAmountPutri;
        } elseif ($hasL) {
            $amountPutra = (float) $this->newEventAmountPutra;
            $amountPutri = $amountPutra;
        } else {
            $amountPutri = (float) $this->newEventAmountPutri;
            $amountPutra = $amountPutri;
        }

        $result = $billingService->createPengurusEvent(
            label:                         trim($this->newEventLabel),
            year:                          (int) $this->newEventYear,
            amountPutra:                   $amountPutra,
            amountPutri:                   $amountPutri,
            genders:                       $genders,
            dueDate:                       $this->newEventDueDate ?: null,
            targetMode:                    $this->newEventTargetMode,
            manualPersonIds:               $manualIds,
            sourceSantriConfigId:          $this->newEventSourceSantriId ?: null,
            excludePengurusOnSourceSantri: (bool) $this->newEventExcludeSourceSantri,
            createdByUserId:               (string) auth()->id(),
        );

        $this->selectedEventConfigId = $result['config']->id;
        $this->showCreateEventModal  = false;
        $this->eventSelectedBillIds  = [];
        $this->eventLastPayResult    = null;
        $this->resetPage('eventPage');

        $msg = "Event '{$result['config']->label}' dibuat dengan {$result['generated']} tagihan pengurus.";
        if (($result['cancelled_santri_duplicates'] ?? 0) > 0) {
            $msg .= " {$result['cancelled_santri_duplicates']} tagihan event santri ganda untuk pengurus otomatis dibatalkan.";
        }
        $this->toastSuccess($msg);
    }

    public function openAddEventMemberModal(): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin menambah pengurus ke event.');

        if (!$this->selectedEventConfigId) {
            $this->toastWarning('Pilih event terlebih dahulu.');
            return;
        }

        $this->resetValidation();
        $this->addEventPersonId       = '';
        $this->addEventCustomAmount   = '';
        $this->addEventIsExempt       = false;
        $this->addEventNotes          = '';
        $this->showAddEventMemberModal = true;
    }

    public function closeAddEventMemberModal(): void
    {
        $this->showAddEventMemberModal = false;
    }

    public function saveAddEventMember(BillingService $billingService): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin menambah pengurus ke event.');

        if (!$this->selectedEventConfigId) {
            return;
        }

        $this->validate([
            'addEventPersonId'     => 'required|exists:persons,id',
            'addEventCustomAmount' => 'nullable|numeric|min:0',
            'addEventNotes'        => 'nullable|string|max:255',
        ], [
            'addEventPersonId.required' => 'Pilih pengurus yang akan ditambahkan.',
        ]);

        $person = Person::findOrFail($this->addEventPersonId);
        if ($this->genderScope() && $person->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        $customAmt = (!$this->addEventIsExempt && $this->addEventCustomAmount !== '' && is_numeric($this->addEventCustomAmount))
            ? (float) $this->addEventCustomAmount
            : null;

        $bill = $billingService->addPengurusToEvent(
            configId:        $this->selectedEventConfigId,
            personId:        $person->id,
            customAmount:    $customAmt,
            isExempt:        (bool) $this->addEventIsExempt,
            notes:           trim($this->addEventNotes) ?: null,
            createdByUserId: (string) auth()->id(),
        );

        if (!$bill) {
            $this->toastWarning("{$person->name} sudah terdaftar pada event ini.");
            return;
        }

        $this->showAddEventMemberModal = false;
        $this->toastSuccess("{$person->name} berhasil ditambahkan ke event ini.");
    }

    public function toggleEventBillSelection(string $billId): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mencatat pembayaran event pengurus.');

        $billId = (string) $billId;
        if (in_array($billId, $this->eventSelectedBillIds, true)) {
            $this->eventSelectedBillIds = array_values(array_diff($this->eventSelectedBillIds, [$billId]));
            unset($this->eventCustomAmounts[$billId]);
            return;
        }

        $bill = Bill::with('person')
            ->where('id', $billId)
            ->where('bill_type', 'event_pengurus')
            ->whereIn('status', ['unpaid', 'partial'])
            ->first();

        if (!$bill) {
            return;
        }

        if ($this->genderScope() && $bill->person?->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        $this->eventSelectedBillIds[] = $billId;
    }

    public function selectAllUnpaidEventBills(array $ids): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mencatat pembayaran event pengurus.');

        $ids = array_values(array_unique(array_map('strval', $ids)));
        if (empty($ids)) {
            return;
        }

        $allSelected = count(array_intersect($ids, $this->eventSelectedBillIds)) === count($ids);
        if ($allSelected) {
            $this->eventSelectedBillIds = array_values(array_diff($this->eventSelectedBillIds, $ids));
        } else {
            $this->eventSelectedBillIds = array_values(array_unique(array_merge($this->eventSelectedBillIds, $ids)));
        }
    }

    public function clearEventSelection(): void
    {
        $this->eventSelectedBillIds = [];
        $this->eventCustomAmounts   = [];
    }

    public function openEventPayConfirmModal(): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mencatat pembayaran event pengurus.');

        if (empty($this->eventSelectedBillIds)) {
            $this->toastWarning('Centang minimal satu tagihan event terlebih dahulu.');
            return;
        }

        $this->showEventPayConfirmModal = true;
    }

    public function closeEventPayConfirmModal(): void
    {
        $this->showEventPayConfirmModal = false;
    }

    public function processEventKolektifPayment(BillingService $billingService): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mencatat pembayaran event pengurus.');

        $this->validate([
            'eventPayMethod' => 'required|in:cash,transfer',
            'eventPayNotes'  => 'nullable|string|max:255',
        ]);

        if (empty($this->eventSelectedBillIds)) {
            $this->toastError('Tidak ada tagihan event yang dicentang.');
            return;
        }

        $scope = $this->genderScope();

        $selectedBills = Bill::with(['person', 'config'])
            ->where('bill_type', 'event_pengurus')
            ->whereIn('id', $this->eventSelectedBillIds)
            ->whereIn('status', ['unpaid', 'partial'])
            ->when($scope, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
            ->get();

        if ($selectedBills->isEmpty()) {
            $this->showEventPayConfirmModal = false;
            $this->eventSelectedBillIds     = [];
            $this->toastError('Tagihan event yang dipilih sudah lunas atau tidak valid.');
            return;
        }

        $groupedByPerson = $selectedBills->groupBy('person_id');
        $totalAmount = 0.0;
        $totalBills  = 0;
        $receipts    = [];

        try {
            DB::transaction(function () use ($groupedByPerson, $billingService, &$totalAmount, &$totalBills, &$receipts) {
                foreach ($groupedByPerson as $personId => $personBills) {
                    $receiptNo = $billingService->generateReceiptNumber();
                    $groupId   = (string) Str::uuid();
                    $personSum = 0.0;

                    foreach ($personBills as $bill) {
                        $remaining = max(0.0, (float) $bill->amount - (float) $bill->amount_paid);
                        if ($remaining <= 0) {
                            continue;
                        }

                        $custom = $this->eventCustomAmounts[$bill->id] ?? null;
                        $amountToPay = ($custom !== null && $custom !== '' && is_numeric($custom) && (float) $custom > 0)
                            ? min($remaining, (float) $custom)
                            : $remaining;

                        $eventName = $bill->config?->label ?? 'Event Pengurus';
                        $billingService->recordPayment(
                            billId:                   $bill->id,
                            amount:                   $amountToPay,
                            method:                   $this->eventPayMethod,
                            notes:                    $this->eventPayNotes ?: "Setoran Kolektif {$eventName}",
                            loggedByUserId:           (string) auth()->id(),
                            receiptNo:                $receiptNo,
                            paymentGroupId:           $groupId,
                            tenderedAmount:           null,
                            changeAmount:             0.0,
                            triggerGroupNotification: false,
                        );

                        $personSum   += $amountToPay;
                        $totalAmount += $amountToPay;
                        $totalBills++;
                    }

                    if ($personSum > 0) {
                        $receipts[] = [
                            'person_name' => $personBills->first()?->person?->name ?? '-',
                            'receipt_no'  => $receiptNo,
                            'count'       => $personBills->count(),
                            'amount'      => $personSum,
                        ];
                    }
                }
            });

            $this->showEventPayConfirmModal = false;
            $this->eventSelectedBillIds     = [];
            $this->eventCustomAmounts       = [];
            $this->eventPayNotes            = '';
            $this->eventLastPayResult       = [
                'count_bills'   => $totalBills,
                'count_persons' => count($receipts),
                'total_amount'  => $totalAmount,
                'method'        => strtoupper($this->eventPayMethod),
                'receipts'      => $receipts,
            ];

            $this->toastSuccess("Setoran event kolektif berhasil: {$totalBills} tagihan (" . count($receipts) . " pengurus) senilai Rp " . number_format($totalAmount, 0, ',', '.') . " dicatat.");
        } catch (\Throwable $e) {
            $this->toastError('Gagal memproses setoran event: ' . $e->getMessage());
        }
    }

    public function openEventBulkDeleteModal(string $mode = 'event_all_unpaid'): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin menghapus tagihan event.');

        if (!$this->selectedEventConfigId) {
            $this->toastWarning('Pilih event terlebih dahulu.');
            return;
        }

        $scope           = $this->genderScope();
        $effectiveGender = $scope ?: $this->eventGenderFilter;
        $eventCfg        = BillingConfiguration::forPengurus()->where('type', 'event_pengurus')->find($this->selectedEventConfigId);

        if (!$eventCfg) {
            return;
        }

        if ($mode === 'event_selected') {
            if (empty($this->eventSelectedBillIds)) {
                $this->toastWarning('Centang minimal satu tagihan event terlebih dahulu.');
                return;
            }
            $baseQuery = Bill::where('bill_type', 'event_pengurus')
                ->where('billing_config_id', $eventCfg->id)
                ->whereIn('id', $this->eventSelectedBillIds)
                ->when($scope, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)));
        } else {
            $baseQuery = Bill::where('bill_type', 'event_pengurus')
                ->where('billing_config_id', $eventCfg->id)
                ->when($effectiveGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                ->when($this->eventStatusFilter !== '', fn($q) => $q->where('status', $this->eventStatusFilter))
                ->when(trim($this->eventSearch) !== '', fn($q) => $q->whereHas('person', fn($pq) => $pq->where('name', 'like', '%' . trim($this->eventSearch) . '%')));
        }

        $deletableQuery = (clone $baseQuery)
            ->where('amount_paid', '<=', 0)
            ->whereDoesntHave('payments');

        $totalCount     = (clone $baseQuery)->count();
        $deletableCount = (clone $deletableQuery)->count();
        $deletableSum   = (float) (clone $deletableQuery)->sum('amount');

        if ($deletableCount === 0) {
            $this->toastWarning('Tidak ada tagihan event belum dibayar yang dapat dihapus.');
            return;
        }

        $this->bulkDeleteMode = $mode;
        $this->bulkDeletePreview = [
            'label'           => $mode === 'event_selected'
                ? "{$deletableCount} tagihan terpilih pada {$eventCfg->label}"
                : "Semua tagihan belum dibayar pada {$eventCfg->label}",
            'deletable_count' => $deletableCount,
            'protected_count' => max(0, $totalCount - $deletableCount),
            'total_amount'    => $deletableSum,
        ];
        $this->showBulkDeleteModal = true;
    }

    protected function loadTariffFields(BillingService $billingService): void
    {
        $actorId = auth()->id() ?: User::value('id');
        if (!$actorId) {
            return;
        }

        $configs = $billingService->ensurePengurusTariffConfigs($actorId);
        $this->tariffAmountPutra = (float) $configs['L']->amount;
        $this->tariffDueDayPutra = (int) ($configs['L']->due_day_value ?: 10);
        $this->tariffAmountPutri = (float) $configs['P']->amount;
        $this->tariffDueDayPutri = (int) ($configs['P']->due_day_value ?: 10);
    }

    // -------------------------------------------------------------------------
    // Tab 1: Kasir & Tagihan Pengurus
    // -------------------------------------------------------------------------

    public function updatingKasirSearch(): void
    {
        $this->resetPage('kasirPage');
    }

    public function selectPengurus(string $personId): void
    {
        $person = Person::find($personId);
        if (!$person) {
            return;
        }

        if ($this->genderScope() && $person->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        $this->selectedPersonId = $person->id;
        $this->customAmounts    = [];
        $this->payNotes         = '';
        $this->showKasirConfirmModal = false;
        $this->kasirConfirmSummary   = [];
        $this->lastReceiptNo    = null;
        $this->lastReceiptSummary = null;

        // Auto-select unpaid pengurus monthly bills (atau event pengurus jika bulanan sudah lunas)
        $unpaidMonthlyIds = Bill::where('person_id', $person->id)
            ->where('bill_type', 'syahriah_pengurus')
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderBy('period_year')
            ->orderBy('period_month')
            ->pluck('id')
            ->map('strval')
            ->toArray();

        if (!empty($unpaidMonthlyIds)) {
            $this->selectedBillIds = $unpaidMonthlyIds;
        } else {
            $this->selectedBillIds = Bill::where('person_id', $person->id)
                ->where('bill_type', 'event_pengurus')
                ->whereIn('status', ['unpaid', 'partial'])
                ->orderByDesc('created_at')
                ->pluck('id')
                ->map('strval')
                ->toArray();
        }
    }

    public function toggleBillSelection(string $billId): void
    {
        $billId = (string) $billId;
        $isSelected = in_array($billId, $this->selectedBillIds, true);

        $bill = $this->selectedPersonId
            ? Bill::where('id', $billId)->where('person_id', $this->selectedPersonId)->first()
            : null;

        // Auto-FIFO pintar khusus tagihan syahriah_pengurus
        if ($bill && $bill->bill_type === 'syahriah_pengurus') {
            $orderedUnpaidIds = Bill::where('person_id', $this->selectedPersonId)
                ->where('bill_type', 'syahriah_pengurus')
                ->whereIn('status', ['unpaid', 'partial'])
                ->orderBy('period_year')
                ->orderBy('period_month')
                ->pluck('id')
                ->map('strval')
                ->values()
                ->all();

            $idx = array_search($billId, $orderedUnpaidIds, true);
            if ($idx !== false) {
                if ($isSelected) {
                    // Lepas bulan ini dan semua bulan setelahnya
                    $toRemove = array_slice($orderedUnpaidIds, $idx);
                    $this->selectedBillIds = array_values(array_diff($this->selectedBillIds, $toRemove));
                    foreach ($toRemove as $remId) {
                        unset($this->customAmounts[$remId]);
                    }
                } else {
                    // Centang bulan ini beserta seluruh bulan lebih lama yang belum lunas
                    $toAdd = array_slice($orderedUnpaidIds, 0, $idx + 1);
                    $beforeCount = count($this->selectedBillIds);
                    $this->selectedBillIds = array_values(array_unique(array_merge($this->selectedBillIds, $toAdd)));
                    $addedCount = count($this->selectedBillIds) - $beforeCount;

                    // Pastikan bulan-bulan sebelum bulan terakhir tidak punya nominal parsial yang menggantung
                    foreach (array_slice($toAdd, 0, -1) as $earlierId) {
                        unset($this->customAmounts[$earlierId]);
                    }

                    if ($addedCount > 1) {
                        $this->toastInfo("Auto-FIFO: {$addedCount} bulan hingga periode ini otomatis dicentang berurutan.");
                    }
                }
                return;
            }
        }

        // Tagihan event_pengurus & tunggakan lama eks-santri: toggle bebas (independen dari FIFO bulanan)
        if ($isSelected) {
            $this->selectedBillIds = array_values(array_diff($this->selectedBillIds, [$billId]));
            unset($this->customAmounts[$billId]);
        } else {
            $this->selectedBillIds[] = $billId;
        }
    }

    public function openKasirConfirmModal(): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mencatat pembayaran syahriah pengurus.');

        if (!$this->selectedPersonId) {
            $this->toastError('Pilih pengurus terlebih dahulu.');
            return;
        }

        if (empty($this->selectedBillIds)) {
            $this->toastError('Pilih minimal satu tagihan untuk dibayar.');
            return;
        }

        $person = Person::findOrFail($this->selectedPersonId);
        if ($this->genderScope() && $person->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        $this->validate([
            'payMethod' => 'required|in:cash,transfer',
            'payNotes'  => 'nullable|string|max:255',
        ]);

        $bills = Bill::with('config')
            ->where('person_id', $person->id)
            ->whereIn('id', $this->selectedBillIds)
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderBy('period_year')
            ->orderBy('period_month')
            ->get();

        if ($bills->isEmpty()) {
            $this->toastError('Tagihan yang dipilih sudah lunas atau tidak valid.');
            return;
        }

        // Validasi FIFO sebelum membuka modal konfirmasi
        $selectedPengurusBills = $bills->where('bill_type', 'syahriah_pengurus')->values();
        if ($selectedPengurusBills->isNotEmpty()) {
            $allUnpaidOrderedIds = Bill::where('person_id', $person->id)
                ->where('bill_type', 'syahriah_pengurus')
                ->whereIn('status', ['unpaid', 'partial'])
                ->orderBy('period_year')
                ->orderBy('period_month')
                ->pluck('id')
                ->map('strval')
                ->all();

            $selectedIds    = $selectedPengurusBills->pluck('id')->map('strval')->values()->all();
            $expectedPrefix = array_slice($allUnpaidOrderedIds, 0, count($selectedIds));

            if ($selectedIds !== $expectedPrefix) {
                $this->toastError('Pembayaran Syahriah Pengurus wajib berurutan mulai dari bulan tunggakan paling lama (FIFO).');
                return;
            }

            if ($selectedPengurusBills->count() > 1) {
                foreach ($selectedPengurusBills->slice(0, -1) as $earlierBill) {
                    $rem = max(0.0, (float) $earlierBill->amount - (float) $earlierBill->amount_paid);
                    $custom = $this->customAmounts[$earlierBill->id] ?? null;
                    if ($custom !== null && $custom !== '' && is_numeric($custom) && (float) $custom < $rem) {
                        $this->toastError("Wajib FIFO: bulan {$earlierBill->period_formatted} harus dilunasi penuh terlebih dahulu sebelum membayar bulan setelahnya.");
                        return;
                    }
                }
            }
        }

        $items = [];
        $totalAmount = 0.0;
        foreach ($bills as $bill) {
            $remaining = max(0.0, (float) $bill->amount - (float) $bill->amount_paid);
            if ($remaining <= 0) {
                continue;
            }
            $custom = $this->customAmounts[$bill->id] ?? null;
            $amountToPay = ($custom !== null && $custom !== '' && is_numeric($custom) && (float) $custom > 0)
                ? min($remaining, (float) $custom)
                : $remaining;

            $items[] = [
                'label'      => $bill->bill_type === 'syahriah_pengurus'
                    ? 'Syahriah Pengurus — ' . $bill->period_formatted
                    : ($bill->bill_type === 'event_pengurus'
                        ? ($bill->config?->label ?? 'Event Pengurus') . ($bill->period_year ? ' (' . $bill->period_year . ')' : '')
                        : ($bill->config?->label ?? ucwords(str_replace('_', ' ', $bill->bill_type))) . ' — ' . $bill->period_formatted),
                'amount'     => $amountToPay,
                'is_partial' => $amountToPay < $remaining,
            ];
            $totalAmount += $amountToPay;
        }

        $this->kasirConfirmSummary = [
            'person_name'  => $person->name,
            'gender_label' => $person->gender === 'L' ? 'Pengurus Putra' : 'Pengurus Putri',
            'method_label' => $this->payMethod === 'transfer' ? 'Transfer Bank' : 'Tunai (Kasir)',
            'notes'        => $this->payNotes ?: 'Pembayaran Syahriah Pengurus',
            'items'        => $items,
            'total_amount' => $totalAmount,
            'count'        => count($items),
        ];

        $this->showKasirConfirmModal = true;
    }

    public function closeKasirConfirmModal(): void
    {
        $this->showKasirConfirmModal = false;
    }

    public function processPayment(BillingService $billingService): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mencatat pembayaran syahriah pengurus.');

        if (!$this->selectedPersonId) {
            $this->toastError('Pilih pengurus terlebih dahulu.');
            return;
        }

        if (empty($this->selectedBillIds)) {
            $this->toastError('Pilih minimal satu tagihan untuk dibayar.');
            return;
        }

        $person = Person::findOrFail($this->selectedPersonId);
        if ($this->genderScope() && $person->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        $this->validate([
            'payMethod' => 'required|in:cash,transfer',
            'payNotes'  => 'nullable|string|max:255',
        ]);

        $bills = Bill::where('person_id', $person->id)
            ->whereIn('id', $this->selectedBillIds)
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderBy('period_year')
            ->orderBy('period_month')
            ->get();

        if ($bills->isEmpty()) {
            $this->toastError('Tagihan yang dipilih sudah lunas atau tidak valid.');
            return;
        }

        // Konsistensi FIFO untuk tagihan syahriah_pengurus di Kasir Detail
        $selectedPengurusBills = $bills->where('bill_type', 'syahriah_pengurus')->values();
        if ($selectedPengurusBills->isNotEmpty()) {
            $allUnpaidOrderedIds = Bill::where('person_id', $person->id)
                ->where('bill_type', 'syahriah_pengurus')
                ->whereIn('status', ['unpaid', 'partial'])
                ->orderBy('period_year')
                ->orderBy('period_month')
                ->pluck('id')
                ->map('strval')
                ->all();

            $selectedIds    = $selectedPengurusBills->pluck('id')->map('strval')->values()->all();
            $expectedPrefix = array_slice($allUnpaidOrderedIds, 0, count($selectedIds));

            if ($selectedIds !== $expectedPrefix) {
                $this->toastError('Pembayaran Syahriah Pengurus wajib berurutan mulai dari bulan tunggakan paling lama (FIFO).');
                return;
            }

            // Pastikan bulan lebih lama dibayar lunas jika memilih beberapa bulan sekaligus
            if ($selectedPengurusBills->count() > 1) {
                foreach ($selectedPengurusBills->slice(0, -1) as $earlierBill) {
                    $rem = max(0.0, (float) $earlierBill->amount - (float) $earlierBill->amount_paid);
                    $custom = $this->customAmounts[$earlierBill->id] ?? null;
                    if ($custom !== null && $custom !== '' && is_numeric($custom) && (float) $custom < $rem) {
                        $this->toastError("Wajib FIFO: bulan {$earlierBill->period_formatted} harus dilunasi penuh terlebih dahulu sebelum membayar bulan setelahnya.");
                        return;
                    }
                }
            }
        }

        $receiptNo = $billingService->generateReceiptNumber();
        $groupId   = (string) Str::uuid();
        $totalPaid = 0.0;
        $paidCount = 0;

        try {
            foreach ($bills as $bill) {
                $remaining = max(0.0, (float) $bill->amount - (float) $bill->amount_paid);
                if ($remaining <= 0) {
                    continue;
                }

                $custom = $this->customAmounts[$bill->id] ?? null;
                $amountToPay = ($custom !== null && $custom !== '' && is_numeric($custom) && (float) $custom > 0)
                    ? min($remaining, (float) $custom)
                    : $remaining;

                $billingService->recordPayment(
                    billId:                   $bill->id,
                    amount:                   $amountToPay,
                    method:                   $this->payMethod,
                    notes:                    $this->payNotes ?: 'Pembayaran Syahriah Pengurus',
                    loggedByUserId:           (string) auth()->id(),
                    receiptNo:                $receiptNo,
                    paymentGroupId:           $groupId,
                    tenderedAmount:           null,
                    changeAmount:             0.0,
                    triggerGroupNotification: false,
                );

                $totalPaid += $amountToPay;
                $paidCount++;
            }

            $this->lastReceiptNo = $receiptNo;
            $this->lastReceiptSummary = [
                'person_name' => $person->name,
                'receipt_no'  => $receiptNo,
                'total_paid'  => $totalPaid,
                'count'       => $paidCount,
                'method'      => strtoupper($this->payMethod),
            ];

            $this->showKasirConfirmModal = false;
            $this->kasirConfirmSummary   = [];
            $this->customAmounts = [];
            $this->payNotes      = '';
            $this->selectedBillIds = Bill::where('person_id', $person->id)
                ->where('bill_type', 'syahriah_pengurus')
                ->whereIn('status', ['unpaid', 'partial'])
                ->pluck('id')
                ->map('strval')
                ->toArray();

            $this->toastSuccess("Pembayaran {$paidCount} tagihan sebesar Rp " . number_format($totalPaid, 0, ',', '.') . " berhasil dicatat (No. {$receiptNo}).");
        } catch (\Throwable $e) {
            $this->toastError('Gagal mencatat pembayaran: ' . $e->getMessage());
        }
    }

    // -------------------------------------------------------------------------
    // Tab 2: Tarif & Generate Bulanan
    // -------------------------------------------------------------------------

    public function saveTariff(string $gender, BillingService $billingService): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mengubah tarif syahriah pengurus.');

        $gender = strtoupper($gender) === 'P' ? 'P' : 'L';
        if ($this->genderScope() && $this->genderScope() !== $gender) {
            abort(403, 'Anda hanya dapat mengubah tarif sesuai cakupan gender Anda.');
        }

        if ($gender === 'L') {
            $this->validate([
                'tariffAmountPutra' => 'required|numeric|min:0',
                'tariffDueDayPutra' => 'required|integer|min:1|max:28',
            ]);
            $amount = (float) $this->tariffAmountPutra;
            $dueDay = (int) $this->tariffDueDayPutra;
        } else {
            $this->validate([
                'tariffAmountPutri' => 'required|numeric|min:0',
                'tariffDueDayPutri' => 'required|integer|min:1|max:28',
            ]);
            $amount = (float) $this->tariffAmountPutri;
            $dueDay = (int) $this->tariffDueDayPutri;
        }

        $config = $billingService->getPengurusTariffConfigForGender($gender, (string) auth()->id(), true);
        $config->update([
            'amount'        => $amount,
            'due_day_value' => $dueDay,
            'is_active'     => true,
        ]);

        $label = $gender === 'L' ? 'Putra' : 'Putri';
        $this->toastSuccess("Tarif Syahriah Pengurus {$label} diperbarui menjadi Rp " . number_format($amount, 0, ',', '.') . "/bulan.");
    }

    public function updatedGenMonth(): void
    {
        if ($this->genMonthEnd < $this->genMonth) {
            $this->genMonthEnd = $this->genMonth;
        }
    }

    public function setGenPreset(string $preset): void
    {
        $nowMonth = (int) now()->month;
        match ($preset) {
            'this_month' => [$this->genMonth, $this->genMonthEnd] = [$nowMonth, $nowMonth],
            'sem1'       => [$this->genMonth, $this->genMonthEnd] = [1, 6],
            'sem2'       => [$this->genMonth, $this->genMonthEnd] = [7, 12],
            'full_year'  => [$this->genMonth, $this->genMonthEnd] = [1, 12],
            default      => null,
        };
    }

    public function updatedRekapMonth(): void
    {
        if ($this->rekapMonthEnd < $this->rekapMonth) {
            $this->rekapMonthEnd = $this->rekapMonth;
        }
        $this->selectedRekapBillIds = [];
        $this->resetPage('rekapPage');
    }

    public function updatedRekapMonthEnd(): void
    {
        if ($this->rekapMonthEnd < $this->rekapMonth) {
            $this->rekapMonth = $this->rekapMonthEnd;
        }
        $this->selectedRekapBillIds = [];
        $this->resetPage('rekapPage');
    }

    public function updatedRekapYear(): void
    {
        $this->selectedRekapBillIds = [];
        $this->resetPage('rekapPage');
    }

    public function updatedRekapGenderFilter(): void
    {
        $this->selectedRekapBillIds = [];
        $this->resetPage('rekapPage');
    }

    public function updatedRekapStatusFilter(): void
    {
        $this->selectedRekapBillIds = [];
        $this->resetPage('rekapPage');
    }

    public function updatedRekapSearch(): void
    {
        $this->selectedRekapBillIds = [];
        $this->resetPage('rekapPage');
    }

    public function resetRekapFilters(): void
    {
        $now = now();
        $scope = $this->genderScope();

        $this->rekapMonth           = (int) $now->month;
        $this->rekapMonthEnd        = (int) $now->month;
        $this->rekapYear            = (int) $now->year;
        $this->rekapGenderFilter    = $scope !== null ? $scope : '';
        $this->rekapStatusFilter    = '';
        $this->rekapSearch          = '';
        $this->selectedRekapBillIds = [];
        $this->resetPage('rekapPage');
    }

    public function generatePengurusBills(BillingService $billingService): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin meng-generate tagihan pengurus.');

        $this->validate([
            'genMonth'    => 'required|integer|min:1|max:12',
            'genMonthEnd' => 'required|integer|min:1|max:12',
            'genYear'     => 'required|integer|min:2020|max:2100',
        ]);

        if ($this->genMonthEnd < $this->genMonth) {
            $this->toastError('Bulan akhir tidak boleh lebih awal dari bulan awal.');
            return;
        }

        $scope = $this->genderScope();
        $genders = $scope
            ? [$scope]
            : ($this->genGender === 'all' ? ['L', 'P'] : [$this->genGender]);

        $totalGenerated = 0;
        $totalSkipped   = 0;

        foreach ($genders as $g) {
            $cfg = $billingService->getPengurusTariffConfigForGender($g, (string) auth()->id(), true);
            if (!$cfg || !$cfg->is_active) {
                continue;
            }

            for ($m = (int) $this->genMonth; $m <= (int) $this->genMonthEnd; $m++) {
                $result = $billingService->generateBillsFromConfig(
                    $cfg->id,
                    $m,
                    (int) $this->genYear,
                    (string) auth()->id()
                );

                $totalGenerated += (int) ($result['generated'] ?? 0);
                $totalSkipped   += (int) ($result['skipped'] ?? 0);
            }
        }

        $this->rekapMonth           = (int) $this->genMonth;
        $this->rekapMonthEnd        = (int) $this->genMonthEnd;
        $this->rekapYear            = (int) $this->genYear;
        $this->selectedRekapBillIds = [];

        $monthCount = ((int) $this->genMonthEnd - (int) $this->genMonth) + 1;
        $this->toastSuccess("Generate {$monthCount} bulan selesai: {$totalGenerated} tagihan pengurus baru dibuat, {$totalSkipped} sudah ada/dilewati.");
    }

    public function toggleRekapBillSelection(string $billId): void
    {
        $billId = (string) $billId;
        if (in_array($billId, $this->selectedRekapBillIds, true)) {
            $this->selectedRekapBillIds = array_values(array_diff($this->selectedRekapBillIds, [$billId]));
        } else {
            $this->selectedRekapBillIds[] = $billId;
        }
    }

    public function selectAllDeletableOnPage(array $deletableIds): void
    {
        $deletableIds = array_values(array_unique(array_map('strval', $deletableIds)));
        if (empty($deletableIds)) {
            return;
        }

        $allSelected = count(array_intersect($deletableIds, $this->selectedRekapBillIds)) === count($deletableIds);
        if ($allSelected) {
            $this->selectedRekapBillIds = array_values(array_diff($this->selectedRekapBillIds, $deletableIds));
        } else {
            $this->selectedRekapBillIds = array_values(array_unique(array_merge($this->selectedRekapBillIds, $deletableIds)));
        }
    }

    public function clearRekapSelection(): void
    {
        $this->selectedRekapBillIds = [];
    }

    public function openBulkDeleteSelectedModal(): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin menghapus tagihan.');

        if (empty($this->selectedRekapBillIds)) {
            $this->toastWarning('Centang minimal satu tagihan yang belum dibayar terlebih dahulu.');
            return;
        }

        $scope = $this->genderScope();
        $selectedQuery = Bill::where('bill_type', 'syahriah_pengurus')
            ->whereIn('id', $this->selectedRekapBillIds)
            ->when($scope, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)));

        $deletableQuery = (clone $selectedQuery)
            ->where('amount_paid', '<=', 0)
            ->whereDoesntHave('payments');

        $totalSelected  = (clone $selectedQuery)->count();
        $deletableCount = (clone $deletableQuery)->count();
        $deletableSum   = (float) (clone $deletableQuery)->sum('amount');

        if ($deletableCount === 0) {
            $this->toastError('Tidak ada tagihan yang dapat dihapus (semua tagihan terpilih sudah memiliki pembayaran).');
            return;
        }

        $this->bulkDeleteMode = 'selected';
        $this->bulkDeletePreview = [
            'label'           => "{$deletableCount} tagihan terpilih",
            'deletable_count' => $deletableCount,
            'protected_count' => max(0, $totalSelected - $deletableCount),
            'total_amount'    => $deletableSum,
        ];
        $this->showBulkDeleteModal = true;
    }

    public function openBatchDeletePeriodModal(): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin menghapus tagihan.');

        $scope           = $this->genderScope();
        $effectiveGender = $scope ?: $this->rekapGenderFilter;
        $startM          = min($this->rekapMonth, $this->rekapMonthEnd);
        $endM            = max($this->rekapMonth, $this->rekapMonthEnd);

        $periodQuery = Bill::where('bill_type', 'syahriah_pengurus')
            ->where('period_year', $this->rekapYear)
            ->whereBetween('period_month', [$startM, $endM])
            ->when($effectiveGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
            ->when($this->rekapStatusFilter !== '', fn($q) => $q->where('status', $this->rekapStatusFilter))
            ->when(trim($this->rekapSearch) !== '', fn($q) => $q->whereHas('person', fn($pq) => $pq->where('name', 'like', '%' . trim($this->rekapSearch) . '%')));

        $deletableQuery = (clone $periodQuery)
            ->where('amount_paid', '<=', 0)
            ->whereDoesntHave('payments');

        $totalInPeriod  = (clone $periodQuery)->count();
        $deletableCount = (clone $deletableQuery)->count();
        $deletableSum   = (float) (clone $deletableQuery)->sum('amount');

        if ($deletableCount === 0) {
            $this->toastWarning('Tidak ada tagihan belum dibayar yang dapat dihapus pada periode/filter ini.');
            return;
        }

        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $rangeLabel = $startM === $endM
            ? "{$months[$startM]} {$this->rekapYear}"
            : "{$months[$startM]}–{$months[$endM]} {$this->rekapYear}";
        $unitLabel = $effectiveGender === 'L' ? ' (Putra)' : ($effectiveGender === 'P' ? ' (Putri)' : ' (Putra & Putri)');

        $this->bulkDeleteMode = 'batch';
        $this->bulkDeletePreview = [
            'label'           => "Periode {$rangeLabel}{$unitLabel}",
            'deletable_count' => $deletableCount,
            'protected_count' => max(0, $totalInPeriod - $deletableCount),
            'total_amount'    => $deletableSum,
        ];
        $this->showBulkDeleteModal = true;
    }

    public function closeBulkDeleteModal(): void
    {
        $this->showBulkDeleteModal = false;
    }

    public function executeBulkDelete(): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin menghapus tagihan.');

        $scope = $this->genderScope();

        $deletedCount = DB::transaction(function () use ($scope) {
            if ($this->bulkDeleteMode === 'selected') {
                $query = Bill::where('bill_type', 'syahriah_pengurus')
                    ->whereIn('id', $this->selectedRekapBillIds)
                    ->when($scope, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)));
            } elseif ($this->bulkDeleteMode === 'event_selected') {
                $query = Bill::where('bill_type', 'event_pengurus')
                    ->where('billing_config_id', $this->selectedEventConfigId)
                    ->whereIn('id', $this->eventSelectedBillIds)
                    ->when($scope, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)));
            } elseif ($this->bulkDeleteMode === 'event_all_unpaid') {
                $effectiveGender = $scope ?: $this->eventGenderFilter;
                $query = Bill::where('bill_type', 'event_pengurus')
                    ->where('billing_config_id', $this->selectedEventConfigId)
                    ->when($effectiveGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                    ->when($this->eventStatusFilter !== '', fn($q) => $q->where('status', $this->eventStatusFilter))
                    ->when(trim($this->eventSearch) !== '', fn($q) => $q->whereHas('person', fn($pq) => $pq->where('name', 'like', '%' . trim($this->eventSearch) . '%')));
            } else {
                $effectiveGender = $scope ?: $this->rekapGenderFilter;
                $startM          = min($this->rekapMonth, $this->rekapMonthEnd);
                $endM            = max($this->rekapMonth, $this->rekapMonthEnd);

                $query = Bill::where('bill_type', 'syahriah_pengurus')
                    ->where('period_year', $this->rekapYear)
                    ->whereBetween('period_month', [$startM, $endM])
                    ->when($effectiveGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                    ->when($this->rekapStatusFilter !== '', fn($q) => $q->where('status', $this->rekapStatusFilter))
                    ->when(trim($this->rekapSearch) !== '', fn($q) => $q->whereHas('person', fn($pq) => $pq->where('name', 'like', '%' . trim($this->rekapSearch) . '%')));
            }

            // HARD GUARD: Hanya hapus tagihan yang benar-benar belum ada pembayaran
            $safeBills = $query
                ->where('amount_paid', '<=', 0)
                ->whereDoesntHave('payments')
                ->get();

            $count = $safeBills->count();
            foreach ($safeBills as $b) {
                $b->delete();
            }

            return $count;
        });

        $protected = (int) ($this->bulkDeletePreview['protected_count'] ?? 0);
        $this->showBulkDeleteModal  = false;
        $this->selectedRekapBillIds = [];
        $this->eventSelectedBillIds = [];
        $this->resetPage('rekapPage');
        $this->resetPage('eventPage');

        $msg = "{$deletedCount} tagihan belum dibayar berhasil dihapus.";
        if ($protected > 0) {
            $msg .= " ({$protected} tagihan yang sudah ada pembayaran tetap dilindungi.)";
        }
        $this->toastSuccess($msg);
    }

    public function deleteUnpaidBill(string $billId): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin menghapus tagihan.');

        $bill = Bill::where('id', $billId)
            ->pengurusBills()
            ->first();

        if (!$bill) {
            $this->toastError('Tagihan tidak ditemukan.');
            return;
        }

        if ($this->genderScope() && $bill->person?->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        if ((float) $bill->amount_paid > 0 || $bill->payments()->exists()) {
            $this->toastError('Tagihan yang sudah memiliki pembayaran tidak dapat dihapus.');
            return;
        }

        $bill->delete();
        $this->toastSuccess('Tagihan belum dibayar berhasil dihapus.');
    }

    // -------------------------------------------------------------------------
    // Kelola Tagihan & Pembayaran (Edit Nominal, Edit Pembayaran, Void, Hapus)
    // -------------------------------------------------------------------------

    public function openManageBillModal(string $billId): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mengelola tagihan pengurus.');

        $bill = Bill::with(['person', 'config', 'payments.logger'])
            ->where('id', $billId)
            ->pengurusBills()
            ->first();

        if (!$bill) {
            $this->toastError('Tagihan tidak ditemukan.');
            return;
        }

        if ($this->genderScope() && $bill->person?->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        $this->resetValidation();
        $this->manageBillId      = $bill->id;
        $this->editBillAmount    = (float) $bill->amount;
        $this->editBillStatus    = $bill->status === 'exempt' ? 'exempt' : 'unpaid';
        $this->editBillNotes     = (string) ($bill->notes ?? '');
        $this->editingPaymentId  = null;
        $this->voidingPaymentId  = null;
        $this->voidReason        = '';
        $this->showManageBillModal = true;
    }

    public function closeManageBillModal(): void
    {
        $this->showManageBillModal = false;
        $this->manageBillId        = null;
        $this->editingPaymentId    = null;
        $this->voidingPaymentId    = null;
        $this->voidReason          = '';
    }

    public function saveBillEdit(): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mengedit tagihan pengurus.');

        if (!$this->manageBillId) {
            return;
        }

        $bill = Bill::with(['person', 'config', 'payments'])
            ->where('id', $this->manageBillId)
            ->pengurusBills()
            ->firstOrFail();

        if ($this->genderScope() && $bill->person?->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        $this->validate([
            'editBillAmount' => 'required|numeric|min:0',
            'editBillStatus' => 'required|in:unpaid,exempt',
            'editBillNotes'  => 'nullable|string|max:255',
        ]);

        $newAmount   = (float) $this->editBillAmount;
        $hasPayments = $bill->payments->isNotEmpty() || (float) $bill->amount_paid > 0;

        if ($hasPayments) {
            if ($this->editBillStatus === 'exempt') {
                $this->toastError('Tagihan sudah memiliki pembayaran. Batalkan (Void) pembayarannya terlebih dahulu sebelum mengubah status menjadi Bebas.');
                return;
            }
            if ($newAmount < (float) $bill->amount_paid) {
                $this->toastError('Nominal tagihan tidak boleh lebih kecil dari jumlah yang sudah terbayar (Rp ' . number_format((float) $bill->amount_paid, 0, ',', '.') . '). Edit atau batalkan pembayarannya terlebih dahulu.');
                return;
            }
        }

        $oldAmount = (float) $bill->amount;
        $oldStatus = $bill->status;

        DB::transaction(function () use ($bill, $newAmount, $hasPayments) {
            $bill->notes = trim($this->editBillNotes) ?: null;

            if (!$hasPayments && $this->editBillStatus === 'exempt') {
                $bill->amount = 0.00;
                $bill->status = 'exempt';
                $bill->save();
            } else {
                $bill->amount = $newAmount;
                if (!$hasPayments && $bill->status === 'exempt') {
                    $bill->status = $newAmount > 0 ? 'unpaid' : 'paid';
                }
                $bill->save();
                $bill->recalculateStatus();
            }
        });

        $billLabel = $bill->bill_type === 'event_pengurus'
            ? ($bill->config?->label ?? 'Event Pengurus')
            : $bill->period_formatted;

        activity('keuangan')
            ->performedOn($bill)
            ->causedBy(auth()->user())
            ->log("Mengubah tagihan pengurus '{$bill->person?->name}' ({$billLabel}): nominal Rp " . number_format($oldAmount, 0, ',', '.') . " → Rp " . number_format((float)$bill->fresh()->amount, 0, ',', '.') . ", status {$oldStatus} → {$bill->fresh()->status}.");

        $this->editBillAmount = (float) $bill->fresh()->amount;
        $this->toastSuccess('Perubahan tagihan berhasil disimpan.');
    }

    public function startEditPayment(string $paymentId): void
    {
        $payment = BillPayment::with('bill.person')->find($paymentId);
        if (!$payment || !$payment->bill?->isPengurusBill()) {
            $this->toastError('Data pembayaran tidak ditemukan.');
            return;
        }

        if ($this->genderScope() && $payment->bill->person?->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        abort_unless($this->canVoidOrEditPayment($payment), 403, 'Anda tidak memiliki izin mengedit pembayaran ini.');

        $this->voidingPaymentId  = null;
        $this->editingPaymentId  = $payment->id;
        $this->editPaymentAmount = (float) $payment->amount_paid;
        $this->editPaymentMethod = in_array(strtolower((string)$payment->payment_method), ['cash', 'transfer'], true)
            ? strtolower((string)$payment->payment_method)
            : 'cash';
        $this->editPaymentDate   = $payment->payment_date ? $payment->payment_date->format('Y-m-d') : now()->toDateString();
        $this->editPaymentNotes  = (string) ($payment->notes ?? '');
    }

    public function cancelEditPayment(): void
    {
        $this->editingPaymentId = null;
    }

    public function savePaymentEdit(): void
    {
        if (!$this->editingPaymentId) {
            return;
        }

        $payment = BillPayment::with(['bill.person', 'bill.config'])->find($this->editingPaymentId);
        if (!$payment || !$payment->bill?->isPengurusBill()) {
            $this->toastError('Data pembayaran tidak ditemukan.');
            return;
        }

        $bill = $payment->bill;
        if ($this->genderScope() && $bill->person?->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        abort_unless($this->canVoidOrEditPayment($payment), 403, 'Anda tidak memiliki izin mengedit pembayaran ini.');

        $this->validate([
            'editPaymentAmount' => 'required|numeric|min:1',
            'editPaymentMethod' => 'required|in:cash,transfer',
            'editPaymentDate'   => 'required|date',
            'editPaymentNotes'  => 'nullable|string|max:255',
        ]);

        $otherPaid  = (float) $bill->payments()->where('id', '!=', $payment->id)->sum('amount_paid');
        $maxAllowed = max(0.0, (float) $bill->amount - $otherPaid);
        $newAmt     = (float) $this->editPaymentAmount;

        if ($newAmt > $maxAllowed) {
            $this->toastError('Nominal melebihi sisa tagihan maksimal Rp ' . number_format($maxAllowed, 0, ',', '.') . '.');
            return;
        }

        $oldAmt    = (float) $payment->amount_paid;
        $oldMethod = strtoupper((string) $payment->payment_method);

        DB::transaction(function () use ($payment, $newAmt) {
            $payment->update([
                'amount_paid'    => $newAmt,
                'payment_method' => $this->editPaymentMethod,
                'payment_date'   => $this->editPaymentDate,
                'notes'          => trim($this->editPaymentNotes) ?: null,
            ]);
        });

        $billLabel = $bill->bill_type === 'event_pengurus'
            ? ($bill->config?->label ?? 'Event Pengurus')
            : $bill->period_formatted;

        activity('keuangan')
            ->performedOn($payment)
            ->causedBy(auth()->user())
            ->log("Mengedit pembayaran pengurus '{$bill->person?->name}' ({$billLabel}, Kuitansi {$payment->receipt_no}): Rp " . number_format($oldAmt, 0, ',', '.') . " ({$oldMethod}) → Rp " . number_format($newAmt, 0, ',', '.') . " (" . strtoupper($this->editPaymentMethod) . ").");

        $this->editingPaymentId = null;
        $this->toastSuccess('Data pembayaran berhasil diperbarui dan status tagihan telah disesuaikan.');
    }

    public function startVoidPayment(string $paymentId): void
    {
        $payment = BillPayment::with('bill.person')->find($paymentId);
        if (!$payment || !$payment->bill?->isPengurusBill()) {
            $this->toastError('Data pembayaran tidak ditemukan.');
            return;
        }

        if ($this->genderScope() && $payment->bill->person?->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        abort_unless($this->canVoidOrEditPayment($payment), 403, 'Anda tidak memiliki izin membatalkan (void) pembayaran ini.');

        $this->editingPaymentId = null;
        $this->voidingPaymentId = $payment->id;
        $this->voidReason       = '';
    }

    public function cancelVoidPayment(): void
    {
        $this->voidingPaymentId = null;
        $this->voidReason       = '';
    }

    public function executeVoidPayment(): void
    {
        if (!$this->voidingPaymentId) {
            return;
        }

        $payment = BillPayment::with(['bill.person', 'bill.config'])->find($this->voidingPaymentId);
        if (!$payment || !$payment->bill?->isPengurusBill()) {
            $this->toastError('Data pembayaran tidak ditemukan.');
            $this->cancelVoidPayment();
            return;
        }

        $bill = $payment->bill;
        if ($this->genderScope() && $bill->person?->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        abort_unless($this->canVoidOrEditPayment($payment), 403, 'Anda tidak memiliki izin membatalkan (void) pembayaran ini.');

        $this->validate([
            'voidReason' => 'nullable|string|max:255',
        ]);

        $amtFmt    = number_format((float) $payment->amount_paid, 0, ',', '.');
        $receiptNo = $payment->receipt_no ?: '-';
        $reason    = trim($this->voidReason) ?: 'Koreksi input bendahara';
        $billLabel = $bill->bill_type === 'event_pengurus'
            ? ($bill->config?->label ?? 'Event Pengurus')
            : $bill->period_formatted;

        DB::transaction(function () use ($payment, $bill, $amtFmt, $receiptNo, $reason, $billLabel) {
            $payment->delete();

            activity('keuangan')
                ->performedOn($bill)
                ->causedBy(auth()->user())
                ->log("Membatalkan (VOID) pembayaran pengurus '{$bill->person?->name}' ({$billLabel}, Kuitansi {$receiptNo}) sebesar Rp {$amtFmt}. Alasan: {$reason}.");
        });

        $this->voidingPaymentId = null;
        $this->voidReason       = '';
        $this->toastSuccess("Pembayaran Rp {$amtFmt} berhasil dibatalkan (Void). Tagihan kembali belum lunas dan kini dapat diedit atau dihapus.");
    }

    public function deleteManagedBill(): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin menghapus tagihan.');

        if (!$this->manageBillId) {
            return;
        }

        $bill = Bill::with(['person', 'config', 'payments'])
            ->where('id', $this->manageBillId)
            ->pengurusBills()
            ->first();

        if (!$bill) {
            $this->closeManageBillModal();
            return;
        }

        if ($this->genderScope() && $bill->person?->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        if ((float) $bill->amount_paid > 0 || $bill->payments->isNotEmpty()) {
            $this->toastError('Tagihan masih memiliki pembayaran aktif. Batalkan (Void) pembayarannya terlebih dahulu agar bisa dihapus.');
            return;
        }

        $personName  = $bill->person?->name ?? '-';
        $periodLabel = $bill->bill_type === 'event_pengurus'
            ? ($bill->config?->label ?? 'Event Pengurus')
            : $bill->period_formatted;

        DB::transaction(function () use ($bill, $personName, $periodLabel) {
            activity('keuangan')
                ->performedOn($bill)
                ->causedBy(auth()->user())
                ->log("Menghapus tagihan pengurus '{$personName}' ({$periodLabel}).");

            $bill->delete();
        });

        $this->closeManageBillModal();
        $this->toastSuccess("Tagihan {$personName} ({$periodLabel}) berhasil dihapus.");
    }

    // -------------------------------------------------------------------------
    // Tab 3: Data & Kurasi Pengurus
    // -------------------------------------------------------------------------

    public function updatingUserSearch(): void
    {
        $this->resetPage('usersPage');
    }

    public function updatingPengurusSearch(): void
    {
        $this->resetPage('pengurusPage');
    }

    public function openCurateFromUser(string $userId): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mengurasi pengurus.');

        $user = User::with('person')->findOrFail($userId);

        $this->resetValidation();
        $this->curateSource       = 'user';
        $this->curateUserId       = $user->id;
        $this->curateName         = $user->name;
        $this->curateEmail        = $user->email;
        $this->curateUserIsActive = (bool) $user->is_active;
        $this->curatePhone        = $user->person?->phone ?? '';
        $this->curateValidFrom    = now()->toDateString();
        $this->curateBillingStatus = 'wajib';
        $this->curateWaivedNotes  = '';
        $this->curateSwitchCurrentMonth = true;

        // Tentukan gender default (scope > person existing > tebak role > L)
        if ($this->genderScope()) {
            $this->curateGender = $this->genderScope();
        } elseif ($user->person?->gender) {
            $this->curateGender = $user->person->gender;
        } elseif ($user->hasRole(['bendahara-putri', 'lurah-putri', 'sekretaris-putri'])) {
            $this->curateGender = 'P';
        } else {
            $this->curateGender = 'L';
        }

        // Cek apakah sudah punya person santri atau ada santri dengan nama mirip
        if ($user->person && $user->person->isSantri()) {
            $this->curateLinkMode         = 'link_santri';
            $this->curateSelectedSantriId = $user->person->id;
            $this->curateSantriSearch     = $user->person->name;
        } else {
            $this->curateLinkMode         = 'new';
            $this->curateSelectedSantriId = null;
            $this->curateSantriSearch     = $user->name;
        }

        $this->showCurateModal = true;
    }

    public function openManualPengurusModal(): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin menambah pengurus.');

        $this->resetValidation();
        $this->curateSource             = 'manual';
        $this->curateUserId             = null;
        $this->curateName               = '';
        $this->curateEmail              = '';
        $this->curateUserIsActive       = false;
        $this->curateGender             = $this->genderScope() ?: 'L';
        $this->curatePhone              = '';
        $this->curateValidFrom          = now()->toDateString();
        $this->curateBillingStatus      = 'wajib';
        $this->curateWaivedNotes        = '';
        $this->curateLinkMode           = 'new';
        $this->curateSantriSearch       = '';
        $this->curateSelectedSantriId   = null;
        $this->curateSwitchCurrentMonth = true;

        $this->showCurateModal = true;
    }

    public function closeCurateModal(): void
    {
        $this->showCurateModal = false;
    }

    public function selectSantriForLink(string $personId): void
    {
        $santri = Person::find($personId);
        if (!$santri) {
            return;
        }

        if ($this->genderScope() && $santri->gender !== $this->genderScope()) {
            $this->toastError('Santri ini di luar cakupan gender Anda.');
            return;
        }

        $this->curateSelectedSantriId = $santri->id;
        $this->curateGender           = $santri->gender;
        if ($this->curateSource === 'manual' && empty($this->curateName)) {
            $this->curateName = $santri->name;
        }
    }

    public function saveCuratedPengurus(BillingService $billingService): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin menyimpan data pengurus.');

        $rules = [
            'curateGender'        => 'required|in:L,P',
            'curateValidFrom'     => 'required|date',
            'curateBillingStatus' => 'required|in:wajib,bebas',
            'curateWaivedNotes'   => 'nullable|string|max:255',
            'curatePhone'         => 'nullable|string|max:30',
        ];

        if ($this->curateLinkMode === 'link_santri') {
            $rules['curateSelectedSantriId'] = 'required|exists:persons,id';
        } else {
            $rules['curateName'] = 'required|string|max:255';
        }

        $this->validate($rules, [
            'curateSelectedSantriId.required' => 'Pilih data santri yang akan ditautkan.',
            'curateName.required'             => 'Nama lengkap pengurus wajib diisi.',
        ]);

        $effectiveGender = $this->genderScope() ?: $this->curateGender;
        if ($this->curateLinkMode === 'link_santri' && $this->curateSelectedSantriId) {
            $linked = Person::find($this->curateSelectedSantriId);
            if ($linked && $this->genderScope() && $linked->gender !== $this->genderScope()) {
                abort(403, 'Santri yang dipilih berada di luar cakupan gender Anda.');
            }
            if ($linked) {
                $effectiveGender = $linked->gender;
            }
        }

        $result = $billingService->registerPengurus(
            userId:                 $this->curateUserId,
            existingPersonId:       $this->curateLinkMode === 'link_santri' ? $this->curateSelectedSantriId : null,
            name:                   $this->curateName ?: ($linked->name ?? 'Pengurus'),
            gender:                 $effectiveGender,
            phone:                  $this->curatePhone ?: null,
            validFrom:              $this->curateValidFrom,
            billingStatus:          $this->curateBillingStatus,
            waivedNotes:            $this->curateWaivedNotes ?: null,
            switchCurrentMonthBill: $this->curateSwitchCurrentMonth,
            createdByUserId:        (string) auth()->id(),
        );

        $this->showCurateModal = false;

        $msg = "Pengurus '{$result['person']->name}' berhasil didaftarkan.";
        if ($result['switched_santri_bills'] > 0) {
            $msg .= " {$result['switched_santri_bills']} tagihan Syahriah Santri (mulai bulan pelantikan & seterusnya) otomatis dibatalkan/dialihkan ke Syahriah Pengurus; tunggakan lama tetap utuh.";
        }
        if (($result['already_paid_future_bills'] ?? 0) > 0) {
            $msg .= " Perhatian: {$result['already_paid_future_bills']} tagihan santri mulai bulan pelantikan ke depan sudah dibayar di muka (tetap dilindungi, silakan cek manual).";
        }
        $this->toastSuccess($msg);
    }

    public function setPengurusStatus(string $personId, string $status, BillingService $billingService): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mengubah status pengurus.');

        if (!in_array($status, ['wajib', 'bebas', 'demisioner'], true)) {
            return;
        }

        $person = Person::findOrFail($personId);
        if ($this->genderScope() && $person->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        $billingService->updatePengurusStatus($person->id, $status, null, (string) auth()->id());

        $labels = [
            'wajib'      => 'Aktif (Wajib Syahriah)',
            'bebas'      => 'Aktif (Bebas Syahriah)',
            'demisioner' => 'Demisioner / Non-Aktif',
        ];
        $this->toastSuccess("Status '{$person->name}' diubah menjadi {$labels[$status]}.");
    }

    public function openEditPengurusModal(string $personId, BillingService $billingService): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mengedit pengurus.');

        $person = Person::with(['pengurusRoles' => fn($q) => $q->latest('created_at')])->findOrFail($personId);
        if ($this->genderScope() && $person->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        $role = $person->pengurusRoles->first();
        $cfg  = $billingService->getPengurusTariffConfigForGender($person->gender);
        $waived = $cfg
            ? BillingException::where('billing_config_id', $cfg->id)
                ->where('person_id', $person->id)
                ->where('exception_type', 'waived')
                ->first()
            : null;

        $this->editPersonId    = $person->id;
        $this->editName        = $person->name;
        $this->editGender      = $person->gender;
        $this->editPhone       = $person->phone ?? '';
        $this->editValidFrom         = $role?->valid_from?->toDateString() ?? now()->toDateString();
        $this->editStatus            = ($role && !$role->is_active) ? 'demisioner' : ($waived ? 'bebas' : 'wajib');
        $this->editWaivedNotes       = $waived?->notes ?? '';
        $this->editDemisionerDate    = $role?->valid_until?->toDateString() ?? now()->toDateString();
        $this->editCancelFutureBills = true;
        $this->showEditModal         = true;
    }

    public function saveEditPengurus(BillingService $billingService): void
    {
        abort_unless($this->canManage(), 403, 'Anda tidak memiliki izin mengedit pengurus.');

        if (!$this->editPersonId) {
            return;
        }

        $this->validate([
            'editName'      => 'required|string|max:255',
            'editGender'    => 'required|in:L,P',
            'editPhone'     => 'nullable|string|max:30',
            'editValidFrom' => 'required|date',
            'editStatus'    => 'required|in:wajib,bebas,demisioner',
        ]);

        $person = Person::findOrFail($this->editPersonId);
        if ($this->genderScope() && $person->gender !== $this->genderScope()) {
            abort(403, 'Di luar cakupan gender Anda.');
        }

        $effectiveGender = $this->genderScope() ?: $this->editGender;

        $cancelledFuture = 0;

        DB::transaction(function () use ($person, $effectiveGender, $billingService, &$cancelledFuture) {
            $person->update([
                'name'   => trim($this->editName),
                'gender' => $effectiveGender,
                'phone'  => $this->editPhone ?: null,
            ]);

            $role = PersonRole::where('person_id', $person->id)
                ->where('role_type', 'pengurus')
                ->latest('created_at')
                ->first();

            if ($role) {
                $role->valid_from = $this->editValidFrom;
                $role->save();
            }

            $cancelledFuture = $billingService->updatePengurusStatus(
                personId:                $person->id,
                status:                  $this->editStatus,
                waivedNotes:             $this->editWaivedNotes ?: null,
                updatedByUserId:         (string) auth()->id(),
                cancelFutureUnpaidBills: $this->editStatus === 'demisioner' && $this->editCancelFutureBills,
                demisionerDate:          $this->editStatus === 'demisioner' ? ($this->editDemisionerDate ?: now()->toDateString()) : null,
            );
        });

        $this->showEditModal = false;
        $msg = "Data pengurus '{$this->editName}' berhasil diperbarui.";
        if ($cancelledFuture > 0) {
            $msg .= " {$cancelledFuture} tagihan bulan-bulan setelah demisioner yang belum dibayar otomatis dibatalkan.";
        }
        $this->toastSuccess($msg);
    }

    // -------------------------------------------------------------------------
    // Render
    // -------------------------------------------------------------------------

    public function render(BillingService $billingService)
    {
        $scope = $this->genderScope();
        $actorId = auth()->id() ?: User::value('id');
        $tariffConfigs = $actorId ? $billingService->ensurePengurusTariffConfigs($actorId) : ['L' => null, 'P' => null];

        $pengurusConfigIds = collect($tariffConfigs)->filter()->pluck('id')->all();

        $waivedPersonIds = !empty($pengurusConfigIds)
            ? BillingException::whereIn('billing_config_id', $pengurusConfigIds)
                ->where('exception_type', 'waived')
                ->pluck('person_id')
                ->unique()
                ->all()
            : [];

        // KPI Ringkas (scoped gender)
        $activePengurusQuery = Person::activePengurus()
            ->when($scope, fn($q, $g) => $q->where('gender', $g));
        $totalActivePengurus = (clone $activePengurusQuery)->count();
        $totalWaivedPengurus = (clone $activePengurusQuery)->whereIn('id', $waivedPersonIds)->count();

        $unpaidPengurusStats = Bill::pengurusBills()
            ->whereIn('status', ['unpaid', 'partial'])
            ->when($scope, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(amount - amount_paid), 0) as remaining')
            ->first();

        $paidThisMonthAmount = (float) BillPayment::whereHas('bill', function ($q) use ($scope) {
                $q->pengurusBills()
                  ->when($scope, fn($sq, $g) => $sq->whereHas('person', fn($pq) => $pq->where('gender', $g)));
            })
            ->whereYear('payment_date', now()->year)
            ->whereMonth('payment_date', now()->month)
            ->sum('amount_paid');

        // ── Data Tab 0: Lembar Kolektif 12 Bulan (FIFO) ──
        $kolektifPersons        = collect();
        $kolektifBillsMap       = [];
        $kolektifPriorYearMap   = []; // [person_id => earliest_unpaid_year]
        $kolektifEventUnpaidMap = []; // [person_id => ['count' => int, 'total' => float, 'first_label' => string]]
        $kolektifSummary        = ['count_bills' => 0, 'count_persons' => 0, 'total_amount' => 0.0];
        $kolektifMonthStats     = []; // [month => ['unpaid' => int, 'selected' => int]]

        if ($this->activeTab === 'kolektif') {
            $effectiveGender = $scope ?: $this->kolektifGenderFilter;

            $kolektifPersons = Person::activePengurus()
                ->when($effectiveGender, fn($q, $g) => $q->where('gender', $g))
                ->when(trim($this->kolektifSearch) !== '', fn($q) => $q->where('name', 'like', '%' . trim($this->kolektifSearch) . '%'))
                ->with(['activePengurusRole'])
                ->orderBy('name')
                ->paginate(30, ['*'], 'kolektifPage');

            $pagePersonIds = $kolektifPersons->getCollection()->pluck('id')->all();

            if (!empty($pagePersonIds)) {
                $yearBills = Bill::whereIn('person_id', $pagePersonIds)
                    ->where('bill_type', 'syahriah_pengurus')
                    ->where('period_year', $this->kolektifYear)
                    ->get();

                foreach ($yearBills as $yb) {
                    $kolektifBillsMap[$yb->person_id][(int) $yb->period_month] = $yb;
                }

                // Cek apakah ada tunggakan di tahun sebelumnya (untuk badge peringatan + jump year)
                $priorYears = Bill::whereIn('person_id', $pagePersonIds)
                    ->where('bill_type', 'syahriah_pengurus')
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->where('period_year', '<', $this->kolektifYear)
                    ->selectRaw('person_id, MIN(period_year) as min_year')
                    ->groupBy('person_id')
                    ->pluck('min_year', 'person_id')
                    ->all();

                $kolektifPriorYearMap = $priorYears;

                // Pengingat ringan event pengurus yang belum lunas per orang
                $unpaidEventRows = Bill::with('config:id,label')
                    ->whereIn('person_id', $pagePersonIds)
                    ->where('bill_type', 'event_pengurus')
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->orderByDesc('created_at')
                    ->get(['id', 'person_id', 'billing_config_id', 'amount', 'amount_paid']);

                foreach ($unpaidEventRows->groupBy('person_id') as $pid => $evRows) {
                    $kolektifEventUnpaidMap[$pid] = [
                        'count'       => $evRows->count(),
                        'total'       => (float) $evRows->sum(fn($r) => max(0.0, (float) $r->amount - (float) $r->amount_paid)),
                        'first_label' => (string) ($evRows->first()?->config?->label ?? 'Event Pengurus'),
                    ];
                }

                for ($m = 1; $m <= 12; $m++) {
                    $unpaidInMonth   = 0;
                    $selectedInMonth = 0;
                    foreach ($pagePersonIds as $pid) {
                        if (isset($kolektifPriorYearMap[$pid])) {
                            continue;
                        }
                        $b = $kolektifBillsMap[$pid][$m] ?? null;
                        if ($b && in_array($b->status, ['unpaid', 'partial'], true)) {
                            $unpaidInMonth++;
                            if (in_array((string) $b->id, $this->kolektifSelectedBillIds, true)) {
                                $selectedInMonth++;
                            }
                        }
                    }
                    $kolektifMonthStats[$m] = [
                        'unpaid'   => $unpaidInMonth,
                        'selected' => $selectedInMonth,
                    ];
                }
            }

            if (!empty($this->kolektifSelectedBillIds)) {
                $selBills = Bill::where('bill_type', 'syahriah_pengurus')
                    ->whereIn('id', $this->kolektifSelectedBillIds)
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->when($scope, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                    ->get(['id', 'person_id', 'amount', 'amount_paid']);

                $kolektifSummary = [
                    'count_bills'   => $selBills->count(),
                    'count_persons' => $selBills->pluck('person_id')->unique()->count(),
                    'total_amount'  => (float) $selBills->sum(fn($b) => max(0.0, (float) $b->amount - (float) $b->amount_paid)),
                ];
            }
        }

        // ── Data Tab Kolektif Event & Config Event Pengurus ──
        $eventConfigs               = collect();
        $configEventList            = collect();
        $eventAvailableYears        = [];
        $eventConfigStats           = [];
        $selectedEventConfig        = null;
        $eventBills                 = collect();
        $eventUnpaidPageIds         = [];
        $eventSummary               = [
            'total_billed'    => 0.0,
            'total_paid'      => 0.0,
            'count_paid'      => 0,
            'count_unpaid'    => 0,
            'count_exempt'    => 0,
            'count_deletable' => 0,
            'selected_count'  => 0,
            'selected_amount' => 0.0,
        ];
        $santriEventConfigs         = collect();
        $manualEventPengurusOptions = collect();
        $availablePengurusForEvent  = collect();
        $newEventTargetPreview      = ['total' => 0, 'putra' => 0, 'putri' => 0];

        if (in_array($this->activeTab, ['event', 'config_event'], true) || $this->showCreateEventModal || $this->showAddEventMemberModal) {
            $allScopedEvents = BillingConfiguration::forPengurus()
                ->where('type', 'event_pengurus')
                ->latest()
                ->get()
                ->filter(function ($cfg) use ($scope) {
                    if ($scope === null) {
                        return true;
                    }
                    $genders = is_array($cfg->target_filters) ? ($cfg->target_filters['genders'] ?? ['L', 'P']) : ['L', 'P'];
                    return in_array($scope, $genders, true);
                })
                ->values();

            $cfgIds = $allScopedEvents->pluck('id')->all();
            $rawStats = !empty($cfgIds)
                ? Bill::where('bill_type', 'event_pengurus')
                    ->whereIn('billing_config_id', $cfgIds)
                    ->when($scope, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                    ->selectRaw("
                        billing_config_id,
                        COUNT(*) as total_bills,
                        SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_count,
                        SUM(CASE WHEN status IN ('unpaid', 'partial') THEN 1 ELSE 0 END) as unpaid_count,
                        SUM(CASE WHEN status = 'exempt' THEN 1 ELSE 0 END) as exempt_count,
                        COALESCE(SUM(amount), 0) as total_billed,
                        COALESCE(SUM(amount_paid), 0) as total_paid
                    ")
                    ->groupBy('billing_config_id')
                    ->get()
                    ->keyBy('billing_config_id')
                : collect();

            $yearsSet = [];
            foreach ($allScopedEvents as $cfg) {
                $ey = (int) (($cfg->target_filters['event_year'] ?? null)
                    ?: ($cfg->due_date_specific ? $cfg->due_date_specific->year : ($cfg->created_at?->year ?: now()->year)));
                $yearsSet[$ey] = $ey;
                $st = $rawStats->get($cfg->id);
                $eventConfigStats[$cfg->id] = [
                    'year'         => $ey,
                    'total_bills'  => (int) ($st->total_bills ?? 0),
                    'paid_count'   => (int) ($st->paid_count ?? 0),
                    'unpaid_count' => (int) ($st->unpaid_count ?? 0),
                    'exempt_count' => (int) ($st->exempt_count ?? 0),
                    'total_billed' => (float) ($st->total_billed ?? 0),
                    'total_paid'   => (float) ($st->total_paid ?? 0),
                ];
            }
            rsort($yearsSet);
            $eventAvailableYears = array_values($yearsSet);

            // Daftar dropdown untuk Tab Kolektif Event (filter tahun & hanya aktif)
            $eventConfigs = $allScopedEvents
                ->filter(function ($cfg) use ($eventConfigStats) {
                    if ($this->eventOnlyActive && !$cfg->is_active) {
                        return false;
                    }
                    if ($this->eventYearFilter !== '' && (int) ($eventConfigStats[$cfg->id]['year'] ?? 0) !== (int) $this->eventYearFilter) {
                        return false;
                    }
                    return true;
                })
                ->values();

            // Daftar kartu untuk Tab Config Event (filter tahun, status arsip/aktif, cari nama)
            $configEventList = $allScopedEvents
                ->filter(function ($cfg) use ($eventConfigStats) {
                    if ($this->configEventStatusFilter === 'active' && !$cfg->is_active) {
                        return false;
                    }
                    if ($this->configEventStatusFilter === 'archived' && $cfg->is_active) {
                        return false;
                    }
                    if ($this->configEventYearFilter !== '' && (int) ($eventConfigStats[$cfg->id]['year'] ?? 0) !== (int) $this->configEventYearFilter) {
                        return false;
                    }
                    if (trim($this->configEventSearch) !== '' && stripos((string) $cfg->label, trim($this->configEventSearch)) === false) {
                        return false;
                    }
                    return true;
                })
                ->values();

            $activePool = $this->activeTab === 'config_event' ? $configEventList : $eventConfigs;
            if ($this->selectedEventConfigId) {
                $selectedEventConfig = $allScopedEvents->firstWhere('id', $this->selectedEventConfigId);
                // Jika sedang di Kolektif Event dan config terpilih tidak ada di filter saat ini, pilih yang pertama dari pool
                if ($this->activeTab === 'event' && $selectedEventConfig && !$eventConfigs->contains('id', $selectedEventConfig->id)) {
                    $selectedEventConfig = $eventConfigs->first();
                    $this->selectedEventConfigId = $selectedEventConfig?->id;
                }
            }
            if (!$selectedEventConfig && $activePool->isNotEmpty()) {
                $selectedEventConfig = $activePool->first();
                $this->selectedEventConfigId = $selectedEventConfig->id;
            }

            if ($selectedEventConfig) {
                $effectiveGender = $scope ?: $this->eventGenderFilter;

                $eventBase = Bill::with(['person', 'config'])
                    ->withCount('payments')
                    ->where('bill_type', 'event_pengurus')
                    ->where('billing_config_id', $selectedEventConfig->id)
                    ->when($effectiveGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)));

                $allEventBills = (clone $eventBase)->get();
                $eventSummary = [
                    'total_billed'    => (float) $allEventBills->sum('amount'),
                    'total_paid'      => (float) $allEventBills->sum('amount_paid'),
                    'count_paid'      => $allEventBills->where('status', 'paid')->count(),
                    'count_unpaid'    => $allEventBills->whereIn('status', ['unpaid', 'partial'])->count(),
                    'count_exempt'    => $allEventBills->where('status', 'exempt')->count(),
                    'count_deletable' => $allEventBills->filter(fn($b) => (float) $b->amount_paid <= 0 && (int) $b->payments_count === 0)->count(),
                    'selected_count'  => 0,
                    'selected_amount' => 0.0,
                ];

                if (!empty($this->eventSelectedBillIds)) {
                    $selEventBills = $allEventBills->filter(
                        fn($b) => in_array((string) $b->id, $this->eventSelectedBillIds, true)
                            && in_array($b->status, ['unpaid', 'partial'], true)
                    );
                    $eventSummary['selected_count']  = $selEventBills->count();
                    $eventSummary['selected_amount'] = (float) $selEventBills->sum(function ($b) {
                        $rem = max(0.0, (float) $b->amount - (float) $b->amount_paid);
                        $custom = $this->eventCustomAmounts[$b->id] ?? null;
                        return ($custom !== null && $custom !== '' && is_numeric($custom) && (float) $custom > 0)
                            ? min($rem, (float) $custom)
                            : $rem;
                    });
                }

                $eventBills = $eventBase
                    ->when($this->eventStatusFilter !== '', fn($q) => $q->where('status', $this->eventStatusFilter))
                    ->when(trim($this->eventSearch) !== '', fn($q) => $q->whereHas('person', fn($pq) => $pq->where('name', 'like', '%' . trim($this->eventSearch) . '%')))
                    ->orderBy(Person::select('name')->whereColumn('persons.id', 'bills.person_id'))
                    ->paginate(50, ['*'], 'eventPage');

                $eventUnpaidPageIds = $eventBills->getCollection()
                    ->filter(fn($b) => in_array($b->status, ['unpaid', 'partial'], true))
                    ->pluck('id')
                    ->map('strval')
                    ->values()
                    ->all();
            }

            if ($this->showCreateEventModal) {
                $santriEventConfigs = BillingConfiguration::forSantri()
                    ->where('is_active', true)
                    ->where(function ($q) {
                        $q->whereIn('interval', ['once', 'event', 'insidental', 'sekali'])
                          ->orWhereIn('type', ['event_iuran', 'kitab', 'pendaftaran', 'insidental']);
                    })
                    ->latest()
                    ->limit(30)
                    ->get()
                    ->filter(function ($sc) use ($scope) {
                        if ($scope === null) {
                            return true;
                        }
                        $g = is_array($sc->target_filters) ? ($sc->target_filters['genders'] ?? ['L', 'P']) : ['L', 'P'];
                        return empty($g) || in_array($scope, $g, true);
                    })
                    ->values();

                $genders = $scope
                    ? [$scope]
                    : (empty($this->newEventGenders) ? ['L', 'P'] : array_values(array_intersect(['L', 'P'], $this->newEventGenders)));

                $previewQuery = Person::activePengurus()->whereIn('gender', $genders);
                if ($this->newEventTargetMode === 'wajib_only' && !empty($waivedPersonIds)) {
                    $previewQuery->whereNotIn('id', $waivedPersonIds);
                } elseif ($this->newEventTargetMode === 'manual') {
                    $previewQuery->whereIn('id', $this->newEventManualPersonIds);
                }
                $previewPersons = $previewQuery->get(['id', 'gender']);
                $newEventTargetPreview = [
                    'total' => $previewPersons->count(),
                    'putra' => $previewPersons->where('gender', 'L')->count(),
                    'putri' => $previewPersons->where('gender', 'P')->count(),
                ];

                if ($this->newEventTargetMode === 'manual') {
                    $manualEventPengurusOptions = Person::activePengurus()
                        ->whereIn('gender', $genders)
                        ->when(trim($this->newEventManualSearch) !== '', fn($q) => $q->where('name', 'like', '%' . trim($this->newEventManualSearch) . '%'))
                        ->orderBy('name')
                        ->limit(60)
                        ->get();
                }
            }

            if ($this->showAddEventMemberModal && $selectedEventConfig) {
                $existingPersonIds = Bill::where('billing_config_id', $selectedEventConfig->id)
                    ->pluck('person_id')
                    ->all();

                $availablePengurusForEvent = Person::activePengurus()
                    ->when($scope, fn($q, $g) => $q->where('gender', $g))
                    ->when(!empty($existingPersonIds), fn($q) => $q->whereNotIn('id', $existingPersonIds))
                    ->orderBy('name')
                    ->get();
            }
        }

        // ── Data Tab 1: Kasir ──
        $kasirList = collect();
        $selectedPerson = null;
        $selectedPengurusBills = collect();
        $selectedPengurusEventBills = collect();
        $selectedOldSantriBills = collect();
        $selectedPaymentHistory = collect();
        $lastSelectedPengurusBillId = null;
        $kasirLiveTotal = 0.0;

        if ($this->activeTab === 'kasir') {
            $effectiveGender = $scope ?: $this->kasirGenderFilter;

            $kasirQuery = Person::query()
                ->whereHas('roles', function ($q) {
                    $q->where('role_type', 'pengurus');
                    if (!$this->kasirShowDemisioner) {
                        $q->where('is_active', true);
                    }
                })
                ->when($effectiveGender, fn($q, $g) => $q->where('gender', $g))
                ->when(trim($this->kasirSearch) !== '', fn($q) => $q->where('name', 'like', '%' . trim($this->kasirSearch) . '%'))
                ->when($this->kasirStatusFilter === 'unpaid', fn($q) => $q->whereHas('bills', fn($bq) => $bq->pengurusBills()->whereIn('status', ['unpaid', 'partial'])))
                ->when($this->kasirStatusFilter === 'paid', fn($q) => $q->whereDoesntHave('bills', fn($bq) => $bq->pengurusBills()->whereIn('status', ['unpaid', 'partial'])))
                ->when($this->kasirStatusFilter === 'bebas', fn($q) => $q->whereIn('id', $waivedPersonIds))
                ->with(['activePengurusRole', 'userAccount'])
                ->withCount(['bills as unpaid_pengurus_count' => fn($bq) => $bq->pengurusBills()->whereIn('status', ['unpaid', 'partial'])])
                ->orderBy('name');

            $kasirList = $kasirQuery->paginate(12, ['*'], 'kasirPage');

            if ($this->selectedPersonId) {
                $selectedPerson = Person::with(['activePengurusRole', 'pengurusRoles', 'userAccount', 'activeRoles'])->find($this->selectedPersonId);

                if ($selectedPerson) {
                    $selectedPengurusBills = Bill::with('config')
                        ->where('person_id', $selectedPerson->id)
                        ->where('bill_type', 'syahriah_pengurus')
                        ->orderBy('period_year')
                        ->orderBy('period_month')
                        ->get();

                    $selectedPengurusEventBills = Bill::with('config')
                        ->where('person_id', $selectedPerson->id)
                        ->where('bill_type', 'event_pengurus')
                        ->orderByDesc('created_at')
                        ->get();

                    $selectedOldSantriBills = Bill::with('config')
                        ->where('person_id', $selectedPerson->id)
                        ->nonPengurusBills()
                        ->whereIn('status', ['unpaid', 'partial'])
                        ->orderBy('period_year')
                        ->orderBy('period_month')
                        ->get();

                    // Tentukan bulan pengurus terakhir yang dicentang (hanya bulan terakhir yang boleh parsial)
                    $selectedPengurusOnly = $selectedPengurusBills->filter(
                        fn($b) => in_array((string) $b->id, $this->selectedBillIds, true)
                            && in_array($b->status, ['unpaid', 'partial'], true)
                    );
                    $lastSelectedPengurusBillId = $selectedPengurusOnly->last()?->id ? (string) $selectedPengurusOnly->last()->id : null;

                    // Hitung estimasi total live di Kasir Detail (bulanan + event pengurus + tunggakan lama)
                    foreach ($selectedPengurusBills->concat($selectedPengurusEventBills)->concat($selectedOldSantriBills) as $b) {
                        if (!in_array((string) $b->id, $this->selectedBillIds, true)) {
                            continue;
                        }
                        if (!in_array($b->status, ['unpaid', 'partial'], true)) {
                            continue;
                        }
                        $rem = max(0.0, (float) $b->amount - (float) $b->amount_paid);
                        $custom = $this->customAmounts[$b->id] ?? null;
                        $amt = ($custom !== null && $custom !== '' && is_numeric($custom) && (float) $custom > 0)
                            ? min($rem, (float) $custom)
                            : $rem;
                        $kasirLiveTotal += $amt;
                    }

                    $selectedPaymentHistory = BillPayment::with(['bill.config', 'logger'])
                        ->whereHas('bill', fn($q) => $q->where('person_id', $selectedPerson->id)->pengurusBills())
                        ->orderByDesc('payment_date')
                        ->orderByDesc('created_at')
                        ->limit(15)
                        ->get();
                }
            }
        }

        // ── Data Tab 2: Tarif & Generate ──
        $rekapBills = collect();
        $rekapSummary = ['total_billed' => 0.0, 'total_paid' => 0.0, 'count_paid' => 0, 'count_unpaid' => 0, 'count_exempt' => 0, 'count_deletable' => 0];
        $genPreview = ['putra_wajib' => 0, 'putra_bebas' => 0, 'putri_wajib' => 0, 'putri_bebas' => 0, 'months_count' => 1];
        $rekapDeletablePageIds = [];

        if ($this->activeTab === 'generate') {
            $genStart = min($this->genMonth, $this->genMonthEnd);
            $genEnd   = max($this->genMonth, $this->genMonthEnd);
            $genPreview['months_count'] = ($genEnd - $genStart) + 1;

            if ($tariffConfigs['L']) {
                $targetsL = $billingService->getTargetPersonsForConfig($tariffConfigs['L'], null, $genEnd, $this->genYear);
                $genPreview['putra_bebas'] = $targetsL->whereIn('id', $waivedPersonIds)->count();
                $genPreview['putra_wajib'] = $targetsL->count() - $genPreview['putra_bebas'];
            }
            if ($tariffConfigs['P']) {
                $targetsP = $billingService->getTargetPersonsForConfig($tariffConfigs['P'], null, $genEnd, $this->genYear);
                $genPreview['putri_bebas'] = $targetsP->whereIn('id', $waivedPersonIds)->count();
                $genPreview['putri_wajib'] = $targetsP->count() - $genPreview['putri_bebas'];
            }

            $rekapStart = min($this->rekapMonth, $this->rekapMonthEnd);
            $rekapEnd   = max($this->rekapMonth, $this->rekapMonthEnd);
            $rekapGender = $scope ?: $this->rekapGenderFilter;

            $rekapBase = Bill::with(['person', 'config'])
                ->withCount('payments')
                ->where('bill_type', 'syahriah_pengurus')
                ->whereBetween('period_month', [$rekapStart, $rekapEnd])
                ->where('period_year', $this->rekapYear)
                ->when($rekapGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)));

            $allPeriodBills = (clone $rekapBase)->get();
            $rekapSummary = [
                'total_billed'    => (float) $allPeriodBills->sum('amount'),
                'total_paid'      => (float) $allPeriodBills->sum('amount_paid'),
                'count_paid'      => $allPeriodBills->where('status', 'paid')->count(),
                'count_unpaid'    => $allPeriodBills->whereIn('status', ['unpaid', 'partial'])->count(),
                'count_exempt'    => $allPeriodBills->where('status', 'exempt')->count(),
                'count_deletable' => $allPeriodBills->filter(fn($b) => (float) $b->amount_paid <= 0 && (int) $b->payments_count === 0)->count(),
            ];

            $rekapBills = $rekapBase
                ->when($this->rekapStatusFilter !== '', fn($q) => $q->where('status', $this->rekapStatusFilter))
                ->when(trim($this->rekapSearch) !== '', fn($q) => $q->whereHas('person', fn($pq) => $pq->where('name', 'like', '%' . trim($this->rekapSearch) . '%')))
                ->orderBy('period_month')
                ->orderBy('status')
                ->paginate(15, ['*'], 'rekapPage');

            $rekapDeletablePageIds = $rekapBills->getCollection()
                ->filter(fn($b) => (float) $b->amount_paid <= 0 && (int) $b->payments_count === 0)
                ->pluck('id')
                ->map('strval')
                ->values()
                ->all();
        }

        // ── Data Tab 3: Kurasi & Daftar Pengurus ──
        $registeredPengurus = collect();
        $uncuratedUsers     = collect();
        $santriLinkOptions  = collect();

        if ($this->activeTab === 'pengurus') {
            $effectiveGender = $scope ?: $this->pengurusGenderFilter;

            $regQuery = Person::query()
                ->whereHas('roles', function ($q) {
                    $q->where('role_type', 'pengurus');
                    if ($this->pengurusStatusFilter === 'aktif' || $this->pengurusStatusFilter === 'bebas') {
                        $q->where('is_active', true);
                    } elseif ($this->pengurusStatusFilter === 'demisioner') {
                        $q->where('is_active', false);
                    }
                })
                ->when($effectiveGender, fn($q, $g) => $q->where('gender', $g))
                ->when($this->pengurusStatusFilter === 'bebas', fn($q) => $q->whereIn('id', $waivedPersonIds))
                ->when(trim($this->pengurusSearch) !== '', fn($q) => $q->where('name', 'like', '%' . trim($this->pengurusSearch) . '%'))
                ->with(['pengurusRoles' => fn($q) => $q->latest('created_at'), 'userAccount.roles', 'activeRoles'])
                ->orderBy('name');

            $registeredPengurus = $regQuery->paginate(12, ['*'], 'pengurusPage');

            // Daftar akun users yang BELUM terdaftar sebagai pengurus aktif
            $activePengurusPersonIds = PersonRole::where('role_type', 'pengurus')
                ->where('is_active', true)
                ->pluck('person_id')
                ->all();

            $usersQuery = User::with(['roles', 'person'])
                ->where(function ($q) use ($activePengurusPersonIds) {
                    $q->whereNull('person_id')
                      ->orWhereNotIn('person_id', $activePengurusPersonIds);
                })
                ->when($scope, function ($q, $g) {
                    $oppositeGender  = $g === 'L' ? 'P' : 'L';
                    $oppositeKeyword = $g === 'L' ? '%putri%' : '%putra%';

                    $q->whereDoesntHave('person', fn($pq) => $pq->where('gender', $oppositeGender))
                      ->whereDoesntHave('roles', fn($rq) => $rq->where('name', 'like', $oppositeKeyword));
                })
                ->when($this->userActiveFilter === 'active', fn($q) => $q->where('is_active', true))
                ->when($this->userActiveFilter === 'inactive', fn($q) => $q->where('is_active', false))
                ->when(trim($this->userSearch) !== '', function ($q) {
                    $s = '%' . trim($this->userSearch) . '%';
                    $q->where(function ($sub) use ($s) {
                        $sub->where('name', 'like', $s)
                            ->orWhere('email', 'like', $s)
                            ->orWhere('username', 'like', $s);
                    });
                })
                ->orderBy('is_active')
                ->orderBy('name');

            $uncuratedUsers = $usersQuery->paginate(10, ['*'], 'usersPage');
        }

        // Muat daftar santri untuk modal "Tautkan ke Santri" dari tab mana saja (kecualikan yang sudah jadi pengurus aktif)
        if ($this->showCurateModal && $this->curateLinkMode === 'link_santri') {
            $santriLinkOptions = Person::whereHas('roles', fn($q) => $q->where('role_type', 'santri'))
                ->whereDoesntHave('roles', fn($q) => $q->where('role_type', 'pengurus')->where('is_active', true))
                ->when($scope, fn($q, $g) => $q->where('gender', $g))
                ->when(trim($this->curateSantriSearch) !== '', fn($q) => $q->where('name', 'like', '%' . trim($this->curateSantriSearch) . '%'))
                ->with(['activeRoomAssignment.room.dormitory'])
                ->orderBy('name')
                ->limit(20)
                ->get();
        }

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $shortMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $managedBill = null;
        if ($this->showManageBillModal && $this->manageBillId) {
            $managedBill = Bill::with(['person', 'config', 'payments.logger'])
                ->where('id', $this->manageBillId)
                ->pengurusBills()
                ->first();
        }

        return view('livewire.keuangan.pengurus-billing-manager', [
            'userGenderScope'            => $scope,
            'canManage'                  => $this->canManage(),
            'canVoidGeneral'             => $this->canVoidOrEditPayment(),
            'managedBill'                => $managedBill,
            'waivedPersonIds'            => $waivedPersonIds,
            'totalActivePengurus'        => $totalActivePengurus,
            'totalWaivedPengurus'        => $totalWaivedPengurus,
            'unpaidPengurusCount'        => (int) ($unpaidPengurusStats->cnt ?? 0),
            'unpaidPengurusAmount'       => (float) ($unpaidPengurusStats->remaining ?? 0),
            'paidThisMonthAmount'        => $paidThisMonthAmount,
            'kolektifPersons'            => $kolektifPersons,
            'kolektifBillsMap'           => $kolektifBillsMap,
            'kolektifPriorYearMap'       => $kolektifPriorYearMap,
            'kolektifEventUnpaidMap'     => $kolektifEventUnpaidMap,
            'kolektifSummary'            => $kolektifSummary,
            'kolektifMonthStats'         => $kolektifMonthStats,
            'eventConfigs'               => $eventConfigs,
            'configEventList'            => $configEventList,
            'eventAvailableYears'        => $eventAvailableYears,
            'eventConfigStats'           => $eventConfigStats,
            'selectedEventConfig'        => $selectedEventConfig,
            'eventBills'                 => $eventBills,
            'eventUnpaidPageIds'         => $eventUnpaidPageIds,
            'eventSummary'               => $eventSummary,
            'santriEventConfigs'         => $santriEventConfigs,
            'manualEventPengurusOptions' => $manualEventPengurusOptions,
            'availablePengurusForEvent'  => $availablePengurusForEvent,
            'newEventTargetPreview'      => $newEventTargetPreview,
            'kasirList'                  => $kasirList,
            'selectedPerson'             => $selectedPerson,
            'selectedPengurusBills'      => $selectedPengurusBills,
            'selectedPengurusEventBills' => $selectedPengurusEventBills,
            'selectedOldSantriBills'     => $selectedOldSantriBills,
            'selectedPaymentHistory'     => $selectedPaymentHistory,
            'lastSelectedPengurusBillId' => $lastSelectedPengurusBillId,
            'kasirLiveTotal'             => $kasirLiveTotal,
            'rekapBills'                 => $rekapBills,
            'rekapSummary'               => $rekapSummary,
            'rekapDeletablePageIds'      => $rekapDeletablePageIds,
            'genPreview'                 => $genPreview,
            'registeredPengurus'         => $registeredPengurus,
            'uncuratedUsers'             => $uncuratedUsers,
            'santriLinkOptions'          => $santriLinkOptions,
            'months'                     => $months,
            'shortMonths'                => $shortMonths,
        ])->layout('layouts.app', ['title' => 'Syahriah Pengurus']);
    }
}
