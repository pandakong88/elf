<?php

namespace App\Livewire\WaliPortal;

use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Url;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Models\LandingPageContent;
use App\Modules\Keuangan\Models\Bill;
use App\Modules\Keuangan\Models\BillPayment;
use App\Modules\Keuangan\Models\PaymentTransaction;
use App\Modules\Keuangan\Models\ManualTransferSubmission;
use App\Modules\Keuangan\Models\PocketMoneyDeposit;
use App\Modules\Keuangan\Services\DokuService;
use App\Modules\Keuangan\Services\DuitkuService;
use App\Modules\Keuangan\Services\ProofImageCompressionService;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\CarbonImmutable;
use App\Livewire\WaliPortal\Concerns\ProvidesWaliPopupAnnouncement;

class DashboardTagihan extends Component
{
    use WithFileUploads;
    use ProvidesWaliPopupAnnouncement;

    public string $personId;

    // Tab Utama Portal: 'tagihan' (Tagihan Aktif) | 'bayar' (Pilih Bayar / Transfer) | 'riwayat' (Riwayat & Bukti)
    #[Url(as: 'tab')]
    public string $portalTab = 'tagihan';

    // Filter Riwayat Pembayaran
    public string $historyMethod = ''; // '' (Semua) | 'gateway' (Online) | 'kasir' (Kasir) | 'manual' (Transfer)
    public string $historyYear   = ''; // '' (Semua Tahun) | '2026'
    public string $historyMonth  = ''; // '' (Semua Bulan) | '1'..'12'

    // Checklist Tagihan yang dipilih wali
    public array $selectedBillIds = [];
    public bool $isInitialized = false;

    // Pembayaran Parsial / Cicilan — nominal custom per bill [bill_id => amount]
    public array $customAmounts = [];
    public array $editingCustomBills = [];
    public bool $showFutureBills = false;
    public ?string $fifoNotice = null;

    // ─── Fitur Titipan Uang Saku Anak ─────────────────────────────────────────
    public bool $includePocketMoney = false;
    public float $pocketMoneyAmount = 0.0;
    public string $customPocketMoney = '';
    public array $presetPocketMoney = [100000, 150000, 200000, 250000];

    // ─── Form Checkout Pembayaran ─────────────────────────────────────────────
    public string $checkoutMethod = 'manual'; // 'manual' | 'doku' | 'duitku'
    public $proofImage; // Temporary uploaded image
    public string $senderBank = '';
    public string $senderAccountName = '';
    public string $transferNotes = '';
    public string $selectedBankDestination = 'BSI';

    // Status & Error
    public ?string $manualSuccessMessage = null;
    public ?string $manualErrorMessage = null;
    public ?string $latestSubmissionId = null;
    public bool $isSubmittingManual = false;

    // Bayar Online (DOKU & Duitku)
    public string $selectedChannel = '';
    public bool $isProcessingPayment = false;
    public ?string $paymentError = null;

    // Public properties untuk mencegah undefined variable di Livewire hydration
    public float $totalTunggakan = 0;
    public float $totalSudahDibayar = 0;
    public float $totalCurrentMonthUnpaid = 0;
    public float $totalPastTunggakan = 0;
    public float $totalHarusDibayarNow = 0;
    public float $totalFuturePaid = 0;
    public float $totalAllPaid = 0;
    public float $simulasiTotal = 0;

    public function mount(string $personId)
    {
        $this->personId = $personId;
        $this->checkoutMethod = 'manual';
        if (request()->boolean('show_future')) {
            $this->showFutureBills = true;
        }
    }

    public function setPortalTab(string $tab): void
    {
        $this->portalTab = in_array($tab, ['tagihan', 'bayar', 'riwayat']) ? $tab : 'tagihan';
        $this->manualSuccessMessage = null;
        $this->manualErrorMessage = null;
        $this->fifoNotice = null;
    }

    public function switchTab(string $tab): void
    {
        $this->setPortalTab($tab);
    }

    public function openFuturePaymentTab(): void
    {
        $this->showFutureBills = true;
        $this->setPortalTab('bayar');
    }

    public function retryManualSubmission(string $submissionId): void
    {
        $sub = ManualTransferSubmission::where('id', $submissionId)
            ->where('person_id', $this->personId)
            ->first();

        if ($sub) {
            $pendingIds = $this->getPendingTransferBillIds();
            $subBillIds = array_map('strval', (array) ($sub->bill_ids ?? []));
            $this->selectedBillIds = array_values(array_diff($subBillIds, $pendingIds));
            if ($sub->pocket_money_amount > 0) {
                $this->includePocketMoney = true;
                $this->pocketMoneyAmount = (float) $sub->pocket_money_amount;
            }
            $this->senderBank = $sub->sender_bank ?? '';
            $this->senderAccountName = $sub->sender_account_name ?? '';
            $this->selectedBankDestination = $sub->bank_destination ?? 'BSI';
        }

        $this->checkoutMethod = 'manual';
        $this->setPortalTab('bayar');
    }

    public function setCheckoutMethod(string $method): void
    {
        if ($method === 'doku' && !DokuService::isEnabled()) {
            $this->checkoutMethod = 'manual';
            return;
        }
        $this->checkoutMethod = in_array($method, ['doku', 'manual', 'duitku']) ? $method : 'manual';
    }

    public function togglePocketMoney(): void
    {
        $this->includePocketMoney = !$this->includePocketMoney;
        if (!$this->includePocketMoney) {
            $this->pocketMoneyAmount = 0.0;
            $this->customPocketMoney = '';
        } elseif ($this->pocketMoneyAmount <= 0) {
            $this->pocketMoneyAmount = 100000;
        }
    }

    public function selectPresetPocketMoney(float $amount): void
    {
        $this->includePocketMoney = true;
        $this->pocketMoneyAmount = $amount;
        $this->customPocketMoney = '';
    }

    public function updatedCustomPocketMoney($val): void
    {
        $numeric = (float) preg_replace('/[^0-9]/', '', (string)$val);
        if ($numeric > 0) {
            $this->includePocketMoney = true;
            $this->pocketMoneyAmount = $numeric;
        } else {
            $this->pocketMoneyAmount = 0.0;
        }
    }

    public function selectAllBills(array $allBillIds): void
    {
        $pendingIds = $this->getPendingTransferBillIds();
        $this->selectedBillIds = array_values(array_filter(
            array_map('strval', $allBillIds),
            fn($id) => !in_array($id, $pendingIds)
        ));
    }

    public function deselectAllBills(): void
    {
        $this->selectedBillIds = [];
    }

    public function getUnpaidBillsPartition(): array
    {
        $now = now();
        $currentMonth = (int) $now->format('m');
        $currentYear  = (int) $now->format('Y');
        $cutoff = $this->getPortalBillCutoff();

        $allBills = Bill::with('config')
            ->where('person_id', $this->personId)
            ->visibleToWali()
            ->whereIn('status', ['unpaid', 'partial'])
            ->get();

        $past = collect();
        $current = collect();
        $future = collect();

        foreach ($allBills as $bill) {
            $interval = $bill->config?->interval;
            $isEvent = in_array($interval, ['once', 'insidental', 'event', 'sekali']) || in_array($bill->bill_type, ['kitab', 'pendaftaran', 'event_iuran', 'pinjaman']);

            if ($isEvent) {
                if ($bill->due_date && $bill->due_date->lt(now()->startOfDay())) {
                    $past->push($bill);
                } else {
                    $current->push($bill);
                }
                continue;
            }

            $status = $this->classifyBillPeriodStatus($bill, $currentMonth, $currentYear);
            if ($status === 'past') {
                $past->push($bill);
            } elseif ($status === 'future') {
                if ($this->isBeyondPortalBillCutoff($bill, $cutoff)) {
                    continue;
                }
                $future->push($bill);
            } else {
                $current->push($bill);
            }
        }

        return [
            'past'    => $past,
            'current' => $current,
            'future'  => $future,
        ];
    }

    public function getPendingTransferBillIds(): array
    {
        $pendingSubs = ManualTransferSubmission::where('person_id', $this->personId)
            ->where('status', 'pending')
            ->get();

        $ids = [];
        foreach ($pendingSubs as $sub) {
            if (!empty($sub->bill_ids) && is_array($sub->bill_ids)) {
                $ids = array_merge($ids, $sub->bill_ids);
            }
        }

        return array_values(array_unique(array_map('strval', $ids)));
    }

    public function selectQuickMode(string $mode): void
    {
        $this->fifoNotice = null;
        $partition = $this->getUnpaidBillsPartition();
        $pendingIds = $this->getPendingTransferBillIds();

        $pastIds = $partition['past']->pluck('id')->map('strval')->filter(fn($id) => !in_array($id, $pendingIds))->values()->toArray();
        $currentIds = $partition['current']->pluck('id')->map('strval')->filter(fn($id) => !in_array($id, $pendingIds))->values()->toArray();
        $futureIds = $partition['future']->pluck('id')->map('strval')->filter(fn($id) => !in_array($id, $pendingIds))->values()->toArray();

        if ($mode === 'all_active') {
            $this->selectedBillIds = array_values(array_unique(array_merge($pastIds, $currentIds)));
        } elseif ($mode === 'all_with_future') {
            $this->showFutureBills = true;
            $this->selectedBillIds = array_values(array_unique(array_merge($pastIds, $currentIds, $futureIds)));
        } elseif ($mode === 'past_only') {
            $this->selectedBillIds = $pastIds;
        } elseif ($mode === 'current_only') {
            $this->selectedBillIds = $currentIds;
        } elseif ($mode === 'none') {
            $this->selectedBillIds = [];
        }

        $this->selectedBillIds = array_values(array_diff(array_map('strval', $this->selectedBillIds), $pendingIds));
    }

    public function toggleBillSelection(string $billId): void
    {
        $this->fifoNotice = null;
        $pendingIds = $this->getPendingTransferBillIds();

        // Cegah memilih tagihan yang sudah memiliki bukti transfer berstatus pending verifikasi
        if (in_array((string)$billId, $pendingIds)) {
            $this->fifoNotice = 'Tagihan ini sudah memiliki pengajuan bukti transfer yang sedang MENUNGGU VERIFIKASI Bendahara.';
            $this->selectedBillIds = array_values(array_diff(array_map('strval', $this->selectedBillIds), [(string)$billId]));
            return;
        }

        $targetBill = Bill::with('config')
            ->where('person_id', $this->personId)
            ->visibleToWali()
            ->find($billId);
        if (!$targetBill) {
            return;
        }

        if ($this->isBeyondPortalBillCutoff($targetBill, $this->getPortalBillCutoff())) {
            $this->selectedBillIds = array_values(array_diff(array_map('strval', $this->selectedBillIds), [(string) $billId]));
            $this->fifoNotice = 'Tagihan ini belum tersedia untuk ditampilkan atau dibayar di Portal Wali.';
            return;
        }

        $interval = $targetBill->config?->interval ?? '';
        $isEvent = in_array($interval, ['once', 'insidental', 'event', 'sekali']) || in_array($targetBill->bill_type, ['kitab', 'pendaftaran', 'event_iuran']);

        $isSelected = in_array((string)$billId, array_map('strval', $this->selectedBillIds));

        // Tagihan insidental / event / kitab: Bebas dipilih secara mandiri tanpa aturan FIFO
        if ($isEvent) {
            if ($isSelected) {
                $this->selectedBillIds = array_values(array_diff(array_map('strval', $this->selectedBillIds), [(string)$billId]));
            } else {
                $this->selectedBillIds[] = (string)$billId;
            }
            $this->selectedBillIds = array_values(array_diff(array_map('strval', $this->selectedBillIds), $pendingIds));
            return;
        }

        // Tagihan berkala (Syahriah, Majek, Kas Komplek, dll):
        // Aturan FIFO HANYA berlaku untuk pos/jenis tagihan yang sama
        $sameTypeBillsQuery = Bill::with('config')
            ->where('person_id', $this->personId)
            ->visibleToWali()
            ->whereIn('status', ['unpaid', 'partial']);

        if ($targetBill->billing_config_id) {
            $sameTypeBillsQuery->where('billing_config_id', $targetBill->billing_config_id);
        } else {
            $sameTypeBillsQuery->where('bill_type', $targetBill->bill_type);
        }

        $sameTypeBills = $sameTypeBillsQuery->get()->sort(function($a, $b) {
            $periodA = ($a->period_year ?? 2000) * 10000 + ($a->period_month ?? 1) * 100 + ($a->period_sub ?? 0);
            $periodB = ($b->period_year ?? 2000) * 10000 + ($b->period_month ?? 1) * 100 + ($b->period_sub ?? 0);
            if ($periodA !== $periodB) return $periodA <=> $periodB;
            return $a->created_at <=> $b->created_at;
        })->values();

        $billIndex = $sameTypeBills->search(fn($b) => (string)$b->id === (string)$billId);
        if ($billIndex === false) {
            if ($isSelected) {
                $this->selectedBillIds = array_values(array_diff(array_map('strval', $this->selectedBillIds), [(string)$billId]));
            } else {
                $this->selectedBillIds[] = (string)$billId;
            }
            $this->selectedBillIds = array_values(array_diff(array_map('strval', $this->selectedBillIds), $pendingIds));
            return;
        }

        $configLabel = $this->getBillDisplayName($targetBill);

        if ($isSelected) {
            // Uncheck: Uncheck tagihan ini beserta tagihan setelahnya (hanya untuk jenis yang sama)
            $billsToUncheck = $sameTypeBills->slice($billIndex)->pluck('id')->map('strval')->toArray();
            $intersectFuture = array_intersect(array_map('strval', $this->selectedBillIds), array_slice($billsToUncheck, 1));

            $this->selectedBillIds = array_values(array_diff(array_map('strval', $this->selectedBillIds), $billsToUncheck));

            if (!empty($intersectFuture)) {
                $this->fifoNotice = 'Tagihan bulan berjalan/mendatang disesuaikan karena tunggakan lama belum dipilih.';
            }
        } else {
            // Check: Check tagihan ini beserta tunggakan sebelumnya (hanya untuk jenis yang sama), KECUALI yang pending verifikasi!
            $billsToCheck = $sameTypeBills->slice(0, $billIndex + 1)->pluck('id')->map('strval')->toArray();
            // Buang tagihan yang sedang menunggu verifikasi agar TIDAK TERHITUNG dan TIDAK BISA DICEKLIST
            $billsToCheck = array_values(array_diff($billsToCheck, $pendingIds));

            $missingOlder = array_diff($billsToCheck, array_map('strval', $this->selectedBillIds));

            $this->selectedBillIds = array_values(array_unique(array_merge(array_map('strval', $this->selectedBillIds), $billsToCheck)));

            if (count($missingOlder) > 1) {
                $this->fifoNotice = 'Tagihan tunggakan bulan sebelumnya otomatis diikutsertakan agar urutan pelunasan tertib.';
            }
        }

        // Sanitasi ganda untuk memastikan tidak pernah ada pendingIds yang tertinggal
        $this->selectedBillIds = array_values(array_diff(array_map('strval', $this->selectedBillIds), $pendingIds));
    }

    public function toggleCustomAmountInput(string $billId): void
    {
        $current = $this->editingCustomBills[$billId] ?? false;
        $this->editingCustomBills[$billId] = !$current;
        if (!in_array($billId, $this->selectedBillIds)) {
            $this->toggleBillSelection($billId);
        }
    }

    public function setCustomAmountPercent(string $billId, int $percent, float $maxRemaining): void
    {
        if ($percent >= 100) {
            unset($this->customAmounts[$billId]);
            $this->editingCustomBills[$billId] = false;
        } else {
            $val = round(($maxRemaining * $percent) / 100);
            $this->customAmounts[$billId] = max(1000, $val);
            $this->editingCustomBills[$billId] = true;
        }
        if (!in_array($billId, $this->selectedBillIds)) {
            $this->toggleBillSelection($billId);
        }
    }

    public function resetBillCustomAmount(string $billId): void
    {
        unset($this->customAmounts[$billId]);
        $this->editingCustomBills[$billId] = false;
    }

    public function toggleShowFutureBills(): void
    {
        $this->showFutureBills = !$this->showFutureBills;
    }

    public function getGrandTotalTransfer(): float
    {
        $billsTotal = $this->simulasiTotal;
        $pocket = ($this->includePocketMoney && $this->pocketMoneyAmount > 0) ? $this->pocketMoneyAmount : 0.0;
        return $billsTotal + $pocket;
    }

    /**
     * Submit Form Transfer Bank Manual & Upload Struk
     */
    public function submitManualTransfer(ProofImageCompressionService $compressor): void
    {
        $this->manualErrorMessage = null;
        $this->manualSuccessMessage = null;

        // 1. Anti-Double Submit / In-Flight Guard
        if ($this->isSubmittingManual) {
            return;
        }

        $lockKey = "submit_manual_transfer_{$this->personId}";
        $lock = Cache::lock($lockKey, 15);
        if (!$lock->get()) {
            $this->manualErrorMessage = 'Pengajuan sedang diproses. Mohon tunggu beberapa detik...';
            return;
        }

        $this->isSubmittingManual = true;

        try {
            $this->validate([
                'selectedBillIds' => ['required', 'array', 'min:1'],
                'proofImage'      => ['required', 'image', 'max:12288'], // max 12MB raw (will be compressed)
                'senderBank'      => ['nullable', 'string', 'max:50'],
                'senderAccountName' => ['nullable', 'string', 'max:100'],
                'transferNotes'   => ['nullable', 'string', 'max:255'],
            ], [
                'selectedBillIds.required' => 'Pilih minimal satu tagihan yang ingin dibayar.',
                'selectedBillIds.min'      => 'Pilih minimal satu tagihan yang ingin dibayar.',
                'proofImage.required'      => 'Foto bukti transfer wajib diunggah.',
                'proofImage.image'         => 'File bukti transfer harus berupa gambar (JPG, PNG, atau WebP).',
                'proofImage.max'           => 'Ukuran file foto maksimal 12MB.',
            ]);

            // 2. Proteksi Tagihan yang Masih Berstatus Pending Verifikasi
            $pendingBillIds = $this->getPendingTransferBillIds();
            $conflicts = array_intersect(array_map('strval', $this->selectedBillIds), $pendingBillIds);
            if (!empty($conflicts)) {
                $conflictBills = Bill::with('config')->whereIn('id', $conflicts)->get();
                $conflictNames = $conflictBills->map(fn($b) => $this->getBillDisplayName($b) . ($b->period_month ? ' (' . $this->getMonthName($b->period_month) . ')' : ''))->join(', ');
                
                throw new \Exception("Tagihan [{$conflictNames}] sudah memiliki bukti transfer yang sedang MENUNGGU VERIFIKASI Bendahara. Anda tidak perlu mengunggah ulang.");
            }

            // 3. Ambil data tagihan aktif
            $bills = Bill::with('config')
                ->whereIn('id', $this->selectedBillIds)
                ->where('person_id', $this->personId)
                ->visibleToWali()
                ->whereIn('status', ['unpaid', 'partial'])
                ->get();

            if ($bills->isEmpty()) {
                throw new \Exception('Tagihan yang dipilih tidak ditemukan atau sudah lunas.');
            }

            $cutoff = $this->getPortalBillCutoff();
            if ($bills->contains(fn (Bill $bill) => $this->isBeyondPortalBillCutoff($bill, $cutoff))) {
                throw new \Exception('Salah satu tagihan yang dipilih sudah melewati batas periode Portal Wali.');
            }

            // 4. Susun Breakdown Tagihan
            $breakdown = [];
            $totalBills = 0.0;

            foreach ($bills as $bill) {
                $maxKekurangan = max(0, (float)$bill->amount - (float)$bill->amount_paid);
                $customVal = $this->customAmounts[$bill->id] ?? null;
                $payAmount = (isset($customVal) && is_numeric($customVal) && (float)$customVal > 0)
                    ? min($maxKekurangan, (float)$customVal)
                    : $maxKekurangan;

                $totalBills += $payAmount;
                $periodLabel = $this->getBillPeriodLabel($bill);

                $breakdown[] = [
                    'bill_id'      => $bill->id,
                    'bill_type'    => $bill->bill_type,
                    'config_label' => $bill->config?->label ?? $this->getBillTypeLabel($bill->bill_type),
                    'period_label' => $periodLabel,
                    'amount'       => $payAmount,
                ];
            }

            $pocketMoney = ($this->includePocketMoney && $this->pocketMoneyAmount > 0) ? (float)$this->pocketMoneyAmount : 0.0;
            $grandTotal = $totalBills + $pocketMoney;

            // 5. Anti-Spam / Pencegahan Upload Bukti Duplikat Beruntun
            $recentDuplicate = ManualTransferSubmission::where('person_id', $this->personId)
                ->where('status', 'pending')
                ->where('total_transfer_amount', $grandTotal)
                ->where('created_at', '>=', now()->subMinutes(3))
                ->first();

            if ($recentDuplicate) {
                throw new \Exception("Pengajuan bukti transfer dengan nominal Rp " . number_format($grandTotal, 0, ',', '.') . " baru saja dikirim (Kode: {$recentDuplicate->submission_code}) dan sedang dalam antrean verifikasi Bendahara.");
            }

            DB::beginTransaction();

            // 6. Kompresi Cerdas & Simpan Gambar
            $compressedResult = $compressor->compressAndStore(
                file: $this->proofImage,
                disk: 'public',
                folder: 'transfer-proofs',
                maxDimension: 1600,
                quality: 80
            );

            $proofPath = $compressedResult['path'];

            // 7. Buat Record Manual Transfer Submission
            $submission = ManualTransferSubmission::create([
                'submission_code'       => ManualTransferSubmission::generateSubmissionCode(),
                'person_id'             => $this->personId,
                'bill_ids'              => $this->selectedBillIds,
                'bill_breakdown'        => $breakdown,
                'total_bills_amount'    => $totalBills,
                'pocket_money_amount'   => $pocketMoney,
                'total_transfer_amount' => $grandTotal,
                'bank_destination'      => $this->selectedBankDestination,
                'sender_bank'           => $this->senderBank ?: null,
                'sender_account_name'   => $this->senderAccountName ?: null,
                'notes'                 => $this->transferNotes ?: null,
                'proof_image_path'      => $proofPath,
                'status'                => 'pending',
            ]);

            // 8. Catat Titipan Uang Saku jika ada
            if ($pocketMoney > 0) {
                PocketMoneyDeposit::create([
                    'person_id'    => $this->personId,
                    'amount'       => $pocketMoney,
                    'source'       => 'manual_transfer',
                    'reference_id' => $submission->id,
                    'status'       => 'pending',
                    'notes'        => 'Titipan uang saku via transfer manual kode ' . $submission->submission_code,
                ]);
            }

            DB::commit();

            // 9. Kirim Notifikasi Alert ke Grup WhatsApp Bendahara (jika diaktifkan di Developer Settings)
            try {
                $isWaEnabled = \App\Modules\Core\Models\LandingPageContent::where('key', 'wa_notify_transfers')->value('value') !== '0';
                if ($isWaEnabled) {
                    $submission->loadMissing(['person.roomAssignments' => fn($q) => $q->where('is_active', true)->with('room.dormitory')]);
                    $person           = $submission->person;
                    $activeAssignment = $person?->roomAssignments?->first();
                    $dormName         = $activeAssignment?->room?->dormitory?->name;
                    $roomName         = $activeAssignment?->room?->name;
                    $roomLocation     = ($dormName && $roomName) ? "{$dormName} – {$roomName}" : ($dormName ?: ($roomName ?: null));

                    $pendingItems = [];
                    foreach ($breakdown as $b) {
                        $pendingItems[] = [
                            'bill_label'   => $b['config_label'] ?? $b['bill_type'],
                            'period_label' => $b['period_label'] ?? '',
                            'amount'       => $b['amount'] ?? 0,
                        ];
                    }
                    if ($pocketMoney > 0) {
                        $pendingItems[] = [
                            'bill_label'   => 'Titipan Uang Saku',
                            'period_label' => '',
                            'amount'       => $pocketMoney,
                        ];
                    }

                    $senderName = $this->senderAccountName 
                        ?: ($this->senderBank ? "Wali via {$this->senderBank}" : ($person?->santriProfile?->father_name ?: 'Wali Santri'));

                    $proofUrl  = route('transfer-proof.view', $submission->id);
                    $verifyUrl = url('/keuangan/billing?tab=transfers');

                    app(WhatsAppService::class)->notifyManualTransferPending(
                        santriName:        $person?->name ?? 'Santri',
                        submissionCode:    $submission->submission_code,
                        bankDestination:   $submission->destination_bank_label ?: ($submission->bank_destination ?? 'Bank'),
                        submittedAt:       now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
                        senderAccountName: $senderName,
                        totalAmount:       $grandTotal,
                        items:             $pendingItems,
                        roomLocation:      $roomLocation,
                        notes:             $this->transferNotes ?: null,
                        proofUrl:          $proofUrl,
                        verifyUrl:         $verifyUrl,
                    );
                } else {
                    Log::info('[DashboardTagihan] WhatsApp Alert ke Grup Bendahara dinonaktifkan via Developer Settings');
                }
            } catch (\Throwable $waErr) {
                Log::warning('[DashboardTagihan] Gagal kirim WA pending transfer: ' . $waErr->getMessage());
            }

            // ─── Push Notification via Firebase FCM ke Bendahara Sesuai Gender ──────
            try {
                $fcmTitle = "💰 Transfer Baru Masuk (Verifikasi)";
                $formattedNominal = 'Rp ' . number_format($grandTotal, 0, ',', '.');
                $santriLabel = $person?->name ?? 'Santri';
                $santriGender = $person?->gender; // 'L' atau 'P'
                $genderTag = ($santriGender === 'P') ? ' [Putri]' : (($santriGender === 'L') ? ' [Putra]' : '');
                $fcmBody = "{$santriLabel}{$genderTag} ({$roomLocation}) — {$formattedNominal}. Menunggu verifikasi Anda.";

                app(\App\Services\FcmNotificationService::class)->sendToFinancialOfficers(
                    santriGender: $santriGender,
                    title: $fcmTitle,
                    body:  $fcmBody,
                    data: [
                        'type'            => 'manual_transfer',
                        'submission_id'   => (string) $submission->id,
                        'submission_code' => (string) $submission->submission_code,
                        'gender'          => (string) $santriGender,
                    ],
                    clickUrl: url('/keuangan/billing?tab=transfers')
                );
            } catch (\Throwable $fcmErr) {
                Log::warning('[DashboardTagihan] Gagal kirim FCM pending transfer: ' . $fcmErr->getMessage());
            }

            // Reset form input
            $this->proofImage = null;
            $this->senderBank = '';
            $this->senderAccountName = '';
            $this->transferNotes = '';
            $this->includePocketMoney = false;
            $this->pocketMoneyAmount = 0.0;
            $this->customPocketMoney = '';
            $this->selectedBillIds = [];

            // Pindah ke tab riwayat & tampilkan notifikasi sukses
            $this->portalTab = 'riwayat';
            $this->latestSubmissionId = $submission->id;
            $this->manualSuccessMessage = 'Alhamdulillah! Bukti transfer berhasil dikirim. Pengajuan Anda sedang diverifikasi oleh Bendahara Pondok.';

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('[DashboardTagihan] submitManualTransfer failed', [
                'person_id' => $this->personId,
                'error'     => $e->getMessage(),
            ]);
            $this->manualErrorMessage = $e->getMessage();
        } finally {
            $this->isSubmittingManual = false;
            try {
                $lock?->release();
            } catch (\Throwable $e) {
                // Ignore lock release error
            }
        }
    }

    public static function normalizeWaNumber(?string $phone): string
    {
        if (empty($phone)) {
            return '';
        }
        $clean = preg_replace('/[^0-9]/', '', $phone);
        if (empty($clean)) {
            return '';
        }
        if (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        } elseif (str_starts_with($clean, '8')) {
            $clean = '62' . $clean;
        } elseif (str_starts_with($clean, '620')) {
            $clean = '62' . substr($clean, 3);
        }

        return $clean;
    }

    public function isPutriSantri(?Person $santri): bool
    {
        if (!$santri) {
            return false;
        }

        $g = strtoupper(trim((string)$santri->gender));
        if (in_array($g, ['P', 'FEMALE', 'PEREMPUAN', 'PUTRI'])) {
            return true;
        }
        if (in_array($g, ['L', 'MALE', 'LAKI-LAKI', 'PUTRA'])) {
            return false;
        }

        $dormGender = strtoupper((string)($santri->roomAssignments?->first()?->room?->dormitory?->gender ?? ''));
        if (in_array($dormGender, ['P', 'FEMALE', 'PEREMPUAN', 'PUTRI'])) {
            return true;
        }

        return false;
    }

    public function getSubmissionWaUrl(ManualTransferSubmission $sub): string
    {
        $santri = Person::with([
            'roomAssignments' => fn($q) => $q->where('is_active', true)->with('room.dormitory'),
        ])->find($this->personId);

        $contents = LandingPageContent::getContent();
        $isPutri = $this->isPutriSantri($santri);

        if ($isPutri) {
            $waBendahara = $contents['wali_wa_putri'] ?? '6285713285438';
            $waName      = $contents['wali_wa_putri_name'] ?? 'Bendahara Putri Al-Fithroh';
        } else {
            $waBendahara = $contents['wali_wa_putra'] ?? '6281234567890';
            $waName      = $contents['wali_wa_putra_name'] ?? 'Bendahara Putra Al-Fithroh';
        }

        $cleanWa = static::normalizeWaNumber($waBendahara);
        $santriName = $santri?->name ?? 'Santri';

        // Resolve Nama Bank & Nomor Rekening Tujuan dari CMS
        $dest = strtoupper($sub->bank_destination ?? 'BSI');
        $isBank1 = ($dest === 'BSI' || str_contains($dest, 'BSI') || str_contains($dest, '1'));

        if ($isPutri) {
            if ($isBank1) {
                $bankName = $contents['wali_bank1_name_putri'] ?? 'Bank Syariah Indonesia (BSI)';
                $rekNo    = $contents['wali_bsi_putri'] ?? '';
            } else {
                $bankName = $contents['wali_bank2_name_putri'] ?? 'Bank BRI';
                $rekNo    = $contents['wali_bri_putri'] ?? '';
            }
        } else {
            if ($isBank1) {
                $bankName = $contents['wali_bank1_name_putra'] ?? 'Bank Syariah Indonesia (BSI)';
                $rekNo    = $contents['wali_bsi_putra'] ?? '';
            } else {
                $bankName = $contents['wali_bank2_name_putra'] ?? 'Bank BRI';
                $rekNo    = $contents['wali_bri_putra'] ?? '';
            }
        }

        $destFormatted = $bankName . ($rekNo ? " ({$rekNo})" : '');

        // Susun pesan yang simpel, rapi, dan mudah dibaca
        $lines = [];
        $lines[] = "Assalamu'alaikum {$waName},";
        $lines[] = "Saya Wali Santri dari *{$santriName}* ingin konfirmasi pembayaran:";
        $lines[] = "";
        $lines[] = "*No. Pengajuan:* " . $sub->submission_code;
        $lines[] = "*Rekening Tujuan:* " . $destFormatted;

        if ($sub->sender_bank || $sub->sender_account_name) {
            $senderInfo = trim(($sub->sender_bank ?? '') . ($sub->sender_account_name ? ' a.n. ' . $sub->sender_account_name : ''));
            if ($senderInfo) {
                $lines[] = "*Pengirim:* " . $senderInfo;
            }
        }

        $lines[] = "";
        $lines[] = "*Rincian Pembayaran:*";
        if (!empty($sub->bill_breakdown) && is_array($sub->bill_breakdown)) {
            foreach ($sub->bill_breakdown as $item) {
                $label = $item['config_label'] ?? 'Tagihan';
                $period = !empty($item['period_label']) ? ' (' . $item['period_label'] . ')' : '';
                $amount = number_format((float)($item['amount'] ?? 0), 0, ',', '.');
                $lines[] = "• {$label}{$period}: Rp {$amount}";
            }
        }

        if ($sub->pocket_money_amount > 0) {
            $lines[] = "• Titipan Uang Saku: Rp " . number_format((float)$sub->pocket_money_amount, 0, ',', '.');
        }

        $lines[] = "*Total: Rp " . number_format((float)$sub->total_transfer_amount, 0, ',', '.') . "*";
        $lines[] = "";
        $lines[] = "Bukti transfer telah diunggah di portal. Mohon untuk dicek dan diverifikasi, terima kasih.";

        $text = implode("\n", $lines);

        return 'https://wa.me/' . $cleanWa . '?text=' . urlencode($text);
    }

    public function getBillTypeLabel(string $type): string
    {
        $labels = [
            'syahriah_pondok'   => 'SPP / Syahriah Pondok',
            'kas_komplek'       => 'Kas Komplek Asrama',
            'majek_pagi'        => 'Majek / Catering Pagi',
            'majek_sore'        => 'Majek / Catering Sore',
            'syahriah_madrasah' => 'Syahriah Madrasah',
            'kebersihan'        => 'Uang Kebersihan',
            'kitab'             => 'Biaya Kitab / Buku',
            'pendaftaran'       => 'Biaya Pendaftaran',
            'event_iuran'       => 'Iuran Acara / Event',
            'insidental'        => 'Iuran Acara / Event',
            'pinjaman'          => 'Dana Darurat Santri',
        ];

        return $labels[$type] ?? ucwords(str_replace('_', ' ', $type));
    }

    public function getMonthName(?int $month): string
    {
        if (!$month) return '';
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        return $months[$month] ?? '';
    }

    public function getBillPeriodLabel(Bill $bill): string
    {
        $interval = $bill->config?->interval ?? '';
        $dueStr = $bill->due_date ? ' • Tenggat: ' . $bill->due_date->translatedFormat('d M Y') : '';

        if ($bill->bill_type === 'pinjaman') {
            $monthName = $this->getMonthName($bill->period_month);
            $base = $monthName ? "{$monthName} {$bill->period_year}" : "Insidental";
            return $bill->due_date ? "{$base}{$dueStr}" : $base;
        }

        if (in_array($interval, ['semester', '2x_yearly']) || in_array($bill->bill_type, ['kebersihan', 'syahriah_madrasah'])) {
            $pm = (int)$bill->period_month;
            $s = $bill->period_sub ?? (($pm === 2 || $pm >= 7) ? 2 : 1);
            return "Semester {$s} ({$bill->period_year}){$dueStr}";
        }

        if (in_array($interval, ['caturwulan', '3x_yearly'])) {
            $cw = $bill->period_sub ?? ($bill->period_month ? ($bill->period_month <= 4 ? 1 : ($bill->period_month <= 8 ? 2 : 3)) : 1);
            return "Caturwulan {$cw} ({$bill->period_year}){$dueStr}";
        }

        if (in_array($interval, ['triwulan', '4x_yearly'])) {
            $tw = $bill->period_sub ?? ($bill->period_month ? (int)ceil($bill->period_month / 3) : 1);
            return "Triwulan {$tw} ({$bill->period_year}){$dueStr}";
        }

        if (in_array($interval, ['bimulanan', '6x_yearly'])) {
            $b = $bill->period_sub ?? ($bill->period_month ? (int)ceil($bill->period_month / 2) : 1);
            return "Dwibulanan {$b} ({$bill->period_year}){$dueStr}";
        }

        if (in_array($interval, ['once', 'insidental', 'event', 'sekali'])) {
            if ($bill->due_date) {
                return "Tenggat: " . $bill->due_date->translatedFormat('d M Y');
            }
            return "Sekali Bayar ({$bill->period_year})";
        }

        if ($interval === 'yearly') {
            return "Tahunan ({$bill->period_year}){$dueStr}";
        }

        $monthName = $this->getMonthName($bill->period_month);
        return trim("{$monthName} {$bill->period_year}{$dueStr}");
    }

    public function classifyBillPeriodStatus(Bill $bill, int $currentMonth, int $currentYear): string
    {
        if ($bill->due_date && $bill->due_date->gte(now()->startOfDay()) && $bill->status !== 'paid') {
            $bMonth = $bill->period_month ?? (int)$bill->due_date->format('m');
            $bYear  = $bill->period_year ?? (int)$bill->due_date->format('Y');
            if ($bYear > $currentYear || ($bYear === $currentYear && $bMonth > $currentMonth)) {
                return 'future';
            }
            return 'current';
        }

        $interval = $bill->config?->interval ?? '';
        $bYear    = $bill->period_year ?? (int)($bill->due_date ? $bill->due_date->format('Y') : $bill->created_at->format('Y'));
        $bMonth   = $bill->period_month ?? (int)($bill->due_date ? $bill->due_date->format('m') : $bill->created_at->format('m'));
        $sub      = $bill->period_sub;

        if (in_array($interval, ['semester', '2x_yearly']) || in_array($bill->bill_type, ['kebersihan', 'syahriah_madrasah'])) {
            $s = $sub ?? ($bMonth <= 6 ? 1 : ($bMonth ? 2 : 1));
            $startM = ($s - 1) * 6 + 1;
            $endM   = $s * 6;
        } elseif (in_array($interval, ['caturwulan', '3x_yearly'])) {
            $cw = $sub ?? ($bMonth <= 4 ? 1 : ($bMonth <= 8 ? 2 : 3));
            $startM = ($cw - 1) * 4 + 1;
            $endM   = $cw * 4;
        } elseif (in_array($interval, ['triwulan', '4x_yearly'])) {
            $tw = $sub ?? (int)ceil($bMonth / 3);
            $startM = ($tw - 1) * 3 + 1;
            $endM   = $tw * 3;
        } elseif (in_array($interval, ['bimulanan', '6x_yearly'])) {
            $b = $sub ?? ($bMonth ? (int)ceil($bMonth / 2) : 1);
            $startM = ($b - 1) * 2 + 1;
            $endM   = $b * 2;
        } elseif (in_array($interval, ['yearly'])) {
            $startM = 1;
            $endM   = 12;
        } else {
            $startM = $bMonth;
            $endM   = $bMonth;
        }

        if ($bYear < $currentYear) {
            return 'past';
        } elseif ($bYear > $currentYear) {
            return 'future';
        } else {
            if ($currentMonth > $endM) {
                return 'past';
            } elseif ($currentMonth < $startM) {
                return 'future';
            } else {
                return 'current';
            }
        }
    }

    private function getPortalBillCutoff(): ?CarbonImmutable
    {
        $setting = LandingPageContent::where('key', 'wali_future_bill_cutoff')->first();
        $value = $setting ? trim((string) $setting->value) : '2027-03';

        if ($value === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m', $value);
        } catch (\Throwable) {
            return CarbonImmutable::createFromFormat('!Y-m', '2027-03');
        }
    }

    private function isBeyondPortalBillCutoff(Bill $bill, ?CarbonImmutable $cutoff): bool
    {
        if ($cutoff === null || !in_array($bill->bill_type, ['syahriah_pondok', 'kas_komplek'], true)) {
            return false;
        }

        if (!in_array($bill->status, ['unpaid', 'partial'], true)) {
            return false;
        }

        $year = (int) ($bill->period_year ?? $bill->due_date?->format('Y') ?? $bill->created_at?->format('Y'));
        $month = (int) ($bill->period_month ?? $bill->due_date?->format('m') ?? $bill->created_at?->format('m'));

        return $year > (int) $cutoff->format('Y')
            || ($year === (int) $cutoff->format('Y') && $month > (int) $cutoff->format('m'));
    }

    public function getBillDisplayName(Bill $bill): string
    {
        if ($bill->bill_type === 'pinjaman') {
            return 'Dana Darurat Santri';
        }
        if ($bill->config && $bill->config->label) {
            return $bill->config->label;
        }
        if (!empty($bill->title)) {
            return $bill->title;
        }
        return $this->getBillTypeLabel($bill->bill_type);
    }

    public function getDokuFee(): float
    {
        return app(DokuService::class)->getAdminFee();
    }

    public function getDokuGrandTotal(): float
    {
        return $this->getGrandTotalTransfer() + $this->getDokuFee();
    }

    /**
     * Inisiasi pembayaran online otomatis via DOKU Hosted Checkout.
     */
    public function payViaDoku(DokuService $dokuService): void
    {
        $this->paymentError       = null;
        $this->isProcessingPayment = true;

        try {
            if (empty($this->selectedBillIds)) {
                $this->paymentError       = 'Pilih minimal satu tagihan terlebih dahulu.';
                $this->isProcessingPayment = false;
                return;
            }

            $bills = Bill::whereIn('id', $this->selectedBillIds)
                ->where('person_id', $this->personId)
                ->visibleToWali()
                ->whereIn('status', ['unpaid', 'partial'])
                ->get()
                ->all();

            if (empty($bills)) {
                $this->paymentError       = 'Tagihan yang dipilih tidak ditemukan atau sudah lunas.';
                $this->isProcessingPayment = false;
                return;
            }

            $cutoff = $this->getPortalBillCutoff();
            if (collect($bills)->contains(fn (Bill $bill) => $this->isBeyondPortalBillCutoff($bill, $cutoff))) {
                $this->paymentError = 'Salah satu tagihan yang dipilih sudah melewati batas periode Portal Wali.';
                $this->isProcessingPayment = false;
                return;
            }

            $pocketMoney = ($this->includePocketMoney && $this->pocketMoneyAmount > 0) ? (float)$this->pocketMoneyAmount : 0.0;

            $transaction = $dokuService->createCheckoutSession(
                bills:         $bills,
                personId:      $this->personId,
                pocketMoney:   $pocketMoney,
                userId:        auth()->id(),
                customAmounts: $this->customAmounts,
            );

            $this->redirect($transaction->payment_url, navigate: false);

        } catch (\Exception $e) {
            Log::error('[DashboardTagihan] payViaDoku failed', [
                'person_id' => $this->personId,
                'error'     => $e->getMessage(),
            ]);
            $this->paymentError       = 'Gagal menghubungi server DOKU: ' . $e->getMessage();
            $this->isProcessingPayment = false;
        }
    }

    /**
     * Inisiasi pembayaran online via Duitku.
     */
    public function initiateBayarOnline(string $channel): void
    {
        $this->paymentError       = null;
        $this->isProcessingPayment = true;
        $this->selectedChannel    = $channel;

        try {
            if (empty($this->selectedBillIds)) {
                $this->paymentError       = 'Pilih minimal satu tagihan terlebih dahulu.';
                $this->isProcessingPayment = false;
                return;
            }

            $channels = config('duitku.enabled_channels', []);
            if (!array_key_exists($channel, $channels)) {
                $this->paymentError       = 'Metode pembayaran tidak valid.';
                $this->isProcessingPayment = false;
                return;
            }

            $bills = Bill::whereIn('id', $this->selectedBillIds)
                ->where('person_id', $this->personId)
                ->visibleToWali()
                ->whereIn('status', ['unpaid', 'partial'])
                ->get()
                ->all();

            if (empty($bills)) {
                $this->paymentError       = 'Tagihan yang dipilih tidak ditemukan atau sudah lunas.';
                $this->isProcessingPayment = false;
                return;
            }

            $cutoff = $this->getPortalBillCutoff();
            if (collect($bills)->contains(fn (Bill $bill) => $this->isBeyondPortalBillCutoff($bill, $cutoff))) {
                $this->paymentError = 'Salah satu tagihan yang dipilih sudah melewati batas periode Portal Wali.';
                $this->isProcessingPayment = false;
                return;
            }

            $duitkuService = app(DuitkuService::class);
            $transaction   = $duitkuService->createTransaction(
                bills:         $bills,
                channel:       $channel,
                personId:      $this->personId,
                userId:        null,
                customAmounts: $this->customAmounts,
            );

            $this->redirect($transaction->payment_url, navigate: false);

        } catch (\Exception $e) {
            Log::error('[DashboardTagihan] initiateBayarOnline failed', [
                'person_id' => $this->personId,
                'channel'   => $channel,
                'error'     => $e->getMessage(),
            ]);
            $this->paymentError       = 'Gagal menghubungi server pembayaran: ' . $e->getMessage();
            $this->isProcessingPayment = false;
        }
    }

    public function setCustomBillAmount(string $billId, float $amount): void
    {
        $this->customAmounts[$billId] = $amount;
    }

    public function resetCustomBillAmount(string $billId): void
    {
        unset($this->customAmounts[$billId]);
    }

    public function render()
    {
        $santri = Person::with([
            'roomAssignments' => fn($q) => $q->where('is_active', true)->with('room.dormitory'),
            'madrasahEnrollments' => fn($q) => $q->where('is_active', true)->with('kelas'),
            'santriProfile'
        ])->findOrFail($this->personId);

        $contents = LandingPageContent::all()->pluck('value', 'key')->toArray();
        $waliPopupAnnouncement = $this->getActiveWaliPopupAnnouncement($contents);
        $isPutri = $this->isPutriSantri($santri);

        if ($isPutri) {
            $bank1Name   = $contents['wali_bank1_name_putri'] ?? 'Bank Syariah Indonesia (BSI)';
            $bsiRekening = $contents['wali_bsi_putri'] ?? '';
            $bsiAn       = $contents['wali_bsi_putri_an'] ?? 'Pesantren Al-Fithroh Putri';

            $bank2Name   = $contents['wali_bank2_name_putri'] ?? 'Bank BRI';
            $briRekening = $contents['wali_bri_putri'] ?? '';
            $briAn       = $contents['wali_bri_putri_an'] ?? 'Yayasan Al-Fithroh Putri';

            $waBendahara = $contents['wali_wa_putri'] ?? '6285713285438';
            $waName      = $contents['wali_wa_putri_name'] ?? 'Bendahara Putri Al-Fithroh';
        } else {
            $bank1Name   = $contents['wali_bank1_name_putra'] ?? 'Bank Syariah Indonesia (BSI)';
            $bsiRekening = $contents['wali_bsi_putra'] ?? '';
            $bsiAn       = $contents['wali_bsi_putra_an'] ?? 'Pesantren Al-Fithroh Putra';

            $bank2Name   = $contents['wali_bank2_name_putra'] ?? 'Bank BRI';
            $briRekening = $contents['wali_bri_putra'] ?? '';
            $briAn       = $contents['wali_bri_putra_an'] ?? 'Yayasan Al-Fithroh Putra';

            $waBendahara = $contents['wali_wa_putra'] ?? '6281234567890';
            $waName      = $contents['wali_wa_putra_name'] ?? 'Bendahara Putra Al-Fithroh';
        }

        // Fallback default hanya jika sama sekali belum ada rekening yang diset di CMS
        if (empty($bsiRekening) && empty($briRekening)) {
            $bsiRekening = $isPutri ? '7987654321' : '7123456789';
        }

        // Auto-select bank destination aktif
        if (empty($bsiRekening) && !empty($briRekening)) {
            $this->selectedBankDestination = 'BRI';
        } elseif (!empty($bsiRekening) && empty($briRekening)) {
            $this->selectedBankDestination = 'BSI';
        }

        $cleanWa     = static::normalizeWaNumber($waBendahara);
        $directWaUrl = 'https://wa.me/' . $cleanWa . '?text=' . urlencode("Assalamu'alaikum {$waName}, saya Wali Santri dari {$santri->name} ingin konfirmasi pembayaran.");

        $now = now();
        $currentMonth = (int) $now->format('m');
        $currentYear  = (int) $now->format('Y');

        $allBills = Bill::with('config')
            ->where('person_id', $this->personId)
            ->visibleToWali()
            ->whereNotIn('status', ['refund_requested', 'refunded', 'cancelled', 'exempt'])
            ->get();

        $typePriority = [
            'syahriah_pondok'   => 1,
            'syahriah_madrasah' => 2,
            'majek_pagi'        => 3,
            'majek_sore'        => 4,
            'kas_komplek'       => 5,
            'kebersihan'        => 6,
            'kitab'             => 7,
            'pendaftaran'       => 8,
            'event_iuran'       => 9,
        ];

        $currentMonthBills = collect();
        $pastUnpaidBills   = collect();
        $eventBills        = collect();
        $futureBills       = collect();
        $pastPaidBills     = collect();
        $portalBillCutoff = $this->getPortalBillCutoff();

        foreach ($allBills as $bill) {
            $interval = $bill->config?->interval;
            $isEvent = in_array($interval, ['once', 'insidental', 'event', 'sekali']) || in_array($bill->bill_type, ['kitab', 'pendaftaran', 'event_iuran']);

            if ($isEvent) {
                if ($bill->status === 'paid') {
                    $pastPaidBills->push($bill);
                } else {
                    $eventBills->push($bill);
                }
                continue;
            }

            $status = $this->classifyBillPeriodStatus($bill, $currentMonth, $currentYear);

            if ($status === 'past') {
                if ($bill->status === 'paid') {
                    $pastPaidBills->push($bill);
                } else {
                    $pastUnpaidBills->push($bill);
                }
            } elseif ($status === 'current') {
                $currentMonthBills->push($bill);
            } elseif ($status === 'future') {
                if ($this->isBeyondPortalBillCutoff($bill, $portalBillCutoff)) {
                    continue;
                }
                $futureBills->push($bill);
            }
        }

        $currentMonthBills = $currentMonthBills->sort(function($a, $b) use ($typePriority) {
            $statusRankA = ($a->status === 'paid') ? 1 : 0;
            $statusRankB = ($b->status === 'paid') ? 1 : 0;
            if ($statusRankA !== $statusRankB) return $statusRankA <=> $statusRankB;

            $prioA = $typePriority[$a->bill_type] ?? 99;
            $prioB = $typePriority[$b->bill_type] ?? 99;
            if ($prioA !== $prioB) return $prioA <=> $prioB;

            return $a->created_at <=> $b->created_at;
        })->values();

        $eventBills = $eventBills->sort(fn($a, $b) => $a->created_at <=> $b->created_at)->values();

        $pastUnpaidBills = $pastUnpaidBills->sort(function($a, $b) use ($typePriority) {
            $periodA = ($a->period_year ?? 2000) * 100 + ($a->period_month ?? 1);
            $periodB = ($b->period_year ?? 2000) * 100 + ($b->period_month ?? 1);
            if ($periodA !== $periodB) return $periodA <=> $periodB;

            $prioA = $typePriority[$a->bill_type] ?? 99;
            $prioB = $typePriority[$b->bill_type] ?? 99;
            return $prioA <=> $prioB;
        })->values();

        $futureBills = $futureBills->sort(function($a, $b) use ($typePriority) {
            $periodA = ($a->period_year ?? 2099) * 100 + ($a->period_month ?? 1);
            $periodB = ($b->period_year ?? 2099) * 100 + ($b->period_month ?? 1);
            if ($periodA !== $periodB) return $periodA <=> $periodB;

            $prioA = $typePriority[$a->bill_type] ?? 99;
            $prioB = $typePriority[$b->bill_type] ?? 99;
            return $prioA <=> $prioB;
        })->values();

        $pastPaidBills = $pastPaidBills->sort(function($a, $b) {
            $periodA = ($a->period_year ?? 2000) * 100 + ($a->period_month ?? 0);
            $periodB = ($b->period_year ?? 2000) * 100 + ($b->period_month ?? 0);
            return $periodB <=> $periodA;
        })->values();

        $totalEventUnpaid              = $eventBills->whereIn('status', ['unpaid', 'partial'])->sum(fn($b) => max(0, $b->amount - $b->amount_paid));
        $totalFutureUnpaid             = $futureBills->whereIn('status', ['unpaid', 'partial'])->sum(fn($b) => max(0, $b->amount - $b->amount_paid));
        $this->totalCurrentMonthUnpaid = $currentMonthBills->whereIn('status', ['unpaid', 'partial'])->sum(fn($b) => max(0, $b->amount - $b->amount_paid));
        $this->totalPastTunggakan      = $pastUnpaidBills->sum(fn($b) => max(0, $b->amount - $b->amount_paid));
        $this->totalTunggakan          = $this->totalPastTunggakan;
        $this->totalHarusDibayarNow    = $this->totalCurrentMonthUnpaid + $this->totalPastTunggakan + $totalEventUnpaid;
        $this->totalFuturePaid         = $futureBills->where('status', 'paid')->sum('amount');
        $this->totalAllPaid            = $allBills->sum('amount_paid');
        $this->totalSudahDibayar       = $this->totalAllPaid;

        // Queue all unpaid bills for selection
        $unpaidQueue = collect()
            ->merge($pastUnpaidBills)
            ->merge($eventBills->whereIn('status', ['unpaid', 'partial']))
            ->merge($currentMonthBills->whereIn('status', ['unpaid', 'partial']))
            ->merge($futureBills->whereIn('status', ['unpaid', 'partial']))
            ->sort(function($a, $b) use ($typePriority) {
                $prioA = $typePriority[$a->bill_type] ?? 99;
                $prioB = $typePriority[$b->bill_type] ?? 99;
                if ($prioA !== $prioB) return $prioA <=> $prioB;

                $periodA = ($a->period_year ?? 2000) * 100 + ($a->period_month ?? 1);
                $periodB = ($b->period_year ?? 2000) * 100 + ($b->period_month ?? 1);
                return $periodA <=> $periodB;
            })->values();

        $pendingTransferBillIds = $this->getPendingTransferBillIds();

        // 1. Bersihkan $this->selectedBillIds agar bebas dari pendingTransferBillIds
        $this->selectedBillIds = array_values(array_diff(
            array_map('strval', $this->selectedBillIds),
            $pendingTransferBillIds
        ));

        $mandatoryBillIds = collect()
            ->merge($pastUnpaidBills)
            ->merge($eventBills->whereIn('status', ['unpaid', 'partial']))
            ->merge($currentMonthBills->whereIn('status', ['unpaid', 'partial']))
            ->pluck('id')
            ->map('strval')
            ->filter(fn($id) => !in_array($id, $pendingTransferBillIds))
            ->values()
            ->toArray();

        if (!$this->isInitialized) {
            $this->selectedBillIds = $mandatoryBillIds;
            $this->isInitialized = true;
        }

        $simulasiHasil    = [];
        $simulasiTotal    = 0.0;

        if (!empty($this->selectedBillIds)) {
            foreach ($unpaidQueue as $bill) {
                $billStrId = (string) $bill->id;
                if (!in_array($billStrId, $this->selectedBillIds)) continue;
                if (in_array($billStrId, $pendingTransferBillIds)) continue;

                $maxKekurangan = max(0, (float)$bill->amount - (float)$bill->amount_paid);
                if ($maxKekurangan <= 0) continue;

                $customVal = $this->customAmounts[$bill->id] ?? null;
                $payAmount = (isset($customVal) && is_numeric($customVal) && (float)$customVal > 0)
                    ? min($maxKekurangan, (float)$customVal)
                    : $maxKekurangan;

                $sisaBill = max(0, $maxKekurangan - $payAmount);
                $isFull   = ($sisaBill <= 0);

                $bMonthName = $this->getMonthName($bill->period_month);
                $label = $this->getBillDisplayName($bill) . ($bMonthName ? " ($bMonthName {$bill->period_year})" : "");

                $simulasiHasil[] = [
                    'bill_id'    => $bill->id,
                    'label'      => $label,
                    'terbayar'   => $payAmount,
                    'status'     => $isFull ? 'LUNAS' : 'SEBAGIAN / CICILAN',
                    'sisa_bill'  => $sisaBill,
                    'is_partial' => !$isFull,
                ];
                $simulasiTotal += $payAmount;
            }
        }

        $this->simulasiTotal = $simulasiTotal;
        $allUnpaidIds = $unpaidQueue->pluck('id')->toArray();

        // ─── Riwayat Pengajuan Transfer Manual (Wali) ────────────────────────
        $manualQuery = ManualTransferSubmission::where('person_id', $this->personId);

        if ($this->historyYear) {
            $manualQuery->whereYear('created_at', (int)$this->historyYear);
        }
        if ($this->historyMonth) {
            $manualQuery->whereMonth('created_at', (int)$this->historyMonth);
        }

        $manualSubmissions = ($this->historyMethod === 'kasir' || $this->historyMethod === 'gateway')
            ? collect()
            : $manualQuery->orderBy('created_at', 'desc')->get();

        // ─── Payment History Aggregation (Gateway + Kasir) ───────────────────
        $gatewayQuery = PaymentTransaction::where('person_id', $this->personId)
            ->where('status', 'success');

        if ($this->historyYear) {
            $gatewayQuery->whereYear('created_at', (int)$this->historyYear);
        }
        if ($this->historyMonth) {
            $gatewayQuery->whereMonth('created_at', (int)$this->historyMonth);
        }

        $gatewayList = ($this->historyMethod === 'kasir' || $this->historyMethod === 'manual') ? collect() : $gatewayQuery->orderBy('created_at', 'desc')->get()->map(function ($trx) {
            $breakdown = collect($trx->bill_breakdown ?? [])->map(function ($item) {
                if (!empty($item['config_label']) && !empty($item['period_label'])) {
                    return $item;
                }
                $bill = Bill::with('config')->find($item['bill_id'] ?? null);
                return array_merge($item, [
                    'config_label' => $bill?->config?->label ?? ucwords(str_replace('_', ' ', $item['bill_type'] ?? '')),
                    'period_label' => $bill ? $this->getBillPeriodLabel($bill) : '',
                ]);
            })->all();

            return [
                'id'           => $trx->id,
                'source'       => 'gateway',
                'order_id'     => $trx->merchant_order_id,
                'method_label' => ($trx->channel_label ?? $trx->payment_channel ?? 'Online') . ' (Online Gateway)',
                'channel_code' => $trx->payment_channel,
                'amount'       => (float) $trx->total_amount,
                'bill_amount'  => (float) $trx->bill_amount,
                'mdr_amount'   => (float) $trx->mdr_amount,
                'date'         => $trx->created_at,
                'date_fmt'     => $trx->created_at->locale('id')->translatedFormat('d M Y • H:i') . ' WIB',
                'breakdown'    => $breakdown,
                'preview_url'  => route('bukti-bayar.gateway', $trx->id),
                'pdf_url'      => route('bukti-bayar.gateway.pdf', $trx->id),
                'status'       => 'Lunas (Online)',
            ];
        });

        $kasirQuery = BillPayment::whereHas('bill', fn($q) => $q->where('person_id', $this->personId)->visibleToWali())
            ->where('payment_method', '!=', 'gateway_duitku')
            ->with(['bill.config', 'logger']);

        if ($this->historyYear) {
            $kasirQuery->whereYear('payment_date', (int)$this->historyYear);
        }
        if ($this->historyMonth) {
            $kasirQuery->whereMonth('payment_date', (int)$this->historyMonth);
        }

        $kasirList = ($this->historyMethod === 'gateway' || $this->historyMethod === 'manual') ? collect() : $kasirQuery->orderBy('created_at', 'desc')->get()
            ->groupBy(function ($pay) {
                return $pay->receipt_no ?: ($pay->payment_group_id ?: $pay->id);
            })
            ->map(function ($group, $groupKey) {
                $first = $group->first();

                $methodName = match(strtolower($first->payment_method ?? '')) {
                    'cash'     => '💵 Tunai (Kasir)',
                    'transfer' => '🏦 Transfer Bank',
                    default    => strtoupper($first->payment_method ?? 'Kasir'),
                };

                $totalAmount = (float) $group->sum('amount_paid');
                $isAnyPartial = false;

                $breakdown = $group->map(function ($pay) use (&$isAnyPartial) {
                    $b = $pay->bill;
                    $periodLabel = $b ? $this->getBillPeriodLabel($b) : '';
                    $isPartial = (float)$pay->amount_paid < (float)($b?->amount ?? 0);
                    if ($isPartial) $isAnyPartial = true;

                    return [
                        'config_label' => $b?->config?->label ?? ucwords(str_replace('_', ' ', $b?->bill_type ?? '')),
                        'period_label' => $periodLabel,
                        'pay_portion'  => (float) $pay->amount_paid,
                        'is_partial'   => $isPartial,
                    ];
                })->all();

                $receiptNo = $first->receipt_no ?: ('KSR-' . strtoupper(substr($first->id, 0, 8)));
                $dateObj = $first->payment_date ? \Carbon\Carbon::parse($first->payment_date) : $first->created_at;

                return [
                    'id'           => $first->id,
                    'group_key'    => $groupKey,
                    'source'       => 'kasir',
                    'order_id'     => $receiptNo,
                    'method_label' => $methodName,
                    'channel_code' => $first->payment_method,
                    'amount'       => $totalAmount,
                    'bill_amount'  => $totalAmount,
                    'mdr_amount'   => 0,
                    'date'         => $dateObj,
                    'date_fmt'     => $dateObj ? $dateObj->locale('id')->translatedFormat('d M Y • H:i') . ' WIB' : '—',
                    'breakdown'    => $breakdown,
                    'notes'        => $first->notes,
                    'logger_name'  => $first->logger?->name ?? 'Kasir Pesantren',
                    'preview_url'  => route('bukti-bayar.kuitansi', ['receiptNo' => ($first->receipt_no ?: $first->id), 'from' => 'portal-wali']),
                    'pdf_url'      => route('bukti-bayar.kuitansi.pdf', $first->receipt_no ?: $first->id),
                    'status'       => $isAnyPartial ? 'Sebagian (Kasir)' : 'Lunas (Kasir)',
                ];
            })
            ->values();

        $paymentHistory = $gatewayList->concat($kasirList)->sortByDesc(fn($item) => $item['date'] ? $item['date']->timestamp : 0)->values();

        $gatewayYears = PaymentTransaction::where('person_id', $this->personId)->where('status', 'success')->pluck('created_at')->map(fn($d) => (int)$d->format('Y'));
        $kasirYears   = BillPayment::whereHas('bill', fn($q) => $q->where('person_id', $this->personId)->visibleToWali())->pluck('payment_date')->filter()->map(fn($d) => (int)\Carbon\Carbon::parse($d)->format('Y'));
        $manualYears  = ManualTransferSubmission::where('person_id', $this->personId)->pluck('created_at')->map(fn($d) => (int)$d->format('Y'));
        $historyYears = $gatewayYears->concat($kasirYears)->concat($manualYears)->filter()->unique()->sortDesc()->values();

        $lastBillUpdate = Bill::where('person_id', $this->personId)->visibleToWali()->max('updated_at');
        $lastPayment = BillPayment::whereHas('bill', fn($q) => $q->where('person_id', $this->personId)->visibleToWali())->max('created_at');
        $latestTimestamp = max($lastBillUpdate, $lastPayment);
        $lastUpdatedLabel = $latestTimestamp
            ? \Carbon\Carbon::parse($latestTimestamp)->locale('id')->translatedFormat('d M Y • H:i') . ' WIB'
            : 'Hari ini (Sistem Real-Time)';

        $partition = $this->getUnpaidBillsPartition();
        $pastUnpaidList = $partition['past'];
        $currentUnpaidList = $partition['current'];
        $futureUnpaidList = $partition['future'];
        $hasPastUnpaid = $pastUnpaidList->reject(fn($b) => in_array((string)$b->id, $pendingTransferBillIds))->isNotEmpty();

        return view('livewire.wali-portal.dashboard-tagihan', [
            'portalTab'               => $this->portalTab,
            'santri'                  => $santri,
            'isPutri'                 => $isPutri,
            'bank1Name'               => $bank1Name,
            'bsiRekening'             => $bsiRekening,
            'bsiAn'                   => $bsiAn,
            'bank2Name'               => $bank2Name,
            'briRekening'             => $briRekening,
            'briAn'                   => $briAn,
            'waBendahara'             => $waBendahara,
            'waName'                  => $waName,
            'directWaUrl'             => $directWaUrl,
            'currentMonth'            => $currentMonth,
            'currentYear'             => $currentYear,
            'currentMonthName'        => $this->getMonthName($currentMonth),
            'currentMonthBills'       => $currentMonthBills,
            'eventBills'              => $eventBills,
            'pastUnpaidBills'         => $pastUnpaidBills,
            'futureBills'             => $futureBills,
            'pastPaidBills'           => $pastPaidBills,
            'unpaidQueue'             => $unpaidQueue,
            'pastUnpaidList'          => $pastUnpaidList,
            'currentUnpaidList'       => $currentUnpaidList,
            'futureUnpaidList'        => $futureUnpaidList,
            'hasPastUnpaid'           => $hasPastUnpaid,
            'allUnpaidIds'            => $allUnpaidIds,
            'totalCurrentMonthUnpaid' => $this->totalCurrentMonthUnpaid,
            'totalPastTunggakan'      => $this->totalPastTunggakan,
            'totalTunggakan'          => $this->totalTunggakan,
            'totalHarusDibayarNow'    => $this->totalHarusDibayarNow,
            'totalFutureUnpaid'       => $totalFutureUnpaid,
            'totalFuturePaid'         => $this->totalFuturePaid,
            'totalAllPaid'            => $this->totalAllPaid,
            'totalSudahDibayar'       => $this->totalSudahDibayar,
            'simulasiHasil'           => $simulasiHasil,
            'simulasiTotal'           => $simulasiTotal,
            'manualSubmissions'       => $manualSubmissions,
            'paymentHistory'          => $paymentHistory,
            'historyYears'            => $historyYears,
            'lastUpdatedLabel'        => $lastUpdatedLabel,
            'pendingTransferBillIds'  => $pendingTransferBillIds,
            'waliPopupAnnouncement'   => $waliPopupAnnouncement,
        ])->layout('layouts.wali-portal', ['title' => 'Portal Wali — ' . $santri->name]);
    }
}
