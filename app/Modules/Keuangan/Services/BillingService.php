<?php

namespace App\Modules\Keuangan\Services;

use App\Models\User;
use App\Modules\Core\Models\Organization;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Models\PersonRole;
use App\Modules\Keuangan\Models\Bill;
use App\Modules\Keuangan\Models\BillPayment;
use App\Modules\Keuangan\Models\BillingConfiguration;
use App\Modules\Keuangan\Models\BillingException;
use App\Modules\Keuangan\Models\SantriLeave;
use App\Modules\Kepengasuhan\Models\RoomAssignment;
use App\Modules\Kepengasuhan\Models\Dormitory;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class BillingService
{
    /**
     * Generate monthly bills for all active mukim santri.
     * Includes 'syahriah_pondok' and 'kas_komplek'.
     */
    public function generateMonthlyBills(int $month, int $year, string $createdByUserId): array
    {
        return DB::transaction(function () use ($month, $year, $createdByUserId) {
            $generatedCount = 0;
            $skippedCount = 0;

            // Get active mukim santri
            $santriList = Person::whereHas('activeRoles', function ($q) {
                $q->where('role_type', 'santri')
                  ->where('enrollment_status', 'aktif')
                  ->where('presence_status', 'mukim');
            })->get();

            // Load active billing configurations
            $syahriahConfig = BillingConfiguration::forSantri()
                ->where('type', 'syahriah_pondok')
                ->where('is_active', true)
                ->first();
            $defaultSyahriahAmount = $syahriahConfig ? $syahriahConfig->amount : 35000.00;
            $periodEndDate = Carbon::createFromDate($year, $month, 1)->endOfMonth()->toDateString();

            foreach ($santriList as $santri) {
                // 1. Generate Syahriah Pondok Bill (kecualikan pengurus aktif jika dikonfigurasi)
                if ($syahriahConfig && $syahriahConfig->exclude_active_pengurus && $santri->isActivePengurus($periodEndDate)) {
                    $skippedCount++;
                } else {
                    $existingSyahriah = Bill::where('person_id', $santri->id)
                        ->where('bill_type', 'syahriah_pondok')
                        ->where('period_month', $month)
                        ->where('period_year', $year)
                        ->exists();

                    if (!$existingSyahriah) {
                        $isOnLeave = $this->isSantriOnLeave($santri->id, $syahriahConfig?->id, $month, $year);
                        $amount = $syahriahConfig ? $this->calculateFinalAmount($syahriahConfig, $santri->id, $defaultSyahriahAmount) : $defaultSyahriahAmount;

                        Bill::create([
                            'id' => Str::uuid()->toString(),
                            'person_id' => $santri->id,
                            'bill_type' => 'syahriah_pondok',
                            'billing_config_id' => $syahriahConfig?->id,
                            'period_month' => $month,
                            'period_year' => $year,
                            'amount' => $amount,
                            'amount_paid' => 0.00,
                            'status' => $isOnLeave ? 'exempt' : ($amount == 0.00 ? 'paid' : 'unpaid'),
                            'notes' => $isOnLeave ? '[CUTI]' : null,
                            'due_date' => now()->setDate($year, $month, 10)->toDateString(), // Due tgl 10
                            'created_by' => $createdByUserId,
                        ]);
                        $generatedCount++;
                    } else {
                        $skippedCount++;
                    }
                }

                // 2. Generate Kas Komplek Bill
                $existingKas = Bill::where('person_id', $santri->id)
                    ->where('bill_type', 'kas_komplek')
                    ->where('period_month', $month)
                    ->where('period_year', $year)
                    ->exists();

                if (!$existingKas) {
                    // Find active room assignment and dormitory
                    $assignment = RoomAssignment::active()->where('person_id', $santri->id)->first();
                    $dormitory = $assignment?->room?->dormitory;

                    if ($dormitory) {
                        // Check if specific config exists for this dormitory
                        $kasConfig = BillingConfiguration::where('type', 'kas_komplek')
                            ->where('dormitory_id', $dormitory->id)
                            ->where('is_active', true)
                            ->first();

                        $defaultKasAmount = $kasConfig ? $kasConfig->amount : $dormitory->kas_komplek_amount;
                        $isOnLeave = $this->isSantriOnLeave($santri->id, $kasConfig?->id, $month, $year);
                        $amount = $kasConfig ? $this->calculateFinalAmount($kasConfig, $santri->id, $defaultKasAmount) : $defaultKasAmount;

                        Bill::create([
                            'id' => Str::uuid()->toString(),
                            'person_id' => $santri->id,
                            'bill_type' => 'kas_komplek',
                            'billing_config_id' => $kasConfig?->id,
                            'period_month' => $month,
                            'period_year' => $year,
                            'amount' => $amount,
                            'amount_paid' => 0.00,
                            'status' => $isOnLeave ? 'exempt' : ($amount == 0.00 ? 'paid' : 'unpaid'),
                            'notes' => $isOnLeave ? '[CUTI]' : null,
                            'due_date' => now()->setDate($year, $month, 10)->toDateString(),
                            'created_by' => $createdByUserId,
                        ]);
                        $generatedCount++;
                    }
                } else {
                    $skippedCount++;
                }
            }

            return [
                'generated' => $generatedCount,
                'skipped' => $skippedCount,
            ];
        });
    }

    /**
     * Generate semester bills.
     * Includes 'syahriah_madrasah' (150k for both Mukim & Laju)
     * and 'kebersihan' (20k for Mukim only).
     */
    public function generateSemesterBills(int $periodYear, int $semesterNumber, string $createdByUserId): array
    {
        return DB::transaction(function () use ($periodYear, $semesterNumber, $createdByUserId) {
            $generatedCount = 0;

            // Load active billing configurations
            $madrasahConfig = BillingConfiguration::where('type', 'syahriah_madrasah')
                ->where('is_active', true)
                ->first();
            $defaultMadrasahAmount = $madrasahConfig ? $madrasahConfig->amount : 150000.00;

            $kebersihanConfig = BillingConfiguration::where('type', 'kebersihan')
                ->where('is_active', true)
                ->first();
            $defaultKebersihanAmount = $kebersihanConfig ? $kebersihanConfig->amount : 20000.00;

            // Get all active santri (Mukim & Laju)
            $santriList = Person::whereHas('activeRoles', function ($q) {
                $q->where('role_type', 'santri')
                  ->where('enrollment_status', 'aktif');
            })->with('activeRoles')->get();

            foreach ($santriList as $santri) {
                $role = $santri->activeRoles->firstWhere('role_type', 'santri');
                $isMukim = $role && $role->presence_status === 'mukim';

                // 1. Generate Madrasah Bill (for both)
                $existingMadrasah = Bill::where('person_id', $santri->id)
                    ->where('bill_type', 'syahriah_madrasah')
                    ->where('period_month', $semesterNumber) // Store semester number (1 or 2) in period_month
                    ->where('period_year', $periodYear)
                    ->exists();

                if (!$existingMadrasah) {
                    $amount = $madrasahConfig 
                        ? $this->calculateFinalAmount($madrasahConfig, $santri->id, $defaultMadrasahAmount)
                        : $defaultMadrasahAmount;

                    Bill::create([
                        'id' => Str::uuid()->toString(),
                        'person_id' => $santri->id,
                        'bill_type' => 'syahriah_madrasah',
                        'billing_config_id' => $madrasahConfig?->id,
                        'period_month' => $semesterNumber,
                        'period_year' => $periodYear,
                        'amount' => $amount,
                        'amount_paid' => 0.00,
                        'status' => $amount == 0.00 ? 'paid' : 'unpaid',
                        'due_date' => null,
                        'created_by' => $createdByUserId,
                    ]);
                    $generatedCount++;
                }

                // 2. Generate Kebersihan Bill (Mukim only)
                if ($isMukim) {
                    $existingKebersihan = Bill::where('person_id', $santri->id)
                        ->where('bill_type', 'kebersihan')
                        ->where('period_month', $semesterNumber)
                        ->where('period_year', $periodYear)
                        ->exists();

                    if (!$existingKebersihan) {
                        $amount = $kebersihanConfig 
                            ? $this->calculateFinalAmount($kebersihanConfig, $santri->id, $defaultKebersihanAmount)
                            : $defaultKebersihanAmount;

                        Bill::create([
                            'id' => Str::uuid()->toString(),
                            'person_id' => $santri->id,
                            'bill_type' => 'kebersihan',
                            'billing_config_id' => $kebersihanConfig?->id,
                            'period_month' => $semesterNumber,
                            'period_year' => $periodYear,
                            'amount' => $amount,
                            'amount_paid' => 0.00,
                            'status' => $amount == 0.00 ? 'paid' : 'unpaid',
                            'due_date' => null,
                            'created_by' => $createdByUserId,
                        ]);
                        $generatedCount++;
                    }
                }
            }

            return ['generated' => $generatedCount];
        });
    }

    /**
     * Generate a unique sequential receipt number for cashier transactions.
     * Format: KSR-YYYYMMDD-XXXX (e.g. KSR-20260907-0001)
     */
    public function generateReceiptNumber(): string
    {
        $prefix = 'KSR-' . now()->format('Ymd') . '-';
        $todayCount = BillPayment::where('receipt_no', 'like', $prefix . '%')
            ->select('receipt_no')
            ->distinct()
            ->count();

        $seq = str_pad((string)($todayCount + 1), 4, '0', STR_PAD_LEFT);
        return $prefix . $seq;
    }

    /**
     * Record a new payment for a bill. Supports negative amount for refund.
     */
    public function recordPayment(
        string $billId,
        float $amount,
        string $method,
        ?string $notes,
        string $loggedByUserId,
        ?string $receiptNo = null,
        ?string $paymentGroupId = null,
        ?float $tenderedAmount = null,
        ?float $changeAmount = 0.0,
        bool $triggerGroupNotification = true
    ): BillPayment {
        $receiptNo      = $receiptNo ?: $this->generateReceiptNumber();
        $paymentGroupId = $paymentGroupId ?: (string) Str::uuid();

        $payment = DB::transaction(function () use ($billId, $amount, $method, $notes, $loggedByUserId, $receiptNo, $paymentGroupId, $tenderedAmount, $changeAmount) {
            $bill = Bill::lockForUpdate()->findOrFail($billId);

            // Mendukung nilai negatif untuk proses refund/pengembalian
            if ($amount > 0) {
                $remaining = max(0, (float)$bill->amount - (float)$bill->amount_paid);

                // HARD GUARD: Cegah pencatatan ganda pada tagihan yang sudah lunas
                if ($bill->status === 'paid' || $remaining <= 0) {
                    $billName = $bill->title ?: ($bill->config?->label ?? $bill->bill_type);
                    throw new \DomainException("Tagihan '{$billName}' sudah LUNAS sebelumnya. Pembayaran baru tidak dapat dicatat untuk mencegah duplikasi.");
                }

                // Batasi pembayaran maksimal sebesar sisa tagihan untuk mencegah overpayment
                $amount = min($amount, $remaining);
            }

            $payment = BillPayment::create([
                'id'               => Str::uuid()->toString(),
                'receipt_no'       => $receiptNo,
                'payment_group_id' => $paymentGroupId,
                'bill_id'          => $bill->id,
                'amount_paid'      => $amount,
                'tendered_amount'  => $tenderedAmount,
                'change_amount'    => $changeAmount,
                'payment_date'     => now()->toDateString(),
                'payment_method'   => strtolower($method),
                'logged_by'        => $loggedByUserId,
                'notes'            => $notes,
            ]);

            // recalculate status
            $bill->recalculateStatus();

            return $payment;
        });

        // ── Notifikasi WA grup admin (non-blocking) ─────────────────────────
        if ($triggerGroupNotification && !in_array(strtolower($method), ['gateway_duitku', 'gateway_doku'])) {
            try {
                $payment->loadMissing(['bill.config', 'bill.person.roomAssignments.room.dormitory', 'logger']);
                $bill     = $payment->bill;
                $person   = $bill?->person;
                $months   = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                             7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
                $interval = $bill?->config?->interval ?? '';
                $isSemester = in_array($interval, ['semester', '2x_yearly']) || ($bill && $bill->bill_type === 'syahriah_madrasah');
                $sem = $bill ? ($bill->period_sub ?: ($bill->period_month && $bill->period_month <= 6 ? 1 : 2)) : 1;
                $period   = match(true) {
                    $isSemester                                                    => 'Semester '.$sem.'/'.$bill->period_year,
                    in_array($interval, ['once','insidental','event','sekali'])   => 'Event '.($bill->period_year ?? ''),
                    default                                                        => ($months[$bill?->period_month ?? 0] ?? '').' '.($bill?->period_year ?? ''),
                };

                $activeAssignment = $person?->roomAssignments?->where('status', 'active')->first() ?? $person?->roomAssignments?->first();
                $dormName         = $activeAssignment?->room?->dormitory?->name;
                $roomName         = $activeAssignment?->room?->name;
                $roomLocation     = ($dormName && $roomName) ? "{$dormName} – {$roomName}" : ($dormName ?: ($roomName ?: null));

                $remaining = max(0, (float)$bill->amount - (float)$bill->amount_paid);

                app(WhatsAppService::class)->notifyKasirMultiPayment(
                    santriName:   $person?->name ?? '—',
                    receiptNo:    $receiptNo,
                    method:       $method,
                    paidAt:       now()->locale('id')->translatedFormat('d F Y, H:i').' WIB',
                    totalAmount:  $amount,
                    items:        [[
                        'bill_label'   => $bill?->config?->label ?? ucwords(str_replace('_',' ',$bill?->bill_type ?? '')),
                        'period_label' => trim($period),
                        'amount'       => $amount,
                        'is_partial'   => $remaining > 0,
                        'remaining'    => $remaining,
                    ]],
                    loggedByName: $payment->logger?->name ?? 'Sistem',
                    roomLocation: $roomLocation,
                    notes:        $notes,
                    receiptUrl:   route('bukti-bayar.kuitansi', $receiptNo),
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('[WhatsApp] Gagal kirim notifikasi kasir', ['error' => $e->getMessage()]);
            }
        }
        // ───────────────────────────────────────────────

        return $payment;
    }

    /**
     * Generate Biaya Kitab bills for all active santri in a specific kelas.
     * Billed per semester alongside Syahriah Madrasah.
     *
     * @param  string $kelasId      UUID of the madrasah_kelas
     * @param  int    $semester     1 or 2 (stored in period_month)
     * @param  int    $year         Academic year (e.g. 2026)
     * @param  float  $amount       Amount per santri (varies per kelas/jenjang)
     * @param  string $createdByUserId
     * @return array{generated: int, skipped: int}
     */
    public function generateKitabBills(string $kelasId, int $semester, int $year, float $amount, string $createdByUserId): array
    {
        return DB::transaction(function () use ($kelasId, $semester, $year, $amount, $createdByUserId) {
            $generated = 0;
            $skipped   = 0;

            $enrollments = \App\Modules\Madrasah\Models\MadrasahEnrollment::where('kelas_id', $kelasId)
                ->where('is_active', true)
                ->get();

            foreach ($enrollments as $enrollment) {
                $exists = Bill::where('person_id', $enrollment->person_id)
                    ->where('bill_type', 'kitab')
                    ->where('reference_id', $kelasId)
                    ->where('period_month', $semester)
                    ->where('period_year', $year)
                    ->exists();

                if (!$exists) {
                    Bill::create([
                        'id'           => Str::uuid()->toString(),
                        'person_id'    => $enrollment->person_id,
                        'bill_type'    => 'kitab',
                        'reference_id' => $kelasId,
                        'period_month' => $semester,
                        'period_year'  => $year,
                        'amount'       => $amount,
                        'amount_paid'  => 0.00,
                        'status'       => 'unpaid',
                        'due_date'     => null,
                        'created_by'   => $createdByUserId,
                    ]);
                    $generated++;
                } else {
                    $skipped++;
                }
            }

            return ['generated' => $generated, 'skipped' => $skipped];
        });
    }

    /**
     * Process bulk payment for multiple bills at once.
     * Used by Lembar Setoran Komplek & Madrasah.
     *
     * @param  string[] $billIds         Array of Bill UUIDs to mark as paid (remaining balance)
     * @param  string   $method          CASH | TRANSFER
     * @param  string   $notes           e.g. "Setoran Komplek Al-Falah Juli 2026"
     * @param  string   $loggedByUserId
     * @return array{processed: int, total_amount: float}
     */
    public function processBulkPayment(array $billIds, string $method, string $notes, string $loggedByUserId): array
    {
        return DB::transaction(function () use ($billIds, $method, $notes, $loggedByUserId) {
            $processed   = 0;
            $totalAmount = 0.0;

            foreach ($billIds as $billId) {
                $bill = Bill::find($billId);
                if (!$bill) continue;

                $remaining = (float) $bill->amount - (float) $bill->amount_paid;
                if ($remaining <= 0) continue;

                BillPayment::create([
                    'id'             => Str::uuid()->toString(),
                    'bill_id'        => $bill->id,
                    'amount_paid'    => $remaining,
                    'payment_date'   => now()->toDateString(),
                    'payment_method' => strtolower($method),
                    'logged_by'      => $loggedByUserId,
                    'notes'          => $notes,
                ]);

                $bill->recalculateStatus();
                $totalAmount += $remaining;
                $processed++;
            }

            return [
                'processed'    => $processed,
                'total_amount' => $totalAmount,
            ];
        });
    }

    /**
     * Helper to calculate final bill amount applying exceptions/discounts.
     */
    public function calculateFinalAmount(BillingConfiguration $config, string $personId, float $defaultAmount): float
    {
        $exception = BillingException::where('billing_config_id', $config->id)
            ->where('person_id', $personId)
            ->first();

        if (!$exception) {
            return $defaultAmount;
        }

        if ($exception->exception_type === 'waived') {
            return 0.00;
        }

        if ($exception->exception_type === 'discount') {
            return max(0.00, $defaultAmount - $exception->amount);
        }

        if ($exception->exception_type === 'custom_rate') {
            return $exception->amount;
        }

        return $defaultAmount;
    }

    /**
     * Generate parent bill and child installment bills for a santri.
     */
    public function generateInstallmentBills(string $personId, string $billingConfigId, float $totalAmount, int $termCount, string $createdByUserId): array
    {
        return DB::transaction(function () use ($personId, $billingConfigId, $totalAmount, $termCount, $createdByUserId) {
            $config = BillingConfiguration::findOrFail($billingConfigId);

            // 1. Create parent bill (as a summary)
            $parentBill = Bill::create([
                'id' => Str::uuid()->toString(),
                'person_id' => $personId,
                'bill_type' => $config->type,
                'billing_config_id' => $config->id,
                'period_month' => (int) now()->format('m'),
                'period_year' => (int) now()->format('Y'),
                'amount' => $totalAmount,
                'amount_paid' => 0.00,
                'status' => 'unpaid',
                'due_date' => null,
                'notes' => 'Tagihan Cicilan (Total)',
                'created_by' => $createdByUserId,
            ]);

            // 2. Create child bills (installments)
            $installmentAmount = round($totalAmount / $termCount, 2);
            $lastInstallmentAmount = $totalAmount - ($installmentAmount * ($termCount - 1));

            for ($i = 1; $i <= $termCount; $i++) {
                $termAmount = ($i === $termCount) ? $lastInstallmentAmount : $installmentAmount;
                $dueDate = now()->addMonths($i - 1)->setDate(now()->year, now()->month, 10)->toDateString();

                Bill::create([
                    'id' => Str::uuid()->toString(),
                    'person_id' => $personId,
                    'bill_type' => $config->type,
                    'billing_config_id' => $config->id,
                    'parent_bill_id' => $parentBill->id,
                    'period_month' => (int) now()->addMonths($i - 1)->format('m'),
                    'period_year' => (int) now()->addMonths($i - 1)->format('Y'),
                    'amount' => $termAmount,
                    'amount_paid' => 0.00,
                    'status' => 'unpaid',
                    'due_date' => $dueDate,
                    'notes' => "Cicilan Termin {$i} dari {$termCount}",
                    'created_by' => $createdByUserId,
                ]);
            }

            return ['parent_bill_id' => $parentBill->id, 'terms' => $termCount];
        });
    }

    /**
     * Generate bills dynamically from a config for a specific period (month/semester/year/sub-period).
     */
    public function generateBillsFromConfig(
        string $configId,
        int $periodMonth,
        int $periodYear,
        string $createdByUserId,
        ?int $periodSub = null,
        ?string $targetPersonId = null,
        ?string $genderScope = null,
        ?string $dormitoryId = null
    ): array {
        return DB::transaction(function () use ($configId, $periodMonth, $periodYear, $createdByUserId, $periodSub, $targetPersonId, $genderScope, $dormitoryId) {
            $config = BillingConfiguration::findOrFail($configId);
            $generatedCount = 0;
            $skippedCount = 0;
            $isPengurusAudience = ($config->target_audience === 'pengurus');
            $periodEndDate = ($periodMonth >= 1 && $periodMonth <= 12)
                ? Carbon::createFromDate($periodYear, $periodMonth, 1)->endOfMonth()->toDateString()
                : Carbon::createFromDate($periodYear, 12, 31)->toDateString();

            $santriList = $this->getTargetPersonsForConfig($config, $targetPersonId, $periodMonth, $periodYear, $genderScope, $dormitoryId);

            // Calculate due date based on config
            $dueDate = null;
            $dueDayType = $config->due_day_type ?? 'fixed_day';
            $dueDayValue = $config->due_day_value ?? 10;

            if ($dueDayType === 'fixed_date' && $config->due_date_specific) {
                $dueDate = $config->due_date_specific->toDateString();
            } elseif ($dueDayType === 'days_after') {
                $dueDate = now()->addDays($dueDayValue)->toDateString();
            } elseif ($dueDayType === 'fixed_day') {
                $day = min(max((int)$dueDayValue, 1), 28);
                $dueDate = now()->setDate($periodYear, min(max($periodMonth, 1), 12), $day)->toDateString();
            }

            foreach ($santriList as $santri) {
                $isEventInterval = in_array($config->interval, ['once', 'insidental', 'event', 'sekali']);

                $existsQuery = Bill::where('person_id', $santri->id)
                    ->where('billing_config_id', $config->id)
                    ->where('period_year', $periodYear);

                if (!$isEventInterval) {
                    $existsQuery->where('period_month', $periodMonth);
                }

                if ($periodSub !== null) {
                    $existsQuery->where('period_sub', $periodSub);
                }

                $exists = $existsQuery->exists();

                if (!$exists) {
                    // Calculate individual exception/discount
                    $amount = $this->calculateFinalAmount($config, $santri->id, $config->amount);
                    $isOnLeave = !$isEventInterval && $this->isSantriOnLeave($santri->id, $config->id, $periodMonth, $periodYear);

                    $waivedException = $isPengurusAudience
                        ? BillingException::where('billing_config_id', $config->id)
                            ->where('person_id', $santri->id)
                            ->where('exception_type', 'waived')
                            ->first()
                        : null;

                    if ($waivedException) {
                        $status = 'exempt';
                        $notes  = '[BEBAS SYAHRIAH]' . ($waivedException->notes ? ' ' . $waivedException->notes : '');
                        $amount = 0.00;
                    } elseif ($isOnLeave) {
                        $status = 'exempt';
                        $notes  = '[CUTI]';
                    } else {
                        $status = $amount == 0.00 ? 'paid' : 'unpaid';
                        $notes  = null;
                    }

                    Bill::create([
                        'id' => Str::uuid()->toString(),
                        'person_id' => $santri->id,
                        'bill_type' => $config->type,
                        'billing_config_id' => $config->id,
                        'period_month' => $periodMonth,
                        'period_year' => $periodYear,
                        'period_sub' => $periodSub,
                        'amount' => $amount,
                        'amount_paid' => 0.00,
                        'status' => $status,
                        'notes' => $notes,
                        'due_date' => $dueDate,
                        'created_by' => $createdByUserId,
                    ]);
                    $generatedCount++;
                } else {
                    $skippedCount++;
                }
            }

            return [
                'generated' => $generatedCount,
                'skipped' => $skippedCount,
            ];
        });
    }

    public function getTargetPersonsForConfig(
        BillingConfiguration $config,
        ?string $targetPersonId = null,
        ?int $periodMonth = null,
        ?int $periodYear = null,
        ?string $genderScope = null,
        ?string $dormitoryId = null
    ): \Illuminate\Support\Collection {
        $isPengurusAudience = ($config->target_audience === 'pengurus');
        $periodEndDate = ($periodYear && $periodMonth && $periodMonth >= 1 && $periodMonth <= 12)
            ? Carbon::createFromDate($periodYear, $periodMonth, 1)->endOfMonth()->toDateString()
            : ($periodYear ? Carbon::createFromDate($periodYear, 12, 31)->toDateString() : now()->endOfMonth()->toDateString());

        if ($isPengurusAudience) {
            $santriQuery = Person::activePengurus($periodEndDate);
        } else {
            $santriQuery = Person::whereHas('activeRoles', function ($q) {
                $q->where('role_type', 'santri')
                  ->where('enrollment_status', 'aktif');
            });

            // Kecualikan pengurus aktif jika konfigurasi santri mengaktifkan opsi ini
            if (!$targetPersonId && $config->exclude_active_pengurus) {
                $santriQuery->whereDoesntHave('roles', function ($q) use ($periodEndDate) {
                    $q->where('role_type', 'pengurus')
                      ->where('is_active', true)
                      ->where(function ($sub) use ($periodEndDate) {
                          $sub->whereNull('valid_from')
                              ->orWhereDate('valid_from', '<=', $periodEndDate);
                      })
                      ->where(function ($sub) use ($periodEndDate) {
                          $sub->whereNull('valid_until')
                              ->orWhereDate('valid_until', '>=', $periodEndDate);
                      });
                });
            }
        }

        if ($targetPersonId) {
            $santriQuery->where('id', $targetPersonId);
        }

        if ($genderScope && in_array($genderScope, ['L', 'P'], true)) {
            $santriQuery->where('gender', $genderScope);
        }

        // Irisan komplek opsional: mempersempit target tanpa pernah melanggar/menimpa target asli konfigurasi
        if ($dormitoryId && !$isPengurusAudience) {
            $santriQuery->whereHas('activeRoomAssignment.room', function ($rq) use ($dormitoryId) {
                $rq->where('dormitory_id', $dormitoryId);
            });
        }

        $user = auth()->user();
        if ($user && !$user->hasRole('admin') && !$user->hasRole('super-admin') && !$user->hasRole('manajemen') && !$user->hasRole('bendahara-pondok') && !$user->hasRole('bendahara-pusat')) {
            if ($user->hasRole('bendahara-putra')) {
                $santriQuery->where('gender', 'L');
            } elseif ($user->hasRole('bendahara-putri')) {
                $santriQuery->where('gender', 'P');
            }
        }

        if ($targetPersonId) {
            return $santriQuery->get();
        }

        $targetGenders = [];
        $targetIds = [];
        $residenceTargets = [];

        if (is_array($config->target_filters)) {
            if (isset($config->target_filters['genders'])) {
                $targetGenders = (array)$config->target_filters['genders'];
            } elseif ($config->target_type === 'all') {
                $targetGenders = array_values(array_intersect(['L', 'P'], $config->target_filters));
            }

            if (isset($config->target_filters['residence'])) {
                $residenceTargets = (array)$config->target_filters['residence'];
            }

            if (isset($config->target_filters['ids'])) {
                $targetIds = (array)$config->target_filters['ids'];
            } elseif ($config->target_type !== 'all') {
                $targetIds = (array)$config->target_filters;
            }
        }

        if ($isPengurusAudience) {
            if (!empty($targetGenders) && count($targetGenders) < 2) {
                $santriQuery->whereIn('gender', $targetGenders);
            }
            if ($config->target_type === 'individual' && !empty($targetIds)) {
                $santriQuery->whereIn('id', $targetIds);
            }
            return $santriQuery->orderBy('name')->get();
        }

        if (!empty($residenceTargets) && count($residenceTargets) < 2) {
            if (in_array('mukim', $residenceTargets)) {
                $santriQuery->where(function($rq) {
                    $rq->whereHas('activeRoles', fn($q) => $q->where('presence_status', 'mukim'))
                      ->orWhereHas('roomAssignments', fn($q) => $q->where('is_active', true));
                });
            } elseif (in_array('laju', $residenceTargets)) {
                $santriQuery->where(function($rq) {
                    $rq->whereHas('activeRoles', fn($q) => $q->where('presence_status', 'laju'))
                      ->whereDoesntHave('roomAssignments', fn($q) => $q->where('is_active', true));
                });
            }
        }

        if ($config->target_type === 'all') {
            if (!empty($targetGenders) && count($targetGenders) < 2) {
                $santriQuery->whereIn('gender', $targetGenders);
            }
        } elseif ($config->target_type === 'dormitory') {
            $dormIds = !empty($targetIds) ? $targetIds : ($config->target_filters ?? []);
            if (!empty($dormIds)) {
                $santriQuery->whereIn('id', function($q) use ($dormIds) {
                    $q->select('person_id')
                      ->from('room_assignments')
                      ->join('rooms', 'rooms.id', '=', 'room_assignments.room_id')
                      ->whereIn('rooms.dormitory_id', $dormIds)
                      ->where('room_assignments.is_active', true);
                });
            }
        } elseif ($config->target_type === 'kelas') {
            $kelasIds = !empty($targetIds) ? $targetIds : ($config->target_filters ?? []);
            if (!empty($kelasIds)) {
                $santriQuery->whereIn('id', function($q) use ($kelasIds) {
                    $q->select('person_id')
                      ->from('madrasah_enrollments')
                      ->whereIn('kelas_id', $kelasIds)
                      ->where('is_active', true);
                });
            }
        } elseif ($config->target_type === 'individual') {
            $santriIds = !empty($targetIds) ? $targetIds : ($config->target_filters ?? []);
            if (!empty($santriIds)) {
                $santriQuery->whereIn('id', $santriIds);
            }
        }

        return $santriQuery->get();
    }

    /**
     * Buat paket tagihan pendaftaran santri baru (Putra / Putri / Laju) beserta rincian itemnya.
     */
    public function createRegistrationPackageBill(
        string $personId,
        string $packageType,
        bool $includeMajek = false,
        bool $includeKitab = false,
        ?string $createdByUserId = null
    ): Bill {
        $person = Person::findOrFail($personId);
        $month = (int) now()->format('n');
        $year = (int) now()->format('Y');

        $breakdownItems = [];
        $totalAmount = 0.0;

        if ($packageType === 'putra_mukim') {
            $breakdownItems = [
                'Pendaftaran Pondok' => 50000,
                'Pendaftaran Madrasah Diniyyah' => 30000,
                'Syahriyah Pondok (1 Bulan)' => 35000,
                'Syahriyah Madrasah (1 Semester)' => 150000,
                'Kitab-kitab & Almari' => 45000,
                'Seragam Pondok' => 125000,
                'Kartu Tanda Santri (KTS)' => 10000,
                'Sumbangan Pembangunan' => 200000,
            ];
            $totalAmount = 640000;

            if ($includeKitab) {
                $breakdownItems['Kitab Madrasah Awaliyah 1 Putra'] = 136000;
                $totalAmount += 136000;
            }
            if ($includeMajek) {
                $breakdownItems['Makan Majek (2x makan)'] = 200000;
                $totalAmount += 200000;
            }
        } elseif ($packageType === 'putri_mukim') {
            $breakdownItems = [
                'Pendaftaran Pondok' => 50000,
                'Pendaftaran Madrasah Diniyyah' => 30000,
                'Syahriyah Pondok (1 Bulan)' => 35000,
                'Syahriyah Madrasah (1 Semester)' => 150000,
                'Kitab-kitab & Almari' => 56000,
                'Kitab Madrasah Diniyyah' => 42000,
                'Seragam Pondok' => 180000,
                'Uang Makan di Ndalem (1 Bulan)' => 180000,
                'Sumbangan Pembangunan' => 200000,
            ];
            $totalAmount = 923000;
        } else {
            // Laju (Non-Mukim)
            $breakdownItems = [
                'Pendaftaran Madrasah Diniyyah' => 30000,
                'Syahriyah Madrasah (1 Semester)' => 150000,
                'Kitab Madrasah Diniyyah' => 42000,
                'Kartu Tanda Santri' => 10000,
            ];
            $totalAmount = 232000;
        }

        return Bill::create([
            'id'             => Str::uuid()->toString(),
            'person_id'      => $person->id,
            'bill_type'      => 'pendaftaran_santri_baru',
            'period_month'   => $month,
            'period_year'    => $year,
            'amount'         => $totalAmount,
            'amount_paid'    => 0.00,
            'status'         => 'unpaid',
            'due_date'       => now()->addMonths(3)->toDateString(), // Dapat diangsur 2x dalam 3 bulan
            'notes'          => json_encode([
                'package_name' => strtoupper(str_replace('_', ' ', $packageType)),
                'items'        => $breakdownItems,
            ]),
            'created_by'     => $createdByUserId ?? auth()->id(),
        ]);
    }

    /**
     * Check whether a specific santri (person) is in the target group of a BillingConfiguration.
     * Returns true if they are, false if they are not (but it's still allowed — just a warning).
     */
    public function isSantriInTargetForConfig(BillingConfiguration $config, string $personId): bool
    {
        $person = Person::find($personId);
        if (!$person) return false;

        // Extract target parameters
        $targetGenders     = [];
        $targetIds         = [];
        $residenceTargets  = [];

        if (is_array($config->target_filters)) {
            $targetGenders    = (array)($config->target_filters['genders'] ?? []);
            $residenceTargets = (array)($config->target_filters['residence'] ?? []);

            if (isset($config->target_filters['ids'])) {
                $targetIds = (array)$config->target_filters['ids'];
            } elseif ($config->target_type !== 'all') {
                $targetIds = (array)$config->target_filters;
            }
        }

        // Gender check
        if (!empty($targetGenders) && count($targetGenders) < 2) {
            if (!in_array($person->gender, $targetGenders)) return false;
        }

        // Residence check (mukim vs laju)
        if (!empty($residenceTargets) && count($residenceTargets) < 2) {
            $isMukim = $person->roomAssignments()->where('is_active', true)->exists();
            if (in_array('mukim', $residenceTargets) && !$isMukim) return false;
            if (in_array('laju', $residenceTargets) && $isMukim) return false;
        }

        // Dormitory check (legacy column and relation)
        if ($config->dormitory_id) {
            $inDorm = $person->roomAssignments()
                ->join('rooms', 'rooms.id', '=', 'room_assignments.room_id')
                ->where('rooms.dormitory_id', $config->dormitory_id)
                ->where('room_assignments.is_active', true)
                ->exists();
            if (!$inDorm) return false;
        }

        if ($config->dormitory && $config->dormitory->gender && $config->dormitory->gender !== 'ALL') {
            if ($config->dormitory->gender !== $person->gender) return false;
        }

        // Dormitory check (target_type)
        if ($config->target_type === 'dormitory') {
            $dormIds = !empty($targetIds) ? $targetIds : ($config->target_filters ?? []);
            if (!empty($dormIds)) {
                $inDorm = $person->roomAssignments()
                    ->join('rooms', 'rooms.id', '=', 'room_assignments.room_id')
                    ->whereIn('rooms.dormitory_id', $dormIds)
                    ->where('room_assignments.is_active', true)
                    ->exists();
                if (!$inDorm) return false;
            }
        }

        // Kelas check
        if ($config->target_type === 'kelas') {
            $kelasIds = !empty($targetIds) ? $targetIds : ($config->target_filters ?? []);
            if (!empty($kelasIds)) {
                $inKelas = $person->madrasahEnrollments()
                    ->whereIn('kelas_id', $kelasIds)
                    ->where('is_active', true)
                    ->exists();
                if (!$inKelas) return false;
            }
        }

        // Individual whitelist check
        if ($config->target_type === 'individual') {
            $santriIds = !empty($targetIds) ? $targetIds : ($config->target_filters ?? []);
            if (!empty($santriIds) && !in_array($personId, $santriIds)) return false;
        }

        return true;
    }

    /**
     * Get available (not-yet-billed) periods for a specific santri, config, and target year.
     * Returns an array of periods, each with: label, month, year, sub, exists (bool).
     */
    public function getAvailablePeriodsForSantri(BillingConfiguration $config, string $personId, ?int $targetYear = null, int $lookahead = 0): array
    {
        $targetYear = $targetYear ?: (int) now()->format('Y');

        $rawPeriods = [];
        $isEventInterval = in_array($config->interval, ['once', 'insidental', 'event', 'sekali']);

        if ($isEventInterval) {
            $rawPeriods[] = ['month' => 1, 'year' => $targetYear, 'sub' => null, 'label' => "Tahun {$targetYear}"];

        } elseif (in_array($config->interval, ['semester', '2x_yearly'])) {
            for ($s = 1; $s <= 2; $s++) {
                $startM = ($s - 1) * 6 + 1;
                $rawPeriods[] = ['month' => $startM, 'year' => $targetYear, 'sub' => $s, 'label' => "Semester {$s} / {$targetYear}"];
            }

        } elseif (in_array($config->interval, ['caturwulan', '3x_yearly'])) {
            for ($cw = 1; $cw <= 3; $cw++) {
                $startM = ($cw - 1) * 4 + 1;
                $rawPeriods[] = ['month' => $startM, 'year' => $targetYear, 'sub' => $cw, 'label' => "Caturwulan {$cw} / {$targetYear}"];
            }

        } elseif (in_array($config->interval, ['triwulan', '4x_yearly'])) {
            for ($tw = 1; $tw <= 4; $tw++) {
                $startM = ($tw - 1) * 3 + 1;
                $rawPeriods[] = ['month' => $startM, 'year' => $targetYear, 'sub' => $tw, 'label' => "Triwulan {$tw} / {$targetYear}"];
            }

        } elseif (in_array($config->interval, ['bimulanan', '6x_yearly'])) {
            for ($b = 1; $b <= 6; $b++) {
                $startM = ($b - 1) * 2 + 1;
                $rawPeriods[] = ['month' => $startM, 'year' => $targetYear, 'sub' => $b, 'label' => "Dwibulanan {$b} / {$targetYear}"];
            }

        } else {
            $monthNames = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
            ];

            for ($m = 1; $m <= 12; $m++) {
                $monthName = $monthNames[$m];
                $rawPeriods[] = ['month' => $m, 'year' => $targetYear, 'sub' => null, 'label' => "{$monthName} {$targetYear}"];
            }
        }

        // Check existence for each period
        foreach ($rawPeriods as &$p) {
            $query = Bill::where('person_id', $personId)
                ->where('billing_config_id', $config->id)
                ->where('period_year', $p['year']);

            if (!$isEventInterval) {
                $query->where('period_month', $p['month']);
            }

            $p['exists'] = $query->exists();
        }
        unset($p);

        return $rawPeriods;
    }

    /**
     * Catat pembayaran yang berasal dari Duitku Payment Gateway.
     *
     * Method ini dipanggil oleh DuitkuService::handleSuccessfulPayment()
     * setelah callback dari Duitku diterima dan diverifikasi.
     *
     * Idempotent: tidak akan membuat BillPayment duplikat
     * untuk kombinasi bill_id + payment_transaction_id yang sama.
     *
     * @param  string  $billId         UUID Bill yang dibayar
     * @param  float   $amount         Nominal yang dibayarkan (net, tanpa MDR)
     * @param  string  $transactionId  UUID PaymentTransaction (untuk referensi)
     * @return BillPayment
     * @throws \Exception
     */
    public function recordGatewayPayment(
        string $billId,
        float $amount,
        string $transactionId,
        ?string $paidAt = null   // Timestamp aktual pembayaran dari callback Duitku
    ): BillPayment {
        $bill = Bill::find($billId);

        if (!$bill) {
            throw new \Exception("Bill not found: {$billId}");
        }

        // Idempotency check: cegah double-record untuk transaksi yang sama
        $existing = BillPayment::where('bill_id', $billId)
            ->where('notes', 'LIKE', "%{$transactionId}%")
            ->first();

        if ($existing) {
            \Illuminate\Support\Facades\Log::info('[BillingService] recordGatewayPayment: Already recorded (idempotent)', [
                'bill_id'        => $billId,
                'transaction_id' => $transactionId,
            ]);
            return $existing;
        }

        return DB::transaction(function () use ($bill, $amount, $transactionId, $paidAt) {
            // Ambil user pencatat: created_by bill -> admin/bendahara pertama -> user pertama
            $loggedBy = $bill->created_by;
            if (!$loggedBy || !\App\Models\User::where('id', $loggedBy)->exists()) {
                $loggedBy = \App\Models\User::whereHas('roles', function($q) {
                    $q->whereIn('name', ['super-admin', 'admin', 'bendahara-putra', 'bendahara-putri']);
                })->value('id') ?? \App\Models\User::value('id');
            }

            // Gunakan timestamp aktual dari Duitku jika tersedia, fallback ke now()
            $paymentDate = $paidAt
                ? \Carbon\Carbon::parse($paidAt)->toDateString()
                : now()->toDateString();

            $payment = BillPayment::create([
                'bill_id'        => $bill->id,
                'amount_paid'    => $amount,
                'payment_date'   => $paymentDate,
                'payment_method' => 'gateway_duitku',
                'logged_by'      => $loggedBy,
                'notes'          => "Pembayaran otomatis via Duitku. Ref transaksi: {$transactionId}",
            ]);

            // Panggil eksplisit recalculateStatus untuk memastikan status bill langsung terupdate
            $bill->recalculateStatus();

            return $payment;
        });
    }

    /**
     * Check if a santri is on leave for a given period and billing configuration.
     */
    public function isSantriOnLeave(string $personId, ?string $configId, int $month, int $year): bool
    {
        $leaves = SantriLeave::where('person_id', $personId)
            ->where('year', $year)
            ->get();

        foreach ($leaves as $leave) {
            if ($leave->coversMonth($month, $configId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the active SantriLeave record covering a specific month.
     */
    public function getSantriLeaveRecord(string $personId, ?string $configId, int $month, int $year): ?SantriLeave
    {
        $leaves = SantriLeave::where('person_id', $personId)
            ->where('year', $year)
            ->get();

        foreach ($leaves as $leave) {
            if ($leave->coversMonth($month, $configId)) {
                return $leave;
            }
        }

        return null;
    }

    /**
     * Save a new SantriLeave period and automatically set unpaid bills in that period to 'exempt'.
     */
    public function saveSantriLeave(
        string $personId,
        int $year,
        array $months,
        string $scopeType = 'all',
        ?array $configIds = null,
        ?string $reason = null,
        ?string $createdByUserId = null
    ): SantriLeave {
        return DB::transaction(function () use ($personId, $year, $months, $scopeType, $configIds, $reason, $createdByUserId) {
            sort($months);
            $startMonth = !empty($months) ? min($months) : 1;
            $endMonth   = !empty($months) ? max($months) : 12;

            $leave = SantriLeave::create([
                'id'          => Str::uuid()->toString(),
                'person_id'   => $personId,
                'year'        => $year,
                'start_month' => $startMonth,
                'end_month'   => $endMonth,
                'months'      => $months,
                'scope_type'  => $scopeType,
                'config_ids'  => $configIds,
                'reason'      => $reason,
                'created_by'  => $createdByUserId ?? auth()->id(),
            ]);

            // Update existing unpaid bills in these months to 'exempt'
            $billsQuery = Bill::where('person_id', $personId)
                ->where('period_year', $year)
                ->whereIn('period_month', $months)
                ->where('status', 'unpaid');

            if ($scopeType === 'specific' && !empty($configIds)) {
                $billsQuery->whereIn('billing_config_id', $configIds);
            }

            $bills = $billsQuery->get();
            $noteSuffix = " [CUTI: " . ($reason ?: 'Izin Cuti') . "]";
            foreach ($bills as $b) {
                $b->status = 'exempt';
                $b->notes  = trim(($b->notes ?? '') . $noteSuffix);
                $b->save();
            }

            return $leave;
        });
    }

    /**
     * Delete a SantriLeave period and restore 'exempt' bills back to 'unpaid'.
     */
    public function deleteSantriLeave(string $leaveId): bool
    {
        return DB::transaction(function () use ($leaveId) {
            $leave = SantriLeave::findOrFail($leaveId);
            $personId  = $leave->person_id;
            $year      = $leave->year;
            $months    = $leave->months ?? range($leave->start_month, $leave->end_month);
            $scopeType = $leave->scope_type;
            $configIds = $leave->config_ids;

            // Restore exempt bills back to unpaid
            $billsQuery = Bill::where('person_id', $personId)
                ->where('period_year', $year)
                ->whereIn('period_month', $months)
                ->where('status', 'exempt');

            if ($scopeType === 'specific' && !empty($configIds)) {
                $billsQuery->whereIn('billing_config_id', $configIds);
            }

            $bills = $billsQuery->get();
            foreach ($bills as $b) {
                $b->status = 'unpaid';
                $b->notes  = trim(preg_replace('/\[CUTI:[^\]]*\]/', '', $b->notes ?? ''));
                $b->save();
            }

            return $leave->delete();
        });
    }

    // -------------------------------------------------------------------------
    // Syahriah Pengurus Management
    // -------------------------------------------------------------------------

    /**
     * Ambil atau buat konfigurasi tarif Syahriah Pengurus untuk Putra (L) & Putri (P).
     *
     * @return array{L: BillingConfiguration, P: BillingConfiguration}
     */
    public function ensurePengurusTariffConfigs(string $createdByUserId): array
    {
        return [
            'L' => $this->getPengurusTariffConfigForGender('L', $createdByUserId, true),
            'P' => $this->getPengurusTariffConfigForGender('P', $createdByUserId, true),
        ];
    }

    /**
     * Cari (dan opsional buat) konfigurasi tarif Syahriah Pengurus untuk gender tertentu.
     */
    public function getPengurusTariffConfigForGender(
        string $gender,
        ?string $createdByUserId = null,
        bool $createIfMissing = false
    ): ?BillingConfiguration {
        $gender = strtoupper($gender) === 'P' ? 'P' : 'L';

        $configs = BillingConfiguration::forPengurus()
            ->where('type', 'syahriah_pengurus')
            ->get();

        foreach ($configs as $cfg) {
            $genders = is_array($cfg->target_filters) ? (array)($cfg->target_filters['genders'] ?? []) : [];
            if (in_array($gender, $genders, true)) {
                return $cfg;
            }
        }

        if (!$createIfMissing) {
            return null;
        }

        $label = $gender === 'L' ? 'Syahriah Pengurus Putra' : 'Syahriah Pengurus Putri';
        $creatorId = $createdByUserId ?: auth()->id() ?: User::value('id');

        return BillingConfiguration::create([
            'id'                      => Str::uuid()->toString(),
            'type'                    => 'syahriah_pengurus',
            'label'                   => $label,
            'amount'                  => 0.00,
            'effective_from'          => now()->startOfMonth()->toDateString(),
            'interval'                => 'monthly',
            'due_day_type'            => 'fixed_day',
            'due_day_value'           => 10,
            'target_type'             => 'all',
            'target_filters'          => ['genders' => [$gender]],
            'target_audience'         => 'pengurus',
            'is_visible_to_wali'      => false,
            'exclude_active_pengurus' => false,
            'can_be_installment'      => false,
            'is_active'               => true,
            'created_by'              => $creatorId,
        ]);
    }

    /**
     * Tentukan organization_id yang tepat untuk PersonRole pengurus sesuai gender.
     */
    public function resolvePengurusOrganizationId(string $gender): string
    {
        $slug = strtoupper($gender) === 'P' ? 'kepengasuhan-putri' : 'kepengasuhan-putra';

        $org = Organization::where('slug', $slug)->first()
            ?? Organization::where('slug', 'ponpes-al-fithroh')->first()
            ?? Organization::first();

        if ($org) {
            return $org->id;
        }

        $created = Organization::create([
            'id'        => Str::uuid()->toString(),
            'name'      => 'Pondok Pesantren Al-Fithroh',
            'slug'      => 'ponpes-al-fithroh',
            'type'      => 'pondok',
            'is_active' => true,
        ]);

        return $created->id;
    }

    /**
     * Daftarkan atau lantik pengurus baru (dari akun User existing, dari Santri existing, atau manual).
     * Menjaga 1 entitas Person agar tunggakan santri lama tetap utuh, dan opsional mengalihkan
     * tagihan syahriah_pondok bulan pelantikan (jika belum dibayar) ke syahriah_pengurus.
     *
     * @return array{person: Person, switched_santri_bills: int, generated_pengurus_bill: int}
     */
    public function registerPengurus(
        ?string $userId,
        ?string $existingPersonId,
        string $name,
        string $gender,
        ?string $phone,
        string $validFrom,
        string $billingStatus,
        ?string $waivedNotes,
        bool $switchCurrentMonthBill,
        string $createdByUserId
    ): array {
        return DB::transaction(function () use (
            $userId,
            $existingPersonId,
            $name,
            $gender,
            $phone,
            $validFrom,
            $billingStatus,
            $waivedNotes,
            $switchCurrentMonthBill,
            $createdByUserId
        ) {
            $gender = strtoupper($gender) === 'P' ? 'P' : 'L';
            $user = $userId ? User::findOrFail($userId) : null;

            // 1. Tentukan entitas Person (prioritas: tautkan ke santri existing -> person milik user -> buat baru)
            if ($existingPersonId) {
                $person = Person::findOrFail($existingPersonId);
                $gender = $person->gender ?: $gender;
            } elseif ($user && $user->person_id && $user->person) {
                $person = $user->person;
                $person->gender = $gender;
                if ($phone) {
                    $person->phone = $phone;
                }
                $person->save();
            } else {
                $person = Person::create([
                    'id'     => Str::uuid()->toString(),
                    'name'   => trim($name),
                    'gender' => $gender,
                    'phone'  => $phone ?: null,
                    'notes'  => 'Pengurus Pondok',
                ]);
            }

            // 2. Hubungkan User ke Person jika berasal dari akun users
            if ($user && $user->person_id !== $person->id) {
                $user->person_id = $person->id;
                $user->save();
            }

            // 3. Aktifkan / buat PersonRole(role_type = 'pengurus')
            $orgId = $this->resolvePengurusOrganizationId($person->gender);
            $role = PersonRole::where('person_id', $person->id)
                ->where('role_type', 'pengurus')
                ->latest('created_at')
                ->first();

            if ($role) {
                $role->update([
                    'organization_id'   => $orgId,
                    'is_active'         => true,
                    'enrollment_status' => 'aktif',
                    'valid_from'        => $validFrom,
                    'valid_until'       => null,
                    'left_at'           => null,
                ]);
            } else {
                PersonRole::create([
                    'id'                => Str::uuid()->toString(),
                    'person_id'         => $person->id,
                    'organization_id'   => $orgId,
                    'role_type'         => 'pengurus',
                    'valid_from'        => $validFrom,
                    'valid_until'       => null,
                    'is_active'         => true,
                    'enrollment_status' => 'aktif',
                    'presence_status'   => 'mukim',
                ]);
            }

            // 4. Terapkan status syahriah pengurus (wajib vs bebas)
            $pengurusConfig = $this->getPengurusTariffConfigForGender($person->gender, $createdByUserId, true);
            $this->applyPengurusWaivedStatus($person, $pengurusConfig, $billingStatus, $waivedNotes, $createdByUserId);

            // 5. Pengalihan tagihan mulai bulan pelantikan & bulan-bulan ke depan yang sudah terlanjur terbit
            //    (Tunggakan bulan-bulan SEBELUM pelantikan tetap utuh 100%; tagihan yang sudah dibayar di muka dilindungi!)
            $switchedSantriBills    = 0;
            $alreadyPaidFutureBills = 0;
            $generatedPengurusBill  = 0;

            if ($switchCurrentMonthBill) {
                $pelantikanDate  = Carbon::parse($validFrom);
                $pelantikanMonth = (int) $pelantikanDate->month;
                $pelantikanYear  = (int) $pelantikanDate->year;

                $excludedSantriConfigIds = BillingConfiguration::forSantri()
                    ->where('exclude_active_pengurus', true)
                    ->pluck('id')
                    ->all();

                $futureSantriBills = Bill::where('person_id', $person->id)
                    ->where(function ($q) use ($excludedSantriConfigIds) {
                        $q->where('bill_type', 'syahriah_pondok');
                        if (!empty($excludedSantriConfigIds)) {
                            $q->orWhereIn('billing_config_id', $excludedSantriConfigIds);
                        }
                    })
                    ->where(function ($q) use ($pelantikanYear, $pelantikanMonth) {
                        $q->where('period_year', '>', $pelantikanYear)
                          ->orWhere(function ($sub) use ($pelantikanYear, $pelantikanMonth) {
                              $sub->where('period_year', $pelantikanYear)
                                  ->where('period_month', '>=', $pelantikanMonth);
                          });
                    })
                    ->whereNotIn('status', ['cancelled', 'refunded', 'refund_requested'])
                    ->get();

                $alreadyPaidPeriods = [];

                foreach ($futureSantriBills as $sb) {
                    $hasPaid = (float) $sb->amount_paid > 0 || in_array($sb->status, ['paid', 'partial'], true);
                    if ($hasPaid) {
                        $alreadyPaidFutureBills++;
                        if ($sb->period_year && $sb->period_month) {
                            $alreadyPaidPeriods["{$sb->period_year}-{$sb->period_month}"] = true;
                        }
                        continue;
                    }

                    if (in_array($sb->status, ['unpaid', 'exempt'], true)) {
                        $sb->status = 'cancelled';
                        $sb->notes  = trim(($sb->notes ? $sb->notes . ' ' : '') . '[Dialihkan ke Syahriah Pengurus - Pelantikan]');
                        $sb->save();
                        $switchedSantriBills++;
                    }
                }

                // Generate tagihan syahriah pengurus untuk bulan pelantikan + bulan-bulan ke depan yang batch pengurusnya sudah pernah digenerate
                if ($pengurusConfig && $pengurusConfig->is_active && ((float) $pengurusConfig->amount > 0 || $billingStatus === 'bebas')) {
                    $periodsToGenerate = [
                        "{$pelantikanYear}-{$pelantikanMonth}" => ['year' => $pelantikanYear, 'month' => $pelantikanMonth],
                    ];

                    $existingPengurusFuturePeriods = Bill::where('billing_config_id', $pengurusConfig->id)
                        ->where('bill_type', 'syahriah_pengurus')
                        ->where(function ($q) use ($pelantikanYear, $pelantikanMonth) {
                            $q->where('period_year', '>', $pelantikanYear)
                              ->orWhere(function ($sub) use ($pelantikanYear, $pelantikanMonth) {
                                  $sub->where('period_year', $pelantikanYear)
                                      ->where('period_month', '>=', $pelantikanMonth);
                              });
                        })
                        ->select('period_year', 'period_month')
                        ->distinct()
                        ->get();

                    foreach ($existingPengurusFuturePeriods as $ep) {
                        if ($ep->period_year && $ep->period_month) {
                            $k = "{$ep->period_year}-{$ep->period_month}";
                            $periodsToGenerate[$k] = ['year' => (int) $ep->period_year, 'month' => (int) $ep->period_month];
                        }
                    }

                    foreach ($periodsToGenerate as $periodKey => $pInfo) {
                        // Jangan buat tagihan pengurus ganda pada bulan yang sudah terlanjur dibayar di muka sebagai santri
                        if (isset($alreadyPaidPeriods[$periodKey])) {
                            continue;
                        }

                        $res = $this->generateBillsFromConfig(
                            $pengurusConfig->id,
                            $pInfo['month'],
                            $pInfo['year'],
                            $createdByUserId,
                            null,
                            $person->id
                        );
                        $generatedPengurusBill += (int) ($res['generated'] ?? 0);
                    }
                }
            }

            return [
                'person'                    => $person->fresh(['activePengurusRole', 'userAccount']),
                'switched_santri_bills'     => $switchedSantriBills,
                'already_paid_future_bills' => $alreadyPaidFutureBills,
                'generated_pengurus_bill'   => $generatedPengurusBill,
            ];
        });
    }

    /**
     * Perbarui status syahriah/kepengurusan seorang pengurus: 'wajib' | 'bebas' | 'demisioner'.
     * Jika status 'demisioner' & $cancelFutureUnpaidBills = true, tagihan syahriah_pengurus
     * bulan-bulan SETELAH bulan demisioner yang masih unpaid akan otomatis dibatalkan (cancelled).
     */
    public function updatePengurusStatus(
        string $personId,
        string $status,
        ?string $waivedNotes = null,
        ?string $updatedByUserId = null,
        bool $cancelFutureUnpaidBills = false,
        ?string $demisionerDate = null
    ): int {
        return DB::transaction(function () use ($personId, $status, $waivedNotes, $updatedByUserId, $cancelFutureUnpaidBills, $demisionerDate) {
            $person = Person::findOrFail($personId);
            $actorId = $updatedByUserId ?: auth()->id() ?: User::value('id');
            $role = PersonRole::where('person_id', $person->id)
                ->where('role_type', 'pengurus')
                ->latest('created_at')
                ->first();

            if ($status === 'demisioner') {
                $effectiveDate = $demisionerDate ?: now()->toDateString();
                if ($role) {
                    $role->update([
                        'is_active'         => false,
                        'enrollment_status' => 'alumni',
                        'valid_until'       => $effectiveDate,
                        'left_at'           => $effectiveDate,
                    ]);
                }

                $cancelledCount = 0;
                if ($cancelFutureUnpaidBills) {
                    $demDate = Carbon::parse($effectiveDate);
                    $demYear = (int) $demDate->year;
                    $demMonth = (int) $demDate->month;

                    $futureUnpaid = Bill::where('person_id', $person->id)
                        ->where('bill_type', 'syahriah_pengurus')
                        ->where('status', 'unpaid')
                        ->where('amount_paid', '<=', 0)
                        ->where(function ($q) use ($demYear, $demMonth) {
                            $q->where('period_year', '>', $demYear)
                              ->orWhere(function ($sub) use ($demYear, $demMonth) {
                                  $sub->where('period_year', $demYear)
                                      ->where('period_month', '>', $demMonth);
                              });
                        })
                        ->get();

                    foreach ($futureUnpaid as $fb) {
                        $fb->status = 'cancelled';
                        $fb->notes  = trim(($fb->notes ? $fb->notes . ' ' : '') . '[Demisioner - Tagihan Dibatalkan]');
                        $fb->save();
                        $cancelledCount++;
                    }
                }

                return $cancelledCount;
            }

            // Status 'wajib' atau 'bebas' -> pastikan role pengurus aktif
            if ($role) {
                $role->update([
                    'is_active'         => true,
                    'enrollment_status' => 'aktif',
                    'valid_until'       => null,
                    'left_at'           => null,
                ]);
            }

            // Bersihkan exception waived lama pada semua tarif pengurus (mencegah orphan saat ganti gender L <-> P)
            $allPengurusConfigIds = BillingConfiguration::forPengurus()->pluck('id')->all();
            if (!empty($allPengurusConfigIds)) {
                BillingException::whereIn('billing_config_id', $allPengurusConfigIds)
                    ->where('person_id', $person->id)
                    ->where('exception_type', 'waived')
                    ->delete();
            }

            $pengurusConfig = $this->getPengurusTariffConfigForGender($person->gender, $actorId, true);
            $this->applyPengurusWaivedStatus($person, $pengurusConfig, $status, $waivedNotes, $actorId);

            return 0;
        });
    }

    private function applyPengurusWaivedStatus(
        Person $person,
        BillingConfiguration $pengurusConfig,
        string $billingStatus,
        ?string $waivedNotes,
        string $actorId
    ): void {
        if ($billingStatus === 'bebas') {
            $exception = BillingException::firstOrNew([
                'billing_config_id' => $pengurusConfig->id,
                'person_id'         => $person->id,
            ]);
            if (!$exception->exists) {
                $exception->id = Str::uuid()->toString();
            }
            $exception->exception_type = 'waived';
            $exception->amount         = 0.00;
            $exception->notes          = $waivedNotes ?: 'Bebas Syahriah Pengurus';
            $exception->created_by     = $actorId;
            $exception->save();
        } else {
            BillingException::where('billing_config_id', $pengurusConfig->id)
                ->where('person_id', $person->id)
                ->where('exception_type', 'waived')
                ->delete();
        }
    }

    /**
     * Buat konfigurasi Event / Insidental khusus Pengurus (misal Akhirussanah, Haul, Ziarah)
     * dan langsung generate tagihannya sesuai targetMode ('all_active' | 'wajib_only' | 'manual').
     * Opsional menyalin dari Event Santri & otomatis mengaktifkan exclude_active_pengurus
     * agar pengurus eks-santri tidak tertagih ganda.
     *
     * @return array{config: BillingConfiguration, generated: int, cancelled_santri_duplicates: int}
     */
    public function createPengurusEvent(
        string $label,
        int $year,
        float $amountPutra,
        float $amountPutri,
        array $genders,
        ?string $dueDate,
        string $targetMode,
        array $manualPersonIds,
        ?string $sourceSantriConfigId,
        bool $excludePengurusOnSourceSantri,
        string $createdByUserId
    ): array {
        return DB::transaction(function () use (
            $label,
            $year,
            $amountPutra,
            $amountPutri,
            $genders,
            $dueDate,
            $targetMode,
            $manualPersonIds,
            $sourceSantriConfigId,
            $excludePengurusOnSourceSantri,
            $createdByUserId
        ) {
            $genders = array_values(array_intersect(['L', 'P'], array_map('strtoupper', $genders)));
            if (empty($genders)) {
                $genders = ['L', 'P'];
            }

            $baseAmount = in_array('L', $genders, true) ? $amountPutra : $amountPutri;
            $dueDayVal  = $dueDate ? (int) \Carbon\Carbon::parse($dueDate)->day : 10;

            $config = BillingConfiguration::create([
                'id'                      => Str::uuid()->toString(),
                'type'                    => 'event_pengurus',
                'label'                   => trim($label),
                'amount'                  => $baseAmount,
                'effective_from'          => now()->toDateString(),
                'interval'                => 'event',
                'due_day_type'            => $dueDate ? 'fixed_date' : 'none',
                'due_day_value'           => $dueDayVal,
                'due_date_specific'       => $dueDate ?: null,
                'target_type'             => $targetMode === 'manual' ? 'individual' : 'all',
                'target_filters'          => [
                    'genders'                 => $genders,
                    'event_year'              => $year,
                    'amount_putra'            => $amountPutra,
                    'amount_putri'            => $amountPutri,
                    'target_mode'             => $targetMode,
                    'source_santri_config_id' => $sourceSantriConfigId,
                    'ids'                     => $targetMode === 'manual' ? array_values($manualPersonIds) : [],
                ],
                'target_audience'         => 'pengurus',
                'is_visible_to_wali'      => false,
                'exclude_active_pengurus' => false,
                'can_be_installment'      => false,
                'is_active'               => true,
                'created_by'              => $createdByUserId,
            ]);

            $targetQuery = Person::activePengurus()
                ->whereIn('gender', $genders);

            if ($targetMode === 'manual') {
                $targetQuery->whereIn('id', $manualPersonIds);
            } elseif ($targetMode === 'wajib_only') {
                $monthlyPengurusConfigIds = BillingConfiguration::forPengurus()
                    ->where('type', 'syahriah_pengurus')
                    ->pluck('id')
                    ->all();

                if (!empty($monthlyPengurusConfigIds)) {
                    $waivedIds = BillingException::whereIn('billing_config_id', $monthlyPengurusConfigIds)
                        ->where('exception_type', 'waived')
                        ->pluck('person_id')
                        ->unique()
                        ->all();

                    if (!empty($waivedIds)) {
                        $targetQuery->whereNotIn('id', $waivedIds);
                    }
                }
            }

            $targets = $targetQuery->orderBy('name')->get();
            $generated = 0;

            foreach ($targets as $person) {
                $amt = $person->gender === 'P' ? $amountPutri : $amountPutra;
                $isZero = $amt <= 0;

                Bill::create([
                    'id'                => Str::uuid()->toString(),
                    'person_id'         => $person->id,
                    'bill_type'         => 'event_pengurus',
                    'billing_config_id' => $config->id,
                    'period_month'      => (int) now()->month,
                    'period_year'       => $year,
                    'amount'            => max(0.0, $amt),
                    'amount_paid'       => 0.00,
                    'status'            => $isZero ? 'exempt' : 'unpaid',
                    'notes'             => $isZero ? '[BEBAS EVENT]' : null,
                    'due_date'          => $dueDate ?: null,
                    'created_by'        => $createdByUserId,
                ]);
                $generated++;
            }

            $cancelledSantriDuplicates = 0;
            if ($sourceSantriConfigId && $excludePengurusOnSourceSantri) {
                $sourceCfg = BillingConfiguration::forSantri()->find($sourceSantriConfigId);
                if ($sourceCfg) {
                    $sourceCfg->update(['exclude_active_pengurus' => true]);

                    $targetIds = $targets->pluck('id')->all();
                    if (!empty($targetIds)) {
                        $dupBills = Bill::where('billing_config_id', $sourceCfg->id)
                            ->whereIn('person_id', $targetIds)
                            ->where('status', 'unpaid')
                            ->where('amount_paid', '<=', 0)
                            ->get();

                        foreach ($dupBills as $db) {
                            $db->status = 'cancelled';
                            $db->notes  = trim(($db->notes ? $db->notes . ' ' : '') . '[Dialihkan ke Event Pengurus]');
                            $db->save();
                            $cancelledSantriDuplicates++;
                        }
                    }
                }
            }

            return [
                'config'                      => $config,
                'generated'                   => $generated,
                'cancelled_santri_duplicates' => $cancelledSantriDuplicates,
            ];
        });
    }

    /**
     * Tambahkan pengurus susulan ke event pengurus yang sudah ada (bisa custom nominal atau bebas).
     */
    public function addPengurusToEvent(
        string $configId,
        string $personId,
        ?float $customAmount,
        bool $isExempt,
        ?string $notes,
        string $createdByUserId
    ): ?Bill {
        $config = BillingConfiguration::forPengurus()
            ->where('type', 'event_pengurus')
            ->findOrFail($configId);
        $person = Person::findOrFail($personId);

        $exists = Bill::where('billing_config_id', $config->id)
            ->where('person_id', $person->id)
            ->exists();

        if ($exists) {
            return null;
        }

        $filters = is_array($config->target_filters) ? $config->target_filters : [];
        $defaultAmt = $person->gender === 'P'
            ? (float) ($filters['amount_putri'] ?? $config->amount)
            : (float) ($filters['amount_putra'] ?? $config->amount);

        $amt = $isExempt ? 0.0 : ($customAmount !== null ? max(0.0, $customAmount) : $defaultAmt);
        $year = (int) ($filters['event_year'] ?? ($config->due_date_specific ? $config->due_date_specific->year : now()->year));

        return Bill::create([
            'id'                => Str::uuid()->toString(),
            'person_id'         => $person->id,
            'bill_type'         => 'event_pengurus',
            'billing_config_id' => $config->id,
            'period_month'      => (int) now()->month,
            'period_year'       => $year,
            'amount'            => $amt,
            'amount_paid'       => 0.00,
            'status'            => ($isExempt || $amt <= 0) ? 'exempt' : 'unpaid',
            'notes'             => $notes ?: (($isExempt || $amt <= 0) ? '[BEBAS EVENT]' : null),
            'due_date'          => $config->due_date_specific?->toDateString(),
            'created_by'        => $createdByUserId,
        ]);
    }
}



