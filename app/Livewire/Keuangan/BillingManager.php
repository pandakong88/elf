<?php

namespace App\Livewire\Keuangan;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Url;
use App\Modules\Core\Models\Person;
use App\Modules\Keuangan\Models\Bill;
use App\Modules\Keuangan\Models\BillingConfiguration;
use App\Modules\Keuangan\Models\BillingException;
use App\Modules\Keuangan\Models\SantriLeave;
use App\Modules\Kepengasuhan\Models\Dormitory;
use App\Modules\Kepengasuhan\Models\Room;
use App\Modules\Keuangan\Services\BillingService;
use App\Modules\Madrasah\Models\MadrasahKelas;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

use App\Modules\Keuangan\Models\BillPayment;
use App\Modules\Keuangan\Models\PaymentTransaction;
use App\Modules\Keuangan\Models\FundDistribution;
use App\Modules\Keuangan\Models\ManualTransferSubmission;
use App\Modules\Keuangan\Models\PocketMoneyDeposit;
use App\Modules\Core\Models\LandingPageContent;
use App\Traits\HasGenderScope;
use App\Livewire\Concerns\SendsToast;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Log;

class BillingManager extends Component
{
    use WithPagination, HasGenderScope, SendsToast;

    // Tabs
    #[Url(as: 'tab')]
    public string $activeTab = 'bendahara';

    // Tab: Rekonsiliasi & Settlement (Fase 4)
    public string $settlementDateFrom = '';
    public string $settlementDateTo = '';
    public string $settlementPreset = 'this_month'; // 'today' | 'last_7_days' | 'this_month' | 'last_month' | 'custom'
    public string $settlementSource = 'all'; // 'gateway' | 'kasir' | 'all'
    public string $settlementGender = ''; // '' | 'L' | 'P'
    public string $settlementNotes = '';
    public bool $showDormitoryModal = false;
    public ?string $modalDormitoryId = null;
    public bool $showCategoryModal = false;
    public ?string $modalCategoryKey = null;
    public array $distributionChecklist = [];
    public string $settlementBankFilter = '';
    public array $dokuPayoutStatus = [
        'is_disbursed'     => false,
        'disbursed_at'     => null,
        'destination_bank' => '',
        'notes'            => '',
    ];
    public string $settlementCategoryFilter = ''; // '' (semua pos) | 'syahriah_pondok' | 'madrasah' | 'kas_komplek' | 'kitab' | 'majek_pagi' | 'majek_sore' | 'pocket_money' | etc.

    // Kas Opname Fisik (Cash Drawer)
    public bool $showCashOpnameModal = false;
    public string $cashOpnameMode = 'quick'; // 'quick' (nominal langsung) | 'breakdown' (pecahan lembaran)
    public float $cashOpnameQuickTotal = 0.0;
    public array $cashOpnameCounts = [
        '100000' => 0,
        '50000'  => 0,
        '20000'  => 0,
        '10000'  => 0,
        '5000'   => 0,
        '2000'   => 0,
        '1000'   => 0,
        'koin'   => 0,
    ];
    public string $cashOpnameNotes = '';
    public bool $hasSavedOpname = false;

    // Tab: Dynamic Billing Generator
    public ?string $genConfigId = null;
    public int $genMonth;
    public int $genMonthEnd;
    public int $genYear;
    public int $genSubPeriod = 1;

    // Tab: Dispensasi / Potongan (Exceptions)
    public bool $showMembersModal = false;
    public array $modalMembers = [];
    public string $modalGroupName = '';

    // Tab: Cicilan Event (Installments)
    public string $instSearchQuery = '';
    public ?string $instSantriId = null;
    public ?string $instConfigId = null;
    public float $instTotalAmount = 0.00;
    public int $instTermCount = 3;
    public ?string $selectedParentBillId = null;
    public bool $showInstallmentDetailsModal = false;
    public string $instFilterSearch = '';

    // Tab: Verifikasi Transfer Manual (Portal Wali)
    public string  $transferFilterStatus        = 'pending'; // 'all' | 'pending' | 'approved' | 'rejected'
    public string  $transferSearch              = '';
    public string  $transferGenderFilter        = ''; // '' (Semua) | 'L' (Putra) | 'P' (Putri)
    public string  $transferDateFrom            = ''; // YYYY-MM-DD
    public string  $transferDateTo              = ''; // YYYY-MM-DD
    public string  $transferBankDestination     = ''; // '' (Semua) | 'BSI' | 'BRI' | etc.
    public int     $transferPerPage             = 15;
    public bool    $showTransferVerifyModal     = false;
    public ?string $selectedTransferId          = null;
    public ?ManualTransferSubmission $selectedTransferData = null;
    public array   $selectedTransferBillsStatus = [];
    public string  $transferRejectionReason     = '';

    public function updatedTransferSearch(): void
    {
        $this->resetPage('transferPage');
    }

    public function updatedTransferFilterStatus(): void
    {
        $this->resetPage('transferPage');
    }

    public function updatedTransferGenderFilter(): void
    {
        $this->resetPage('transferPage');
    }

    public function updatedTransferDateFrom(): void
    {
        $this->resetPage('transferPage');
    }

    public function updatedTransferDateTo(): void
    {
        $this->resetPage('transferPage');
    }

    public function updatedTransferBankDestination(): void
    {
        $this->resetPage('transferPage');
    }

    public function updatedTransferPerPage(): void
    {
        $this->resetPage('transferPage');
    }

    public function resetTransferFilters(): void
    {
        $this->transferSearch = '';
        $this->transferFilterStatus = 'all';
        $this->transferGenderFilter = '';
        $this->transferDateFrom = '';
        $this->transferDateTo = '';
        $this->transferBankDestination = '';
        $this->transferPerPage = 15;
        $this->resetPage('transferPage');
    }

    public function setQuickRejectionReason(string $reason): void
    {
        $this->transferRejectionReason = $reason;
    }

    // Tab: Daftar Konfigurasi Tarif
    public string $rateSearchQuery = '';
    public string $rateStatusFilter = '';

    public function updatedRateSearchQuery(): void
    {
        $this->resetPage('ratesPage');
    }

    public function updatedRateStatusFilter(): void
    {
        $this->resetPage('ratesPage');
    }
    public ?string $historyDetailConfigId = null;
    public ?int $historyDetailMonth = null;
    public ?int $historyDetailYear = null;
    public ?int $historyDetailSub = null;
    public string $historyDetailSearch = '';
    public string $historyDetailStatusFilter = '';

    // Modal Konfirmasi Hapus Kustom (Batch & Individual)
    public bool $showDeleteConfirmModal = false;
    public ?string $deleteType = null; // 'batch' | 'individual'
    public ?string $deleteBillId = null;
    public ?string $deleteConfigId = null;
    public ?int $deletePeriodMonth = null;
    public ?int $deletePeriodYear = null;
    public array $deleteConfirmData = [];

    // Tab: Kasir Pembayaran
    public string  $searchQuery     = '';
    public string  $filterKomplek   = '';
    public string  $filterKamar     = '';
    public string  $filterKelas     = '';
    public ?string $selectedSantriId = null;
    public array   $selectedBillIds  = [];
    public float   $payAmount        = 0.00;
    public string  $payMethod        = 'CASH';
    public string  $payNotes         = '';
    public int     $cashierYear = 2026;
    public array   $recentSantriIds  = [];
    public bool    $showPaymentConfirmModal = false;
    public array   $previousSelectedBillIds = [];
    public bool    $cashierFifoEnabled      = true;
    public ?string $cashierFifoNotice       = null;
    public string  $cashierFifoBudget       = '';
    public ?int    $cashierOriginYear       = null;

    // Kasir: Modal Bukti Bayar / Kuitansi Kasir
    public bool    $showReceiptModal        = false;
    public ?string $lastReceiptNo           = null;
    public ?string $lastPaymentGroupId      = null;
    public float   $lastTotalPaid           = 0.00;
    public ?string $lastSantriName          = null;
    public int     $lastItemsCount          = 0;
    public ?string $lastWaliPhone           = null;
    public ?string $lastWaDirectUrl         = null;
    public string  $cashierHistoryMode      = 'receipt'; // 'receipt' (default) | 'item'

    // Kasir: Pengelolaan Cuti / Bebas Tagihan Santri
    public bool    $showLeaveModal      = false;
    public int     $leaveYear;
    public array   $leaveSelectedMonths = [];
    public string  $leaveScopeType      = 'all'; // 'all' | 'specific'
    public array   $leaveConfigIds      = [];
    public string  $leaveReason         = '';
    public bool    $showDeleteLeaveConfirmModal = false;
    public ?string $deleteLeaveTargetId = null;
    public array   $deleteLeaveData     = [];

    // Tab: Tarif Pendaftaran Santri Baru & Kitab
    public string  $activeRegSubTab = 'items'; // 'items' | 'kitab'
    public bool    $showItemModal   = false;
    public ?string $editingItemId   = null;
    public string  $itemLabel       = '';
    public float   $itemAmount      = 0.0;
    public string  $itemCategory       = 'dasar'; // 'dasar', 'fasilitas', 'seragam', 'katering', 'bangunan', 'administrasi', 'kitab'
    public string  $itemGender         = 'ALL';   // 'ALL', 'L', 'P'
    public string  $itemResidence      = 'ALL';   // 'ALL', 'mukim', 'laju'
    public bool    $itemIsActive       = true;
    public string  $regItemSearch         = '';
    public string  $regItemCategoryFilter = '';
    public string  $regItemGenderFilter   = '';
    public array   $kitabPrices        = [];
    public string  $kitabSearch        = '';
    public string  $kitabJenjangFilter = '';

    private function getKelasSortWeight(MadrasahKelas $kelas): int
    {
        $name = strtolower($kelas->name);
        $jenjang = strtolower($kelas->jenjang);

        if (str_contains($name, 'awaliyah 1') || ($jenjang === 'awaliyah' && str_contains($name, '1'))) return 10;
        if (str_contains($name, 'awaliyah 2') || ($jenjang === 'awaliyah' && str_contains($name, '2'))) return 11;
        if (str_contains($name, 'awaliyah 3') || ($jenjang === 'awaliyah' && str_contains($name, '3'))) return 12;
        if (str_contains($name, 'wustho 1') || ($jenjang === 'wustho' && str_contains($name, '1'))) return 20;
        if (str_contains($name, 'wustho 2') || ($jenjang === 'wustho' && str_contains($name, '2'))) return 21;
        if (str_contains($name, 'ulya 1') || ($jenjang === 'ulya' && str_contains($name, '1'))) return 30;
        if (str_contains($name, 'ulya 2') || ($jenjang === 'ulya' && str_contains($name, '2'))) return 31;

        if ($jenjang === 'awaliyah') return 15;
        if ($jenjang === 'wustho') return 25;
        if ($jenjang === 'ulya') return 35;

        return 99;
    }

    public function loadKitabPrices(): void
    {
        $kelasList = MadrasahKelas::where('is_active', true)->get()->sortBy(function($kelas) {
            return $this->getKelasSortWeight($kelas);
        });

        $this->kitabPrices = [];

        foreach ($kelasList as $kelas) {
            $config = BillingConfiguration::where('type', 'kitab')
                ->where('label', 'like', "%{$kelas->name}%")
                ->first();

            $defaultPrice = 136000;
            if (str_contains(strtolower($kelas->name), 'awaliyah 2')) {
                $defaultPrice = 150000;
            } elseif (str_contains(strtolower($kelas->name), 'awaliyah 3')) {
                $defaultPrice = 175000;
            } elseif (str_contains(strtolower($kelas->name), 'wustho')) {
                $defaultPrice = 200000;
            } elseif (str_contains(strtolower($kelas->name), 'ulya')) {
                $defaultPrice = 225000;
            }

            $this->kitabPrices[$kelas->id] = [
                'kelas_id'   => $kelas->id,
                'kelas_name' => $kelas->name,
                'jenjang'    => strtoupper($kelas->jenjang),
                'amount'     => $config ? (float) $config->amount : $defaultPrice,
                'config_id'  => $config ? $config->id : null,
            ];
        }
    }

    public function saveKitabPrice(string $kelasId): void
    {
        if (!isset($this->kitabPrices[$kelasId])) return;

        $itemData = $this->kitabPrices[$kelasId];
        $kelas    = MadrasahKelas::find($kelasId);

        if (!$kelas) return;

        try {
            BillingConfiguration::updateOrCreate(
                [
                    'type'  => 'kitab',
                    'label' => "Paket Kitab {$kelas->name}",
                ],
                [
                    'id'             => $itemData['config_id'] ?: Str::uuid()->toString(),
                    'amount'         => (float) $itemData['amount'],
                    'effective_from' => now()->startOfYear(),
                    'interval'       => 'insidental',
                    'target_type'    => 'kelas',
                    'target_filters' => ['kelas_id' => $kelasId],
                    'is_active'      => true,
                    'created_by'     => auth()->id(),
                ]
            );

            $msg = "Tarif Paket Kitab {$kelas->name} berhasil diperbarui menjadi Rp " . number_format($itemData['amount'], 0, ',', '.');
            session()->flash('message', $msg);
            $this->toastSuccess($msg);
            $this->loadKitabPrices();
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
            $this->toastError($e->getMessage());
        }
    }

    public function openItemModal(?string $itemId = null): void
    {
        $this->editingItemId = $itemId;

        if ($itemId) {
            $config = BillingConfiguration::findOrFail($itemId);
            $filters = $config->target_filters ?? [];

            $this->itemLabel     = $config->label;
            $this->itemAmount    = (float) $config->amount;
            $this->itemCategory  = $filters['category'] ?? 'dasar';
            $this->itemGender    = $filters['gender'] ?? 'ALL';
            $this->itemResidence = $filters['residence'] ?? 'ALL';
            $this->itemIsActive  = (bool) $config->is_active;
        } else {
            $this->itemLabel     = '';
            $this->itemAmount    = 0.0;
            $this->itemCategory  = 'dasar';
            $this->itemGender    = 'ALL';
            $this->itemResidence = 'ALL';
            $this->itemIsActive  = true;
        }

        $this->showItemModal = true;
    }

    public function saveItem(): void
    {
        $this->validate([
            'itemLabel'  => 'required|string|max:255',
            'itemAmount' => 'required|numeric|min:0',
        ]);

        try {
            $actionText = $this->editingItemId ? 'diperbarui' : 'ditambahkan';
            BillingConfiguration::updateOrCreate(
                ['id' => $this->editingItemId ?: Str::uuid()->toString()],
                [
                    'type'           => 'pendaftaran',
                    'label'          => $this->itemLabel,
                    'amount'         => $this->itemAmount,
                    'effective_from' => now()->startOfYear(),
                    'interval'       => 'once',
                    'target_type'    => 'all',
                    'target_filters' => [
                        'category'  => $this->itemCategory,
                        'gender'    => $this->itemGender,
                        'residence' => $this->itemResidence,
                    ],
                    'is_active'      => $this->itemIsActive,
                    'created_by'     => auth()->id(),
                ]
            );

            $msg = "Tarif item '{$this->itemLabel}' berhasil {$actionText}.";
            session()->flash('message', $msg);
            $this->toastSuccess($msg);
            $this->showItemModal = false;
            $this->editingItemId = null;
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
            $this->toastError($e->getMessage());
        }
    }

    public function confirmDeleteRegItem(string $itemId): void
    {
        $config = BillingConfiguration::find($itemId);
        if (!$config) {
            $this->toastError('Item tarif tidak ditemukan.');
            return;
        }

        $this->tariffActionConfigId    = $itemId;
        $this->tariffActionType        = 'delete_reg_item';
        $this->tariffActionConfigLabel = $config->label;
        $this->showTariffActionModal   = true;
    }

    public function toggleItemActive(string $configId): void
    {
        $config = BillingConfiguration::findOrFail($configId);
        $config->update(['is_active' => !$config->is_active]);
        $msg = "Status keaktifan item {$config->label} diperbarui.";
        session()->flash('message', $msg);
        $this->toastSuccess($msg);
    }

    // Reset kamar when komplek changes
    public function updatedFilterKomplek(): void
    {
        $this->filterKamar = '';
    }

    // Filters for lists tab
    public string $filterSearch = '';
    public string $filterType = '';
    public string $filterStatus = '';
    public ?int $filterMonth = null;
    public ?int $filterYear = null;

    // Filters for history table
    public string $histSearch = '';
    public string $histInterval = '';
    public ?int $histYear = null;
    public ?int $histMonth = null;
    public string $histGender = '';
    public string $histType = '';

    public function updatingHistSearch(): void { $this->resetPage('historyPage'); }
    public function updatingHistInterval(): void { $this->resetPage('historyPage'); }
    public function updatingHistYear(): void { $this->resetPage('historyPage'); }
    public function updatingHistMonth(): void { $this->resetPage('historyPage'); }
    public function updatingHistGender(): void { $this->resetPage('historyPage'); }
    public function updatingHistType(): void { $this->resetPage('historyPage'); }

    // Filters for payments log (Riwayat Setoran)
    public string $payLogSearch      = '';
    public string $payLogMethod      = '';
    public string $payLogDate        = '';
    public string $payLogStartDate   = '';
    public string $payLogEndDate     = '';
    public string $payLogUser        = '';
    public string $payLogConfigId    = '';
    public string $payLogPeriod      = ''; // Dynamic period: Bulan (1-12), Semester (1-2), Caturwulan (1-3), etc.
    public string $payLogPeriodYear  = ''; // Tahun periode tagihan (e.g. '2026')
    public string $payLogDormitoryId = '';
    public string $payLogKelasId     = '';
    public string $payLogSortBy      = 'date'; // 'date', 'name', 'amount', 'receipt_no'
    public string $payLogSortDir     = 'desc'; // 'asc', 'desc'
    public bool   $showPayLogAdvancedFilters = false;

    // Filters for exceptions (Dispensasi & Keringanan)
    public string $exceptionSearch     = '';
    public string $exceptionTypeFilter = '';

    // ── Gateway Transactions Tab ──────────────────────────────────────────────
    public string $gatewaySearch    = '';
    public string $gatewayStatus    = '';
    public string $gatewayChannel   = '';
    public string $gatewayStartDate = '';
    public string $gatewayEndDate   = '';

    // Gateway Breakdown Modal
    public bool  $showGatewayBreakdownModal = false;
    public array $selectedGatewayTrxData   = [];

    public function updatingActiveTab(): void
    {
        $this->resetPage();
        $this->resetPage('payLogPage');
        $this->resetPage('historyPage');
        $this->resetPage('gatewayPage');
    }

    public function updatingPayLogSearch(): void      { $this->resetPage('payLogPage'); }
    public function updatingPayLogMethod(): void      { $this->resetPage('payLogPage'); }
    public function updatingPayLogDate(): void        { $this->resetPage('payLogPage'); }
    public function updatingPayLogStartDate(): void   { $this->resetPage('payLogPage'); }
    public function updatingPayLogEndDate(): void     { $this->resetPage('payLogPage'); }
    public function updatingPayLogUser(): void        { $this->resetPage('payLogPage'); }
    public function updatingPayLogConfigId(): void    { $this->resetPage('payLogPage'); }
    public function updatedPayLogConfigId(): void
    {
        $this->payLogPeriod = ''; // Reset period when config changes
        $this->resetPage('payLogPage');
    }
    public function updatingPayLogPeriod(): void     { $this->resetPage('payLogPage'); }
    public function updatingPayLogPeriodYear(): void { $this->resetPage('payLogPage'); }
    public function updatingPayLogDormitoryId(): void { $this->resetPage('payLogPage'); }
    public function updatingPayLogKelasId(): void     { $this->resetPage('payLogPage'); }
    public function updatingPayLogSortBy(): void      { $this->resetPage('payLogPage'); }
    public function updatingPayLogSortDir(): void     { $this->resetPage('payLogPage'); }

    public function togglePayLogSort(string $field): void
    {
        if ($this->payLogSortBy === $field) {
            $this->payLogSortDir = $this->payLogSortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->payLogSortBy = $field;
            $this->payLogSortDir = in_array($field, ['amount', 'date']) ? 'desc' : 'asc';
        }
        $this->resetPage('payLogPage');
    }

    public function togglePayLogSortDir(): void
    {
        $this->payLogSortDir = $this->payLogSortDir === 'asc' ? 'desc' : 'asc';
        $this->resetPage('payLogPage');
    }

    public function togglePayLogAdvancedFilters(): void
    {
        $this->showPayLogAdvancedFilters = !$this->showPayLogAdvancedFilters;
    }

    public function setPayLogDatePreset(string $preset): void
    {
        $this->payLogDate = '';
        if ($preset === 'today') {
            $this->payLogStartDate = now()->toDateString();
            $this->payLogEndDate   = now()->toDateString();
        } elseif ($preset === 'yesterday') {
            $this->payLogStartDate = now()->subDay()->toDateString();
            $this->payLogEndDate   = now()->subDay()->toDateString();
        } elseif ($preset === '7days') {
            $this->payLogStartDate = now()->subDays(6)->toDateString();
            $this->payLogEndDate   = now()->toDateString();
        } elseif ($preset === 'this_month') {
            $this->payLogStartDate = now()->startOfMonth()->toDateString();
            $this->payLogEndDate   = now()->endOfMonth()->toDateString();
        } elseif ($preset === 'last_month') {
            $this->payLogStartDate = now()->subMonth()->startOfMonth()->toDateString();
            $this->payLogEndDate   = now()->subMonth()->endOfMonth()->toDateString();
        } elseif ($preset === 'clear') {
            $this->payLogStartDate = '';
            $this->payLogEndDate   = '';
        }
        $this->resetPage('payLogPage');
    }

    public function resetPayLogFilters(): void
    {
        $this->payLogSearch      = '';
        $this->payLogMethod      = '';
        $this->payLogDate        = '';
        $this->payLogStartDate   = '';
        $this->payLogEndDate     = '';
        $this->payLogUser        = '';
        $this->payLogConfigId    = '';
        $this->payLogPeriod      = '';
        $this->payLogPeriodYear  = '';
        $this->payLogDormitoryId = '';
        $this->payLogKelasId     = '';
        $this->payLogSortBy      = 'date';
        $this->payLogSortDir     = 'desc';
        $this->resetPage('payLogPage');
    }

    // ── Gateway Filter Methods ────────────────────────────────────────────────

    public function updatingGatewaySearch(): void    { $this->resetPage('gatewayPage'); }
    public function updatingGatewayStatus(): void    { $this->resetPage('gatewayPage'); }
    public function updatingGatewayChannel(): void   { $this->resetPage('gatewayPage'); }
    public function updatingGatewayStartDate(): void { $this->resetPage('gatewayPage'); }
    public function updatingGatewayEndDate(): void   { $this->resetPage('gatewayPage'); }

    public function resetGatewayFilters(): void
    {
        $this->gatewaySearch    = '';
        $this->gatewayStatus    = '';
        $this->gatewayChannel   = '';
        $this->gatewayStartDate = '';
        $this->gatewayEndDate   = '';
        $this->resetPage('gatewayPage');
    }

    public function setGatewayDatePreset(string $preset): void
    {
        match ($preset) {
            'today'      => [$this->gatewayStartDate, $this->gatewayEndDate] = [now()->toDateString(), now()->toDateString()],
            'yesterday'  => [$this->gatewayStartDate, $this->gatewayEndDate] = [now()->subDay()->toDateString(), now()->subDay()->toDateString()],
            '7days'      => [$this->gatewayStartDate, $this->gatewayEndDate] = [now()->subDays(6)->toDateString(), now()->toDateString()],
            'this_month' => [$this->gatewayStartDate, $this->gatewayEndDate] = [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
            'last_month' => [$this->gatewayStartDate, $this->gatewayEndDate] = [now()->subMonth()->startOfMonth()->toDateString(), now()->subMonth()->endOfMonth()->toDateString()],
            'clear'      => [$this->gatewayStartDate, $this->gatewayEndDate] = ['', ''],
            default      => null,
        };
        $this->resetPage('gatewayPage');
    }

    // ── Gateway Breakdown Modal ───────────────────────────────────────────────

    public function showGatewayBreakdown(string $trxId): void
    {
        $trx = PaymentTransaction::with('person')->find($trxId);
        if (!$trx) return;

        $months = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                   7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];

        $rawBreakdown = $trx->bill_breakdown ?? [];
        $enriched = [];
        foreach ($rawBreakdown as $item) {
            // Pakai label yang sudah tersimpan jika ada (record baru)
            if (!empty($item['config_label']) && !empty($item['period_label'])) {
                $enriched[] = $item;
                continue;
            }
            $bill = Bill::with('config')->find($item['bill_id']);
            $interval = $bill?->config?->interval ?? '';
            if (in_array($interval, ['semester', '2x_yearly']) || ($bill && $bill->bill_type === 'syahriah_madrasah')) {
                $sem = $bill->period_sub ?: ($bill->period_month && $bill->period_month <= 6 ? 1 : 2);
                $periodLabel = 'Semester ' . $sem . '/' . ($bill->period_year ?? '');
            } elseif (in_array($interval, ['once', 'insidental', 'event', 'sekali'])) {
                $periodLabel = 'Event ' . ($bill?->period_year ?? '');
            } else {
                $periodLabel = ($months[$bill?->period_month ?? 0] ?? '') . ' ' . ($bill?->period_year ?? '');
            }
            $enriched[] = array_merge($item, [
                'config_label' => $bill?->config?->label ?? ucwords(str_replace('_', ' ', $item['bill_type'] ?? '')),
                'period_label' => trim($periodLabel),
            ]);
        }

        $this->selectedGatewayTrxData = [
            'merchant_order_id' => $trx->merchant_order_id,
            'santri_name'       => $trx->person?->name ?? '—',
            'channel_label'     => $trx->channel_label,
            'status'            => $trx->status,
            'bill_amount'       => $trx->bill_amount,
            'mdr_amount'        => $trx->mdr_amount,
            'total_amount'      => $trx->total_amount,
            'created_at'        => $trx->created_at->translatedFormat('d M Y, H:i') . ' WIB',
            'duitku_reference'  => $trx->duitku_reference ?? '—',
            'breakdown'         => $enriched,
        ];
        $this->showGatewayBreakdownModal = true;
    }

    public function closeGatewayBreakdownModal(): void
    {
        $this->showGatewayBreakdownModal = false;
        $this->selectedGatewayTrxData   = [];
    }

    /**
     * Cek & sinkronkan status transaksi spesifik langsung ke API Gateway (DOKU / Duitku).
     */
    public function syncGatewayStatus(string $trxId): void
    {
        $trx = PaymentTransaction::find($trxId);
        if (!$trx) {
            $this->toastError('Transaksi tidak ditemukan.');
            return;
        }

        try {
            if ($trx->gateway_provider === 'doku') {
                $doku = app(\App\Modules\Keuangan\Services\DokuService::class);
                $res = $doku->checkOrderStatus($trx->merchant_order_id);
                $status = strtoupper($res['transaction']['status'] ?? ($res['order']['status'] ?? ($res['status'] ?? '')));

                if ($status === 'SUCCESS' || $status === 'PAID') {
                    $doku->handleSuccessfulPayment($trx, $res);
                    $this->toastSuccess("Transaksi DOKU {$trx->merchant_order_id} berhasil disinkronkan: SUKSES (LUNAS)!");
                } elseif (in_array($status, ['FAILED', 'EXPIRED', 'CANCELLED'])) {
                    $trx->update([
                        'status'         => $status === 'EXPIRED' ? 'expired' : 'failed',
                        'failure_reason' => $res['transaction']['status_message'] ?? 'Pembayaran gagal/expired di DOKU.',
                    ]);
                    $this->toastInfo("Status transaksi DOKU: GAGAL / EXPIRED.");
                } else {
                    $this->toastWarning("Status transaksi DOKU masih PENDING (Menunggu Pembayaran).");
                }
                return;
            }

            // Default Duitku
            $duitku = app(\App\Modules\Keuangan\Services\DuitkuService::class);
            $res = $duitku->checkTransactionStatus($trx->merchant_order_id);

            $statusCode    = (string) ($res['statusCode'] ?? ($res['status_code'] ?? ''));
            $statusMessage = (string) ($res['statusMessage'] ?? ($res['status_message'] ?? 'Status tidak diketahui'));

            if ($statusCode === '00') {
                // ✅ SUKSES
                $trx->update([
                    'status'               => 'success',
                    'callback_received_at' => $trx->callback_received_at ?: now(),
                    'duitku_reference'     => $res['reference'] ?? $trx->duitku_reference,
                ]);
                $duitku->handleSuccessfulPayment($trx, $res);
                $this->toastSuccess("Transaksi {$trx->merchant_order_id} berhasil disinkronkan: SUKSES (LUNAS)!");
            } elseif ($statusCode === '01') {
                $this->toastWarning("Status transaksi di Duitku masih PENDING (Menunggu Pembayaran).");
            } elseif ($statusCode === '02') {
                $trx->update([
                    'status'         => 'failed',
                    'failure_reason' => $statusMessage,
                ]);
                $this->toastInfo("Status transaksi di Duitku: GAGAL / EXPIRED ({$statusMessage}).");
            } else {
                $this->toastWarning("Respon dari Duitku: [{$statusCode}] {$statusMessage}");
            }
        } catch (\Throwable $e) {
            $this->toastError("Gagal menghubungi server Gateway: " . $e->getMessage());
        }
    }

    /**
     * Sinkronkan semua transaksi yang masih berstatus pending ke API Gateway (DOKU / Duitku).
     */
    public function syncAllPendingGateway(): void
    {
        $pendingTransactions = PaymentTransaction::where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->limit(30)
            ->get();

        if ($pendingTransactions->isEmpty()) {
            $this->toastInfo('Tidak ada transaksi berstatus pending saat ini.');
            return;
        }

        $duitku       = app(\App\Modules\Keuangan\Services\DuitkuService::class);
        $doku         = app(\App\Modules\Keuangan\Services\DokuService::class);
        $successCount = 0;
        $failedCount  = 0;

        foreach ($pendingTransactions as $trx) {
            try {
                if ($trx->gateway_provider === 'doku') {
                    $res = $doku->checkOrderStatus($trx->merchant_order_id);
                    $status = strtoupper($res['transaction']['status'] ?? ($res['order']['status'] ?? ($res['status'] ?? '')));
                    if ($status === 'SUCCESS' || $status === 'PAID') {
                        $doku->handleSuccessfulPayment($trx, $res);
                        $successCount++;
                    } elseif (in_array($status, ['FAILED', 'EXPIRED', 'CANCELLED'])) {
                        $trx->update([
                            'status'         => $status === 'EXPIRED' ? 'expired' : 'failed',
                            'failure_reason' => 'Expired/Failed di DOKU',
                        ]);
                        $failedCount++;
                    }
                    continue;
                }

                $res = $duitku->checkTransactionStatus($trx->merchant_order_id);
                $statusCode = (string) ($res['statusCode'] ?? ($res['status_code'] ?? ''));

                if ($statusCode === '00') {
                    $trx->update([
                        'status'               => 'success',
                        'callback_received_at' => $trx->callback_received_at ?: now(),
                        'duitku_reference'     => $res['reference'] ?? $trx->duitku_reference,
                    ]);
                    $duitku->handleSuccessfulPayment($trx, $res);
                    $successCount++;
                } elseif ($statusCode === '02') {
                    $trx->update([
                        'status'         => 'failed',
                        'failure_reason' => 'Expired / Dibatalkan',
                    ]);
                    $failedCount++;
                }
            } catch (\Throwable $e) {
                // Continue to next transaction
            }
        }

        if ($successCount > 0) {
            $this->toastSuccess("{$successCount} transaksi berhasil disinkronkan menjadi SUKSES (LUNAS)!");
        } else {
            $this->toastInfo("Pengecekan selesai. Semua transaksi pending masih belum dibayar oleh wali.");
        }
    }

    protected $queryString = [
        'activeTab' => ['as' => 'tab', 'except' => 'generate'],
        'filterSearch' => ['except' => ''],
        'filterType' => ['except' => ''],
        'filterStatus' => ['except' => ''],
    ];

    public function mount(): void
    {
        $rawTab = request()->query('tab') ?: request()->query('activeTab');
        if ($rawTab) {
            $tab = strtolower(trim((string)$rawTab));
            if (in_array($tab, ['transfer', 'transfers', 'manual_transfers', 'verifikasi'])) {
                $this->activeTab = 'transfers';
            } elseif (in_array($tab, ['kasir', 'cashier'])) {
                $this->activeTab = 'cashier';
            } elseif (in_array($tab, ['gateway', 'gateway_transactions'])) {
                $this->activeTab = 'gateway_transactions';
            } elseif (in_array($tab, ['log', 'payments_log', 'riwayat'])) {
                $this->activeTab = 'payments_log';
            } elseif (in_array($tab, ['settlement', 'rekonsiliasi'])) {
                $this->activeTab = 'settlement';
            } elseif (in_array($tab, ['exceptions', 'dispensasi'])) {
                $this->activeTab = 'exceptions';
            } elseif (in_array($tab, ['registration_rates', 'santri_baru'])) {
                $this->activeTab = 'registration_rates';
            } elseif (in_array($tab, ['installments', 'cicilan'])) {
                $this->activeTab = 'installments';
            } else {
                $this->activeTab = $rawTab;
            }
        }

        $this->genMonth = (int) now()->format('n');
        $this->genMonthEnd = min(12, (int) now()->format('n') + 1);
        $this->genYear = (int) now()->format('Y');

        $this->newConfigEffectiveFrom = now()->toDateString();
        $this->cashierYear = (int) now()->format('Y');
        $this->leaveYear   = (int) now()->format('Y');

        $this->settlementDateFrom = now()->startOfMonth()->toDateString();
        $this->settlementDateTo   = now()->toDateString();

        $this->loadKitabPrices();
    }

    public string $genMode = 'single'; // 'single' or 'full_year'
    public bool   $showGeneratePreviewModal = false;
    public array  $previewGenStats = [];

    public bool   $showDeleteUnpaidModal = false;
    public ?string $configIdToDelete = null;
    public array  $deleteUnpaidStats = [];

    // =====================================================================
    // Kasir Wizard: "Buka Tagihan Di Muka / Susulan"
    // =====================================================================
    public bool    $showKasirAddBillModal  = false;
    public int     $kasirWizardStep        = 1;           // 1 = pilih tarif, 2 = pilih periode
    public ?string $kasirAddConfigId       = null;
    public int     $kasirSelectedYear      = 2026;
    public bool    $kasirSantriIsInTarget  = true;        // warning flag
    public array   $kasirAvailablePeriods  = [];          // computed list
    public array   $kasirSelectedPeriods   = [];          // checked by kasir
    public ?int    $kasirLastPeriodIndex   = null;        // smart range anchor

    public function openKasirAddBillModal(): void
    {
        if (!$this->selectedSantriId) {
            $this->toastError('Pilih santri terlebih dahulu.');
            return;
        }
        $this->kasirWizardStep       = 1;
        $this->kasirAddConfigId      = null;
        $this->kasirSelectedYear     = (int) now()->format('Y');
        $this->kasirSantriIsInTarget = true;
        $this->kasirAvailablePeriods = [];
        $this->kasirSelectedPeriods  = [];
        $this->kasirLastPeriodIndex  = null;
        $this->showKasirAddBillModal = true;
    }

    // Called by Livewire when kasirAddConfigId changes (wire:model.live)
    public function updatedKasirAddConfigId(): void
    {
        $this->kasirAvailablePeriods = [];
        $this->kasirSelectedPeriods  = [];
        $this->kasirLastPeriodIndex  = null;
        $this->kasirSantriIsInTarget = true;

        if (!$this->kasirAddConfigId || !$this->selectedSantriId) return;

        $config = BillingConfiguration::find($this->kasirAddConfigId);
        if (!$config) return;

        $billingService = new BillingService();
        $this->kasirSantriIsInTarget = $billingService->isSantriInTargetForConfig($config, $this->selectedSantriId);
        $this->kasirAvailablePeriods = $billingService->getAvailablePeriodsForSantri($config, $this->selectedSantriId, $this->kasirSelectedYear);
    }

    public function updatedKasirSelectedYear(): void
    {
        $this->kasirAvailablePeriods = [];
        $this->kasirSelectedPeriods  = [];
        $this->kasirLastPeriodIndex  = null;

        if (!$this->kasirAddConfigId || !$this->selectedSantriId) return;

        $config = BillingConfiguration::find($this->kasirAddConfigId);
        if (!$config) return;

        $billingService = new BillingService();
        $this->kasirAvailablePeriods = $billingService->getAvailablePeriodsForSantri($config, $this->selectedSantriId, $this->kasirSelectedYear);
    }

    public function kasirGoToStep2(): void
    {
        if (!$this->kasirAddConfigId) {
            $this->toastError('Pilih tarif terlebih dahulu.');
            return;
        }
        $this->updatedKasirAddConfigId(); // ensure periods are fresh
        $this->kasirWizardStep = 2;
    }

    public function kasirGoBackToStep1(): void
    {
        $this->kasirWizardStep      = 1;
        $this->kasirSelectedPeriods = [];
        $this->kasirLastPeriodIndex = null;
    }

    public function toggleKasirPeriod(int $index): void
    {
        $period = $this->kasirAvailablePeriods[$index] ?? null;
        if (!$period || $period['exists']) return; // ignore already-billed

        // Smart Range Selection: if last period index exists and user clicks another period index
        if ($this->kasirLastPeriodIndex !== null && $this->kasirLastPeriodIndex !== $index && in_array($this->kasirLastPeriodIndex, $this->kasirSelectedPeriods)) {
            $start = min($this->kasirLastPeriodIndex, $index);
            $end   = max($this->kasirLastPeriodIndex, $index);

            $rangeIndexes = [];
            for ($i = $start; $i <= $end; $i++) {
                $p = $this->kasirAvailablePeriods[$i] ?? null;
                if ($p && !$p['exists']) {
                    $rangeIndexes[] = $i;
                }
            }

            $this->kasirSelectedPeriods = array_values(array_unique(array_merge($this->kasirSelectedPeriods, $rangeIndexes)));
            $this->kasirLastPeriodIndex = $index;
            return;
        }

        if (in_array($index, $this->kasirSelectedPeriods)) {
            $this->kasirSelectedPeriods = array_values(array_filter(
                $this->kasirSelectedPeriods,
                fn($i) => $i !== $index
            ));
            $this->kasirLastPeriodIndex = null;
        } else {
            $this->kasirSelectedPeriods[] = $index;
            $this->kasirLastPeriodIndex = $index;
        }
    }

    public function selectAllKasirPeriods(): void
    {
        $available = [];
        foreach ($this->kasirAvailablePeriods as $idx => $period) {
            if (!$period['exists']) {
                $available[] = $idx;
            }
        }
        $this->kasirSelectedPeriods = $available;
        $this->kasirLastPeriodIndex = null;
    }

    public function selectUpToCurrentKasirPeriods(): void
    {
        $nowMonth = (int) now()->format('n');
        $nowYear  = (int) now()->format('Y');

        $available = [];
        foreach ($this->kasirAvailablePeriods as $idx => $period) {
            if ($period['exists']) continue;

            $pMonth = (int) ($period['month'] ?? 1);
            $pYear  = (int) ($period['year'] ?? $nowYear);

            $isDue = ($pYear < $nowYear) || ($pYear === $nowYear && $pMonth <= $nowMonth);
            if ($isDue) {
                $available[] = $idx;
            }
        }
        $this->kasirSelectedPeriods = $available;
        $this->kasirLastPeriodIndex = null;
    }

    public function selectSemester1KasirPeriods(): void
    {
        $available = [];
        foreach ($this->kasirAvailablePeriods as $idx => $period) {
            if ($period['exists']) continue;
            $pMonth = (int) ($period['month'] ?? 1);
            if ($pMonth >= 1 && $pMonth <= 6) {
                $available[] = $idx;
            }
        }
        $this->kasirSelectedPeriods = $available;
        $this->kasirLastPeriodIndex = null;
    }

    public function selectSemester2KasirPeriods(): void
    {
        $available = [];
        foreach ($this->kasirAvailablePeriods as $idx => $period) {
            if ($period['exists']) continue;
            $pMonth = (int) ($period['month'] ?? 1);
            if ($pMonth >= 7 && $pMonth <= 12) {
                $available[] = $idx;
            }
        }
        $this->kasirSelectedPeriods = $available;
        $this->kasirLastPeriodIndex = null;
    }

    public function clearKasirPeriods(): void
    {
        $this->kasirSelectedPeriods = [];
        $this->kasirLastPeriodIndex = null;
    }

    public function generateFutureBillForSelectedSantri(BillingService $billingService): void
    {
        if (!$this->selectedSantriId || !$this->kasirAddConfigId) {
            $this->toastError('Data tidak lengkap.');
            return;
        }
        if (empty($this->kasirSelectedPeriods)) {
            $this->toastError('Pilih minimal 1 periode.');
            return;
        }

        $config        = BillingConfiguration::findOrFail($this->kasirAddConfigId);
        $totalGenerated = 0;
        $totalSkipped   = 0;

        foreach ($this->kasirSelectedPeriods as $index) {
            $period = $this->kasirAvailablePeriods[$index] ?? null;
            if (!$period || $period['exists']) continue; // double-safety

            $res = $billingService->generateBillsFromConfig(
                $this->kasirAddConfigId,
                (int) $period['month'],
                (int) $period['year'],
                auth()->id() ?: User::first()?->id,
                null,
                $this->selectedSantriId   // force only this santri
            );
            $totalGenerated += $res['generated'];
            $totalSkipped   += $res['skipped'];
        }

        if ($totalGenerated > 0) {
            $msg = "{$totalGenerated} tagihan '{$config->label}' berhasil dibuka untuk santri ini!";
            session()->flash('message', $msg);
            $this->toastSuccess($msg);
        } else {
            $msg = 'Semua periode yang dipilih sudah ada tagihannya.';
            session()->flash('error', $msg);
            $this->toastError($msg);
        }

        $targetYear = $this->kasirSelectedYear;
        $this->showKasirAddBillModal = false;
        $this->kasirSelectedPeriods  = [];
        $this->kasirAvailablePeriods = [];
        $this->selectSantri($this->selectedSantriId);
        if ($targetYear) {
            $this->cashierYear = (int) $targetYear;
        }
    }

    // =====================================================================
    // Kasir: Pengelolaan Cuti / Bebas Tagihan Santri
    // =====================================================================
    public function openLeaveModal(): void
    {
        if (!$this->selectedSantriId) {
            $this->toastError('Pilih santri terlebih dahulu.');
            return;
        }

        $this->leaveYear = $this->cashierYear;
        $this->leaveSelectedMonths = [];
        $this->leaveScopeType = 'all';
        $this->leaveConfigIds = [];
        $this->leaveReason = '';
        $this->showLeaveModal = true;
    }

    public function closeLeaveModal(): void
    {
        $this->showLeaveModal = false;
    }

    public function toggleLeaveMonth(int $month): void
    {
        if (in_array($month, $this->leaveSelectedMonths)) {
            $this->leaveSelectedMonths = array_values(array_diff($this->leaveSelectedMonths, [$month]));
        } else {
            $this->leaveSelectedMonths[] = $month;
            sort($this->leaveSelectedMonths);
        }
    }

    public function selectAllLeaveMonths(): void
    {
        $this->leaveSelectedMonths = range(1, 12);
    }

    public function clearAllLeaveMonths(): void
    {
        $this->leaveSelectedMonths = [];
    }

    public function selectLeaveQuarter(int $quarter): void
    {
        $start = ($quarter - 1) * 3 + 1;
        $quarterMonths = range($start, $start + 2);
        
        $alreadyAll = empty(array_diff($quarterMonths, $this->leaveSelectedMonths));
        if ($alreadyAll) {
            $this->leaveSelectedMonths = array_values(array_diff($this->leaveSelectedMonths, $quarterMonths));
        } else {
            $this->leaveSelectedMonths = array_values(array_unique(array_merge($this->leaveSelectedMonths, $quarterMonths)));
            sort($this->leaveSelectedMonths);
        }
    }

    public function selectLeaveSemester(int $semester): void
    {
        $start = ($semester - 1) * 6 + 1;
        $semMonths = range($start, $start + 5);

        $alreadyAll = empty(array_diff($semMonths, $this->leaveSelectedMonths));
        if ($alreadyAll) {
            $this->leaveSelectedMonths = array_values(array_diff($this->leaveSelectedMonths, $semMonths));
        } else {
            $this->leaveSelectedMonths = array_values(array_unique(array_merge($this->leaveSelectedMonths, $semMonths)));
            sort($this->leaveSelectedMonths);
        }
    }

    public function saveSantriLeaveAction(BillingService $billingService): void
    {
        if (!$this->selectedSantriId) {
            $this->toastError('Santri belum dipilih.');
            return;
        }

        $this->validate([
            'leaveYear'           => 'required|integer|min:2020|max:2050',
            'leaveSelectedMonths' => 'required|array|min:1',
            'leaveScopeType'      => 'required|in:all,specific',
            'leaveReason'         => 'nullable|string|max:255',
        ], [
            'leaveSelectedMonths.min' => 'Silakan pilih minimal satu bulan cuti.',
        ]);

        if ($this->leaveScopeType === 'specific' && empty($this->leaveConfigIds)) {
            $this->toastError('Silakan pilih minimal satu jenis iuran yang dibebaskan.');
            return;
        }

        $configIds = $this->leaveScopeType === 'specific' ? $this->leaveConfigIds : null;

        $billingService->saveSantriLeave(
            personId: $this->selectedSantriId,
            year: $this->leaveYear,
            months: $this->leaveSelectedMonths,
            scopeType: $this->leaveScopeType,
            configIds: $configIds,
            reason: $this->leaveReason,
            createdByUserId: auth()->id()
        );

        // Deselect any selected bills that became exempt
        $this->selectedBillIds = array_values(array_intersect(
            $this->selectedBillIds,
            $this->unpaidBills->pluck('id')->toArray()
        ));
        $this->previousSelectedBillIds = $this->selectedBillIds;
        $this->payAmount = $this->selectedBillsTotal;

        $this->showLeaveModal = false;
        $this->toastSuccess('Status cuti / bebas tagihan santri berhasil disimpan!');
    }

    public function confirmDeleteSantriLeave(string $leaveId): void
    {
        $leave = SantriLeave::find($leaveId);
        if (!$leave) {
            $this->toastError('Data cuti tidak ditemukan.');
            return;
        }

        $this->deleteLeaveTargetId = $leaveId;
        $this->deleteLeaveData = [
            'santri_name' => $leave->person?->name ?? 'Santri',
            'nis'         => $leave->person?->nis ?? '-',
            'period'      => $leave->period_description,
            'scope'       => $leave->scope_type === 'all' ? 'Semua Iuran Bulanan' : 'Iuran Pilihan Khusus',
            'reason'      => $leave->reason ?: 'Izin Cuti',
        ];
        $this->showDeleteLeaveConfirmModal = true;
    }

    public function cancelDeleteSantriLeave(): void
    {
        $this->showDeleteLeaveConfirmModal = false;
        $this->deleteLeaveTargetId = null;
        $this->deleteLeaveData = [];
    }

    public function executeDeleteSantriLeave(BillingService $billingService): void
    {
        if (!$this->deleteLeaveTargetId) return;

        $billingService->deleteSantriLeave($this->deleteLeaveTargetId);
        $this->showDeleteLeaveConfirmModal = false;
        $this->deleteLeaveTargetId = null;
        $this->deleteLeaveData = [];

        $this->toastSuccess('Status cuti berhasil dibatalkan, tagihan terkait telah dikembalikan ke status belum bayar.');
    }

    public function getActiveSantriLeavesProperty()
    {
        if (!$this->selectedSantriId) return collect();
        return SantriLeave::where('person_id', $this->selectedSantriId)
            ->where('year', $this->cashierYear)
            ->orderBy('start_month', 'asc')
            ->get();
    }

    public function getMonthlyConfigsForLeaveProperty()
    {
        if (!$this->selectedSantriId) {
            return collect();
        }

        $billingService = app(BillingService::class);
        $configs = BillingConfiguration::where('interval', 'monthly')
            ->where('is_active', true)
            ->with('dormitory')
            ->orderBy('type')
            ->get();

        return $configs->filter(function($config) use ($billingService) {
            return $billingService->isSantriInTargetForConfig($config, $this->selectedSantriId);
        })->values();
    }

    public function openDeleteUnpaidModal(string $configId): void
    {
        $config = BillingConfiguration::findOrFail($configId);

        $unpaidCount = Bill::where('billing_config_id', $configId)
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('amount_paid', 0)
            ->count();

        $paidCount = Bill::where('billing_config_id', $configId)
            ->where(function($q) {
                $q->where('amount_paid', '>', 0)
                  ->orWhere('status', 'paid');
            })
            ->count();

        $this->configIdToDelete = $configId;
        $this->deleteUnpaidStats = [
            'config_label' => $config->label,
            'unpaid_count' => $unpaidCount,
            'paid_count' => $paidCount,
            'total_count' => $unpaidCount + $paidCount,
        ];

        $this->showDeleteUnpaidModal = true;
    }

    public function confirmDeleteUnpaidBills(): void
    {
        if ($this->configIdToDelete) {
            $this->deleteAllUnpaidBillsForConfig($this->configIdToDelete);
        }
        $this->showDeleteUnpaidModal = false;
        $this->configIdToDelete = null;
    }

    public function openGeneratePreviewModal(): void
    {
        if (!$this->genMonth) {
            $this->genMonth = (int) now()->format('n');
        }
        if (!$this->genMonthEnd) {
            $this->genMonthEnd = $this->genMonth;
        }

        $validationRules = [
            'genConfigId' => 'required',
            'genMonth'    => 'required|integer|min:1|max:12',
            'genYear'     => 'required|integer|min:2020|max:2030',
        ];

        if ($this->genMode === 'range') {
            $validationRules['genMonthEnd'] = 'required|integer|min:1|max:12';
        }

        $this->validate($validationRules);

        if ($this->genMode === 'range' && $this->genMonthEnd < $this->genMonth) {
            $this->toastError("Bulan akhir penagihan (" . date('F', mktime(0, 0, 0, (int)$this->genMonthEnd, 1)) . ") tidak boleh lebih awal dari bulan awal (" . date('F', mktime(0, 0, 0, (int)$this->genMonth, 1)) . ").");
            return;
        }

        $config = BillingConfiguration::findOrFail($this->genConfigId);
        if (!$config->is_active) {
            $this->toastError("Konfigurasi tarif '{$config->label}' sedang nonaktif. Silakan aktifkan tarif terlebih dahulu di tab Konfigurasi Tarif & Target.");
            return;
        }
        $billingService = new BillingService();
        $targetStudents = $billingService->getTargetPersonsForConfig($config);
        $studentCount = $targetStudents->count();

        $periodsList = [];
        if (in_array($config->interval, ['once', 'insidental', 'event', 'sekali'])) {
            $periodsList[] = [
                'label' => "Insidental ({$this->genYear})",
                'month' => $config->effective_from ? (int)$config->effective_from->format('m') : 1,
            ];
        } elseif ($this->genMode === 'full_year') {
            if (in_array($config->interval, ['semester', '2x_yearly'])) {
                $periodsList[] = ['label' => 'Semester 1 (Jan–Jun)', 'month' => 1];
                $periodsList[] = ['label' => 'Semester 2 (Jul–Des)', 'month' => 7];
            } elseif (in_array($config->interval, ['caturwulan', '3x_yearly'])) {
                $periodsList[] = ['label' => 'Caturwulan 1 (Jan–Apr)', 'month' => 1];
                $periodsList[] = ['label' => 'Caturwulan 2 (Mei–Agt)', 'month' => 5];
                $periodsList[] = ['label' => 'Caturwulan 3 (Sep–Des)', 'month' => 9];
            } elseif (in_array($config->interval, ['triwulan', '4x_yearly'])) {
                $periodsList[] = ['label' => 'Triwulan 1 (Jan–Mar)', 'month' => 1];
                $periodsList[] = ['label' => 'Triwulan 2 (Apr–Jun)', 'month' => 4];
                $periodsList[] = ['label' => 'Triwulan 3 (Jul–Sep)', 'month' => 7];
                $periodsList[] = ['label' => 'Triwulan 4 (Okt–Des)', 'month' => 10];
            } elseif (in_array($config->interval, ['bimulanan', '6x_yearly'])) {
                $periodsList[] = ['label' => 'Dwibulanan 1 (Jan–Feb)', 'month' => 1];
                $periodsList[] = ['label' => 'Dwibulanan 2 (Mar–Apr)', 'month' => 3];
                $periodsList[] = ['label' => 'Dwibulanan 3 (Mei–Jun)', 'month' => 5];
                $periodsList[] = ['label' => 'Dwibulanan 4 (Jul–Agt)', 'month' => 7];
                $periodsList[] = ['label' => 'Dwibulanan 5 (Sep–Okt)', 'month' => 9];
                $periodsList[] = ['label' => 'Dwibulanan 6 (Nov–Des)', 'month' => 11];
            } else {
                $startMonth = (int)$this->genMonth;
                $startYear = (int)$this->genYear;
                for ($i = 0; $i < 12; $i++) {
                    $m = (($startMonth - 1 + $i) % 12) + 1;
                    $y = $startYear + (int)floor(($startMonth - 1 + $i) / 12);
                    $monthName = date('F', mktime(0, 0, 0, $m, 1));
                    $periodsList[] = ['label' => "Bulan {$m} ({$monthName} {$y})", 'month' => $m];
                }
            }
        } elseif ($this->genMode === 'range') {
            $startM = (int)$this->genMonth;
            $endM = (int)$this->genMonthEnd;

            if (in_array($config->interval, ['semester', '2x_yearly'])) {
                for ($p = $startM; $p <= min($endM, 2); $p++) {
                    $month = ($p === 1) ? 1 : 7;
                    $periodsList[] = [
                        'label' => "Semester {$p} (" . ($p === 1 ? 'Jan–Jun' : 'Jul–Des') . ")",
                        'month' => $month,
                        'sub'   => $p,
                    ];
                }
            } elseif (in_array($config->interval, ['caturwulan', '3x_yearly'])) {
                for ($p = $startM; $p <= min($endM, 3); $p++) {
                    $month = ($p - 1) * 4 + 1;
                    $periodsList[] = [
                        'label' => "Caturwulan {$p}",
                        'month' => $month,
                        'sub'   => $p,
                    ];
                }
            } elseif (in_array($config->interval, ['triwulan', '4x_yearly'])) {
                for ($p = $startM; $p <= min($endM, 4); $p++) {
                    $month = ($p - 1) * 3 + 1;
                    $periodsList[] = [
                        'label' => "Triwulan {$p}",
                        'month' => $month,
                        'sub'   => $p,
                    ];
                }
            } elseif (in_array($config->interval, ['bimulanan', '6x_yearly'])) {
                for ($p = $startM; $p <= min($endM, 6); $p++) {
                    $month = ($p - 1) * 2 + 1;
                    $periodsList[] = [
                        'label' => "Dwibulanan {$p}",
                        'month' => $month,
                        'sub'   => $p,
                    ];
                }
            } else {
                for ($m = $startM; $m <= $endM; $m++) {
                    $monthName = date('F', mktime(0, 0, 0, $m, 1));
                    $periodsList[] = [
                        'label' => "Bulan {$m} ({$monthName} {$this->genYear})",
                        'month' => $m,
                    ];
                }
            }
        } else {
            $m = (int)$this->genMonth;
            $label = $this->formatPeriodLabel($config->interval, $m, $this->genYear);
            $periodsList[] = ['label' => $label, 'month' => $m];
        }

        $periodCount = count($periodsList);
        $totalBillsToCreate = $studentCount * $periodCount;
        $totalAmount = (float)$config->amount * $totalBillsToCreate;

        $this->previewGenStats = [
            'config_label'  => $config->label,
            'config_amount' => (float)$config->amount,
            'interval'      => $config->interval,
            'target_type'   => $config->target_type,
            'student_count' => $studentCount,
            'period_count'  => $periodCount,
            'periods'       => $periodsList,
            'total_bills'   => $totalBillsToCreate,
            'total_amount'  => $totalAmount,
            'gen_year'      => $this->genYear,
            'gen_mode'      => $this->genMode,
        ];

        $this->showGeneratePreviewModal = true;
    }

    public function confirmGenerateBills(BillingService $billingService): void
    {
        if ($this->genMode === 'full_year') {
            $this->generateFullAcademicYearFromConfig($billingService);
        } elseif ($this->genMode === 'range') {
            $this->generateRangeBillsFromConfig($billingService);
        } else {
            $this->generateDynamicBills($billingService);
        }
        $this->showGeneratePreviewModal = false;
    }

    public function generateRangeBillsFromConfig(BillingService $billingService): void
    {
        $this->validate([
            'genConfigId' => 'required',
            'genMonth'    => 'required|integer|min:1|max:12',
            'genMonthEnd' => 'required|integer|min:1|max:12',
            'genYear'     => 'required|integer|min:2020|max:2030',
        ]);

        if ($this->genMonthEnd < $this->genMonth) {
            $this->toastError("Bulan akhir penagihan tidak boleh lebih awal dari bulan awal.");
            return;
        }

        $config = BillingConfiguration::findOrFail($this->genConfigId);
        $totalGenerated = 0;
        $totalSkipped = 0;

        $startM = (int)$this->genMonth;
        $endM = (int)$this->genMonthEnd;

        if (in_array($config->interval, ['semester', '2x_yearly'])) {
            for ($p = $startM; $p <= min($endM, 2); $p++) {
                $month = ($p === 1) ? 1 : 7;
                $res = $billingService->generateBillsFromConfig($config->id, $month, $this->genYear, auth()->id() ?: User::first()?->id, $p);
                $totalGenerated += $res['generated'];
                $totalSkipped += $res['skipped'];
            }
            $labelRange = "Semester {$startM} s/d {$endM}";
        } elseif (in_array($config->interval, ['caturwulan', '3x_yearly'])) {
            for ($p = $startM; $p <= min($endM, 3); $p++) {
                $month = ($p - 1) * 4 + 1;
                $res = $billingService->generateBillsFromConfig($config->id, $month, $this->genYear, auth()->id() ?: User::first()?->id, $p);
                $totalGenerated += $res['generated'];
                $totalSkipped += $res['skipped'];
            }
            $labelRange = "Caturwulan {$startM} s/d {$endM}";
        } elseif (in_array($config->interval, ['triwulan', '4x_yearly'])) {
            for ($p = $startM; $p <= min($endM, 4); $p++) {
                $month = ($p - 1) * 3 + 1;
                $res = $billingService->generateBillsFromConfig($config->id, $month, $this->genYear, auth()->id() ?: User::first()?->id, $p);
                $totalGenerated += $res['generated'];
                $totalSkipped += $res['skipped'];
            }
            $labelRange = "Triwulan {$startM} s/d {$endM}";
        } elseif (in_array($config->interval, ['bimulanan', '6x_yearly'])) {
            for ($p = $startM; $p <= min($endM, 6); $p++) {
                $month = ($p - 1) * 2 + 1;
                $res = $billingService->generateBillsFromConfig($config->id, $month, $this->genYear, auth()->id() ?: User::first()?->id, $p);
                $totalGenerated += $res['generated'];
                $totalSkipped += $res['skipped'];
            }
            $labelRange = "Dwibulanan {$startM} s/d {$endM}";
        } else {
            for ($m = $startM; $m <= $endM; $m++) {
                $res = $billingService->generateBillsFromConfig($config->id, $m, $this->genYear, auth()->id() ?: User::first()?->id);
                $totalGenerated += $res['generated'];
                $totalSkipped += $res['skipped'];
            }
            $startName = date('F', mktime(0, 0, 0, $startM, 1));
            $endName   = date('F', mktime(0, 0, 0, $endM, 1));
            $countMonths = ($endM - $startM + 1);
            $labelRange = "{$countMonths} Bulan ({$startName} s/d {$endName} {$this->genYear})";
        }

        $msg = "Tagihan Rentang {$labelRange} untuk iuran '{$config->label}' berhasil diterbitkan: {$totalGenerated} tagihan baru dibuat, {$totalSkipped} tagihan dilewati (sudah ada).";
        session()->flash('message', $msg);
        $this->toastSuccess($msg);
    }

    public function generateDynamicBills(BillingService $billingService): void
    {
        $this->validate([
            'genConfigId' => 'required',
            'genMonth' => 'required|integer|min:1|max:12',
            'genYear' => 'required|integer|min:2020|max:2030',
        ]);

        $config = BillingConfiguration::findOrFail($this->genConfigId);
        $isEventInterval = in_array($config->interval, ['once', 'insidental', 'event', 'sekali']);

        $periodMonth = (int) $this->genMonth;
        $periodSub = null;

        if (in_array($config->interval, ['semester', '2x_yearly'])) {
            $periodSub = ($periodMonth >= 1 && $periodMonth <= 2) ? $periodMonth : 1;
            $periodMonth = ($periodSub - 1) * 6 + 1; // 1 or 7
        } elseif (in_array($config->interval, ['caturwulan', '3x_yearly'])) {
            $periodSub = ($periodMonth >= 1 && $periodMonth <= 3) ? $periodMonth : 1;
            $periodMonth = ($periodSub - 1) * 4 + 1; // 1, 5, 9
        } elseif (in_array($config->interval, ['triwulan', '4x_yearly'])) {
            $periodSub = ($periodMonth >= 1 && $periodMonth <= 4) ? $periodMonth : 1;
            $periodMonth = ($periodSub - 1) * 3 + 1; // 1, 4, 7, 10
        } elseif (in_array($config->interval, ['bimulanan', '6x_yearly'])) {
            $periodSub = ($periodMonth >= 1 && $periodMonth <= 6) ? $periodMonth : 1;
            $periodMonth = ($periodSub - 1) * 2 + 1; // 1, 3, 5, 7, 9, 11
        } elseif ($isEventInterval) {
            $periodMonth = $config->effective_from ? (int)$config->effective_from->format('m') : 1;
        }

        $result = $billingService->generateBillsFromConfig(
            $this->genConfigId,
            $periodMonth,
            $this->genYear,
            auth()->id() ?: User::first()?->id,
            $periodSub
        );

        if ($isEventInterval) {
            session()->flash('message', "Tagihan Insidental '{$config->label}' untuk tahun {$this->genYear} berhasil diterbitkan: {$result['generated']} tagihan baru dibuat, {$result['skipped']} tagihan dilewati (sudah ada).");
        } else {
            $subMsg = $periodSub ? " (Gelombang {$periodSub})" : "";
            session()->flash('message', "Tagihan{$subMsg} berhasil dibuat: {$result['generated']} tagihan baru dibuat, {$result['skipped']} tagihan dilewati (sudah ada).");
        }
    }

    public function generateFullAcademicYearFromConfig(BillingService $billingService): void
    {
        $this->validate([
            'genConfigId' => 'required',
            'genYear' => 'required|integer|min:2020|max:2030',
        ]);

        $config = BillingConfiguration::findOrFail($this->genConfigId);
        $totalGenerated = 0;
        $totalSkipped = 0;

        if ($config->interval === 'monthly') {
            $startMonth = (int)$this->genMonth;
            $startYear = (int)$this->genYear;

            for ($i = 0; $i < 12; $i++) {
                $m = (($startMonth - 1 + $i) % 12) + 1;
                $y = $startYear + (int)floor(($startMonth - 1 + $i) / 12);

                $res = $billingService->generateBillsFromConfig($config->id, $m, $y, auth()->id() ?: User::first()?->id);
                $totalGenerated += $res['generated'];
                $totalSkipped += $res['skipped'];
            }

            $endMonth = (($startMonth - 1 + 11) % 12) + 1;
            $endYear = $startYear + (int)floor(($startMonth - 1 + 11) / 12);

            $startMonthName = date('F', mktime(0, 0, 0, $startMonth, 1));
            $endMonthName = date('F', mktime(0, 0, 0, $endMonth, 1));

            session()->flash('message', "Tagihan 12 Bulan ({$startMonthName} {$startYear} s/d {$endMonthName} {$endYear}) untuk iuran '{$config->label}' berhasil diterbitkan: {$totalGenerated} tagihan baru, {$totalSkipped} tagihan dilewati.");

        } else {
            $periodCount = match($config->interval) {
                'bimulanan', '6x_yearly'  => 6,
                'caturwulan', '3x_yearly' => 3,
                'triwulan', '4x_yearly'   => 4,
                'semester', '2x_yearly'   => 2,
                default                   => 1,
            };

            if ($periodCount > 1) {
                $startMonth = (int)($this->genMonth ?: 1);
                $startYear  = (int)($this->genYear ?: date('Y'));
                $stepMonths = match($config->interval) {
                    'bimulanan', '6x_yearly'  => 2,
                    'caturwulan', '3x_yearly' => 4,
                    'triwulan', '4x_yearly'   => 3,
                    'semester', '2x_yearly'   => 6,
                    default                   => 12,
                };

                for ($p = 1; $p <= $periodCount; $p++) {
                    $offset = ($p - 1) * $stepMonths;
                    $monthForCycle = (($startMonth - 1 + $offset) % 12) + 1;
                    $yearForCycle  = $startYear + (int)floor(($startMonth - 1 + $offset) / 12);

                    $res = $billingService->generateBillsFromConfig($config->id, $monthForCycle, $yearForCycle, auth()->id() ?: User::first()?->id, $p);
                    $totalGenerated += $res['generated'];
                    $totalSkipped += $res['skipped'];
                }
                $typeName = match($periodCount) { 6 => 'Dwibulanan', 3 => 'Caturwulan', 4 => 'Triwulan', default => 'Semester' };
                session()->flash('message', "Tagihan {$periodCount} {$typeName} (mulai Bulan {$startMonth}/{$startYear}) untuk iuran '{$config->label}' berhasil diterbitkan: {$totalGenerated} tagihan baru, {$totalSkipped} tagihan dilewati.");
            } else {
                $res = $billingService->generateBillsFromConfig($config->id, $this->genMonth, $this->genYear, auth()->id() ?: User::first()?->id);
                session()->flash('message', "Tagihan iuran '{$config->label}' untuk periode {$this->genMonth}/{$this->genYear} berhasil diterbitkan: {$res['generated']} tagihan baru, {$res['skipped']} tagihan dilewati.");
            }
        }
    }

    public function generateCalendarYearFromConfig(BillingService $billingService): void
    {
        $this->validate([
            'genConfigId' => 'required',
            'genYear' => 'required|integer|min:2020|max:2030',
        ]);

        $config = BillingConfiguration::findOrFail($this->genConfigId);
        $totalGenerated = 0;
        $totalSkipped = 0;

        if ($config->interval === 'monthly') {
            // Generate 12 months starting from January of genYear to December of genYear
            for ($m = 1; $m <= 12; $m++) {
                $res = $billingService->generateBillsFromConfig($config->id, $m, $this->genYear, auth()->id() ?: User::first()?->id);
                $totalGenerated += $res['generated'];
                $totalSkipped += $res['skipped'];
            }

            session()->flash('message', "Tagihan 1 Tahun Kalender (Jan-Des {$this->genYear}) untuk iuran '{$config->label}' berhasil diterbitkan: {$totalGenerated} tagihan baru, {$totalSkipped} tagihan dilewati.");
        } else {
            $this->generateFullAcademicYearFromConfig($billingService);
        }
    }

    public function generateCustom12MonthsFromConfig(BillingService $billingService): void
    {
        $this->validate([
            'genConfigId' => 'required',
            'genMonth' => 'required|integer|min:1|max:12',
            'genYear' => 'required|integer|min:2020|max:2030',
        ]);

        $config = BillingConfiguration::findOrFail($this->genConfigId);
        $totalGenerated = 0;
        $totalSkipped = 0;

        if ($config->interval === 'monthly') {
            $currM = $this->genMonth;
            $currY = $this->genYear;

            for ($i = 0; $i < 12; $i++) {
                $res = $billingService->generateBillsFromConfig($config->id, $currM, $currY, auth()->id() ?: User::first()?->id);
                $totalGenerated += $res['generated'];
                $totalSkipped += $res['skipped'];

                $currM++;
                if ($currM > 12) {
                    $currM = 1;
                    $currY++;
                }
            }

            session()->flash('message', "Tagihan 12 Bulan berurutan untuk iuran '{$config->label}' berhasil diterbitkan: {$totalGenerated} tagihan baru, {$totalSkipped} tagihan dilewati.");
        } else {
            $this->generateFullAcademicYearFromConfig($billingService);
        }
    }

    public function deleteBatchGeneration(string $configId, int $month, int $year): void
    {
        $config = BillingConfiguration::findOrFail($configId);

        // Security check for unit manager delegation
        $user = auth()->user();
        $isCentral = $user && ($user->hasRole('super-admin') || $user->hasRole('manajemen') || $user->hasRole('bendahara-pondok') || $user->hasRole('bendahara-pusat'));
        
        if (!$isCentral && $user) {
            $userRoles = $user->roles->pluck('name')->toArray();
            $userId = $user->id;

            $hasAccess = false;
            if (is_null($config->manager_role) && is_null($config->manager_ids)) {
                $hasAccess = true;
            } elseif (!is_null($config->manager_ids) && in_array($userId, (array)$config->manager_ids)) {
                $hasAccess = true;
            } elseif (!is_null($config->manager_role)) {
                foreach ($userRoles as $role) {
                    if (str_contains($config->manager_role, $role)) {
                        $hasAccess = true;
                        break;
                    }
                }
            }

            if (!$hasAccess) {
                session()->flash('error', 'Anda tidak memiliki akses untuk menghapus tagihan dari tarif ini.');
                return;
            }
        }

        $bills = Bill::where('billing_config_id', $configId)
            ->where('period_month', $month)
            ->where('period_year', $year)
            ->get();

        $deletedCount = 0;
        $skippedPaid = 0;

        foreach ($bills as $bill) {
            if ($bill->amount_paid > 0 || $bill->status === 'paid' || $bill->status === 'partial') {
                $skippedPaid++;
                continue;
            }

            $bill->delete();
            $deletedCount++;
        }

        if ($skippedPaid > 0) {
            session()->flash('message', "Berhasil menghapus {$deletedCount} tagihan belum dibayar. {$skippedPaid} tagihan dilewati karena sudah ada pembayaran.");
        } else {
            session()->flash('message', "Berhasil menghapus seluruh {$deletedCount} tagihan untuk periode {$month}/{$year}.");
        }
    }

    public function deleteAllUnpaidBillsForConfig(string $configId): void
    {
        $config = BillingConfiguration::findOrFail($configId);

        // Security check for unit manager delegation
        $user = auth()->user();
        $isCentral = $user && ($user->hasRole('super-admin') || $user->hasRole('manajemen') || $user->hasRole('bendahara-pondok') || $user->hasRole('bendahara-pusat'));
        
        if (!$isCentral && $user) {
            $userRoles = $user->roles->pluck('name')->toArray();
            $userId = $user->id;

            $hasAccess = false;
            if (is_null($config->manager_role) && is_null($config->manager_ids)) {
                $hasAccess = true;
            } elseif (!is_null($config->manager_ids) && in_array($userId, (array)$config->manager_ids)) {
                $hasAccess = true;
            } elseif (!is_null($config->manager_role)) {
                foreach ($userRoles as $role) {
                    if (str_contains($config->manager_role, $role)) {
                        $hasAccess = true;
                        break;
                    }
                }
            }

            if (!$hasAccess) {
                session()->flash('error', 'Anda tidak memiliki akses untuk menghapus tagihan dari tarif ini.');
                return;
            }
        }

        $sessionMsg = "Berhasil memproses tindakan.";
    }

    public function viewHistoryDetail(string $configId, int $month, int $year, ?int $sub = null): void
    {
        $this->historyDetailConfigId = $configId;
        $this->historyDetailMonth = $month;
        $this->historyDetailYear = $year;
        $this->historyDetailSub = $sub;
        $this->historyDetailSearch = '';
        $this->historyDetailStatusFilter = '';
        $this->resetPage('historyDetailNavPage');
    }

    public function closeHistoryDetail(): void
    {
        $this->historyDetailConfigId = null;
        $this->historyDetailMonth = null;
        $this->historyDetailYear = null;
        $this->historyDetailSub = null;
        $this->historyDetailSearch = '';
        $this->historyDetailStatusFilter = '';
    }

    public function updatedHistoryDetailSearch(): void
    {
        $this->resetPage('historyDetailNavPage');
    }

    public function updatedHistoryDetailStatusFilter(): void
    {
        $this->resetPage('historyDetailNavPage');
    }

    public function getHistoryDetailStatsProperty(): array
    {
        if (!$this->historyDetailConfigId || !$this->historyDetailYear) {
            return [];
        }

        $config = BillingConfiguration::find($this->historyDetailConfigId);

        $query = Bill::where('billing_config_id', $this->historyDetailConfigId)
            ->where('period_year', $this->historyDetailYear);

        if ($this->historyDetailSub) {
            $query->where('period_sub', $this->historyDetailSub);
        } else {
            $query->where('period_month', $this->historyDetailMonth);
        }

        $bills = $query->get();

        $totalCount = $bills->count();
        $totalAmount = $bills->sum('amount');

        $paidBills = $bills->where('status', 'paid');
        $paidCount = $paidBills->count();
        $paidAmount = $paidBills->sum('amount');

        $partialBills = $bills->where('status', 'partial');
        $partialCount = $partialBills->count();
        $partialRemaining = $partialBills->sum(fn($b) => $b->amount - $b->amount_paid);

        $unpaidBills = $bills->where('status', 'unpaid');
        $unpaidCount = $unpaidBills->count();
        $unpaidAmount = $unpaidBills->sum('amount');

        $progressPercent = $totalCount > 0 ? round(($paidCount / $totalCount) * 100, 1) : 0;

        return [
            'config_label'      => $config?->label ?? 'Iuran',
            'interval'          => $config?->interval ?? 'monthly',
            'period_label'      => $this->formatPeriodLabel($config?->interval, $this->historyDetailMonth, $this->historyDetailYear, $this->historyDetailSub),
            'total_count'       => $totalCount,
            'total_amount'      => $totalAmount,
            'paid_count'        => $paidCount,
            'paid_amount'       => $paidAmount,
            'partial_count'     => $partialCount,
            'partial_remaining' => $partialRemaining,
            'unpaid_count'      => $unpaidCount,
            'unpaid_amount'     => $unpaidAmount,
            'progress_percent'  => $progressPercent,
            'created_at'        => $bills->first()?->created_at,
        ];
    }

    public function getHistoryDetailBillsProperty()
    {
        if (!$this->historyDetailConfigId || !$this->historyDetailYear) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);
        }

        $query = Bill::where('billing_config_id', $this->historyDetailConfigId)
            ->where('period_year', $this->historyDetailYear)
            ->with(['person', 'person.santriProfile']);

        if ($this->historyDetailSub) {
            $query->where('period_sub', $this->historyDetailSub);
        } else {
            $query->where('period_month', $this->historyDetailMonth);
        }

        if ($this->historyDetailStatusFilter !== '') {
            $query->where('status', $this->historyDetailStatusFilter);
        }

        if (trim($this->historyDetailSearch) !== '') {
            $search = '%' . trim($this->historyDetailSearch) . '%';
            $query->whereHas('person', function($q) use ($search) {
                $q->where('name', 'like', $search)
                  ->orWhere('nik', 'like', $search)
                  ->orWhereHas('santriProfile', function($sq) use ($search) {
                      $sq->where('additional_info->nis', 'like', $search)
                        ->orWhere('additional_info->nisn', 'like', $search);
                  });
            });
        }

        return $query->orderBy('status', 'desc')->paginate(15, ['*'], 'historyDetailNavPage');
    }

    public function openBatchDeleteConfirmModal(string $configId, int $month, int $year): void
    {
        $config = BillingConfiguration::findOrFail($configId);

        // Security check for unit manager delegation
        $user = auth()->user();
        $isCentral = $user && ($user->hasRole('super-admin') || $user->hasRole('manajemen') || $user->hasRole('bendahara-pondok') || $user->hasRole('bendahara-pusat'));
        
        if (!$isCentral && $user) {
            $userRoles = $user->roles->pluck('name')->toArray();
            $userId = $user->id;

            $hasAccess = false;
            if (is_null($config->manager_role) && is_null($config->manager_ids)) {
                $hasAccess = true;
            } elseif (!is_null($config->manager_ids) && in_array($userId, (array)$config->manager_ids)) {
                $hasAccess = true;
            } elseif (!is_null($config->manager_role)) {
                foreach ($userRoles as $role) {
                    if (str_contains($config->manager_role, $role)) {
                        $hasAccess = true;
                        break;
                    }
                }
            }

            if (!$hasAccess) {
                session()->flash('error', 'Anda tidak memiliki akses untuk menghapus tagihan dari tarif ini.');
                return;
            }
        }

        $query = Bill::where('billing_config_id', $configId)
            ->where('period_year', $year)
            ->where('status', 'unpaid')
            ->where('amount_paid', 0);

        if (in_array($config->interval, ['semester', '2x_yearly'])) {
            $semMonths = ($month >= 7 || $month == 2) ? [7, 2] : [1];
            $query->whereIn('period_month', $semMonths);
        } else {
            $query->where('period_month', $month);
        }

        $unpaidBills = $query->get();

        $this->deleteType = 'batch';
        $this->deleteConfigId = $configId;
        $this->deletePeriodMonth = $month;
        $this->deletePeriodYear = $year;

        $periodLabel = $this->formatPeriodLabel($config->interval, $month, $year);

        $this->deleteConfirmData = [
            'title'        => 'Hapus Massal Tagihan Belum Dibayar (Unpaid)',
            'config_label' => $config->label,
            'period_label' => $periodLabel,
            'count'        => $unpaidBills->count(),
            'total_amount' => $unpaidBills->sum('amount'),
            'warning'      => 'Seluruh tagihan yang belum dibayar pada periode ini akan dihapus permanen. Tagihan yang sudah dibayar/cicilan TIDAK akan terpengaruh.',
        ];

        $this->showDeleteConfirmModal = true;
    }

    public function openIndividualDeleteConfirmModal(string $billId): void
    {
        $bill = Bill::with(['config', 'person'])->findOrFail($billId);

        if ($bill->status === 'paid' || $bill->amount_paid > 0) {
            session()->flash('error', 'Tagihan yang sudah dibayar lunas atau dicicil tidak dapat dihapus demi integritas pembukuan.');
            return;
        }

        $this->deleteType = 'individual';
        $this->deleteBillId = $billId;

        $periodLabel = $this->formatPeriodLabel($bill->config?->interval, $bill->period_month, $bill->period_year, $bill->period_sub);

        $this->deleteConfirmData = [
            'title'        => 'Hapus Tagihan Santri Spesifik',
            'santri_name'  => $bill->person?->name ?? 'Santri',
            'nis'          => $bill->person?->nis ?? '-',
            'config_label' => $bill->config?->label ?? str_replace('_', ' ', $bill->bill_type),
            'period_label' => $periodLabel,
            'amount'       => $bill->amount,
            'warning'      => 'Tagihan untuk santri ini akan dibatalkan & dihapus dari sistem. Tagihan santri lainnya dalam periode ini tetap aman.',
        ];

        $this->showDeleteConfirmModal = true;
    }

    public function executeConfirmedDeletion(): void
    {
        if ($this->deleteType === 'batch' && $this->deleteConfigId) {
            $config = BillingConfiguration::find($this->deleteConfigId);
            $query = Bill::where('billing_config_id', $this->deleteConfigId)
                ->where('period_year', $this->deletePeriodYear)
                ->where('status', 'unpaid')
                ->where('amount_paid', 0);

            if (in_array($config?->interval, ['semester', '2x_yearly'])) {
                $semMonths = ($this->deletePeriodMonth >= 7 || $this->deletePeriodMonth == 2) ? [7, 2] : [1];
                $query->whereIn('period_month', $semMonths);
            } else {
                $query->where('period_month', $this->deletePeriodMonth);
            }

            $bills = $query->get();

            $deletedCount = 0;
            foreach ($bills as $b) {
                $b->delete();
                $deletedCount++;
            }

            session()->flash('message', "Berhasil membatalkan & menghapus massal {$deletedCount} tagihan belum dibayar untuk '{$config?->label}'.");

            if ($this->historyDetailConfigId === $this->deleteConfigId && $this->historyDetailYear === $this->deletePeriodYear) {
                $this->closeHistoryDetail();
            }
        } elseif ($this->deleteType === 'individual' && $this->deleteBillId) {
            $bill = Bill::with(['config', 'person'])->find($this->deleteBillId);
            if ($bill && $bill->status === 'unpaid' && $bill->amount_paid == 0) {
                $santriName = $bill->person?->name;
                $configLabel = $bill->config?->label;
                $bill->delete();
                session()->flash('message', "Berhasil menghapus tagihan '{$configLabel}' milik santri {$santriName}.");
            }
        }

        $this->showDeleteConfirmModal = false;
        $this->deleteType = null;
        $this->deleteBillId = null;
        $this->deleteConfigId = null;
    }

    public function formatPeriodLabel(?string $interval, int $month, int $year, ?int $sub = null): string
    {
        if (in_array($interval, ['bimulanan', '6x_yearly'])) {
            $labels = [
                1 => 'Dwibulanan 1 (Jan–Feb)',
                2 => 'Dwibulanan 2 (Mar–Apr)',
                3 => 'Dwibulanan 3 (Mei–Jun)',
                4 => 'Dwibulanan 4 (Jul–Agt)',
                5 => 'Dwibulanan 5 (Sep–Okt)',
                6 => 'Dwibulanan 6 (Nov–Des)',
            ];
            $bNum = $sub ?? ($month > 6 ? (int)ceil($month / 2) : $month);
            return ($labels[$bNum] ?? "Dwibulanan {$bNum}") . " {$year}";
        }

        if (in_array($interval, ['triwulan', '4x_yearly'])) {
            $labels = [
                1 => 'Triwulan 1 (Jan–Mar)',
                2 => 'Triwulan 2 (Apr–Jun)',
                3 => 'Triwulan 3 (Jul–Sep)',
                4 => 'Triwulan 4 (Okt–Des)',
            ];
            $twNum = $sub ?? ($month > 4 ? (int)ceil($month / 3) : $month);
            return ($labels[$twNum] ?? "Triwulan {$twNum}") . " {$year}";
        }

        if (in_array($interval, ['caturwulan', '3x_yearly'])) {
            $labels = [
                1 => 'Caturwulan 1 (Jan–Apr)',
                2 => 'Caturwulan 2 (Mei–Agt)',
                3 => 'Caturwulan 3 (Sep–Des)',
            ];
            $cwNum = $sub ?? ($month > 3 ? ($month <= 4 ? 1 : ($month <= 8 ? 2 : 3)) : $month);
            return ($labels[$cwNum] ?? "Caturwulan {$cwNum}") . " {$year}";
        }

        if (in_array($interval, ['semester', '2x_yearly'])) {
            $semNum = ($sub === 2 || $month >= 7 || $month === 2) ? 2 : 1;
            return "Semester {$semNum} {$year}";
        }

        if (in_array($interval, ['once', 'insidental', 'event', 'sekali'])) {
            return "Insidental ({$year})";
        }

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $mName = $monthNames[$month] ?? "Bulan {$month}";
        $subLabel = $sub ? " Gel.{$sub}" : "";

        return "{$mName} {$year}{$subLabel}";
    }



    public bool   $showTariffActionModal = false;
    public ?string $tariffActionConfigId = null;
    public string  $tariffActionType     = ''; // 'toggle_status' | 'delete'
    public array   $tariffActionData     = [];

    public function openTariffActionModal(string $configId, string $actionType): void
    {
        $config = BillingConfiguration::find($configId);
        if (!$config) {
            $this->toastError('Konfigurasi tarif tidak ditemukan.');
            return;
        }

        $labelBase = $config->label ?: str_replace('_', ' ', $config->type);
        $this->tariffActionConfigId = $configId;
        $this->tariffActionType     = $actionType;

        if ($actionType === 'toggle_status') {
            $isActivating = !$config->is_active;
            $this->tariffActionData = [
                'title'        => $isActivating ? 'Konfirmasi Aktifkan Tarif' : 'Konfirmasi Nonaktifkan Tarif',
                'message'      => $isActivating 
                    ? "Apakah Anda YAKIN ingin mengaktifkan kembali tarif '{$labelBase}'? Tarif ini akan dapat diterbitkan kembali ke santri di periode mendatang."
                    : "Apakah Anda YAKIN ingin menonaktifkan tarif '{$labelBase}'? Tarif ini tidak akan muncul di opsi penerbitan bulan berikutnya, tetapi riwayat tagihan terdahulu tetap 100% aman.",
                'button_text'  => $isActivating ? 'Ya, Aktifkan Kembali' : 'Ya, Nonaktifkan Tarif',
                'button_color' => $isActivating ? 'emerald' : 'amber',
                'label'        => $labelBase,
                'amount'       => $config->amount,
                'status_now'   => $config->is_active ? 'Aktif' : 'Nonaktif',
            ];
        } elseif ($actionType === 'delete') {
            $issuedCount = Bill::where('billing_config_id', $configId)->count();
            if ($issuedCount > 0) {
                $this->toastError("Tarif '{$labelBase}' tidak dapat dihapus permanent karena sudah memiliki {$issuedCount} tagihan terbit. Silakan gunakan tombol 'Nonaktifkan' untuk mematikan penerbitan tarif ini.");
                return;
            }

            $this->tariffActionData = [
                'title'        => 'Konfirmasi Hapus Permanent Tarif',
                'message'      => "Apakah Anda YAKIN ingin menghapus permanent tarif '{$labelBase}'? Tarif ini belum pernah diterbitkan ke santri dan akan dihapus dari sistem.",
                'button_text'  => 'Ya, Hapus Permanent',
                'button_color' => 'rose',
                'label'        => $labelBase,
                'amount'       => $config->amount,
                'status_now'   => $config->is_active ? 'Aktif' : 'Nonaktif',
            ];
        }

        $this->showTariffActionModal = true;
    }

    public function executeConfirmedTariffAction(): void
    {
        $this->showTariffActionModal = false;

        if ($this->tariffActionType === 'toggle_status' && $this->tariffActionConfigId) {
            $this->toggleConfigStatus($this->tariffActionConfigId);
        } elseif ($this->tariffActionType === 'delete' && $this->tariffActionConfigId) {
            $this->deleteConfig($this->tariffActionConfigId);
        }

        $this->tariffActionConfigId = null;
        $this->tariffActionType     = '';
    }

    public function duplicateConfig(string $id): void
    {
        $config = BillingConfiguration::find($id);
        if (!$config) {
            $this->toastError('Konfigurasi tarif tidak ditemukan.');
            return;
        }

        $labelBase = $config->label ?: str_replace('_', ' ', $config->type);
        $this->toastSuccess("Membuka form pembuatan tarif salinan dari '{$labelBase}'.");
        $this->redirect(route('keuangan.billing.create', ['copy_from' => $id]), navigate: true);
    }

    public function toggleConfigStatus(string $id): void
    {
        $config = BillingConfiguration::find($id);
        if (!$config) {
            $this->toastError('Konfigurasi tarif tidak ditemukan.');
            return;
        }

        $config->is_active = !$config->is_active;
        $config->save();

        $statusLabel = $config->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';
        $labelBase = $config->label ?: str_replace('_', ' ', $config->type);
        $this->toastSuccess("Tarif '{$labelBase}' berhasil {$statusLabel}.");
    }

    public function deleteConfig(string $id): void
    {
        $config = BillingConfiguration::find($id);
        if (!$config) {
            $this->toastError('Konfigurasi tarif tidak ditemukan.');
            return;
        }

        $labelBase = $config->label ?: str_replace('_', ' ', $config->type);
        $issuedCount = Bill::where('billing_config_id', $id)->count();
        if ($issuedCount > 0) {
            $this->toastError("Tarif '{$labelBase}' tidak dapat dihapus permanent karena sudah memiliki {$issuedCount} tagihan terbit. Silakan gunakan tombol 'Nonaktifkan' untuk mematikan penerbitan tarif ini.");
            return;
        }

        $config->delete();
        $this->toastSuccess("Konfigurasi tarif '{$labelBase}' berhasil dihapus.");
    }





    public function selectSantri(string $id): void
    {
        $this->selectedSantriId = $id;
        $this->selectedBillIds  = [];
        $this->previousSelectedBillIds = [];
        $this->payAmount        = 0.00;
        $this->searchQuery      = '';
        $this->cashierFifoNotice = null;
        $this->cashierFifoBudget = '';
        $this->cashierOriginYear = null;

        // Track recently selected santri (max 5, no duplicates)
        $this->recentSantriIds = array_values(array_unique(
            array_merge([$id], array_filter($this->recentSantriIds, fn($r) => $r !== $id))
        ));
        if (count($this->recentSantriIds) > 5) {
            $this->recentSantriIds = array_slice($this->recentSantriIds, 0, 5);
        }
    }

    public function toggleCashierFifo(): void
    {
        $this->cashierFifoEnabled = !$this->cashierFifoEnabled;
        $this->cashierFifoNotice = $this->cashierFifoEnabled
            ? 'Mode FIFO Lintas Tahun aktif: memilih bulan baru akan otomatis mengikutsertakan tunggakan sebelumnya.'
            : 'Mode Bebas aktif: kasir dapat memilih tagihan secara bebas tanpa urutan FIFO otomatis.';
    }

    public function dismissCashierFifoNotice(): void
    {
        $this->cashierFifoNotice = null;
    }

    public function jumpCashierToYear(int $targetYear): void
    {
        if ($this->cashierOriginYear === null) {
            $this->cashierOriginYear = (int) $this->cashierYear;
        }
        $this->cashierYear = $targetYear;
    }

    public function jumpCashierBackToOriginYear(): void
    {
        $this->cashierYear = $this->cashierOriginYear ?? (int) now()->format('Y');
        $this->cashierOriginYear = null;
    }

    public function incrementCashierYear(): void
    {
        $this->cashierYear++;
    }

    public function decrementCashierYear(): void
    {
        $this->cashierYear--;
    }

    public function setExactPayAmount(): void
    {
        $this->payAmount = $this->selectedBillsTotal;
    }

    public function selectCashierQuickMode(string $mode): void
    {
        if (!$this->selectedSantriId) {
            return;
        }

        $this->cashierFifoNotice = null;

        if ($mode === 'clear') {
            $this->selectedBillIds = [];
            $this->previousSelectedBillIds = [];
            $this->payAmount = 0.00;
            $this->cashierFifoBudget = '';
            return;
        }

        $unpaid = $this->sortBillsFifo($this->unpaidBills);
        $nowMonth = (int) now()->format('n');
        $nowYear  = (int) now()->format('Y');

        if ($mode === 'all_with_future') {
            $ids = $unpaid->pluck('id')->map('strval')->values()->toArray();
            $this->selectedBillIds = $ids;
            $this->previousSelectedBillIds = $ids;
            $this->payAmount = $this->selectedBillsTotal;
            $this->cashierFifoNotice = count($ids) > 0
                ? 'Seluruh ' . count($ids) . ' tagihan (termasuk periode mendatang) dipilih sekaligus.'
                : 'Alhamdulillah, semua tagihan santri sudah lunas.';
            return;
        }

        if ($mode === 'due_now') {
            $dueBills = $unpaid->filter(function ($b) use ($nowMonth, $nowYear) {
                return !$this->isBillFuturePeriod($b, $nowMonth, $nowYear);
            });
            $ids = $dueBills->pluck('id')->map('strval')->values()->toArray();
            $this->selectedBillIds = $ids;
            $this->previousSelectedBillIds = $ids;
            $this->payAmount = $this->selectedBillsTotal;
            $this->cashierFifoNotice = count($ids) > 0
                ? count($ids) . ' tagihan tunggakan & bulan berjalan berhasil dipilih.'
                : 'Tidak ada tagihan jatuh tempo s.d. bulan ini.';
        }
    }

    /**
     * Alokasi otomatis FIFO berdasarkan nominal uang yang diserahkan santri/wali.
     */
    public function applyCashierFifoBudget(): void
    {
        if (!$this->selectedSantriId) {
            return;
        }

        $budget = (float) preg_replace('/[^0-9]/', '', (string) $this->cashierFifoBudget);
        if ($budget <= 0) {
            $this->toastWarning('Masukkan nominal uang terlebih dahulu (misal: 150000).');
            return;
        }

        $ordered = $this->sortBillsFifo($this->unpaidBills);
        if ($ordered->isEmpty()) {
            $this->toastInfo('Santri ini tidak memiliki tagihan belum lunas.');
            return;
        }

        $pickedIds = [];
        $remainingBudget = $budget;
        $fullCount = 0;
        $partialCount = 0;
        $totalPickedRemaining = 0.0;

        foreach ($ordered as $bill) {
            if ($remainingBudget <= 0) {
                break;
            }
            $rem = max(0, (float) $bill->amount - (float) $bill->amount_paid);
            if ($rem <= 0) {
                continue;
            }

            $pickedIds[] = (string) $bill->id;
            $totalPickedRemaining += $rem;

            if ($remainingBudget >= $rem) {
                $fullCount++;
                $remainingBudget -= $rem;
            } else {
                $partialCount++;
                $remainingBudget = 0;
            }
        }

        $this->selectedBillIds = $pickedIds;
        $this->previousSelectedBillIds = $pickedIds;
        $this->payAmount = min($budget, $totalPickedRemaining);

        $excess = max(0, $budget - $totalPickedRemaining);
        $msg = "Auto-FIFO Rp " . number_format($this->payAmount, 0, ',', '.') . ": {$fullCount} tagihan Lunas"
            . ($partialCount > 0 ? " + {$partialCount} tagihan Cicilan." : ".");
        if ($excess > 0) {
            $msg .= " (Lebih bayar Rp " . number_format($excess, 0, ',', '.') . " — nominal disesuaikan pas ke total tagihan).";
        }

        $this->cashierFifoNotice = $msg;
        $this->toastSuccess($msg, 'Alokasi FIFO Diterapkan');
    }

    public function updatedSelectedBillIds(): void
    {
        $this->cashierFifoNotice = null;

        if (!$this->cashierFifoEnabled) {
            $this->selectedBillIds = array_values(array_unique($this->selectedBillIds));
            $this->previousSelectedBillIds = $this->selectedBillIds;
            $this->payAmount = $this->selectedBillsTotal;
            return;
        }

        // Group unpaid bills by unique config or bill_type
        $unpaidGrouped = $this->unpaidBills->groupBy(function ($b) {
            return $b->billing_config_id ? ('config_' . $b->billing_config_id) : ('type_' . $b->bill_type);
        });

        $added   = array_diff($this->selectedBillIds, $this->previousSelectedBillIds);
        $removed = array_diff($this->previousSelectedBillIds, $this->selectedBillIds);

        $autoAddedCount = 0;
        $autoRemovedCount = 0;

        // Process added: TRUE CROSS-YEAR FIFO auto-select prior unpaid bills of the same iuran/config
        foreach ($added as $billId) {
            $bill = Bill::with('config')->find($billId);
            if (!$bill || $this->isNonFifoBill($bill)) {
                continue;
            }

            $groupKey = $bill->billing_config_id ? ('config_' . $bill->billing_config_id) : ('type_' . $bill->bill_type);
            if (!isset($unpaidGrouped[$groupKey])) {
                continue;
            }

            $targetRank = $this->billChronologyRank($bill);

            foreach ($unpaidGrouped[$groupKey] as $ub) {
                if ($ub->id === $bill->id || $this->isNonFifoBill($ub)) {
                    continue;
                }

                $ubRank = $this->billChronologyRank($ub);
                $isOlder = ($ubRank < $targetRank) || ($ubRank === $targetRank && $ub->created_at < $bill->created_at);

                if ($isOlder && !in_array($ub->id, $this->selectedBillIds)) {
                    $this->selectedBillIds[] = $ub->id;
                    $autoAddedCount++;
                }
            }
        }

        // Process removed: TRUE CROSS-YEAR FIFO auto-deselect succeeding unpaid bills of the same iuran/config
        foreach ($removed as $billId) {
            $bill = Bill::with('config')->find($billId);
            if (!$bill || $this->isNonFifoBill($bill)) {
                continue;
            }

            $groupKey = $bill->billing_config_id ? ('config_' . $bill->billing_config_id) : ('type_' . $bill->bill_type);
            if (!isset($unpaidGrouped[$groupKey])) {
                continue;
            }

            $targetRank = $this->billChronologyRank($bill);

            foreach ($unpaidGrouped[$groupKey] as $ub) {
                if ($ub->id === $bill->id || $this->isNonFifoBill($ub)) {
                    continue;
                }

                $ubRank = $this->billChronologyRank($ub);
                $isNewer = ($ubRank > $targetRank) || ($ubRank === $targetRank && $ub->created_at > $bill->created_at);

                if ($isNewer && in_array($ub->id, $this->selectedBillIds)) {
                    $this->selectedBillIds = array_diff($this->selectedBillIds, [$ub->id]);
                    $autoRemovedCount++;
                }
            }
        }

        if ($autoAddedCount > 0) {
            $this->cashierFifoNotice = "FIFO Otomatis: {$autoAddedCount} tagihan periode sebelumnya ikut dipilih agar urutan pelunasan tertib.";
        } elseif ($autoRemovedCount > 0) {
            $this->cashierFifoNotice = "FIFO Otomatis: {$autoRemovedCount} tagihan periode berikutnya ikut dibatalkan karena bulan sebelumnya belum dipilih.";
        }

        $this->selectedBillIds = array_values(array_unique($this->selectedBillIds));
        $this->previousSelectedBillIds = $this->selectedBillIds;
        $this->payAmount = $this->selectedBillsTotal;
    }

    private function isNonFifoBill(Bill $bill): bool
    {
        $interval = $bill->config?->interval ?? '';
        return in_array($interval, ['once', 'insidental', 'event', 'sekali'])
            || in_array($bill->bill_type, ['kitab', 'pendaftaran', 'event_iuran', 'majek_pagi', 'majek_sore', 'majek', 'pinjaman']);
    }

    private function billChronologyRank(Bill $bill): int
    {
        $y = (int) ($bill->period_year ?? 2000);
        $m = (int) ($bill->period_month ?? 1);
        $s = (int) ($bill->period_sub ?? 0);
        return ($y * 10000) + ($m * 100) + $s;
    }

    private function isBillFuturePeriod(Bill $bill, int $nowMonth, int $nowYear): bool
    {
        if ($this->isNonFifoBill($bill)) {
            return false;
        }
        $bYear = (int) ($bill->period_year ?? $nowYear);
        $bMonth = (int) ($bill->period_month ?? 0);

        if ($bYear > $nowYear) {
            return true;
        }
        if ($bYear === $nowYear && $bMonth > $nowMonth) {
            return true;
        }
        return false;
    }

    private function sortBillsFifo($bills)
    {
        return $bills->sort(function ($a, $b) {
            $rankA = $this->billChronologyRank($a);
            $rankB = $this->billChronologyRank($b);
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }
            $dueA = $a->due_date ? $a->due_date->timestamp : PHP_INT_MAX;
            $dueB = $b->due_date ? $b->due_date->timestamp : PHP_INT_MAX;
            if ($dueA !== $dueB) {
                return $dueA <=> $dueB;
            }
            return $a->created_at <=> $b->created_at;
        })->values();
    }

    public function selectTunggakan(): void
    {
        $tunggakanIds = $this->tunggakanLamaBills->pluck('id')->toArray();
        $this->selectedBillIds = array_values(array_unique(array_merge($this->selectedBillIds, $tunggakanIds)));
        $this->previousSelectedBillIds = $this->selectedBillIds;
        $this->payAmount = $this->selectedBillsTotal;
    }

    public function deselectTunggakan(): void
    {
        $tunggakanIds = $this->tunggakanLamaBills->pluck('id')->toArray();
        $this->selectedBillIds = array_values(array_diff($this->selectedBillIds, $tunggakanIds));
        $this->previousSelectedBillIds = $this->selectedBillIds;
        $this->payAmount = $this->selectedBillsTotal;
    }

    public function selectUpToCurrentMonth(string $configId): void
    {
        if (!$this->selectedSantriId) {
            return;
        }

        $nowMonth = (int) now()->format('n');
        $nowYear = (int) now()->format('Y');

        $bills = Bill::where('person_id', $this->selectedSantriId)
            ->where('billing_config_id', $configId)
            ->where('period_year', $this->cashierYear)
            ->whereIn('status', ['unpaid', 'partial'])
            ->get();

        $selectedAdd = [];
        foreach ($bills as $bill) {
            // For past years, all months are due. For current year, up to nowMonth. For future years, also up to nowMonth if available.
            $isDueOrCurrent = ($this->cashierYear < $nowYear) 
                || ($this->cashierYear === $nowYear && $bill->period_month <= $nowMonth)
                || ($this->cashierYear > $nowYear && $bill->period_month <= $nowMonth);

            if ($isDueOrCurrent) {
                $selectedAdd[] = $bill->id;
            }
        }

        if (!empty($selectedAdd)) {
            // Jika mode FIFO aktif, ikutkan tunggakan tahun sebelumnya untuk jenis iuran yang sama
            if ($this->cashierFifoEnabled) {
                $olderIds = Bill::where('person_id', $this->selectedSantriId)
                    ->where('billing_config_id', $configId)
                    ->where('period_year', '<', $this->cashierYear)
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->pluck('id')
                    ->toArray();
                if (!empty($olderIds)) {
                    $selectedAdd = array_values(array_unique(array_merge($olderIds, $selectedAdd)));
                    $this->cashierFifoNotice = 'FIFO Otomatis: ' . count($olderIds) . ' tunggakan tahun sebelumnya ikut dipilih bersama periode tahun ' . $this->cashierYear . '.';
                }
            }

            $this->selectedBillIds = array_values(array_unique(array_merge($this->selectedBillIds, $selectedAdd)));
            $this->previousSelectedBillIds = $this->selectedBillIds;
            $this->payAmount = $this->selectedBillsTotal;
            $this->toastSuccess(count($selectedAdd) . ' tagihan berhasil dipilih!');
        } else {
            $this->toastInfo('Semua tagihan s.d. bulan ini sudah lunas atau dipilih.');
        }
    }

    public function selectAllMonthsForYear(string $configId): void
    {
        if (!$this->selectedSantriId) {
            return;
        }

        $bills = Bill::where('person_id', $this->selectedSantriId)
            ->where('billing_config_id', $configId)
            ->where('period_year', $this->cashierYear)
            ->whereIn('status', ['unpaid', 'partial'])
            ->pluck('id')
            ->toArray();

        if (!empty($bills)) {
            if ($this->cashierFifoEnabled) {
                $olderIds = Bill::where('person_id', $this->selectedSantriId)
                    ->where('billing_config_id', $configId)
                    ->where('period_year', '<', $this->cashierYear)
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->pluck('id')
                    ->toArray();
                if (!empty($olderIds)) {
                    $bills = array_values(array_unique(array_merge($olderIds, $bills)));
                    $this->cashierFifoNotice = 'FIFO Otomatis: ' . count($olderIds) . ' tunggakan tahun sebelumnya ikut dipilih bersama 1 tahun penuh ' . $this->cashierYear . '.';
                }
            }

            $this->selectedBillIds = array_values(array_unique(array_merge($this->selectedBillIds, $bills)));
            $this->previousSelectedBillIds = $this->selectedBillIds;
            $this->payAmount = $this->selectedBillsTotal;
            $this->toastSuccess(count($bills) . ' tagihan berhasil dipilih!');
        } else {
            $this->toastInfo('Semua tagihan tahun ini sudah lunas atau dipilih.');
        }
    }

    protected function applyManagerRoleScope($query)
    {
        // Isolasi penuh: Kasir Santri tidak pernah menampilkan tagihan Syahriah / Event Pengurus
        $query->nonPengurusBills();

        $user = auth()->user();
        if (!$user) return $query;

        // Central roles bypass unit scoping
        if ($user->hasRole('super-admin') || $user->hasRole('pengasuh') || $user->hasRole('manajemen') || $user->hasRole('bendahara-pondok')) {
            return $query;
        }

        $userRoles = $user->roles->pluck('name')->toArray();
        $userId = $user->id;

        return $query->where(function($parentQ) use ($userRoles, $userId) {
            $parentQ->whereNull('billing_config_id')
                ->orWhereHas('config', function($q) use ($userRoles, $userId) {
                    $q->where(function($sub) use ($userRoles, $userId) {
                        $sub->whereNull('manager_role')->whereNull('manager_ids');
                        $sub->orWhereJsonContains('manager_ids', $userId);
                        foreach ($userRoles as $role) {
                            $sub->orWhere('manager_role', 'like', '%' . $role . '%');
                        }
                    });
                });
        });
    }

    public function getUnpaidBillsProperty()
    {
        if (!$this->selectedSantriId) return collect();
        $query = Bill::where('person_id', $this->selectedSantriId)
            ->whereIn('status', ['unpaid', 'partial']);
        
        $query = $this->applyManagerRoleScope($query);

        return $query->orderBy('due_date', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function getTunggakanLamaBillsProperty()
    {
        if (!$this->selectedSantriId) return collect();
        $year = $this->cashierYear;
        $query = Bill::where('person_id', $this->selectedSantriId)
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('period_year', '<', $year)
            ->with('config');

        $query = $this->applyManagerRoleScope($query);

        return $query->orderBy('period_year', 'asc')
            ->orderBy('period_month', 'asc')
            ->get();
    }

    public function getPaidFutureBillsProperty()
    {
        if (!$this->selectedSantriId) return collect();
        $year = $this->cashierYear;
        $query = Bill::where('person_id', $this->selectedSantriId)
            ->where('status', 'paid')
            ->where('period_year', '>', $year)
            ->with('config');

        $query = $this->applyManagerRoleScope($query);

        return $query->orderBy('period_year', 'asc')
            ->orderBy('period_month', 'asc')
            ->get();
    }

    // All bills for selected santri in the cashier year, keyed by config_id -> month
    public function getBulananBillsProperty(): array
    {
        if (!$this->selectedSantriId) return [];
        $year = $this->cashierYear;

        $query = Bill::where('person_id', $this->selectedSantriId)
            ->where('period_year', $year)
            ->whereHas('config', fn($q) => $q->where('interval', 'monthly'))
            ->with('config');

        $query = $this->applyManagerRoleScope($query);
        $bills = $query->get();

        // Load active santri leaves for this year
        $santriLeaves = SantriLeave::where('person_id', $this->selectedSantriId)
            ->where('year', $year)
            ->get();

        // Group: configId -> month -> bill
        $configs = [];
        foreach ($bills as $bill) {
            $cid = $bill->billing_config_id ?: 'custom_' . $bill->bill_type;
            if (!isset($configs[$cid])) {
                $configs[$cid] = [
                    'label'     => $bill->config?->label ?? str_replace('_', ' ', $bill->bill_type),
                    'config_id' => $bill->billing_config_id,
                    'months'    => array_fill(1, 12, null),
                    'leaves'    => array_fill(1, 12, null),
                ];
            }
            $configs[$cid]['months'][$bill->period_month] = $bill;
        }

        // Attach leave information to each month
        foreach ($configs as $cid => &$cdata) {
            for ($m = 1; $m <= 12; $m++) {
                $b = $cdata['months'][$m] ?? null;
                if ($b && $b->status === 'exempt') {
                    $cdata['leaves'][$m] = [
                        'is_leave' => true,
                        'reason'   => $b->notes ? trim(str_replace(['[CUTI:', ']'], '', $b->notes)) : 'Izin Cuti',
                    ];
                } else {
                    foreach ($santriLeaves as $sl) {
                        if ($sl->coversMonth($m, $cdata['config_id'])) {
                            $cdata['leaves'][$m] = [
                                'is_leave' => true,
                                'reason'   => $sl->reason ?: 'Izin Cuti',
                                'leave_id' => $sl->id,
                            ];
                            break;
                        }
                    }
                }
            }
        }
        unset($cdata);

        return $configs;
    }

    public function getSemesterBillsProperty(): array
    {
        if (!$this->selectedSantriId) return [];
        $year = $this->cashierYear;

        $query = Bill::where('person_id', $this->selectedSantriId)
            ->where('period_year', $year)
            ->whereNotNull('period_month')
            ->where(function($q) {
                $q->whereHas('config', fn($sq) => $sq->whereIn('interval', ['semester', '2x_yearly', 'caturwulan', '3x_yearly', 'triwulan', '4x_yearly', 'bimulanan', '6x_yearly']))
                  ->orWhere(function($sub) {
                      $sub->whereNull('billing_config_id')
                          ->whereIn('bill_type', ['kebersihan', 'syahriah_madrasah']);
                  });
            })
            ->with('config');

        $query = $this->applyManagerRoleScope($query);
        $bills = $query->orderBy('period_month')->get();

        // Group: configId -> ['label' => ..., 'interval' => ..., 'max_period' => ..., 'bills' => [...]]
        $configs = [];
        foreach ($bills as $bill) {
            $cid = $bill->billing_config_id ?: 'sem_' . $bill->bill_type;
            $interval = $bill->config?->interval ?? 'semester';

            $maxPeriod = match($interval) {
                'bimulanan', '6x_yearly'  => 6,
                'caturwulan', '3x_yearly' => 3,
                'triwulan', '4x_yearly'   => 4,
                default                   => 2,
            };

            $typeTitle = match($interval) {
                'bimulanan', '6x_yearly'  => 'Dwibulanan',
                'caturwulan', '3x_yearly' => 'Caturwulan',
                'triwulan', '4x_yearly'   => 'Triwulan',
                default                   => 'Semester',
            };

            if (!isset($configs[$cid])) {
                $configs[$cid] = [
                    'label'      => $bill->config?->label ?? ucwords(str_replace('_', ' ', $bill->bill_type)),
                    'interval'   => $interval,
                    'max_period' => $maxPeriod,
                    'type_title' => $typeTitle,
                    'bills'      => [],
                ];
            }

            // Determine 1-based cycle index (1..max_period) for grid column placement
            $cycleIndex = $bill->period_sub;
            if (!$cycleIndex) {
                $m = (int)$bill->period_month;
                $cycleIndex = match($interval) {
                    'bimulanan', '6x_yearly'  => (int)ceil($m / 2),
                    'caturwulan', '3x_yearly' => $m <= 4 ? 1 : ($m <= 8 ? 2 : 3),
                    'triwulan', '4x_yearly'   => (int)ceil($m / 3),
                    default                   => ($m === 2 || $m >= 7) ? 2 : 1,
                };
            }

            $configs[$cid]['bills'][$cycleIndex] = $bill;
        }

        return $configs;
    }

    public function getInsidentalBillsProperty()
    {
        if (!$this->selectedSantriId) return collect();

        $query = Bill::where('person_id', $this->selectedSantriId)
            ->where(function($q) {
                $q->where(function($sub1) {
                    $sub1->whereNull('billing_config_id')
                         ->where(function($sq) {
                             $sq->whereNull('period_month')
                                ->orWhereNotIn('bill_type', ['kebersihan', 'syahriah_madrasah', 'syahriah_pondok', 'kas_komplek']);
                         });
                })->orWhereHas('config', fn($sub2) => $sub2->whereNotIn('interval', ['monthly', 'semester', '2x_yearly', 'caturwulan', '3x_yearly', 'triwulan', '4x_yearly', 'bimulanan', '6x_yearly']));
            })
            ->with('config');

        $query = $this->applyManagerRoleScope($query);

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function getSelectedBillsTotalProperty(): float
    {
        if (empty($this->selectedBillIds)) return 0.00;
        return Bill::whereIn('id', $this->selectedBillIds)->get()->sum(fn($b) => $b->amount - $b->amount_paid);
    }

    public function getConfirmBillsProperty()
    {
        if (empty($this->selectedBillIds)) return collect();
        $bills = Bill::whereIn('id', $this->selectedBillIds)
            ->whereIn('status', ['unpaid', 'partial'])
            ->with('config')
            ->get();

        return $this->sortBillsFifo($bills);
    }

    /**
     * Ringkasan KPI saldo kasir untuk santri yang sedang dibuka.
     */
    public function getCashierSummaryProperty(): array
    {
        if (!$this->selectedSantriId) {
            return [
                'arrears_now_total'      => 0.0,
                'arrears_now_count'      => 0,
                'future_unpaid_total'    => 0.0,
                'future_unpaid_count'    => 0,
                'paid_this_year_total'   => 0.0,
                'pending_transfer_count' => 0,
                'oldest_unpaid_year'     => null,
            ];
        }

        $nowMonth = (int) now()->format('n');
        $nowYear  = (int) now()->format('Y');

        $unpaid = $this->unpaidBills;
        $arrearsNowTotal = 0.0;
        $arrearsNowCount = 0;
        $futureUnpaidTotal = 0.0;
        $futureUnpaidCount = 0;
        $oldestUnpaidYear = null;

        foreach ($unpaid as $b) {
            $rem = max(0, (float) $b->amount - (float) $b->amount_paid);
            if ($rem <= 0) {
                continue;
            }
            if ($b->period_year && ($oldestUnpaidYear === null || (int) $b->period_year < $oldestUnpaidYear)) {
                $oldestUnpaidYear = (int) $b->period_year;
            }
            if ($this->isBillFuturePeriod($b, $nowMonth, $nowYear)) {
                $futureUnpaidTotal += $rem;
                $futureUnpaidCount++;
            } else {
                $arrearsNowTotal += $rem;
                $arrearsNowCount++;
            }
        }

        $paidThisYearTotal = (float) Bill::where('person_id', $this->selectedSantriId)
            ->where('period_year', $this->cashierYear)
            ->nonPengurusBills()
            ->sum('amount_paid');

        $pendingTransferCount = ManualTransferSubmission::where('person_id', $this->selectedSantriId)
            ->where('status', 'pending')
            ->count();

        return [
            'arrears_now_total'      => round($arrearsNowTotal, 2),
            'arrears_now_count'      => $arrearsNowCount,
            'future_unpaid_total'    => round($futureUnpaidTotal, 2),
            'future_unpaid_count'    => $futureUnpaidCount,
            'paid_this_year_total'   => round($paidThisYearTotal, 2),
            'pending_transfer_count' => $pendingTransferCount,
            'oldest_unpaid_year'     => $oldestUnpaidYear,
        ];
    }

    /**
     * Simulasi real-time alokasi FIFO dari payAmount terhadap tagihan terpilih.
     */
    public function getCashierAllocationPreviewProperty(): array
    {
        $bills = $this->confirmBills;
        if ($bills->isEmpty() || $this->payAmount <= 0) {
            return [
                'full_count'        => 0,
                'partial_count'     => 0,
                'unallocated_count' => $bills->count(),
                'partial_label'     => null,
                'partial_remaining' => 0.0,
            ];
        }

        $remainingPay = (float) $this->payAmount;
        $fullCount = 0;
        $partialCount = 0;
        $unallocatedCount = 0;
        $partialLabel = null;
        $partialRemaining = 0.0;

        foreach ($bills as $b) {
            $due = max(0, (float) $b->amount - (float) $b->amount_paid);
            if ($due <= 0) {
                continue;
            }
            if ($remainingPay <= 0) {
                $unallocatedCount++;
                continue;
            }
            if ($remainingPay >= $due) {
                $fullCount++;
                $remainingPay -= $due;
            } else {
                $partialCount++;
                $partialRemaining = round($due - $remainingPay, 2);
                $partialLabel = ($b->config?->label ?? ucwords(str_replace('_', ' ', (string) $b->bill_type)))
                    . ' (' . $b->period_formatted . ')';
                $remainingPay = 0;
            }
        }

        return [
            'full_count'        => $fullCount,
            'partial_count'     => $partialCount,
            'unallocated_count' => $unallocatedCount,
            'partial_label'     => $partialLabel,
            'partial_remaining' => $partialRemaining,
        ];
    }

    public function initiatePayment(): void
    {
        $selectedBillsTotal = $this->selectedBillsTotal;
        if ($this->payAmount <= 0 || $this->payAmount > $selectedBillsTotal) {
            $this->payAmount = $selectedBillsTotal;
        }

        $this->validate([
            'selectedSantriId' => 'required',
            'payAmount' => 'required|numeric|min:1|max:' . $selectedBillsTotal,
            'payMethod' => 'required|in:CASH,TRANSFER,EWALLET',
        ], [
            'payAmount.min' => 'Silakan pilih minimal satu tagihan untuk dibayar.',
            'payAmount.max' => 'Uang diterima tidak boleh melebihi total tagihan terpilih (Rp ' . number_format($selectedBillsTotal, 0, ',', '.') . '). Masukkan nominal pas yang dibayarkan saja.',
        ]);

        $billsToPay = $this->confirmBills;

        if ($billsToPay->isEmpty()) {
            session()->flash('error', 'Silakan pilih minimal satu tagihan untuk dibayar.');
            return;
        }

        $this->showPaymentConfirmModal = true;
    }

    public function cancelPayment(): void
    {
        $this->showPaymentConfirmModal = false;
    }

    public function recordPayment(BillingService $billingService): void
    {
        $selectedBillsTotal = $this->selectedBillsTotal;
        $this->validate([
            'selectedSantriId' => 'required',
            'payAmount' => 'required|numeric|min:1|max:' . $selectedBillsTotal,
            'payMethod' => 'required|in:CASH,TRANSFER,EWALLET',
        ], [
            'payAmount.max' => 'Uang diterima tidak boleh melebihi total tagihan terpilih (Rp ' . number_format($selectedBillsTotal, 0, ',', '.') . '). Masukkan nominal pas yang dibayarkan saja.',
        ]);

        $billsToPay = $this->confirmBills;

        if ($billsToPay->isEmpty()) {
            session()->flash('error', 'Silakan pilih minimal satu tagihan untuk dibayar.');
            $this->showPaymentConfirmModal = false;
            return;
        }

        $receiptNo = $billingService->generateReceiptNumber();
        $paymentGroupId = (string) Str::uuid();
        $totalActuallyPaid = 0.0;
        $itemsPaidCount = 0;
        $paidSummaryItems = [];

        $santri = Person::with([
            'roomAssignments' => fn($q) => $q->where('is_active', true)->with('room.dormitory'),
            'santriProfile'
        ])->find($this->selectedSantriId);

        $months = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                   7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];

        DB::transaction(function () use ($billsToPay, $billingService, $receiptNo, $paymentGroupId, $months, &$totalActuallyPaid, &$itemsPaidCount, &$paidSummaryItems) {
            $remainingAmount = $this->payAmount;

            foreach ($billsToPay as $billItem) {
                if ($remainingAmount <= 0) {
                    break;
                }

                $bill = Bill::lockForUpdate()->find($billItem->id);
                if (!$bill) continue;

                $unpaidAmount = max(0, (float)$bill->amount - (float)$bill->amount_paid);
                if ($bill->status === 'paid' || $unpaidAmount <= 0) {
                    continue; // Lewati tagihan yang sudah lunas (misal baru dibayar via transfer portal)
                }

                $paymentForThisBill = min($remainingAmount, $unpaidAmount);
                if ($paymentForThisBill <= 0) continue;

                $billingService->recordPayment(
                    $bill->id,
                    $paymentForThisBill,
                    $this->payMethod,
                    $this->payNotes ?: 'Pembayaran Kasir',
                    auth()->id() ?: User::first()?->id,
                    $receiptNo,
                    $paymentGroupId,
                    $this->payAmount,
                    0.00,
                    false // Jangan kirim per item, akan dikirim gabungan di bawah
                );

                $totalActuallyPaid += $paymentForThisBill;
                $itemsPaidCount++;
                $remainingAmount -= $paymentForThisBill;

                $interval = $bill->config?->interval ?? '';
                $isSemester = in_array($interval, ['semester', '2x_yearly']) || ($bill->bill_type === 'syahriah_madrasah');
                $sem = $bill->period_sub ?: ($bill->period_month && $bill->period_month <= 6 ? 1 : 2);
                $period = match(true) {
                    $isSemester                                                    => 'Semester '.$sem.'/'.$bill->period_year,
                    in_array($interval, ['once','insidental','event','sekali'])   => 'Event '.($bill->period_year ?? ''),
                    default                                                        => ($months[$bill->period_month ?? 0] ?? '').' '.($bill->period_year ?? ''),
                };

                $remainingAfterPay = max(0, (float)$bill->amount - ((float)$bill->amount_paid + $paymentForThisBill));

                $paidSummaryItems[] = [
                    'bill_label'   => !empty($bill->config?->label) ? $bill->config->label : (!empty($bill->bill_type) ? ucwords(str_replace('_', ' ', $bill->bill_type)) : 'Tagihan'),
                    'period_label' => trim($period),
                    'amount'       => $paymentForThisBill,
                    'is_partial'   => $remainingAfterPay > 0,
                    'remaining'    => $remainingAfterPay,
                ];
            }
        });

        // Ambil Data Lokasi Santri
        $activeAssignment = $santri?->roomAssignments?->first();
        $dormName         = $activeAssignment?->room?->dormitory?->name;
        $roomName         = $activeAssignment?->room?->name;
        $roomLocation     = ($dormName && $roomName) ? "{$dormName} – {$roomName}" : ($dormName ?: ($roomName ?: null));

        $receiptUrl = route('bukti-bayar.kuitansi', $receiptNo);

        // 1. Kirim Notifikasi Gabungan ke Grup WhatsApp Bendahara
        try {
            app(WhatsAppService::class)->notifyKasirMultiPayment(
                santriName:   $santri?->name ?? 'Santri',
                receiptNo:    $receiptNo,
                method:       $this->payMethod,
                paidAt:       now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
                totalAmount:  $totalActuallyPaid,
                items:        $paidSummaryItems,
                loggedByName: auth()->user()?->name ?? 'Kasir',
                roomLocation: $roomLocation,
                notes:        $this->payNotes ?: null,
                receiptUrl:   $receiptUrl,
            );
        } catch (\Throwable $e) {
            Log::warning('[BillingManager] Gagal kirim WA grup kasir: ' . $e->getMessage());
        }

        // 2. Siapkan Direct Link WhatsApp (wa.me) Gratis untuk Wali Santri
        $waliPhone = $santri?->santriProfile?->father_phone 
            ?: $santri?->santriProfile?->mother_phone 
            ?: $santri?->santriProfile?->guardian_phone 
            ?: $santri?->phone;

        $receiptUrl = route('bukti-bayar.kuitansi', $receiptNo);

        $this->lastWaliPhone = $waliPhone;
        if ($waliPhone) {
            $this->lastWaDirectUrl = app(WhatsAppService::class)->buildWaliDirectWaUrl(
                phone:        $waliPhone,
                santriName:   $santri?->name ?? 'Santri',
                receiptNo:    $receiptNo,
                method:       $this->payMethod,
                paidAt:       now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
                totalAmount:  $totalActuallyPaid,
                items:        $paidSummaryItems,
                roomLocation: $roomLocation,
                receiptUrl:   $receiptUrl,
            );
        } else {
            $this->lastWaDirectUrl = null;
        }

        $this->lastReceiptNo = $receiptNo;
        $this->lastPaymentGroupId = $paymentGroupId;
        $this->lastTotalPaid = $totalActuallyPaid;
        $this->lastSantriName = $santri?->name ?? 'Santri';
        $this->lastItemsCount = $itemsPaidCount;
        $this->showReceiptModal = true;

        $msg = "Pembayaran {$itemsPaidCount} tagihan berhasil dicatat. No Kuitansi: {$receiptNo}";
        session()->flash('message', $msg);
        $this->toastSuccess($msg);
        $this->showPaymentConfirmModal = false;
        $this->previousSelectedBillIds = [];
        $this->selectSantri($this->selectedSantriId);
    }

    public function closeReceiptModal(): void
    {
        $this->showReceiptModal = false;
    }

    public function setCashierHistoryMode(string $mode): void
    {
        $this->cashierHistoryMode = in_array($mode, ['receipt', 'item']) ? $mode : 'receipt';
        $this->resetPage('payLogPage');
    }

    // Void Modal State
    public bool $showVoidModal = false;
    public bool $showBatchVoidModal = false;
    public ?string $paymentToVoidId = null;
    public ?array $paymentToVoidData = null;

    public function confirmVoidPayment(string $paymentId): void
    {
        $user = auth()->user();
        $isCentral = $user && ($user->hasRole('super-admin') || $user->hasRole('manajemen') || $user->hasRole('bendahara-pondok') || $user->hasRole('bendahara-pusat') || $user->hasRole('pengasuh'));

        $payment = BillPayment::with(['bill.person', 'bill.config', 'logger'])->find($paymentId);
        if (!$payment) {
            $this->toastError('Data transaksi pembayaran tidak ditemukan.');
            return;
        }

        // ✅ SERVER-SIDE GUARD: Transaksi gateway tidak boleh di-void
        if (strtolower($payment->payment_method) === 'gateway_duitku') {
            $this->toastError('Transaksi yang dibayar via Payment Gateway tidak dapat dibatalkan dari sistem ini.');
            return;
        }

        // ✅ SERVER-SIDE GUARD: Pembayaran Syahriah / Event Pengurus wajib dikelola di halaman Syahriah Pengurus
        if ($payment->bill?->isPengurusBill()) {
            $this->toastError('Pembayaran Syahriah / Event Pengurus hanya dapat dibatalkan melalui halaman Syahriah Pengurus dengan izin khusus.');
            return;
        }

        $canVoid = $isCentral 
            || ($user && $payment->logged_by === $user->id)
            || ($user && $user->hasPermissionTo('void-pembayaran'));

        if (!$canVoid) {
            $this->toastError('Anda tidak memiliki wewenang untuk membatalkan (void) transaksi pembayaran ini.');
            return;
        }

        $bill = $payment->bill;
        $config = $bill?->config;

        $periodLabel = '—';
        if ($bill) {
            if (($config && in_array($config->interval, ['semester', '2x_yearly'])) || $bill->bill_type === 'syahriah_madrasah') {
                $sem = $bill->period_sub ?: ($bill->period_month && $bill->period_month <= 6 ? 1 : 2);
                $periodLabel = 'Semester ' . $sem . ' / ' . $bill->period_year;
            } elseif ($config && in_array($config->interval, ['once', 'insidental', 'event', 'sekali'])) {
                $periodLabel = 'Event / ' . $bill->period_year;
            } else {
                $months = [1=>'Januari', 2=>'Februari', 3=>'Maret', 4=>'April', 5=>'Mei', 6=>'Juni', 7=>'Juli', 8=>'Agustus', 9=>'September', 10=>'Oktober', 11=>'November', 12=>'Desember'];
                $mName = $months[$bill->period_month] ?? ('Bulan ' . $bill->period_month);
                $periodLabel = $mName . ' ' . $bill->period_year . ($bill->period_sub ? ' (Gel. ' . $bill->period_sub . ')' : '');
            }
        }

        $this->paymentToVoidId = $payment->id;
        $this->paymentToVoidData = [
            'id'             => $payment->id,
            'amount_paid'    => $payment->amount_paid,
            'payment_date'   => $payment->payment_date ? $payment->payment_date->translatedFormat('d M Y') : '—',
            'created_at'     => $payment->created_at->format('H:i') . ' WIB',
            'payment_method' => strtoupper($payment->payment_method),
            'notes'          => $payment->notes,
            'santri_name'    => $payment->bill?->person?->name ?? 'Santri',
            'santri_nis'     => $payment->bill?->person?->nis ?? '—',
            'config_label'   => $payment->bill?->config?->label ?? ($payment->bill?->bill_type ? str_replace('_', ' ', $payment->bill->bill_type) : '—'),
            'period_label'   => $periodLabel,
            'logger_name'    => $payment->logger?->name ?? 'Sistem',
        ];

        $this->showVoidModal = true;
    }

    public function closeVoidModal(): void
    {
        $this->showVoidModal = false;
        $this->paymentToVoidId = null;
        $this->paymentToVoidData = null;
    }

    public function executeVoidPayment(): void
    {
        if (!$this->paymentToVoidId) {
            return;
        }

        $user = auth()->user();
        $isCentral = $user && ($user->hasRole('super-admin') || $user->hasRole('manajemen') || $user->hasRole('bendahara-pondok') || $user->hasRole('bendahara-pusat') || $user->hasRole('pengasuh'));

        $payment = BillPayment::find($this->paymentToVoidId);
        if (!$payment) {
            $this->toastError('Data transaksi pembayaran tidak ditemukan.');
            $this->closeVoidModal();
            return;
        }

        // ✅ SERVER-SIDE GUARD: Double-check — transaksi gateway tidak boleh di-void
        if (strtolower($payment->payment_method) === 'gateway_duitku') {
            $this->toastError('Transaksi yang dibayar via Payment Gateway tidak dapat dibatalkan dari sistem ini.');
            $this->closeVoidModal();
            return;
        }

        if ($payment->bill?->isPengurusBill()) {
            $this->toastError('Pembayaran Syahriah / Event Pengurus hanya dapat dibatalkan melalui halaman Syahriah Pengurus dengan izin khusus.');
            $this->closeVoidModal();
            return;
        }

        $canVoid = $isCentral 
            || ($user && $payment->logged_by === $user->id)
            || ($user && $user->hasPermissionTo('void-pembayaran'));

        if (!$canVoid) {
            $this->toastError('Anda tidak memiliki wewenang untuk membatalkan (void) transaksi pembayaran ini.');
            $this->closeVoidModal();
            return;
        }

        $amountFormatted = number_format($payment->amount_paid, 0, ',', '.');
        $payment->delete();

        $this->toastSuccess("Pencatatan pembayaran sebesar Rp {$amountFormatted} berhasil dibatalkan & sisa tagihan dikembalikan.");
        $this->closeVoidModal();
    }

    // ─── METHODS: VERIFIKASI TRANSFER MANUAL (PORTAL WALI) ──────────────────
    public function openTransferVerifyModal(string $id): void
    {
        $sub = ManualTransferSubmission::with(['person.roomAssignments.room.dormitory', 'verifier'])->find($id);

        if (!$sub) {
            $this->toastError('Pengajuan transfer tidak ditemukan.');
            return;
        }

        // Security check for gender scope
        if ($this->genderScope() && $sub->person?->gender !== $this->genderScope()) {
            $this->toastError('Anda tidak memiliki wewenang untuk mengakses data santri gender lain.');
            return;
        }

        $this->selectedTransferId = $id;
        $this->selectedTransferData = $sub;
        $this->transferRejectionReason = '';

        // Muat status terkini dan riwayat pembayaran untuk setiap tagihan dalam breakdown
        $this->selectedTransferBillsStatus = [];
        foreach (($sub->bill_breakdown ?? []) as $item) {
            $billId = $item['bill_id'] ?? null;
            if (!$billId) continue;
            $bill = Bill::with(['config', 'payments.logger'])->find($billId);
            if (!$bill) continue;

            $remaining = max(0, (float)$bill->amount - (float)$bill->amount_paid);
            $isPaid = ($bill->status === 'paid' || $remaining <= 0);
            $this->selectedTransferBillsStatus[$billId] = [
                'bill_id'     => $billId,
                'status'      => $bill->status,
                'is_paid'     => $isPaid,
                'amount'      => (float) $bill->amount,
                'amount_paid' => (float) $bill->amount_paid,
                'remaining'   => $remaining,
                'payments'    => $bill->payments->map(fn($p) => [
                    'id'           => $p->id,
                    'method'       => strtoupper($p->payment_method ?? 'KASIR'),
                    'amount'       => (float) $p->amount_paid,
                    'payment_date' => $p->payment_date ? \Carbon\Carbon::parse($p->payment_date)->locale('id')->translatedFormat('d M Y') : '-',
                    'logger_name'  => $p->logger?->name ?? 'Kasir',
                    'notes'        => $p->notes,
                ])->toArray(),
            ];
        }

        $this->showTransferVerifyModal = true;
    }

    public function closeTransferVerifyModal(): void
    {
        $this->showTransferVerifyModal = false;
        $this->selectedTransferId = null;
        $this->selectedTransferData = null;
        $this->selectedTransferBillsStatus = [];
        $this->transferRejectionReason = '';
    }

    public function approveTransferSubmission(string $id): void
    {
        $user = auth()->user();
        $sub = ManualTransferSubmission::with('person')->find($id);

        if (!$sub || $sub->status !== 'pending') {
            $this->toastError('Pengajuan transfer tidak ditemukan atau sudah diproses.');
            return;
        }

        // Security check for gender scope
        if ($this->genderScope() && $sub->person?->gender !== $this->genderScope()) {
            $this->toastError('Anda tidak memiliki wewenang untuk menyetujui transfer santri gender lain.');
            return;
        }

        // 1. Validasi Pencegahan Pencatatan Ganda (Double Recording Guard)
        $billsToProcess = [];
        $alreadyPaidConflicts = [];

        foreach (($sub->bill_breakdown ?? []) as $item) {
            if (empty($item['bill_id'])) continue;
            $bill = Bill::with(['config', 'payments.logger'])->find($item['bill_id']);
            if (!$bill) continue;

            $remaining = max(0, (float)$bill->amount - (float)$bill->amount_paid);
            $payPortion = (float) ($item['amount'] ?? 0);

            if ($bill->status === 'paid' || $remaining <= 0) {
                $billLabel = !empty($bill->config?->label) ? $bill->config->label : (!empty($bill->bill_type) ? ucwords(str_replace('_', ' ', $bill->bill_type)) : 'Tagihan');
                $lastPayment = $bill->payments->last();
                $payInfo = $lastPayment ? " (Rp " . number_format($lastPayment->amount_paid, 0, ',', '.') . " via " . strtoupper($lastPayment->payment_method ?? 'KASIR') . " tgl " . ($lastPayment->payment_date ? \Carbon\Carbon::parse($lastPayment->payment_date)->format('d/m/Y') : '-') . ")" : "";
                $alreadyPaidConflicts[] = "{$billLabel}{$payInfo}";
            } else {
                // Hanya bayar maksimal sebesar sisa tagihan untuk mencegah overpayment
                $actualPay = min($payPortion, $remaining);
                $billsToProcess[] = [
                    'bill'       => $bill,
                    'payPortion' => $actualPay,
                    'remaining'  => $remaining,
                ];
            }
        }

        if (!empty($alreadyPaidConflicts)) {
            $conflictList = implode(', ', $alreadyPaidConflicts);
            $this->toastError("Gagal menyetujui: Tagihan berikut sudah tercatat LUNAS di kasir sebelumnya: [{$conflictList}]. Untuk mencegah pencatatan ganda di pendapatan, silakan batalkan pembayaran kasir terlebih dahulu jika transfer ini yang sah, atau tolak bukti transfer ini jika santri telah membayar tunai.");
            return;
        }

        if (empty($billsToProcess) && (float)$sub->pocket_money_amount <= 0) {
            $this->toastError('Tidak ada tagihan yang dapat diproses atau seluruh tagihan sudah lunas.');
            return;
        }

        try {
            DB::beginTransaction();

            $receiptNo = BillPayment::generateReceiptNo();
            $paymentGroupId = (string) Str::uuid();
            $now = now();
            $verifiedItems = [];
            $months = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                       7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];

            foreach ($billsToProcess as $proc) {
                $bill = Bill::lockForUpdate()->find($proc['bill']->id);
                if (!$bill) continue;

                $remaining = max(0, (float)$bill->amount - (float)$bill->amount_paid);
                if ($bill->status === 'paid' || $remaining <= 0) {
                    $billLabel = !empty($bill->config?->label) ? $bill->config->label : (!empty($bill->bill_type) ? ucwords(str_replace('_', ' ', $bill->bill_type)) : 'Tagihan');
                    throw new \DomainException("Tagihan '{$billLabel}' baru saja dilunasi di kasir saat proses verifikasi berlangsung. Persetujuan transfer dibatalkan untuk mencegah pencatatan ganda.");
                }

                $payPortion = min((float)$proc['payPortion'], $remaining);
                if ($payPortion <= 0) continue;

                $interval = $bill->config?->interval ?? '';
                $isSemester = in_array($interval, ['semester', '2x_yearly']) || ($bill->bill_type === 'syahriah_madrasah');
                $sem = $bill->period_sub ?: ($bill->period_month && $bill->period_month <= 6 ? 1 : 2);
                $period = match(true) {
                    $isSemester                                                    => 'Semester '.$sem.'/'.$bill->period_year,
                    in_array($interval, ['once','insidental','event','sekali'])   => 'Event '.($bill->period_year ?? ''),
                    default                                                        => ($months[$bill->period_month ?? 0] ?? '').' '.($bill->period_year ?? ''),
                };

                $remainingAfterPay = max(0, (float)$bill->amount - ((float)$bill->amount_paid + $payPortion));

                $verifiedItems[] = [
                    'bill_label'   => !empty($bill->config?->label) ? $bill->config->label : (!empty($bill->bill_type) ? ucwords(str_replace('_', ' ', $bill->bill_type)) : 'Tagihan'),
                    'period_label' => trim($period),
                    'amount'       => $payPortion,
                    'is_partial'   => $remainingAfterPay > 0,
                    'remaining'    => $remainingAfterPay,
                ];

                // Create BillPayment record (Bill::recalculateStatus handles bill status/amount_paid automatically on saved hook)
                BillPayment::create([
                    'bill_id'          => $bill->id,
                    'receipt_no'       => $receiptNo,
                    'payment_group_id' => $paymentGroupId,
                    'amount_paid'      => $payPortion,
                    'payment_method'   => 'transfer',
                    'payment_date'     => $now,
                    'logged_by'        => $user?->id,
                    'notes'            => 'Transfer manual via Portal Wali [' . $sub->submission_code . ']',
                ]);
            }

            // Update Pocket Money Deposit if any
            if ($sub->pocket_money_amount > 0) {
                PocketMoneyDeposit::where('reference_id', $sub->id)->update([
                    'status'      => 'received',
                    'received_by' => $user?->id,
                    'received_at' => $now,
                ]);

                $verifiedItems[] = [
                    'bill_label'   => 'Titipan Uang Saku',
                    'period_label' => '',
                    'amount'       => (float) $sub->pocket_money_amount,
                    'is_partial'   => false,
                    'remaining'    => 0,
                ];
            }

            // Update ManualTransferSubmission
            $sub->update([
                'status'      => 'approved',
                'verified_by' => $user?->id,
                'verified_at' => $now,
                'receipt_no'  => $receiptNo,
            ]);

            DB::commit();

            // Kirim notifikasi WA ke Grup Bendahara (non-blocking)
            try {
                $sub->loadMissing(['person.roomAssignments' => fn($q) => $q->where('is_active', true)->with('room.dormitory')]);
                $person           = $sub->person;
                $activeAssignment = $person?->roomAssignments?->first();
                $dormName         = $activeAssignment?->room?->dormitory?->name;
                $roomName         = $activeAssignment?->room?->name;
                $roomLocation     = ($dormName && $roomName) ? "{$dormName} – {$roomName}" : ($dormName ?: ($roomName ?: null));

                $totalTransfer = (float) ($sub->total_transfer_amount ?: (($sub->total_bills_amount ?? 0) + ($sub->pocket_money_amount ?? 0)));
                $receiptUrl    = route('bukti-bayar.kuitansi', $receiptNo);

                app(WhatsAppService::class)->notifyManualTransferVerified(
                    santriName:      $person?->name ?? 'Santri',
                    receiptNo:       $receiptNo,
                    submissionCode:  $sub->submission_code,
                    bankDestination: $sub->destination_bank_label ?: ($sub->bank_destination ?? 'Bank'),
                    verifiedAt:      $now->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
                    verifiedByName:  $user?->name ?? 'Bendahara',
                    totalAmount:     $totalTransfer,
                    items:           $verifiedItems,
                    roomLocation:    $roomLocation,
                    receiptUrl:      $receiptUrl,
                );
            } catch (\Throwable $waErr) {
                Log::warning('[BillingManager] Gagal kirim WA verifikasi transfer: ' . $waErr->getMessage());
            }

            $this->closeTransferVerifyModal();
            $this->toastSuccess("Pembayaran transfer [{$sub->submission_code}] berhasil disetujui. Nota kuitansi {$receiptNo} telah diterbitkan.");

        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('[BillingManager] approveTransferSubmission failed', ['error' => $e->getMessage()]);
            $this->toastError('Gagal menyetujui transfer: ' . $e->getMessage());
        }
    }

    public function rejectTransferSubmission(string $id): void
    {
        $user = auth()->user();
        $sub = ManualTransferSubmission::with('person')->find($id);

        if (!$sub || $sub->status !== 'pending') {
            $this->toastError('Pengajuan transfer tidak ditemukan atau sudah diproses.');
            return;
        }

        // Security check for gender scope
        if ($this->genderScope() && $sub->person?->gender !== $this->genderScope()) {
            $this->toastError('Anda tidak memiliki wewenang untuk menolak transfer santri gender lain.');
            return;
        }

        if (empty(trim($this->transferRejectionReason))) {
            $this->toastError('Harap cantumkan alasan penolakan agar wali santri dapat memperbaikinya.');
            return;
        }

        try {
            DB::beginTransaction();

            $sub->update([
                'status'           => 'rejected',
                'rejection_reason' => trim($this->transferRejectionReason),
                'verified_by'      => $user?->id,
                'verified_at'      => now(),
            ]);

            if ($sub->pocket_money_amount > 0) {
                PocketMoneyDeposit::where('reference_id', $sub->id)->delete();
            }

            DB::commit();

            $this->closeTransferVerifyModal();
            $this->toastWarning("Pengajuan transfer [{$sub->submission_code}] telah ditolak dengan catatan.");

        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('[BillingManager] rejectTransferSubmission failed', ['error' => $e->getMessage()]);
            $this->toastError('Gagal menolak pengajuan: ' . $e->getMessage());
        }
    }



    public function showGroupMembers(string $configId, string $type, float $amount, string $notes): void
    {
        $gScope = $this->genderScope();

        $query = BillingException::with('person')
            ->where('billing_config_id', $configId)
            ->where('exception_type', $type)
            ->where('amount', $amount)
            ->where('notes', $notes);

        if ($gScope) {
            $query->whereHas('person', fn($pq) => $pq->where('gender', $gScope));
        }

        $exceptions = $query->get();

        $this->modalGroupName = $notes ?: 'Tanpa Alasan/Keterangan';
        $this->modalMembers = $exceptions->map(function ($exc) {
            return [
                'name' => $exc->person->name,
                'gender' => $exc->person->gender,
            ];
        })->toArray();

        $this->showMembersModal = true;
    }

    public function closeMembersModal(): void
    {
        $this->showMembersModal = false;
        $this->modalMembers = [];
        $this->modalGroupName = '';
    }

    public function deleteGroup(string $configId, string $type, float $amount, string $notes): void
    {
        $gScope = $this->genderScope();

        $query = BillingException::with('configuration')
            ->where('billing_config_id', $configId)
            ->where('exception_type', $type)
            ->where('amount', $amount)
            ->where('notes', $notes);

        if ($gScope) {
            $query->whereHas('person', fn($pq) => $pq->where('gender', $gScope));
        }

        $exceptions = $query->get();

        DB::transaction(function () use ($exceptions) {
            foreach ($exceptions as $exc) {
                $config = $exc->configuration;
                $santriId = $exc->person_id;

                $exc->delete();

                // Revert unpaid/partial bills back to configuration default amount
                if ($config) {
                    $unpaidBills = Bill::where('person_id', $santriId)
                        ->where('billing_config_id', $config->id)
                        ->whereIn('status', ['unpaid', 'partial'])
                        ->get();

                    foreach ($unpaidBills as $bill) {
                        $newAmount = $config->amount;
                        $bill->amount = $newAmount;
                        $bill->status = ($bill->amount_paid >= $newAmount) ? 'paid' : ($bill->amount_paid > 0 ? 'partial' : 'unpaid');
                        $bill->save();
                    }
                }
            }
        });

        session()->flash('message', 'Kelompok dispensasi berhasil dihapus' . ($gScope ? ' untuk gender Anda.' : '.'));
    }

    public function showInstallmentDetails(string $parentBillId): void
    {
        $this->selectedParentBillId = $parentBillId;
        $this->showInstallmentDetailsModal = true;
    }

    public function closeInstallmentDetailsModal(): void
    {
        $this->showInstallmentDetailsModal = false;
        $this->selectedParentBillId = null;
    }

    public function cancelInstallmentPlan(string $parentBillId): void
    {
        $parentBill = Bill::findOrFail($parentBillId);

        // Security check for gender scope
        if ($this->genderScope() && $parentBill->person->gender !== $this->genderScope()) {
            session()->flash('error', 'Anda tidak memiliki wewenang untuk membatalkan cicilan santri ini.');
            return;
        }

        DB::transaction(function () use ($parentBill) {
            // Delete all child bills
            Bill::where('parent_bill_id', $parentBill->id)->delete();
            // Delete parent bill
            $parentBill->delete();
        });

        session()->flash('message', 'Skema cicilan berhasil dibatalkan.');
    }

    public function selectInstSantri(string $id): void
    {
        $this->instSantriId = $id;
        $this->instSearchQuery = Person::find($id)?->name ?? '';

        // Auto-calculate final amount based on student discounts/exceptions if config is selected
        if ($this->instConfigId) {
            $config = BillingConfiguration::find($this->instConfigId);
            if ($config) {
                $billingService = new BillingService();
                $this->instTotalAmount = $billingService->calculateFinalAmount($config, $id, $config->amount);
            }
        }
    }

    public function updatedInstConfigId($value): void
    {
        if ($value) {
            $config = BillingConfiguration::find($value);
            if ($config) {
                $amount = $config->amount;
                if ($this->instSantriId) {
                    $billingService = new BillingService();
                    $amount = $billingService->calculateFinalAmount($config, $this->instSantriId, $config->amount);
                }
                $this->instTotalAmount = $amount;
            }
        } else {
            $this->instTotalAmount = 0.00;
        }
    }

    public function generateInstallments(BillingService $billingService): void
    {
        $this->validate([
            'instSantriId' => 'required',
            'instConfigId' => 'required',
            'instTotalAmount' => 'required|numeric|min:0',
            'instTermCount' => 'required|integer|min:2|max:12',
        ]);

        $result = $billingService->generateInstallmentBills(
            $this->instSantriId,
            $this->instConfigId,
            $this->instTotalAmount,
            $this->instTermCount,
            auth()->id() ?: User::first()?->id
        );

        $this->instSantriId = null;
        $this->instSearchQuery = '';
        $this->instTotalAmount = 0.00;

        session()->flash('message', "Tagihan cicilan berhasil dibuat sebanyak {$result['terms']} termin.");
    }

    // =========================================================================
    // Rekonsiliasi & Settlement Logic (Fase 4)
    // =========================================================================

    public function canViewSettlementTab(): bool
    {
        $user = auth()->user();
        if (!$user) return false;

        return $user->hasRole([
            'super-admin',
            'manajemen',
            'pengasuh',
            'bendahara-pondok',
            'bendahara-pusat',
            'bendahara-putra',
            'bendahara-putri',
        ]);
    }

    public function canLockSettlement(): bool
    {
        $user = auth()->user();
        if (!$user) return false;

        return $user->hasRole([
            'super-admin',
            'manajemen',
            'bendahara-pondok',
            'bendahara-pusat',
        ]);
    }

    public function setSettlementQuickDate(string $preset): void
    {
        $this->settlementPreset = $preset;

        switch ($preset) {
            case 'today':
                $this->settlementDateFrom = now()->toDateString();
                $this->settlementDateTo   = now()->toDateString();
                break;
            case 'last_7_days':
                $this->settlementDateFrom = now()->subDays(6)->toDateString();
                $this->settlementDateTo   = now()->toDateString();
                break;
            case 'this_month':
                $this->settlementDateFrom = now()->startOfMonth()->toDateString();
                $this->settlementDateTo   = now()->toDateString();
                break;
            case 'last_month':
                $this->settlementDateFrom = now()->subMonth()->startOfMonth()->toDateString();
                $this->settlementDateTo   = now()->subMonth()->endOfMonth()->toDateString();
                break;
        }
    }

    public function updatedSettlementDateFrom(): void
    {
        $this->settlementPreset = 'custom';
    }

    public function updatedSettlementDateTo(): void
    {
        $this->settlementPreset = 'custom';
    }

    public function openCategoryDetailModal(string $categoryKey): void
    {
        $this->modalCategoryKey   = $categoryKey;
        $this->showCategoryModal = true;
    }

    public function closeCategoryDetailModal(): void
    {
        $this->showCategoryModal = false;
        $this->modalCategoryKey   = null;
    }

    public function getPendingTransferCountProperty(): int
    {
        return ManualTransferSubmission::where('status', 'pending')
            ->when($this->genderScope(), fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
            ->count();
    }

    public function openDormitoryDetailModal(string $dormitoryId): void
    {
        $this->modalDormitoryId   = $dormitoryId;
        $this->showDormitoryModal = true;
    }

    public function closeDormitoryDetailModal(): void
    {
        $this->showDormitoryModal = false;
        $this->modalDormitoryId   = null;
    }

    public function toggleHandoverStatus(string $key, ?string $recipientNote = null): void
    {
        $current = $this->distributionChecklist[$key]['handed_over'] ?? false;
        $this->distributionChecklist[$key] = [
            'handed_over'    => !$current,
            'recipient_note' => $recipientNote ?? ($this->distributionChecklist[$key]['recipient_note'] ?? ''),
            'handed_at'      => !$current ? now()->toDateTimeString() : null,
        ];
    }

    public function updateHandoverNote(string $key, string $note): void
    {
        if (!isset($this->distributionChecklist[$key])) {
            $this->distributionChecklist[$key] = [
                'handed_over'    => false,
                'recipient_note' => $note,
                'handed_at'      => null,
            ];
        } else {
            $this->distributionChecklist[$key]['recipient_note'] = $note;
        }
    }

    public function toggleDokuPayoutStatus(?string $bank = null, ?string $notes = null): void
    {
        $current = $this->dokuPayoutStatus['is_disbursed'] ?? false;
        $this->dokuPayoutStatus = [
            'is_disbursed'     => !$current,
            'disbursed_at'     => !$current ? now()->toDateTimeString() : null,
            'destination_bank' => $bank ?? ($this->dokuPayoutStatus['destination_bank'] ?: 'BSI Operasional Pesantren'),
            'notes'            => $notes ?? ($this->dokuPayoutStatus['notes'] ?? ''),
        ];

        if (!$current) {
            $this->toastSuccess('Status DOKU Payout ditandai: Dana sudah dicairkan ke rekening bank.');
        } else {
            $this->toastInfo('Status DOKU Payout diubah kembali: Menunggu jadwal pencairan.');
        }
    }

    public function getTransferBankOptionsProperty(): array
    {
        return ManualTransferSubmission::select('bank_destination')
            ->whereNotNull('bank_destination')
            ->where('bank_destination', '!=', '')
            ->distinct()
            ->pluck('bank_destination')
            ->toArray();
    }

    public function deleteSettlementSnapshot(string $id): void
    {
        $user = auth()->user();
        if (!$user || !$user->hasRole('super-admin')) {
            $this->toastError('Hanya Super Admin yang dapat membuka/menghapus kunci buku rekonsiliasi.');
            return;
        }

        $snapshot = FundDistribution::findOrFail($id);
        $snapshot->delete();

        $this->toastSuccess('Kunci buku rekonsiliasi berhasil dibuka & snapshot dihapus.');
    }

    public function openCashOpnameModal(): void
    {
        $this->showCashOpnameModal = true;
    }

    public function closeCashOpnameModal(): void
    {
        $this->showCashOpnameModal = false;
    }

    public function setCashOpnameMode(string $mode): void
    {
        if (in_array($mode, ['quick', 'breakdown'])) {
            $this->cashOpnameMode = $mode;
        }
    }

    public function updatedCashOpnameQuickTotal($value): void
    {
        if (is_numeric($value)) {
            $this->cashOpnameQuickTotal = (float) round((float) $value);
        } else {
            $clean = preg_replace('/[^0-9]/', '', (string) $value);
            $this->cashOpnameQuickTotal = (float) ($clean ?: 0);
        }
    }

    public function autoMatchCashOpname(): void
    {
        $sysCash = (float) ($this->settlementReport['cash_amount'] ?? 0);
        $this->cashOpnameMode = 'quick';
        $this->cashOpnameQuickTotal = (float) round($sysCash);
        $this->toastSuccess('⚡ Kas Fisik disamakan dengan sistem: Klop Rp ' . number_format($this->cashOpnameQuickTotal, 0, ',', '.'));
    }

    public function addQuickOpnameAmount(float $nominal): void
    {
        $this->cashOpnameMode = 'quick';
        $current = (float) $this->cashOpnameQuickTotal;
        $this->cashOpnameQuickTotal = (float) round(max(0.0, $current + $nominal));
    }

    public function incrementOpnameCount(string $denom, int $step = 1): void
    {
        $this->cashOpnameMode = 'breakdown';
        $current = (int) ($this->cashOpnameCounts[$denom] ?? 0);
        $this->cashOpnameCounts[$denom] = max(0, $current + $step);
    }

    public function resetCashOpname(): void
    {
        $this->cashOpnameCounts = [
            '100000' => 0,
            '50000'  => 0,
            '20000'  => 0,
            '10000'  => 0,
            '5000'   => 0,
            '2000'   => 0,
            '1000'   => 0,
            'koin'   => 0,
        ];
        $this->cashOpnameQuickTotal = 0.0;
        $this->cashOpnameNotes = '';
        $this->hasSavedOpname = false;
        $this->toastInfo('Perhitungan kas opname fisik telah direset.');
    }

    public function saveCashOpname(): void
    {
        $this->hasSavedOpname = true;
        $diff = $this->cashOpnameDifference;
        if (abs($diff) < 0.01) {
            $this->toastSuccess('Kas Opname Fisik Klop Pas 100%! Tidak ada selisih.');
        } elseif ($diff < 0) {
            $this->toastWarning('Kas Opname Fisik tersimpan dengan Selisih Kurang: Rp ' . number_format(abs($diff), 0, ',', '.'));
        } else {
            $this->toastInfo('Kas Opname Fisik tersimpan dengan Selisih Lebih: Rp ' . number_format($diff, 0, ',', '.'));
        }
        $this->showCashOpnameModal = false;
    }

    public function getCashOpnameTotalProperty(): float
    {
        if ($this->cashOpnameMode === 'quick') {
            return max(0.0, (float) round((float) $this->cashOpnameQuickTotal));
        }

        $total = 0.0;
        foreach (['100000', '50000', '20000', '10000', '5000', '2000', '1000'] as $denom) {
            $count = (int) ($this->cashOpnameCounts[$denom] ?? 0);
            $total += ((float) $denom) * $count;
        }
        $total += (float) ($this->cashOpnameCounts['koin'] ?? 0);
        return (float) round($total);
    }

    public function getCashOpnameDifferenceProperty(): float
    {
        $systemCash = (float) ($this->settlementReport['cash_amount'] ?? 0);
        return $this->cashOpnameTotal - $systemCash;
    }

    protected function canViewPengurusBilling(): bool
    {
        $user = auth()->user();
        if (!$user || $user->isPengurusGenderBlocked()) {
            return false;
        }
        return $user->hasRole('super-admin') || $user->can('view-tagihan-pengurus') || $user->can('manage-tagihan-pengurus');
    }

    public function getSettlementCategoryOptionsProperty(): array
    {
        $base = [
            ''                 => '🌐 Semua Pos Anggaran (Konsolidasi)',
            'syahriah_pondok'  => '🕌 Syahriah / SPP Pondok',
            'madrasah'         => '🏫 Syahriah Madrasah',
            'kas_komplek'      => '🏠 Kas Komplek / Asrama',
            'majek_pagi'       => '🍲 Katering Majek (Pagi)',
            'majek_sore'       => '🍲 Katering Majek (Sore)',
            'kitab'            => '📚 Biaya Kitab / Buku',
            'pocket_money'     => '💰 Titipan Uang Saku Santri',
        ];

        if ($this->canViewPengurusBilling()) {
            $base['syahriah_pengurus'] = '👔 Syahriah Pengurus';
            $base['event_pengurus']    = '🎉 Event / Insidental Pengurus';
        }

        $configs = BillingConfiguration::forSantri()->where('is_active', true)->whereNotNull('label')->pluck('label', 'type')->toArray();
        foreach ($configs as $k => $lbl) {
            if (!isset($base[$k])) {
                $base[$k] = '🏷️ ' . $lbl;
            }
        }

        return $base;
    }

    public function matchesCategoryFilter(?string $selected, string $targetKey, string $type): bool
    {
        if (empty($selected)) {
            return true;
        }

        if ($selected === $targetKey || $selected === $type) {
            return true;
        }

        if ($selected === 'syahriah_pondok' && in_array($targetKey, ['syahriah_putra', 'syahriah_putri', 'syahriah_pondok'])) {
            return true;
        }

        if ($selected === 'syahriah_pengurus' && in_array($targetKey, ['syahriah_pengurus_putra', 'syahriah_pengurus_putri', 'syahriah_pengurus'])) {
            return true;
        }

        if ($selected === 'madrasah' && in_array($targetKey, ['madrasah', 'syahriah_madrasah'])) {
            return true;
        }

        if ($selected === 'majek' && in_array($targetKey, ['majek_pagi', 'majek_sore'])) {
            return true;
        }

        return false;
    }

    public function saveSettlementSnapshot(): void
    {
        if (!$this->canLockSettlement()) {
            $this->toastError('Anda tidak memiliki wewenang untuk mengunci rekonsiliasi.');
            return;
        }

        $report = $this->settlementReport;

        if ($report['total_net'] <= 0) {
            $this->toastWarning('Tidak ada dana untuk direkonsiliasi pada periode ini.');
            return;
        }

        FundDistribution::create([
            'id'             => Str::uuid()->toString(),
            'period_from'    => $this->settlementDateFrom ?: now()->startOfMonth()->toDateString(),
            'period_to'      => $this->settlementDateTo ?: now()->toDateString(),
            'gender'         => $this->genderScope() ?: ($this->settlementGender ?: 'A'),
            'total_gross'    => $report['total_gross'],
            'total_mdr'      => $report['total_mdr'],
            'total_net'      => $report['total_net'],
            'breakdown'      => [
                'sources'     => [
                    'gateway_gross'   => $report['gateway_gross'],
                    'gateway_mdr'     => $report['gateway_mdr'],
                    'gateway_net'     => $report['gateway_net'],
                    'gateway_trx'     => $report['gateway_trx'],
                    'transfer_amount' => $report['transfer_amount'],
                    'transfer_trx'    => $report['transfer_trx'],
                    'cash_amount'     => $report['cash_amount'],
                    'cash_trx'        => $report['cash_trx'],
                ],
                'categories'      => $report['category_breakdown'],
                'dormitories'     => $report['dormitory_breakdown'],
                'checklist'       => $this->distributionChecklist,
                'doku_payout'     => $this->dokuPayoutStatus,
                'bank_filter'     => $this->settlementBankFilter,
                'category_filter' => $this->settlementCategoryFilter,
                'period_label'    => $report['period_label'],
                'cash_opname'     => [
                    'has_opname'   => $this->hasSavedOpname,
                    'mode'         => $this->cashOpnameMode,
                    'quick_total'  => (float) $this->cashOpnameQuickTotal,
                    'counts'       => $this->cashOpnameCounts,
                    'total'        => $this->cashOpnameTotal,
                    'system_cash'  => $report['cash_amount'],
                    'difference'   => $this->cashOpnameDifference,
                    'notes'        => $this->cashOpnameNotes,
                ],
                'target_metrics'  => [
                    'total_billed'        => $report['total_billed'] ?? 0,
                    'realization_percent' => $report['realization_percent'] ?? 0,
                ],
            ],
            'online_amount'  => $report['gateway_net'],
            'manual_amount'  => $report['transfer_amount'] + $report['cash_amount'],
            'online_count'   => $report['gateway_trx'],
            'manual_count'   => $report['transfer_trx'] + $report['cash_trx'],
            'status'         => 'distributed',
            'distributed_at' => now(),
            'distributed_by' => auth()->id(),
            'notes'          => $this->settlementNotes ?: 'Rekonsiliasi & Distribusi Periode ' . $report['period_label'],
        ]);

        $this->settlementNotes = '';
        $this->toastSuccess('Rekonsiliasi & Distribusi Dana berhasil disimpan ke audit log pembukuan.');
    }

    public function getSettlementReportProperty(): array
    {
        $dateFrom = $this->settlementDateFrom ?: now()->startOfMonth()->toDateString();
        $dateTo   = $this->settlementDateTo ?: now()->toDateString();
        $source   = $this->settlementSource ?: 'all';

        $genderScope  = $this->genderScope();
        $targetGender = $genderScope ?: $this->settlementGender;

        $fromCarbon = \Carbon\Carbon::parse($dateFrom)->startOfDay();
        $toCarbon   = \Carbon\Carbon::parse($dateTo)->endOfDay();

        $totalGross = 0.0;
        $totalMdr   = 0.0;
        $totalNet   = 0.0;
        $totalTrx   = 0;

        $gatewayGross = 0.0;
        $gatewayMdr   = 0.0;
        $gatewayNet   = 0.0;
        $gatewayTrxCount = 0;

        $transferAmount = 0.0;
        $transferTrxCount = 0;

        $cashAmount = 0.0;
        $cashTrxCount = 0;

        $canViewPengurus = $this->canViewPengurusBilling();
        $pengurusScope   = $this->pengurusGenderScope();

        $categories = [
            'syahriah_putra' => ['key' => 'syahriah_putra', 'label' => 'Syahriah / SPP Pondok Putra', 'desc' => 'Operasional pesantren unit putra', 'amount' => 0.0, 'count' => 0, 'icon' => '🕌', 'color' => 'blue', 'santri_list' => []],
            'syahriah_putri' => ['key' => 'syahriah_putri', 'label' => 'Syahriah / SPP Pondok Putri', 'desc' => 'Operasional pesantren unit putri', 'amount' => 0.0, 'count' => 0, 'icon' => '🕌', 'color' => 'pink', 'santri_list' => []],
            'madrasah'       => ['key' => 'madrasah', 'label' => 'Syahriah Madrasah', 'desc' => 'Operasional pendidikan formal/diniyah', 'amount' => 0.0, 'count' => 0, 'icon' => '🏫', 'color' => 'emerald', 'santri_list' => []],
            'kitab'          => ['key' => 'kitab', 'label' => 'Biaya Kitab / Buku', 'desc' => 'Pengadaan sarana belajar santri', 'amount' => 0.0, 'count' => 0, 'icon' => '📚', 'color' => 'amber', 'santri_list' => []],
            'majek_pagi'     => ['key' => 'majek_pagi', 'label' => 'Katering Majek (Pagi)', 'desc' => 'Logistik konsumsi makan pagi santri', 'amount' => 0.0, 'count' => 0, 'icon' => '🍲', 'color' => 'orange', 'santri_list' => []],
            'majek_sore'     => ['key' => 'majek_sore', 'label' => 'Katering Majek (Sore)', 'desc' => 'Logistik konsumsi makan sore santri', 'amount' => 0.0, 'count' => 0, 'icon' => '🍲', 'color' => 'orange', 'santri_list' => []],
            'kas_komplek'    => ['key' => 'kas_komplek', 'label' => 'Kas Komplek / Asrama (Total)', 'desc' => 'Dana titipan kebersihan & kegiatan asrama', 'amount' => 0.0, 'count' => 0, 'icon' => '🏠', 'color' => 'indigo', 'santri_list' => []],
            'pocket_money'   => ['key' => 'pocket_money', 'label' => 'Titipan Uang Saku Santri', 'desc' => 'Dana titipan uang jajan santri via portal', 'amount' => 0.0, 'count' => 0, 'icon' => '💰', 'color' => 'purple', 'santri_list' => []],
            'lainnya'        => ['key' => 'lainnya', 'label' => 'Iuran Lainnya / Insidental', 'desc' => 'Pendaftaran, kebersihan, & event', 'amount' => 0.0, 'count' => 0, 'icon' => '🏷️', 'color' => 'slate', 'santri_list' => []],
        ];

        if ($canViewPengurus) {
            if ($pengurusScope === null || $pengurusScope === 'L') {
                $categories['syahriah_pengurus_putra'] = ['key' => 'syahriah_pengurus_putra', 'label' => 'Syahriah Pengurus Putra', 'desc' => 'Iuran bulanan pengurus unit putra', 'amount' => 0.0, 'count' => 0, 'icon' => '👔', 'color' => 'cyan', 'santri_list' => []];
            }
            if ($pengurusScope === null || $pengurusScope === 'P') {
                $categories['syahriah_pengurus_putri'] = ['key' => 'syahriah_pengurus_putri', 'label' => 'Syahriah Pengurus Putri', 'desc' => 'Iuran bulanan pengurus unit putri', 'amount' => 0.0, 'count' => 0, 'icon' => '👔', 'color' => 'rose', 'santri_list' => []];
            }
            $categories['event_pengurus'] = ['key' => 'event_pengurus', 'label' => 'Event / Insidental Pengurus', 'desc' => 'Iuran kegiatan & event khusus pengurus', 'amount' => 0.0, 'count' => 0, 'icon' => '🎉', 'color' => 'teal', 'santri_list' => []];
        }

        $dormitories = Dormitory::active()
            ->when($targetGender, fn($q, $g) => $q->where('gender', $g))
            ->orderByRaw("gender ASC, name ASC")->get();

        $dormBreakdown = [];
        foreach ($dormitories as $d) {
            $dormBreakdown[$d->id] = [
                'dormitory_id'   => $d->id,
                'dormitory_name' => $d->name,
                'gender'         => $d->gender,
                'count_santri'   => 0,
                'count_bills'    => 0,
                'total_amount'   => 0.0,
                'santri_ids'     => [],
                'santri_list'    => [],
            ];
        }

        // 1. Gateway
        if ($source === 'gateway' || $source === 'all') {
            $gatewayQuery = PaymentTransaction::where('status', 'success')
                ->where(function ($q) use ($fromCarbon, $toCarbon) {
                    $q->whereBetween('callback_received_at', [$fromCarbon, $toCarbon])
                      ->orWhere(function ($oq) use ($fromCarbon, $toCarbon) {
                          $oq->whereNull('callback_received_at')
                             ->whereBetween('created_at', [$fromCarbon, $toCarbon]);
                      });
                })
                ->when($targetGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                ->with(['person.roomAssignments' => fn($q) => $q->active()->with('room.dormitory')]);

            $gatewayTrx = $gatewayQuery->get();

            foreach ($gatewayTrx as $trx) {
                $person = $trx->person;
                $activeAssignment = $person?->roomAssignments?->first();
                $dormId = $activeAssignment?->room?->dormitory_id;
                $roomName = $activeAssignment?->room?->name ?? '-';

                $trxHasMatchedItems = false;
                $trxMatchedAmt = 0.0;

                foreach ($trx->bill_breakdown ?? [] as $item) {
                    $amt = (float) ($item['pay_portion'] ?? $item['net_amount'] ?? 0);
                    $type = $item['bill_type'] ?? '';
                    $targetKey = match ($type) {
                        'pocket_money'      => 'pocket_money',
                        'syahriah_pondok'   => ($person?->gender === 'P' ? 'syahriah_putri' : 'syahriah_putra'),
                        'syahriah_madrasah' => 'madrasah',
                        'kitab'             => 'kitab',
                        'majek_pagi'        => 'majek_pagi',
                        'majek_sore'        => 'majek_sore',
                        'kas_komplek'       => 'kas_komplek',
                        default             => (!empty($item['config_label']) ? Str::slug($item['config_label'], '_') : (!empty($type) ? $type : 'lainnya')),
                    };

                    if (!$this->matchesCategoryFilter($this->settlementCategoryFilter, $targetKey, $type)) {
                        continue;
                    }

                    $trxHasMatchedItems = true;
                    $trxMatchedAmt += $amt;

                    $periodItemLabel = $item['period_label'] ?? $item['config_label'] ?? ucwords(str_replace('_', ' ', $type));

                    $santriItem = [
                        'nis'          => $person->nis ?? '-',
                        'name'         => $person->name ?? '—',
                        'gender'       => $person->gender ?? '-',
                        'unit_info'    => $roomName,
                        'period_label' => $periodItemLabel,
                        'paid_date'    => $trx->created_at->locale('id')->translatedFormat('d M, H:i'),
                        'method'       => ($trx->channel_label ?? $trx->payment_channel ?? 'Online') . ' (Online)',
                        'amount'       => $amt,
                    ];

                    $this->allocateCategory($categories, $type, $amt, $person?->gender, $item['config_label'] ?? null, $santriItem);

                    if ($type === 'kas_komplek' && $dormId && isset($dormBreakdown[$dormId])) {
                        $dormBreakdown[$dormId]['total_amount'] += $amt;
                        $dormBreakdown[$dormId]['count_bills']++;
                        if ($person && !in_array($person->id, $dormBreakdown[$dormId]['santri_ids'])) {
                            $dormBreakdown[$dormId]['santri_ids'][] = $person->id;
                        }
                        $dormBreakdown[$dormId]['santri_list'][] = [
                            'nis'          => $person->nis ?? '-',
                            'name'         => $person->name ?? '—',
                            'room_name'    => $roomName,
                            'period_label' => $periodItemLabel,
                            'paid_date'    => $trx->created_at->locale('id')->translatedFormat('d M, H:i'),
                            'method'       => ($trx->channel_label ?? $trx->payment_channel ?? 'Online') . ' (Online)',
                            'amount'       => $amt,
                        ];
                        $dormBreakdown[$dormId]['count_santri'] = count($dormBreakdown[$dormId]['santri_ids']);
                    }
                }

                if ((float)($trx->pocket_money_amount ?? 0) > 0 && $this->matchesCategoryFilter($this->settlementCategoryFilter, 'pocket_money', 'pocket_money')) {
                    $amtPm = (float) $trx->pocket_money_amount;
                    $trxHasMatchedItems = true;
                    $trxMatchedAmt += $amtPm;
                    $santriPmItem = [
                        'nis'          => $person->nis ?? '-',
                        'name'         => $person->name ?? '—',
                        'gender'       => $person->gender ?? '-',
                        'unit_info'    => $roomName,
                        'period_label' => 'Titipan Uang Saku Santri',
                        'paid_date'    => $trx->created_at->locale('id')->translatedFormat('d M, H:i'),
                        'method'       => ($trx->channel_label ?? $trx->payment_channel ?? 'Online') . ' (Online)',
                        'amount'       => $amtPm,
                    ];
                    $this->allocateCategory($categories, 'pocket_money', $amtPm, $person?->gender, 'Titipan Uang Saku Santri', $santriPmItem);
                }

                if ($trxHasMatchedItems) {
                    $totalTrx++;
                    $gatewayTrxCount++;

                    if (!empty($this->settlementCategoryFilter)) {
                        $totalGross += $trxMatchedAmt;
                        $totalNet   += $trxMatchedAmt;
                        $gatewayGross += $trxMatchedAmt;
                        $gatewayNet   += $trxMatchedAmt;
                    } else {
                        $netTrx = (float) ($trx->net_amount > 0 ? $trx->net_amount : ((float)$trx->bill_amount + (float)($trx->pocket_money_amount ?? 0)));
                        $totalGross += (float) $trx->total_amount;
                        $totalMdr   += (float) $trx->mdr_amount;
                        $totalNet   += $netTrx;

                        $gatewayGross += (float) $trx->total_amount;
                        $gatewayMdr   += (float) $trx->mdr_amount;
                        $gatewayNet   += $netTrx;
                    }
                }
            }
        }

        // 2. Kasir
        if ($source === 'kasir' || $source === 'all') {
            $kasirQuery = BillPayment::where(function ($q) {
                    $q->where('payment_method', 'not like', 'gateway%')
                      ->orWhereNull('payment_method');
                })
                ->where(function ($q) use ($fromCarbon, $toCarbon) {
                    $q->whereBetween('payment_date', [$fromCarbon, $toCarbon])
                      ->orWhereBetween('created_at', [$fromCarbon, $toCarbon]);
                })
                ->when($targetGender, fn($q, $g) => $q->whereHas('bill.person', fn($pq) => $pq->where('gender', $g)))
                ->when($this->settlementBankFilter, function ($q, $bank) {
                    $q->where(function ($subQ) use ($bank) {
                        $subQ->where('payment_method', 'like', "%{$bank}%")
                             ->orWhere('notes', 'like', "%{$bank}%")
                             ->orWhereHas('bill.person.manualTransferSubmissions', function ($mq) use ($bank) {
                                 $mq->where('status', 'approved')->where('bank_destination', $bank);
                             });
                    });
                })
                ->with(['bill.person.roomAssignments' => fn($q) => $q->active()->with('room.dormitory'), 'bill.config']);

            $kasirPayments = $kasirQuery->get();

            foreach ($kasirPayments as $pay) {
                $bill = $pay->bill;
                $person = $bill?->person;
                $activeAssignment = $person?->roomAssignments?->first();
                $dormId = $activeAssignment?->room?->dormitory_id;
                $roomName = $activeAssignment?->room?->name ?? '-';
                $type = $bill?->bill_type ?? '';
                if (in_array($type, Bill::PENGURUS_BILL_TYPES, true)) {
                    if (!$canViewPengurus || ($pengurusScope !== null && $person?->gender !== $pengurusScope)) {
                        continue;
                    }
                }

                $targetKey = match ($type) {
                    'pocket_money'      => 'pocket_money',
                    'syahriah_pondok'   => ($person?->gender === 'P' ? 'syahriah_putri' : 'syahriah_putra'),
                    'syahriah_pengurus' => ($person?->gender === 'P' ? 'syahriah_pengurus_putri' : 'syahriah_pengurus_putra'),
                    'event_pengurus'    => 'event_pengurus',
                    'syahriah_madrasah' => 'madrasah',
                    'kitab'             => 'kitab',
                    'majek_pagi'        => 'majek_pagi',
                    'majek_sore'        => 'majek_sore',
                    'kas_komplek'       => 'kas_komplek',
                    default             => (!empty($bill?->config?->label) ? Str::slug($bill->config->label, '_') : (!empty($type) ? $type : 'lainnya')),
                };

                if (!$this->matchesCategoryFilter($this->settlementCategoryFilter, $targetKey, $type)) {
                    continue;
                }

                $amt = (float) $pay->amount_paid;
                $totalGross += $amt;
                $totalNet   += $amt;
                $totalTrx++;

                $method = strtolower($pay->payment_method ?? 'cash');
                if (str_contains($method, 'transfer') || str_contains($method, 'tf')) {
                    $transferAmount += $amt;
                    $transferTrxCount++;
                } else {
                    $cashAmount += $amt;
                    $cashTrxCount++;
                }

                $periodItemLabel = $bill?->period_formatted ?: ($bill?->config?->label ?: ucwords(str_replace('_', ' ', $type)));

                $santriItem = [
                    'nis'          => $person->nis ?? '-',
                    'name'         => $person->name ?? '—',
                    'gender'       => $person->gender ?? '-',
                    'unit_info'    => $roomName,
                    'period_label' => $periodItemLabel,
                    'paid_date'    => $pay->payment_date ? \Carbon\Carbon::parse($pay->payment_date)->locale('id')->translatedFormat('d M Y') : '-',
                    'method'       => strtoupper($pay->payment_method ?? 'Kasir'),
                    'amount'       => $amt,
                ];

                $this->allocateCategory($categories, $type, $amt, $person?->gender, $bill?->config?->label ?? null, $santriItem);

                if ($type === 'kas_komplek' && $dormId && isset($dormBreakdown[$dormId])) {
                    $dormBreakdown[$dormId]['total_amount'] += $amt;
                    $dormBreakdown[$dormId]['count_bills']++;
                    if ($person && !in_array($person->id, $dormBreakdown[$dormId]['santri_ids'])) {
                        $dormBreakdown[$dormId]['santri_ids'][] = $person->id;
                    }
                    $dormBreakdown[$dormId]['santri_list'][] = [
                        'nis'          => $person->nis ?? '-',
                        'name'         => $person->name ?? '—',
                        'room_name'    => $roomName,
                        'period_label' => $periodItemLabel,
                        'paid_date'    => $pay->payment_date ? \Carbon\Carbon::parse($pay->payment_date)->locale('id')->translatedFormat('d M Y') : '-',
                        'method'       => strtoupper($pay->payment_method ?? 'Kasir'),
                        'amount'       => $amt,
                    ];
                    $dormBreakdown[$dormId]['count_santri'] = count($dormBreakdown[$dormId]['santri_ids']);
                }
            }

            // Hitung titipan uang saku dari transfer manual yang disetujui kasir
            if ($this->matchesCategoryFilter($this->settlementCategoryFilter, 'pocket_money', 'pocket_money')) {
                $manualSubsWithPocket = ManualTransferSubmission::where('status', 'approved')
                    ->where('pocket_money_amount', '>', 0)
                    ->where(function ($q) use ($dateFrom, $dateTo, $fromCarbon, $toCarbon) {
                        $q->whereBetween('verified_at', [$fromCarbon, $toCarbon])
                          ->orWhere(function ($oq) use ($fromCarbon, $toCarbon) {
                              $oq->whereNull('verified_at')
                                 ->whereBetween('created_at', [$fromCarbon, $toCarbon]);
                          });
                    })
                    ->when($targetGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
                    ->when($this->settlementBankFilter, fn($q, $bank) => $q->where('bank_destination', $bank))
                    ->with(['person.roomAssignments' => fn($q) => $q->active()->with('room')])
                    ->get();

                foreach ($manualSubsWithPocket as $mSub) {
                    $amtPm = (float) $mSub->pocket_money_amount;
                    $totalGross += $amtPm;
                    $totalNet   += $amtPm;
                    if ($this->settlementCategoryFilter === 'pocket_money') {
                        $totalTrx++;
                    }
                    $transferAmount += $amtPm;
                    $transferTrxCount++;

                    $person = $mSub->person;
                    $roomName = $person?->roomAssignments?->first()?->room?->name ?? '-';

                    $santriPmItem = [
                        'nis'          => $person?->nis ?? '-',
                        'name'         => $person?->name ?? '—',
                        'gender'       => $person?->gender ?? '-',
                        'unit_info'    => $roomName,
                        'period_label' => 'Titipan Uang Saku Santri',
                        'paid_date'    => $mSub->verified_at ? \Carbon\Carbon::parse($mSub->verified_at)->locale('id')->translatedFormat('d M Y, H:i') : '-',
                        'method'       => 'Transfer Bank (Manual)',
                        'amount'       => $amtPm,
                    ];

                    $this->allocateCategory($categories, 'pocket_money', $amtPm, $mSub->person?->gender, 'Titipan Uang Saku Santri', $santriPmItem);
                }
            }
        }

        $periodLabel = \Carbon\Carbon::parse($dateFrom)->locale('id')->translatedFormat('d M Y') . ' s/d ' . \Carbon\Carbon::parse($dateTo)->locale('id')->translatedFormat('d M Y');

        $totalBilledQuery = Bill::whereBetween('created_at', [$fromCarbon, $toCarbon])
            ->when(!$canViewPengurus, fn($q) => $q->nonPengurusBills())
            ->when($canViewPengurus && $pengurusScope !== null, function ($q) use ($pengurusScope) {
                $q->where(function ($sub) use ($pengurusScope) {
                    $sub->nonPengurusBills()
                        ->orWhereHas('person', fn($pq) => $pq->where('gender', $pengurusScope));
                });
            })
            ->when($targetGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)));

        if (!empty($this->settlementCategoryFilter)) {
            $catFilter = $this->settlementCategoryFilter;
            if ($catFilter === 'syahriah_pondok') {
                $totalBilledQuery->whereIn('bill_type', ['syahriah_pondok', 'syahriah_putra', 'syahriah_putri']);
            } elseif ($catFilter === 'syahriah_pengurus') {
                $totalBilledQuery->where('bill_type', 'syahriah_pengurus');
            } elseif ($catFilter === 'madrasah') {
                $totalBilledQuery->whereIn('bill_type', ['syahriah_madrasah', 'madrasah']);
            } elseif ($catFilter === 'majek') {
                $totalBilledQuery->whereIn('bill_type', ['majek_pagi', 'majek_sore']);
            } else {
                $totalBilledQuery->where(function ($q) use ($catFilter) {
                    $q->where('bill_type', $catFilter)
                      ->orWhereHas('config', fn($cq) => $cq->where('type', $catFilter)->orWhere('label', $catFilter));
                });
            }
        }

        $totalBilled = (float) $totalBilledQuery->sum('amount');
        $realizationPercent = $totalBilled > 0 ? min(100.0, round(($totalNet / $totalBilled) * 100, 1)) : 0.0;

        return [
            'period_label'        => $periodLabel,
            'total_gross'         => $totalGross,
            'total_mdr'           => $totalMdr,
            'total_net'           => $totalNet,
            'total_trx'           => $totalTrx,
            'total_billed'        => $totalBilled,
            'realization_percent' => $realizationPercent,
            'gateway_gross'       => $gatewayGross,
            'gateway_mdr'         => $gatewayMdr,
            'gateway_net'         => $gatewayNet,
            'gateway_trx'         => $gatewayTrxCount,
            'transfer_amount'     => $transferAmount,
            'transfer_trx'        => $transferTrxCount,
            'cash_amount'         => $cashAmount,
            'cash_trx'            => $cashTrxCount,
            'category_breakdown'  => array_values(array_filter($categories, fn($c) => $c['amount'] > 0)),
            'dormitory_breakdown' => array_values(array_filter($dormBreakdown, fn($d) => $d['total_amount'] > 0)),
        ];
    }

    private function allocateCategory(array &$categories, string $type, float $amt, ?string $gender = null, ?string $customLabel = null, ?array $santriItem = null): void
    {
        $targetKey = match ($type) {
            'pocket_money'      => 'pocket_money',
            'syahriah_pondok'   => ($gender === 'P' ? 'syahriah_putri' : 'syahriah_putra'),
            'syahriah_pengurus' => ($gender === 'P' ? 'syahriah_pengurus_putri' : 'syahriah_pengurus_putra'),
            'event_pengurus'    => 'event_pengurus',
            'syahriah_madrasah' => 'madrasah',
            'kitab'             => 'kitab',
            'majek_pagi'        => 'majek_pagi',
            'majek_sore'        => 'majek_sore',
            'kas_komplek'       => 'kas_komplek',
            default             => (!empty($customLabel) ? Str::slug($customLabel, '_') : (!empty($type) ? $type : 'lainnya')),
        };

        if (!isset($categories[$targetKey])) {
            $label = $customLabel ?: ucwords(str_replace('_', ' ', $targetKey));
            $categories[$targetKey] = [
                'key'         => $targetKey,
                'label'       => $label,
                'desc'        => 'Pos Tagihan ' . $label,
                'amount'      => 0.0,
                'count'       => 0,
                'icon'        => '🏷️',
                'color'       => 'slate',
                'santri_list' => [],
            ];
        }

        $categories[$targetKey]['amount'] += $amt;
        $categories[$targetKey]['count']++;

        if ($santriItem) {
            $categories[$targetKey]['santri_list'][] = $santriItem;
        }
    }

    public function getSettlementDuplicatesProperty(): array
    {
        $dateFrom = $this->settlementDateFrom ?: now()->startOfMonth()->toDateString();
        $dateTo   = $this->settlementDateTo ?: now()->toDateString();
        $fromCarbon = \Carbon\Carbon::parse($dateFrom)->startOfDay();
        $toCarbon   = \Carbon\Carbon::parse($dateTo)->endOfDay();
        $targetGender = $this->genderScope() ?: $this->settlementGender;

        $billIdsInPeriod = BillPayment::where(function ($q) use ($dateFrom, $dateTo, $fromCarbon, $toCarbon) {
                $q->whereBetween('payment_date', [$dateFrom, $dateTo])
                  ->orWhereBetween('created_at', [$fromCarbon, $toCarbon]);
            })
            ->pluck('bill_id')
            ->filter()
            ->unique();

        if ($billIdsInPeriod->isEmpty()) {
            return [];
        }

        $duplicates = [];
        $bills = Bill::whereIn('id', $billIdsInPeriod)
            ->when($targetGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
            ->with(['person.roomAssignments' => fn($q) => $q->active()->with('room.dormitory'), 'config', 'payments.logger'])
            ->get();

        foreach ($bills as $bill) {
            $payments = $bill->payments;
            if ($payments->count() <= 1) {
                continue;
            }

            $totalPaid = (float) $payments->sum('amount_paid');
            $billAmount = (float) $bill->amount;

            // Indikasi anomali: HANYA jika total pembayaran melebihi nominal tagihan (Overpaid / Duplikat)
            // Pembayaran cicilan/bertahap (total bayar <= nominal tagihan) adalah transaksi normal, bukan duplikat.
            if ($totalPaid > $billAmount + 0.01) {
                $person = $bill->person;
                $activeAssignment = $person?->roomAssignments?->first();

                $duplicates[] = [
                    'bill_id'       => $bill->id,
                    'nis'           => $person?->nis ?? '-',
                    'name'          => $person?->name ?? '—',
                    'room'          => $activeAssignment?->room?->name ?? '-',
                    'dormitory'     => $activeAssignment?->room?->dormitory?->name ?? '-',
                    'bill_type'     => $bill->bill_type,
                    'bill_label'    => $bill->config?->label ?? ucwords(str_replace('_', ' ', $bill->bill_type)),
                    'period'        => $bill->period_formatted ?: ($bill->period_month ? ($bill->period_month . '/' . $bill->period_year) : ($bill->period_year ?? '-')),
                    'bill_amount'   => $billAmount,
                    'total_paid'    => $totalPaid,
                    'overpaid'      => max(0, $totalPaid - $billAmount),
                    'payments'      => $payments->map(fn($p) => [
                        'id'             => $p->id,
                        'receipt_no'     => $p->receipt_no,
                        'method'         => strtoupper($p->payment_method ?? 'KASIR'),
                        'amount'         => (float) $p->amount_paid,
                        'payment_date'   => $p->payment_date ? \Carbon\Carbon::parse($p->payment_date)->locale('id')->translatedFormat('d M Y') : '-',
                        'logged_by'      => $p->logger?->name ?? 'Petugas',
                        'notes'          => $p->notes,
                        'is_gateway'     => str_starts_with(strtolower($p->payment_method ?? ''), 'gateway'),
                    ])->toArray(),
                ];
            }
        }

        return $duplicates;
    }

    public function voidDuplicatePayment(string $paymentId): void
    {
        $this->paymentToVoidId = $paymentId;
        $this->executeVoidPayment();
    }

    public function openBatchVoidModal(): void
    {
        $this->showBatchVoidModal = true;
    }

    public function closeBatchVoidModal(): void
    {
        $this->showBatchVoidModal = false;
    }

    public function getBatchVoidCashSummaryProperty(): array
    {
        $duplicates = $this->settlementDuplicates;
        $itemsToVoid = [];
        $totalAmount = 0.0;
        $santriMap = [];

        foreach ($duplicates as $dup) {
            $bill = Bill::with('payments')->find($dup['bill_id']);
            if (!$bill) continue;

            // Hitung total pembayaran non-cash (TRANSFER / GATEWAY)
            $nonCashPayments = $bill->payments->filter(fn($p) => !in_array(strtolower($p->payment_method ?? ''), ['cash', 'tunai']));
            $nonCashTotal = (float) $nonCashPayments->sum('amount_paid');

            // CRITICAL HARD GUARD: Hanya boleh di-void jika pembayaran TRANSFER sudah menutupi nominal tagihan
            // Ini menjamin setelah CASH dibatalkan, tagihan dipastikan TETAP LUNAS dan tidak menjadi tunggakan!
            if ($nonCashTotal >= (float)$bill->amount) {
                $cashPayments = $bill->payments->filter(fn($p) => in_array(strtolower($p->payment_method ?? ''), ['cash', 'tunai']));
                foreach ($cashPayments as $cp) {
                    $itemsToVoid[] = [
                        'bill_id'         => $bill->id,
                        'payment_id'      => $cp->id,
                        'santri_name'     => $dup['name'],
                        'santri_nis'      => $dup['nis'],
                        'bill_label'      => $dup['bill_label'],
                        'period'          => $dup['period'],
                        'cash_amount'     => (float) $cp->amount_paid,
                        'transfer_amount' => $nonCashTotal,
                        'payment_date'    => $cp->payment_date ? \Carbon\Carbon::parse($cp->payment_date)->locale('id')->translatedFormat('d M Y') : '-',
                    ];
                    $totalAmount += (float) $cp->amount_paid;
                    $santriMap[$bill->person_id] = $dup['name'];
                }
            }
        }

        return [
            'items'        => $itemsToVoid,
            'count'        => count($itemsToVoid),
            'total_amount' => $totalAmount,
            'santri_count' => count($santriMap),
        ];
    }

    public function executeBatchVoidDuplicateCash(): void
    {
        $user = auth()->user();
        $isCentral = $user && ($user->hasRole('super-admin') || $user->hasRole('manajemen') || $user->hasRole('bendahara-pondok') || $user->hasRole('bendahara-pusat') || $user->hasRole('pengasuh'));
        $canVoid = $isCentral || ($user && $user->hasPermissionTo('void-pembayaran'));

        if (!$canVoid) {
            $this->toastError('Anda tidak memiliki wewenang untuk membatalkan (void) transaksi pembayaran.');
            $this->closeBatchVoidModal();
            return;
        }

        $summary = $this->batchVoidCashSummary;
        $items = $summary['items'];

        if (empty($items)) {
            $this->toastWarning('Tidak ada transaksi CASH duplikat yang memenuhi syarat aman untuk dibersihkan.');
            $this->closeBatchVoidModal();
            return;
        }

        $deletedCount = 0;
        $deletedTotal = 0.0;

        DB::transaction(function () use ($items, &$deletedCount, &$deletedTotal) {
            foreach ($items as $item) {
                $payment = BillPayment::find($item['payment_id']);
                if (!$payment) continue;

                $bill = Bill::with('payments')->lockForUpdate()->find($payment->bill_id);
                if (!$bill) continue;

                // Verifikasi ulang bahwa tagihan memiliki pembayaran non-cash yang menutupi tagihan
                $otherPaymentsTotal = (float) $bill->payments
                    ->where('id', '!=', $payment->id)
                    ->sum('amount_paid');

                if ($otherPaymentsTotal < (float)$bill->amount) {
                    // JANGAN HAPUS jika akan membuat tagihan menjadi kurang bayar/unpaid!
                    continue;
                }

                $amount = (float) $payment->amount_paid;
                $payment->delete();
                $bill->refresh();
                $bill->recalculateStatus();

                // Pastikan status tagihan tetap 'paid'
                if ($bill->status !== 'paid') {
                    throw new \Exception("Peringatan keamanan: Tagihan {$bill->id} menjadi {$bill->status} setelah pembatalan.");
                }

                $deletedCount++;
                $deletedTotal += $amount;
            }
        });

        unset($this->settlementDuplicates);
        unset($this->batchVoidCashSummary);

        $this->closeBatchVoidModal();
        $formattedTotal = number_format($deletedTotal, 0, ',', '.');
        $this->toastSuccess("Berhasil membersihkan {$deletedCount} transaksi CASH duplikat (Total Rp {$formattedTotal}). Seluruh tagihan dipastikan TETAP LUNAS via Transfer Portal.");
    }

    public function getPendingTransferSubmissionsForSelectedSantriProperty()
    {
        if (!$this->selectedSantriId) return collect();
        return ManualTransferSubmission::where('person_id', $this->selectedSantriId)
            ->where('status', 'pending')
            ->get();
    }

    public function isBillPendingTransfer(string $billId): ?ManualTransferSubmission
    {
        $subs = $this->pendingTransferSubmissionsForSelectedSantri;
        foreach ($subs as $sub) {
            if (in_array($billId, $sub->bill_ids ?? [])) {
                return $sub;
            }
            foreach ($sub->bill_breakdown ?? [] as $b) {
                if (($b['bill_id'] ?? null) === $billId) {
                    return $sub;
                }
            }
        }
        return null;
    }

    public function render()
    {
        // Santri list: built from filters (komplek/kamar/kelas) OR from search query (2+ chars)
        $hasFilters    = $this->filterKomplek || $this->filterKamar || $this->filterKelas;
        $hasSearchText = strlen($this->searchQuery) >= 2;
        $santriSearch  = collect();

        if ($hasFilters || $hasSearchText) {
            // Pre-resolve rooms to avoid nested and multiple exists subqueries
            $roomIds = null;
            if ($this->filterKamar) {
                $roomIds = [$this->filterKamar];
            } elseif ($this->filterKomplek) {
                $roomIds = Room::where('dormitory_id', $this->filterKomplek)->pluck('id')->toArray();
            }

            $q = Person::whereHas('activeRoles', function ($rq) {
                $rq->where('role_type', 'santri')->where('enrollment_status', 'aktif');
            })
            ->when($this->genderScope(), fn($q, $g) => $q->where('gender', $g))
            ->when($roomIds !== null, fn($q) =>
                $q->whereHas('roomAssignments', fn($rq) =>
                    $rq->where('is_active', true)->whereIn('room_id', $roomIds)
                )
            )
            ->when($this->filterKelas, fn($q) =>
                $q->whereHas('madrasahEnrollments', fn($eq) =>
                    $eq->where('is_active', true)->where('kelas_id', $this->filterKelas)
                )
            )
            ->when($hasSearchText, fn($q) =>
                $q->where(fn($sq) =>
                    $sq->where('name', 'like', '%' . $this->searchQuery . '%')
                       ->orWhere('nik',  'like', '%' . $this->searchQuery . '%')
                       ->orWhereHas('santriProfile', fn($sp) =>
                           $sp->where('additional_info->nis', 'like', '%' . $this->searchQuery . '%')
                              ->orWhere('additional_info->nisn', 'like', '%' . $this->searchQuery . '%')
                       )
                )
            )
            ->with(['roomAssignments.room.dormitory', 'madrasahEnrollments.kelas'])
            ->orderBy('name')
            ->limit($hasFilters && !$hasSearchText ? 20 : 10)
            ->get();

            $santriSearch = $q;
        }

        // Rooms for selected komplek (for kamar dropdown)
        $roomsForKomplek = $this->filterKomplek
            ? Room::where('dormitory_id', $this->filterKomplek)->orderBy('name')->get()
            : collect();

        // Load recent santri
        $recentSantri = !empty($this->recentSantriIds)
            ? Person::whereIn('id', $this->recentSantriIds)
                ->with(['roomAssignments.room.dormitory', 'madrasahEnrollments.kelas'])
                ->get()
                ->sortBy(fn($s) => array_search($s->id, $this->recentSantriIds))
                ->values()
            : collect();

        // Selected Santri details
        $selectedSantri = $this->selectedSantriId
            ? Person::with(['roomAssignments.room.dormitory', 'madrasahEnrollments.kelas'])->find($this->selectedSantriId)
            : null;

        // Bills lists with filter (khusus santri — kecualikan syahriah & event pengurus)
        $billsQuery = Bill::with(['person', 'config'])
            ->nonPengurusBills()
            ->when($this->genderScope(), function ($q, $g) {
                $q->whereHas('person', fn($pq) => $pq->where('gender', $g));
            })
            ->when($this->filterSearch, function ($q) {
                $q->whereHas('person', function ($sq) {
                    $sq->where('name', 'like', '%' . $this->filterSearch . '%');
                });
            })
            ->when($this->filterType, function ($q) {
                $q->where('bill_type', $this->filterType);
            })
            ->when($this->filterStatus, function ($q) {
                $q->where('status', $this->filterStatus);
            })
            ->when($this->filterMonth, function ($q) {
                $q->where('period_month', $this->filterMonth);
            })
            ->when($this->filterYear, function ($q) {
                $q->where('period_year', $this->filterYear);
            })
            ->orderBy('created_at', 'desc');



        $instSearch = [];
        if (strlen($this->instSearchQuery) >= 3 && !$this->instSantriId) {
            $instSearch = Person::whereHas('activeRoles', function ($q) {
                $q->where('role_type', 'santri');
            })
            ->when($this->genderScope(), fn($q, $g) => $q->where('gender', $g))
            ->where('name', 'like', '%' . $this->instSearchQuery . '%')
            ->limit(5)
            ->get();
        }

        $exceptions = BillingException::with(['configuration', 'person'])
            ->whereHas('configuration', fn($cq) => $cq->forSantri())
            ->whereHas('person', function ($q) {
                $q->when($this->genderScope(), fn($sq, $g) => $sq->where('gender', $g));
            })
            ->get();

        $user = auth()->user();
        $isCentral = $user && ($user->hasRole('super-admin') || $user->hasRole('admin') || $user->hasRole('pengasuh') || $user->hasRole('manajemen') || $user->hasRole('bendahara-pondok') || $user->hasRole('bendahara-pusat'));

        if (!$isCentral && $user) {
            $userRoles = $user->roles->pluck('name')->toArray();
            $userId = $user->id;

            $exceptions = $exceptions->filter(function ($exc) {
                $config = $exc->configuration;
                if (!$config) return false;
                
                $user = auth()->user();
                $userRoles = $user->roles->pluck('name')->toArray();
                $userId = $user->id;

                if (empty($config->manager_role) && empty($config->manager_ids)) {
                    return true;
                }
                if (!empty($config->manager_ids) && in_array($userId, (array)$config->manager_ids)) {
                    return true;
                }
                $managerRoles = [];
                $rawRole = $config->getRawOriginal('manager_role');
                if ($rawRole) {
                    $decoded = json_decode($rawRole, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $managerRoles = $decoded;
                    } else {
                        $managerRoles = [$rawRole];
                    }
                }
                foreach ($userRoles as $role) {
                    if (in_array($role, $managerRoles)) {
                        return true;
                    }
                }
                return false;
            });
        }

        // Apply Search & Type Filter for Dispensasi / Exception List
        if (!empty($this->exceptionSearch)) {
            $kw = strtolower(trim($this->exceptionSearch));
            $exceptions = $exceptions->filter(function ($exc) use ($kw) {
                $matchNotes  = str_contains(strtolower($exc->notes ?? ''), $kw);
                $matchConfig = str_contains(strtolower($exc->configuration->label ?? ''), $kw);
                $matchPerson = str_contains(strtolower($exc->person->name ?? ''), $kw);
                return $matchNotes || $matchConfig || $matchPerson;
            });
        }

        if (!empty($this->exceptionTypeFilter)) {
            $exceptions = $exceptions->filter(fn($exc) => $exc->exception_type === $this->exceptionTypeFilter);
        }

        $user = auth()->user();
        $isCentral = $user && ($user->hasRole('super-admin') || $user->hasRole('admin') || $user->hasRole('pengasuh') || $user->hasRole('manajemen') || $user->hasRole('bendahara-pondok') || $user->hasRole('bendahara-pusat'));

        $ratesQuery = BillingConfiguration::forSantri()->with('creator');

        if (trim($this->rateSearchQuery) !== '') {
            $s = '%' . trim($this->rateSearchQuery) . '%';
            $ratesQuery->where(function($q) use ($s) {
                $q->where('label', 'like', $s)
                  ->orWhere('type', 'like', $s);
            });
        }

        if ($this->rateStatusFilter === 'active') {
            $ratesQuery->where('is_active', true);
        } elseif ($this->rateStatusFilter === 'inactive') {
            $ratesQuery->where('is_active', false);
        }

        $installmentConfigs = BillingConfiguration::forSantri()->where('is_active', true)
            ->where('can_be_installment', true)
            ->get();

        if (!$isCentral && $user) {
            $userRoles = $user->roles->pluck('name')->toArray();
            $userId = $user->id;

            $filterFunc = function ($config) use ($userRoles, $userId) {
                // If no manager_role and no manager_ids is specified, anyone has access
                if (empty($config->manager_role) && empty($config->manager_ids)) {
                    return true;
                }

                // If user's ID is in manager_ids
                if (!empty($config->manager_ids) && in_array($userId, (array)$config->manager_ids)) {
                    return true;
                }

                // Decode manager_role if it is JSON, otherwise treat as plain string/array
                $managerRoles = [];
                $rawRole = $config->getRawOriginal('manager_role');
                if ($rawRole) {
                    $decoded = json_decode($rawRole, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $managerRoles = $decoded;
                    } else {
                        $managerRoles = [$rawRole];
                    }
                }

                // Check if any of user's roles match manager_roles
                foreach ($userRoles as $role) {
                    if (in_array($role, $managerRoles)) {
                        return true;
                    }
                }

                return false;
            };

            $allowedConfigIds = BillingConfiguration::all()->filter($filterFunc)->pluck('id')->toArray();
            $ratesQuery->whereIn('id', $allowedConfigIds);
            $installmentConfigs = $installmentConfigs->filter($filterFunc);
        }

        $activeConfigs = $ratesQuery->orderBy('is_active', 'desc')->orderBy('label')->paginate(10, ['*'], 'ratesPage');

        // Configs specifically for Generator dropdown (Only active santri tariffs allowed to generate)
        $generatorConfigs = BillingConfiguration::forSantri()->where('is_active', true)->orderBy('label')->get();
        if (!$isCentral && $user) {
            $generatorConfigs = $generatorConfigs->filter($filterFunc);
        }

        // Fetch active installment plans (parent bills)
        $installmentPlansQuery = Bill::with(['person', 'config', 'installments'])
            ->whereNull('parent_bill_id')
            ->whereHas('installments')
            ->when($this->genderScope(), function ($q, $g) {
                $q->whereHas('person', fn($pq) => $pq->where('gender', $g));
            })
            ->when(strlen($this->instFilterSearch) >= 2, function ($q) {
                $q->whereHas('person', function ($sq) {
                    $sq->where('name', 'like', '%' . $this->instFilterSearch . '%');
                });
            })
            ->orderBy('created_at', 'desc');

        $installmentPlans = $installmentPlansQuery->get();

        // Filter active plans by unit manager role permissions
        if (!$isCentral && $user) {
            $userRoles = $user->roles->pluck('name')->toArray();
            $userId = $user->id;

            $installmentPlans = $installmentPlans->filter(function ($plan) use ($userRoles, $userId) {
                $config = $plan->config;
                if (!$config) return false;
                if (empty($config->manager_role) && empty($config->manager_ids)) {
                    return true;
                }
                if (!empty($config->manager_ids) && in_array($userId, (array)$config->manager_ids)) {
                    return true;
                }
                $managerRoles = [];
                $rawRole = $config->getRawOriginal('manager_role');
                if ($rawRole) {
                    $decoded = json_decode($rawRole, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $managerRoles = $decoded;
                    } else {
                        $managerRoles = [$rawRole];
                    }
                }
                foreach ($userRoles as $role) {
                    if (in_array($role, $managerRoles)) {
                        return true;
                    }
                }
                return false;
            });
        }

        // Selected parent details
        $selectedParentBill = null;
        $installmentChildBills = [];
        if ($this->selectedParentBillId) {
            $selectedParentBill = Bill::with(['person', 'config'])->find($this->selectedParentBillId);
            if ($selectedParentBill) {
                $installmentChildBills = Bill::where('parent_bill_id', $this->selectedParentBillId)
                    ->orderBy('due_date')
                    ->get();
            }
        }
        // Fetch generation history (grouped logs)
        $historyQuery = Bill::with(['config', 'creator'])
            ->select(
                'billing_config_id',
                'period_month',
                'period_year',
                'created_by',
                DB::raw('count(*) as total_students'),
                DB::raw('sum(amount) as total_amount'),
                DB::raw('min(created_at) as generated_at')
            )
            ->whereNotNull('billing_config_id')
            ->when($this->genderScope(), function ($q, $g) {
                $q->whereHas('person', fn($pq) => $pq->where('gender', $g));
            })
            ->when($this->histSearch, function ($q) {
                $q->whereHas('config', function ($cq) {
                    $cq->where('label', 'like', '%' . $this->histSearch . '%');
                });
            })
            ->when($this->histInterval, function ($q) {
                $q->whereHas('config', function ($cq) {
                    if (in_array($this->histInterval, ['insidental', 'once', 'sekali', 'event'])) {
                        $cq->whereIn('interval', ['insidental', 'once', 'sekali', 'event']);
                    } else {
                        $cq->where('interval', $this->histInterval);
                    }
                });
            })
            ->when($this->histType, function ($q) {
                $q->whereHas('config', function ($cq) {
                    $cq->where('type', $this->histType);
                });
            })
            ->when($this->histGender, function ($q) {
                if (in_array($this->histGender, ['L', 'P'])) {
                    $q->whereHas('person', fn($pq) => $pq->where('gender', $this->histGender));
                }
            })
            ->when($this->histMonth, function ($q) {
                $q->where('period_month', $this->histMonth);
            })
            ->when($this->histYear, function ($q) {
                $q->where('period_year', $this->histYear);
            })
            ->groupBy('billing_config_id', 'period_month', 'period_year', 'created_by')
            ->orderBy('period_year', 'desc')
            ->orderBy('period_month', 'desc')
            ->orderBy('generated_at', 'desc');

        if (!$isCentral && $user) {
            $allowedConfigIds = BillingConfiguration::all()->filter($filterFunc)->pluck('id')->toArray();
            $historyQuery->whereIn('billing_config_id', $allowedConfigIds);
        }

        // KPI Stats calculation for current month & year
        $currentMonth = (int) now()->format('n');
        $currentYear  = (int) now()->format('Y');

        $currentMonthBillsQuery = Bill::where('period_month', $currentMonth)
            ->where('period_year', $currentYear)
            ->when($this->genderScope(), function ($q, $g) {
                $q->whereHas('person', fn($pq) => $pq->where('gender', $g));
            });

        $kpiTotalBillsCount = (clone $currentMonthBillsQuery)->count();
        $kpiTotalAmount     = (float) (clone $currentMonthBillsQuery)->sum('amount');
        $kpiPaidAmount      = (float) (clone $currentMonthBillsQuery)->sum('amount_paid');
        $kpiPaidBillsCount  = (clone $currentMonthBillsQuery)->where('status', 'paid')->count();

        $kpiPaymentPercentage = $kpiTotalAmount > 0 
            ? round(($kpiPaidAmount / $kpiTotalAmount) * 100, 1) 
            : 0;

        $allBillsConfigMap = Bill::whereNotNull('billing_config_id')
            ->get(['billing_config_id', 'period_month', 'period_year'])
            ->groupBy('billing_config_id');

        $generatedConfigIdsThisMonth = [];
        foreach ($activeConfigs as $cfg) {
            if (!$allBillsConfigMap->has($cfg->id)) {
                continue;
            }

            $billsForConfig = $allBillsConfigMap->get($cfg->id);
            $isEventInterval = in_array($cfg->interval, ['once', 'insidental', 'event', 'sekali']);

            if ($isEventInterval) {
                // Insidental / Sekali bayar: if any bill exists for this config, mark as published!
                if ($billsForConfig->isNotEmpty()) {
                    $generatedConfigIdsThisMonth[] = $cfg->id;
                }
            } elseif ($cfg->interval === 'yearly') {
                // Yearly: check if bills exist for currentYear
                if ($billsForConfig->where('period_year', $currentYear)->isNotEmpty()) {
                    $generatedConfigIdsThisMonth[] = $cfg->id;
                }
            } else {
                // Monthly / Semester: check if bills exist for currentMonth & currentYear
                if ($billsForConfig->where('period_month', $currentMonth)->where('period_year', $currentYear)->isNotEmpty()) {
                    $generatedConfigIdsThisMonth[] = $cfg->id;
                }
            }
        }

        // Fetch recorded payment logs (Riwayat Setoran Santri — kecualikan syahriah & event pengurus)
        $paymentsLogQuery = BillPayment::with(['bill.person', 'bill.config', 'logger'])
            ->whereHas('bill', fn($bq) => $bq->nonPengurusBills())
            ->when($this->genderScope(), function ($q, $g) {
                $q->whereHas('bill.person', fn($pq) => $pq->where('gender', $g));
            })
            ->when($this->payLogSearch, function ($q) {
                $term = trim($this->payLogSearch);
                $q->where(function($sub) use ($term) {
                    $sub->where('bill_payments.receipt_no', 'like', '%' . $term . '%')
                        ->orWhere('bill_payments.payment_group_id', 'like', '%' . $term . '%')
                        ->orWhere('bill_payments.id', 'like', '%' . $term . '%')
                        ->orWhereHas('bill.person', function ($sq) use ($term) {
                            $sq->where('name', 'like', '%' . $term . '%')
                              ->orWhere('nik', 'like', '%' . $term . '%')
                              ->orWhereHas('santriProfile', fn($sp) =>
                                  $sp->where('additional_info->nis', 'like', '%' . $term . '%')
                                     ->orWhere('additional_info->nisn', 'like', '%' . $term . '%')
                              );
                        })
                        ->orWhereHas('bill.config', function ($sq) use ($term) {
                            $sq->where('label', 'like', '%' . $term . '%')
                              ->orWhere('bill_type', 'like', '%' . $term . '%');
                        })
                        ->orWhere('bill_payments.notes', 'like', '%' . $term . '%');
                });
            })
            ->when($this->payLogMethod, function ($q) {
                $q->where('bill_payments.payment_method', strtolower($this->payLogMethod));
            })
            ->when($this->payLogDate, function ($q) {
                $q->whereDate('bill_payments.payment_date', $this->payLogDate);
            })
            ->when($this->payLogStartDate, function ($q) {
                $q->whereDate('bill_payments.payment_date', '>=', $this->payLogStartDate);
            })
            ->when($this->payLogEndDate, function ($q) {
                $q->whereDate('bill_payments.payment_date', '<=', $this->payLogEndDate);
            })
            ->when($this->payLogUser, function ($q) {
                $q->where('bill_payments.logged_by', $this->payLogUser);
            })
            ->when($this->payLogConfigId, function ($q) {
                $q->whereHas('bill', fn($bq) => $bq->where('billing_config_id', $this->payLogConfigId));
            })
            ->when($this->payLogPeriodYear, function ($q) {
                $q->whereHas('bill', fn($bq) => $bq->where('period_year', (int)$this->payLogPeriodYear));
            })
            ->when($this->payLogPeriod !== '', function ($q) {
                $selectedCfg = $this->payLogConfigId ? BillingConfiguration::find($this->payLogConfigId) : null;
                $interval = $selectedCfg?->interval ?? 'monthly';
                $val = (int)$this->payLogPeriod;

                $q->whereHas('bill', function ($bq) use ($interval, $val) {
                    if (in_array($interval, ['semester', '2x_yearly'])) {
                        $bq->where(function($sq) use ($val) {
                            $sq->where('period_sub', $val)
                               ->orWhere(function($subq) use ($val) {
                                   $subq->whereNull('period_sub');
                                   if ($val === 1) {
                                       $subq->whereIn('period_month', [1, 2, 3, 4, 5, 6]);
                                   } else {
                                       $subq->whereIn('period_month', [2, 7, 8, 9, 10, 11, 12]);
                                   }
                               });
                        });
                    } elseif (in_array($interval, ['caturwulan', '3x_yearly', 'triwulan', '4x_yearly', 'bimulanan', '6x_yearly'])) {
                        $bq->where(function($sq) use ($val) {
                            $sq->where('period_sub', $val)
                               ->orWhere('period_month', $val);
                        });
                    } else {
                        $bq->where('period_month', $val);
                    }
                });
            })
            ->when($this->payLogDormitoryId, function ($q) {
                $q->whereHas('bill.person.roomAssignments', function($rq) {
                    $rq->where('is_active', true)
                      ->whereHas('room', fn($rmq) => $rmq->where('dormitory_id', $this->payLogDormitoryId));
                });
            })
            ->when($this->payLogKelasId, function ($q) {
                $q->whereHas('bill.person.madrasahEnrollments', function($mq) {
                    $mq->where('is_active', true)->where('kelas_id', $this->payLogKelasId);
                });
            })
            ->orderBy('bill_payments.created_at', 'desc');

        if (!$isCentral && $user) {
            $allowedConfigIds = BillingConfiguration::all()->filter($filterFunc)->pluck('id')->toArray();
            $paymentsLogQuery->where(function ($q) use ($allowedConfigIds, $user) {
                $q->where('bill_payments.logged_by', $user->id)
                  ->orWhereHas('bill', function ($bq) use ($allowedConfigIds) {
                      $bq->whereIn('billing_config_id', $allowedConfigIds);
                  });
            });
        }

        // Summary Statistics for the filtered log query
        $summaryBaseQuery = clone $paymentsLogQuery;
        $payLogTotalCash     = (float) (clone $summaryBaseQuery)->where('bill_payments.payment_method', 'cash')->sum('amount_paid');
        $payLogTotalTransfer = (float) (clone $summaryBaseQuery)->where('bill_payments.payment_method', 'transfer')->sum('amount_paid');
        $payLogTotalGateway  = (float) (clone $summaryBaseQuery)->where('bill_payments.payment_method', 'gateway_duitku')->sum('amount_paid');
        $payLogTotalCount    = (int) (clone $summaryBaseQuery)->count();
        $payLogGatewayCount  = (int) (clone $summaryBaseQuery)->where('bill_payments.payment_method', 'gateway_duitku')->count();

        // Mode Kuitansi vs Mode Log Item
        $receiptsLog = null;
        $dir = strtolower($this->payLogSortDir) === 'asc' ? 'asc' : 'desc';

        if ($this->cashierHistoryMode === 'receipt') {
            $receiptGroupQuery = (clone $paymentsLogQuery)
                ->reorder()
                ->leftJoin('bills', 'bill_payments.bill_id', '=', 'bills.id')
                ->leftJoin('persons', 'bills.person_id', '=', 'persons.id')
                ->selectRaw('COALESCE(bill_payments.receipt_no, bill_payments.id) as group_key, MAX(bill_payments.id) as latest_id, MAX(bill_payments.created_at) as latest_created, SUM(bill_payments.amount_paid) as total_amount, MAX(persons.name) as santri_name')
                ->groupBy(DB::raw('COALESCE(bill_payments.receipt_no, bill_payments.id)'));

            match ($this->payLogSortBy) {
                'name'       => $receiptGroupQuery->orderBy(DB::raw('MAX(persons.name)'), $dir)->orderBy(DB::raw('MAX(bill_payments.created_at)'), 'desc'),
                'amount'     => $receiptGroupQuery->orderBy(DB::raw('SUM(bill_payments.amount_paid)'), $dir)->orderBy(DB::raw('MAX(bill_payments.created_at)'), 'desc'),
                'receipt_no' => $receiptGroupQuery->orderBy(DB::raw('COALESCE(bill_payments.receipt_no, bill_payments.id)'), $dir),
                default      => $receiptGroupQuery->orderBy(DB::raw('MAX(bill_payments.created_at)'), $dir),
            };

            $receiptsPaginated = $receiptGroupQuery->paginate(15, pageName: 'payLogPage');
            $groupKeys = $receiptsPaginated->pluck('group_key')->toArray();

            $groupPayments = BillPayment::with([
                    'bill.person.activeMadrasahEnrollment.kelas',
                    'bill.person.activeRoomAssignment.room.dormitory',
                    'bill.config',
                    'logger'
                ])
                ->where(function($q) use ($groupKeys) {
                    $q->whereIn('receipt_no', $groupKeys)
                      ->orWhereIn('id', $groupKeys);
                })
                ->orderBy('created_at', 'asc')
                ->get()
                ->groupBy(function($item) {
                    return $item->receipt_no ?: $item->id;
                });

            $months = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agt',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];

            $receiptsPaginated->getCollection()->transform(function($group) use ($groupPayments, $months) {
                $items = $groupPayments->get($group->group_key, collect());
                $first = $items->first();

                $detailedItems = $items->map(function($p) use ($months) {
                    $b = $p->bill;
                    $cfg = $b?->config;
                    $interval = $cfg?->interval ?? '';
                    $period = match(true) {
                        $interval === 'semester' => 'Sem ' . $b?->period_month . '/' . $b?->period_year,
                        in_array($interval, ['once', 'insidental', 'event', 'sekali']) => 'Event ' . ($b?->period_year ?? ''),
                        default => ($months[$b?->period_month ?? 0] ?? '') . ' ' . ($b?->period_year ?? ''),
                    };
                    return [
                        'id'           => $p->id,
                        'label'        => $cfg?->label ?? ($b?->bill_type ? str_replace('_', ' ', $b->bill_type) : 'Iuran'),
                        'period'       => trim($period),
                        'amount'       => (float) $p->amount_paid,
                        'notes'        => $p->notes,
                    ];
                });

                $groupedSummary = $detailedItems->groupBy('label')->map(function($subItems, $label) {
                    return [
                        'label'   => $label,
                        'count'   => $subItems->count(),
                        'total'   => (float) $subItems->sum('amount'),
                        'periods' => $subItems->pluck('period')->filter()->unique()->values()->all(),
                    ];
                })->values();

                return (object) [
                    'group_key'        => $group->group_key,
                    'receipt_no'       => $first?->receipt_no ?: ('KSR-' . substr($first?->id ?? '', 0, 8)),
                    'receipt_slug'     => $first?->receipt_no ?: $first?->id,
                    'is_legacy'        => empty($first?->receipt_no),
                    'payment_date'     => $first?->payment_date ?: $first?->created_at,
                    'created_at'       => $first?->created_at,
                    'santri'           => $first?->bill?->person,
                    'payment_method'   => $first?->payment_method ?? 'CASH',
                    'logger'           => $first?->logger,
                    'total_amount'     => (float) $items->sum('amount_paid'),
                    'items_count'      => $items->count(),
                    'items'            => $items,
                    'detailed_items'   => $detailedItems,
                    'grouped_summary'  => $groupedSummary,
                    'notes'            => $first?->notes,
                ];
            });

            $receiptsLog = $receiptsPaginated;
        }

        $itemLogQuery = (clone $paymentsLogQuery)->reorder();
        if ($this->payLogSortBy === 'name') {
            $itemLogQuery->leftJoin('bills', 'bill_payments.bill_id', '=', 'bills.id')
                         ->leftJoin('persons', 'bills.person_id', '=', 'persons.id')
                         ->select('bill_payments.*')
                         ->orderBy('persons.name', $dir)
                         ->orderBy('bill_payments.created_at', 'desc');
        } elseif ($this->payLogSortBy === 'amount') {
            $itemLogQuery->select('bill_payments.*')
                         ->orderBy('bill_payments.amount_paid', $dir)
                         ->orderBy('bill_payments.created_at', 'desc');
        } elseif ($this->payLogSortBy === 'receipt_no') {
            $itemLogQuery->select('bill_payments.*')
                         ->orderBy('bill_payments.receipt_no', $dir);
        } else {
            $itemLogQuery->select('bill_payments.*')
                         ->orderBy('bill_payments.created_at', $dir);
        }

        $paymentsLog = $itemLogQuery->paginate(15, pageName: 'payLogPage');
        $generationHistory = $historyQuery->paginate(10, pageName: 'historyPage');

        // Dropdown Lists for Advanced Filters
        $cashierUsers = User::whereIn('id', BillPayment::select('logged_by')->distinct())->orderBy('name')->get(['id', 'name']);
        $payLogConfigs = BillingConfiguration::forSantri()->orderBy('label')->get(['id', 'label', 'type', 'interval']);
        $payLogDormitories = Dormitory::when($this->genderScope(), fn($q, $g) => $q->where('gender', $g))->orderBy('name')->get(['id', 'name', 'gender']);
        $payLogClasses = MadrasahKelas::where('is_active', true)->orderBy('name')->get(['id', 'name', 'academic_year']);
        $currentYear = (int) now()->format('Y');
        $existingYears = Bill::select('period_year')->whereNotNull('period_year')->distinct()->pluck('period_year')->map(fn($y) => (int)$y)->toArray();
        $payLogYears = collect(array_unique(array_merge([$currentYear, $currentYear - 1, $currentYear - 2, $currentYear + 1], $existingYears)))->sortDesc()->values();

        $regItemsQuery = BillingConfiguration::where('type', 'pendaftaran');
        if (!empty($this->regItemSearch)) {
            $regItemsQuery->where('label', 'like', '%' . $this->regItemSearch . '%');
        }
        if (!empty($this->regItemCategoryFilter)) {
            $regItemsQuery->where('target_filters->category', $this->regItemCategoryFilter);
        }
        if (!empty($this->regItemGenderFilter)) {
            $regItemsQuery->where(function ($q) {
                $q->where('target_filters->gender', $this->regItemGenderFilter)
                  ->orWhere('target_filters->gender', 'ALL');
            });
        }
        $registrationItems = $regItemsQuery->orderBy('is_active', 'desc')->orderBy('created_at', 'desc')->get();

        // ─── Gateway Transactions ─────────────────────────────────────────────
        $gatewayBaseQuery = PaymentTransaction::with('person')
            ->when($this->genderScope(), fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
            ->when($this->gatewaySearch, function ($q) {
                $s = $this->gatewaySearch;
                $q->where(function ($sub) use ($s) {
                    $sub->whereHas('person', fn($pq) => $pq->where('name', 'like', "%{$s}%"))
                        ->orWhere('merchant_order_id', 'like', "%{$s}%")
                        ->orWhere('duitku_reference', 'like', "%{$s}%");
                });
            })
            ->when($this->gatewayStatus, fn($q) => $q->where('status', $this->gatewayStatus))
            ->when($this->gatewayChannel, fn($q) => $q->where('payment_channel', $this->gatewayChannel))
            ->when($this->gatewayStartDate, fn($q) => $q->whereDate('created_at', '>=', $this->gatewayStartDate))
            ->when($this->gatewayEndDate, fn($q) => $q->whereDate('created_at', '<=', $this->gatewayEndDate));

        $gatewayTransactions = (clone $gatewayBaseQuery)->orderBy('created_at', 'desc')->paginate(20, pageName: 'gatewayPage');

        // KPI stats menggunakan data yang sudah terfilter (agar konsisten dengan tabel)
        $gatewayStats = [
            'success_count'  => (clone $gatewayBaseQuery)->where('status', 'success')->count(),
            'success_amount' => (float) (clone $gatewayBaseQuery)->where('status', 'success')->sum('bill_amount'),
            'pending_count'  => (clone $gatewayBaseQuery)->where('status', 'pending')->count(),
            'failed_count'   => (clone $gatewayBaseQuery)->whereIn('status', ['failed', 'expired'])->count(),
            'total_mdr'      => (float) (clone $gatewayBaseQuery)->where('status', 'success')->sum('mdr_amount'),
        ];
        // Badge count di tab selalu pakai angka global (semua, bukan terfilter)
        $gatewayPendingCount = PaymentTransaction::when($this->genderScope(), fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))->where('status', 'pending')->count();

        // Settlement data (Fase 4)
        $settlementReport = $this->settlementReport;
        $savedDistributions = FundDistribution::with('distributor')->orderBy('distributed_at', 'desc')->paginate(5, ['*'], 'distPage');

        // Modal dormitory santri list
        $modalDormitoryData = null;
        if ($this->showDormitoryModal && $this->modalDormitoryId) {
            foreach ($settlementReport['dormitory_breakdown'] as $db) {
                if ($db['dormitory_id'] === $this->modalDormitoryId) {
                    $modalDormitoryData = $db;
                    break;
                }
            }
        }

        // Modal category santri list
        $modalCategoryData = null;
        if ($this->showCategoryModal && $this->modalCategoryKey) {
            foreach ($settlementReport['category_breakdown'] as $cb) {
                if ($cb['key'] === $this->modalCategoryKey) {
                    $modalCategoryData = $cb;
                    break;
                }
            }
        }

        // ─── Query Verifikasi Transfer Manual (Portal Wali) ───────────────
        $targetTransferGender = $this->genderScope() ?: ($this->transferGenderFilter ?: null);

        $transferBaseQuery = ManualTransferSubmission::with(['person.roomAssignments.room.dormitory', 'verifier'])
            ->when($targetTransferGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
            ->when($this->transferSearch, function ($q) {
                $s = $this->transferSearch;
                $q->where(function ($sub) use ($s) {
                    $sub->whereHas('person', fn($pq) => $pq->where('name', 'like', "%{$s}%")->orWhere('nis', 'like', "%{$s}%"))
                        ->orWhere('submission_code', 'like', "%{$s}%")
                        ->orWhere('sender_account_name', 'like', "%{$s}%")
                        ->orWhere('sender_bank', 'like', "%{$s}%")
                        ->orWhere('receipt_no', 'like', "%{$s}%");
                });
            })
            ->when($this->transferDateFrom, fn($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($this->transferDateTo, fn($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($this->transferBankDestination, fn($q, $b) => $q->where('bank_destination', $b))
            ->when($this->transferFilterStatus !== 'all', fn($q) => $q->where('status', $this->transferFilterStatus));

        $manualTransferSubmissions = (clone $transferBaseQuery)
            ->orderBy('created_at', 'desc')
            ->paginate($this->transferPerPage ?: 15, pageName: 'transferPage');

        $transferCountBase = ManualTransferSubmission::when($targetTransferGender, fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)));
        $manualTransferAllCount      = (clone $transferCountBase)->count();
        $manualTransferPendingCount  = (clone $transferCountBase)->where('status', 'pending')->count();
        $manualTransferApprovedCount = (clone $transferCountBase)->where('status', 'approved')->count();
        $manualTransferRejectedCount = (clone $transferCountBase)->where('status', 'rejected')->count();

        $transferDestinationBanks = ManualTransferSubmission::select('bank_destination')
            ->distinct()
            ->whereNotNull('bank_destination')
            ->where('bank_destination', '!=', '')
            ->pluck('bank_destination');

        // ─── DATA TAB BENDAHARA (DASHBOARD UTAMA) ───────────────────────────
        $todayDate = now()->toDateString();
        $currMonth = (int) now()->format('m');
        $currYear  = (int) now()->format('Y');

        // 1. Kasir Hari Ini
        $kasirTodayQuery = BillPayment::whereDate('payment_date', $todayDate)
            ->where('payment_method', '!=', 'gateway_duitku')
            ->when($this->genderScope(), fn($q, $g) => $q->whereHas('bill.person', fn($pq) => $pq->where('gender', $g)));

        $todayCashInflow     = (float) (clone $kasirTodayQuery)->where('payment_method', 'cash')->sum('amount_paid');
        $todayTransferInflow = (float) (clone $kasirTodayQuery)->where('payment_method', 'transfer')->sum('amount_paid');
        $todayKasirTrxCount  = (clone $kasirTodayQuery)->count();

        // 2. Gateway Hari Ini
        $gatewayTodayQuery = PaymentTransaction::whereDate('created_at', $todayDate)
            ->where('status', 'success')
            ->when($this->genderScope(), fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)));

        $todayGatewayInflow   = (float) (clone $gatewayTodayQuery)->sum('total_amount');
        $todayGatewayTrxCount = (clone $gatewayTodayQuery)->count();

        $todayTotalInflow = $todayCashInflow + $todayTransferInflow + $todayGatewayInflow;
        $todayTotalTrx    = $todayKasirTrxCount + $todayGatewayTrxCount;

        // 3. Penerimaan Bulan Ini
        $kasirMonthQuery = BillPayment::whereMonth('payment_date', $currMonth)
            ->whereYear('payment_date', $currYear)
            ->where('payment_method', '!=', 'gateway_duitku')
            ->when($this->genderScope(), fn($q, $g) => $q->whereHas('bill.person', fn($pq) => $pq->where('gender', $g)));

        $monthKasirInflow   = (float) (clone $kasirMonthQuery)->sum('amount_paid');
        $monthKasirTrxCount = (clone $kasirMonthQuery)->count();

        $gatewayMonthQuery = PaymentTransaction::whereMonth('created_at', $currMonth)
            ->whereYear('created_at', $currYear)
            ->where('status', 'success')
            ->when($this->genderScope(), fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)));

        $monthGatewayInflow   = (float) (clone $gatewayMonthQuery)->sum('total_amount');
        $monthGatewayTrxCount = (clone $gatewayMonthQuery)->count();

        $monthTotalInflow = $monthKasirInflow + $monthGatewayInflow;
        $monthTotalTrx    = $monthKasirTrxCount + $monthGatewayTrxCount;

        // 4. Tunggakan Keseluruhan
        $unpaidBillsQuery = Bill::whereIn('status', ['unpaid', 'partial'])
            ->whereNotIn('status', ['refund_requested', 'refunded', 'cancelled', 'exempt'])
            ->when($this->genderScope(), fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)));

        $totalTunggakanAmount = (float) ((clone $unpaidBillsQuery)->selectRaw('SUM(amount - amount_paid) as total_unpaid')->value('total_unpaid') ?? 0.0);
        $totalSantriMenunggak = (clone $unpaidBillsQuery)->distinct('person_id')->count('person_id');

        // 5. Antrean Verifikasi Transfer Wali Pending
        $pendingTransferCount  = $manualTransferPendingCount;
        $pendingTransferAmount = (float) ManualTransferSubmission::when($this->genderScope(), fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
            ->where('status', 'pending')
            ->sum('total_transfer_amount');

        $bendaharaStats = [
            'today_total_inflow'     => $todayTotalInflow,
            'today_cash_inflow'      => $todayCashInflow,
            'today_transfer_inflow'  => $todayTransferInflow,
            'today_gateway_inflow'   => $todayGatewayInflow,
            'today_total_trx'        => $todayTotalTrx,
            'month_total_inflow'     => $monthTotalInflow,
            'month_total_trx'        => $monthTotalTrx,
            'month_kasir_inflow'     => $monthKasirInflow,
            'month_gateway_inflow'   => $monthGatewayInflow,
            'total_tunggakan_amount' => $totalTunggakanAmount,
            'total_santri_menunggak' => $totalSantriMenunggak,
            'pending_transfer_count' => $pendingTransferCount,
            'pending_transfer_amount'=> $pendingTransferAmount,
            'pending_gateway_count'  => $gatewayPendingCount,
        ];

        // 6. Live Feed Transaksi Masuk Terkini (Gabungan Kasir + Gateway)
        $recentKasirPayments = BillPayment::with(['bill.person.roomAssignments.room.dormitory', 'bill.config', 'logger'])
            ->where('payment_method', '!=', 'gateway_duitku')
            ->when($this->genderScope(), fn($q, $g) => $q->whereHas('bill.person', fn($pq) => $pq->where('gender', $g)))
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get()
            ->groupBy(fn($p) => $p->receipt_no ?: ($p->payment_group_id ?: $p->id))
            ->map(function ($grp) {
                $first = $grp->first();
                $person = $first->bill?->person;
                $dorm = $person?->roomAssignments?->first()?->room?->dormitory?->name;
                $date = $first->payment_date ? \Carbon\Carbon::parse($first->payment_date) : $first->created_at;

                return [
                    'id'           => $first->id,
                    'receipt_no'   => $first->receipt_no ?: 'KSR-' . strtoupper(substr($first->id, 0, 8)),
                    'santri_name'  => $person?->name ?? 'Santri',
                    'santri_nis'   => $person?->nis ?? '—',
                    'dorm_name'    => $dorm ?: '—',
                    'gender'       => $person?->gender ?? 'L',
                    'source'       => 'kasir',
                    'method_label' => match(strtolower($first->payment_method ?? '')) {
                        'cash'     => '💵 Tunai (Kasir)',
                        'transfer' => '🏦 Transfer Kasir',
                        default    => strtoupper($first->payment_method ?? 'Kasir'),
                    },
                    'channel'      => $first->payment_method,
                    'amount'       => (float) $grp->sum('amount_paid'),
                    'date'         => $date,
                    'date_fmt'     => $date ? $date->locale('id')->translatedFormat('d M, H:i') : '—',
                    'logger_name'  => $first->logger?->name ?? 'Kasir',
                    'preview_url'  => route('bukti-bayar.kuitansi', ['receiptNo' => ($first->receipt_no ?: $first->id), 'from' => 'bendahara']),
                ];
            });

        $recentGatewayTrx = PaymentTransaction::with(['person.roomAssignments.room.dormitory'])
            ->where('status', 'success')
            ->when($this->genderScope(), fn($q, $g) => $q->whereHas('person', fn($pq) => $pq->where('gender', $g)))
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get()
            ->map(function ($trx) {
                $person = $trx->person;
                $dorm = $person?->roomAssignments?->first()?->room?->dormitory?->name;

                return [
                    'id'           => $trx->id,
                    'receipt_no'   => $trx->merchant_order_id,
                    'santri_name'  => $person?->name ?? 'Santri',
                    'santri_nis'   => $person?->nis ?? '—',
                    'dorm_name'    => $dorm ?: '—',
                    'gender'       => $person?->gender ?? 'L',
                    'source'       => 'gateway',
                    'method_label' => '🌐 ' . ($trx->channel_label ?? $trx->payment_channel ?? 'Online QRIS/VA'),
                    'channel'      => 'gateway_duitku',
                    'amount'       => (float) $trx->total_amount,
                    'date'         => $trx->created_at,
                    'date_fmt'     => $trx->created_at ? $trx->created_at->locale('id')->translatedFormat('d M, H:i') : '—',
                    'logger_name'  => 'Payment Gateway',
                    'preview_url'  => route('bukti-bayar.gateway', $trx->id),
                ];
            });

        $bendaharaRecentInflows = $recentKasirPayments->concat($recentGatewayTrx)
            ->sortByDesc(fn($item) => $item['date'] ? $item['date']->timestamp : 0)
            ->take(8)
            ->values();

        // 7. Data CMS Rekening Operasional & WhatsApp
        $cmsContents = LandingPageContent::all()->pluck('value', 'key')->toArray();
        $bendaharaAccounts = [
            'putra_bsi_no'   => $cmsContents['wali_bsi_putra'] ?? '7123456789',
            'putra_bsi_an'   => $cmsContents['wali_bsi_putra_an'] ?? 'Pesantren Al-Fithroh Putra',
            'putra_bri_no'   => $cmsContents['wali_bri_putra'] ?? '001201009876504',
            'putra_bri_an'   => $cmsContents['wali_bri_putra_an'] ?? 'Yayasan Al-Fithroh Putra',
            'putra_wa'       => $cmsContents['wali_wa_putra'] ?? '6281234567890',
            'putra_wa_name'  => $cmsContents['wali_wa_putra_name'] ?? 'Bendahara Putra',
            'putri_bsi_no'   => $cmsContents['wali_bsi_putri'] ?? '7987654321',
            'putri_bsi_an'   => $cmsContents['wali_bsi_putri_an'] ?? 'Pesantren Al-Fithroh Putri',
            'putri_bri_no'   => $cmsContents['wali_bri_putri'] ?? '001201009876505',
            'putri_bri_an'   => $cmsContents['wali_bri_putri_an'] ?? 'Yayasan Al-Fithroh Putri',
            'putri_wa'       => $cmsContents['wali_wa_putri'] ?? '6281234567891',
            'putri_wa_name'  => $cmsContents['wali_wa_putri_name'] ?? 'Bendahara Putri',
        ];

        return view('livewire.keuangan.billing-manager', [
            'bendaharaStats'              => $bendaharaStats,
            'bendaharaRecentInflows'      => $bendaharaRecentInflows,
            'bendaharaAccounts'           => $bendaharaAccounts,
            'manualTransferSubmissions'   => $manualTransferSubmissions,
            'manualTransferAllCount'      => $manualTransferAllCount,
            'manualTransferPendingCount'  => $manualTransferPendingCount,
            'manualTransferApprovedCount' => $manualTransferApprovedCount,
            'manualTransferRejectedCount' => $manualTransferRejectedCount,
            'transferDestinationBanks'    => $transferDestinationBanks,
            'targetTransferGender'        => $targetTransferGender,
            'settlementReport'    => $settlementReport,
            'savedDistributions'  => $savedDistributions,
            'modalDormitoryData'  => $modalDormitoryData,
            'modalCategoryData'   => $modalCategoryData,
            'registrationItems'   => $registrationItems,
            'santriSearchResults' => $santriSearch,
            'recentSantri'        => $recentSantri,
            'roomsForKomplek'     => $roomsForKomplek,
            'instSearchResults'   => $instSearch,
            'selectedSantri'      => $selectedSantri,
            'exceptions'          => $exceptions,
            'activeConfigs'       => $activeConfigs,
            'generatorConfigs'    => $generatorConfigs,
            'allSantriList'       => Person::whereHas('activeRoles', fn($q) => $q->where('role_type', 'santri')->where('enrollment_status', 'aktif'))->when($this->genderScope(), fn($q, $g) => $q->where('gender', $g))->orderBy('name')->get(['id', 'name', 'gender']),
            'installmentConfigs'  => $installmentConfigs,
            'bills'               => $billsQuery->paginate(10),
            'dormitories'         => Dormitory::when($this->genderScope(), fn($q, $g) => $q->where('gender', $g))->orderBy('name')->get(),
            'kelasList'           => MadrasahKelas::where('is_active', true)
                ->when($this->genderScope(), function($q, $g) {
                    $keyword = $g === 'L' ? 'Putra' : 'Putri';
                    $q->where(function($sub) use ($g, $keyword) {
                        $sub->where('name', 'like', '%' . $keyword . '%')
                            ->orWhereHas('activeEnrollments.person', fn($pq) => $pq->where('gender', $g));
                    });
                })
                ->orderBy('jenjang')->orderBy('name')->get(),
            'systemRoles'         => \Spatie\Permission\Models\Role::orderBy('name')->get(),
            'installmentPlans'    => $installmentPlans,
            'selectedParentBill'  => $selectedParentBill,
            'installmentChildBills' => $installmentChildBills,
            'generationHistory'   => $generationHistory,
            'cashierHistoryMode'  => $this->cashierHistoryMode,
            'receiptsLog'         => $receiptsLog,
            'paymentsLog'         => $paymentsLog,
            'payLogTotalCash'     => $payLogTotalCash,
            'payLogTotalTransfer' => $payLogTotalTransfer,
            'payLogTotalGateway'  => $payLogTotalGateway,
            'payLogGatewayCount'  => $payLogGatewayCount,
            'payLogTotalCount'    => $payLogTotalCount,
            'cashierUsers'        => $cashierUsers,
            'payLogConfigs'       => $payLogConfigs,
            'payLogYears'         => $payLogYears,
            'payLogDormitories'   => $payLogDormitories,
            'payLogClasses'       => $payLogClasses,
            'gatewayTransactions' => $gatewayTransactions,
            'gatewayStats'        => $gatewayStats,
            'gatewayPendingCount' => $gatewayPendingCount,
            'kpiStats'            => [
                'total_count'         => $kpiTotalBillsCount,
                'total_amount'        => $kpiTotalAmount,
                'paid_amount'         => $kpiPaidAmount,
                'paid_count'          => $kpiPaidBillsCount,
                'percentage'          => $kpiPaymentPercentage,
                'generated_configs'   => $generatedConfigIdsThisMonth,
                'current_period_name' => now()->locale('id')->translatedFormat('F Y'),
            ],
        ])->layout('layouts.app');
    }
}
