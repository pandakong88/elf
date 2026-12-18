<?php

namespace App\Modules\Keuangan\Services;

use App\Modules\Core\Models\LandingPageContent;
use App\Modules\Core\Models\Person;
use App\Modules\Keuangan\Models\Bill;
use App\Modules\Keuangan\Models\BillingConfiguration;
use App\Modules\Keuangan\Models\BillingNotice;
use App\Modules\Keuangan\Models\BillingNoticeBatch;
use App\Modules\Keuangan\Models\EventBillItem;
use App\Modules\Keuangan\Models\ManualTransferSubmission;
use App\Modules\Keuangan\Models\SantriLoan;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BillingNoticeService
{
    public const SHORT_MONTHS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agt',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    public const FULL_MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function __construct(
        private BillingService $billingService,
        private MajekService $majekService,
    ) {}

    /**
     * Ambil default redaksi surat & informasi kop resmi Al-Fithroh (plus TTD tersimpan).
     */
    public function defaultLetterConfig(?string $genderScope = null): array
    {
        $contents = LandingPageContent::all()->pluck('value', 'key')->toArray();

        $now = now();
        $monthNum = str_pad((string) $now->format('m'), 2, '0', STR_PAD_LEFT);
        $nextSeq = BillingNoticeBatch::withTrashed()
            ->whereYear('created_at', $now->year)
            ->count() + 1;
        $seqStr = str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);

        $scopeSuffix = match ($genderScope) {
            'L' => 'ALF-BEND-PA',
            'P' => 'ALF-BEND-PI',
            default => 'ALF-BEND',
        };

        $defaultSignatoryTitle = $contents['notice_primary_sig_title']
            ?? match ($genderScope) {
                'L' => 'Bendahara Putra',
                'P' => 'Bendahara Putri',
                default => 'Bendahara',
            };

        $defaultSignatoryName = $contents['notice_primary_sig_name']
            ?? (auth()->user()?->name ?? 'Bendahara Pondok');

        $defaultSecondaryTitle = $contents['notice_secondary_sig_title'] ?? 'Ketua/Lurah';
        $defaultSecondaryName  = $contents['notice_secondary_sig_name'] ?? '';

        return [
            'title'                     => 'Pemberitahuan Administrasi Akhirussanah ' . $now->year . '/' . ($now->year + 1),
            'letter_number'             => "{$monthNum}.{$seqStr}/{$scopeSuffix}/{$monthNum}/{$now->year}",
            'letter_date'               => $now->toDateString(),
            'due_date'                  => $now->copy()->addDays(21)->toDateString(),
            'subject'                   => 'Pemberitahuan',
            'institution_subtitle'      => \App\Support\KopResmiAlFithroh::SUBTITLE,
            'institution_name'          => \App\Support\KopResmiAlFithroh::NAME,
            'institution_address'       => $contents['notice_kop_address']
                ?? \App\Support\KopResmiAlFithroh::addressForUnit($genderScope),
            'opening_text'              => "Diberitahukan kepada Bapak/Ibu Orang Tua/Wali Santri Pondok Pesantren Putra-Putri Al-Fithroh, sehubungan dengan akan dilaksanakannya Akhirussanah dan tutup buku administrasi tahun ajaran ini, kami mohon kesediaan Bapak/Ibu untuk melunasi seluruh administrasi santri hingga bulan {bulan_target}.\n\nAdapun rincian administrasi santri bernama {nama_santri} adalah sebagai berikut;",
            'closing_text'              => "Demikian surat pemberitahuan ini kami sampaikan, atas perhatian dan kerja samanya kami ucapkan terima kasih.",
            'payment_notes'             => "Pembayaran dapat dilakukan melalui Kasir Bendahara Pondok, transfer rekening resmi, atau langsung melalui Portal Wali dengan memindai QR Code di samping.",
            'table_note'                => '',
            'show_payment_box'          => true,
            'show_qr_code'              => true,
            'show_cutoff_note'          => true,
            'signatory_city'            => \App\Support\KopResmiAlFithroh::CITY,
            'signatory_title'           => $defaultSignatoryTitle,
            'signatory_name'            => $defaultSignatoryName,
            'secondary_signatory_title' => $defaultSecondaryTitle,
            'secondary_signatory_name'  => $defaultSecondaryName,
            'primary_signature_path'    => $contents['notice_primary_sig_path'] ?? null,
            'secondary_signature_path'  => $contents['notice_secondary_sig_path'] ?? null,
        ];
    }

    /**
     * Simpan preferensi TTD & penandatangan default secara permanen di LandingPageContent.
     */
    public function saveSignaturePreference(string $key, ?string $value): void
    {
        if ($value === null || $value === '') {
            LandingPageContent::where('key', $key)->delete();
            return;
        }

        LandingPageContent::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'type' => 'text', 'section' => 'surat_tagihan', 'title' => $key]
        );
    }

    /**
     * Ganti placeholder dinamis ({nama_santri}, {bulan_target}, {komplek}, {kamar}, {kelas}, {nis}) dalam teks surat.
     */
    public static function renderPlaceholders(string $text, BillingNotice $notice, BillingNoticeBatch $batch): string
    {
        $replacements = [
            '{nama_santri}'  => strtoupper((string) $notice->santri_name),
            '{bulan_target}' => $batch->target_period_label,
            '{bulan_cutoff}' => $batch->cutoff_period_label,
            '{komplek}'      => (string) ($notice->dormitory_name ?: '-'),
            '{kamar}'        => (string) ($notice->room_name ?: '-'),
            '{kelas}'        => (string) ($notice->kelas_name ?: '-'),
            '{nis}'          => (string) ($notice->santri_nis ?: '-'),
        ];

        return strtr($text, $replacements);
    }

    /**
     * Generate QR Code data URI (PNG via GD, fallback SVG) untuk scan cepat ke Portal Wali.
     */
    public static function generateQrDataUri(string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        try {
            $usePng = extension_loaded('gd');
            $options = new QROptions([
                'outputInterface' => $usePng ? QRGdImagePNG::class : QRMarkupSVG::class,
                'outputBase64'    => true,
                'scale'           => 4,
                'quietzoneSize'   => 1,
                'imageTransparent'=> false,
            ]);

            return (new QRCode($options))->render($url);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Ambil konfigurasi tagihan santri yang aktif (untuk checkbox pemilihan).
     */
    public function getSelectableConfigurations(): Collection
    {
        return BillingConfiguration::forSantri()
            ->active()
            ->orderByRaw("CASE
                WHEN type = 'syahriah_pondok' THEN 1
                WHEN type = 'kas_komplek' THEN 2
                WHEN type = 'syahriah_madrasah' THEN 3
                WHEN type = 'kebersihan' THEN 4
                WHEN type LIKE 'majek%' THEN 5
                ELSE 10 END")
            ->orderBy('label')
            ->get();
    }

    /**
     * Cek berapa bulan ke depan dari bulan berjalan menuju target, dan generate tagihan rutin yang belum terbit.
     */
    public function generateUpcomingBillsUpTo(
        array $configIds,
        int $targetMonth,
        int $targetYear,
        bool $includeMajek,
        string $createdByUserId,
        ?string $genderScope = null,
        bool $includeUpcomingSemester = false,
        ?string $dormitoryId = null
    ): array {
        $now = now();
        $start = Carbon::createFromDate((int) $now->format('Y'), (int) $now->format('m'), 1);
        $end = Carbon::createFromDate($targetYear, $targetMonth, 1);

        if ($end->lt($start)) {
            $end = $start->copy();
        }

        // Pengaman maksimal 12 bulan ke depan agar tidak keliru input tahun
        $maxEnd = $start->copy()->addMonths(12);
        if ($end->gt($maxEnd)) {
            $end = $maxEnd;
        }

        $configs = BillingConfiguration::forSantri()
            ->active()
            ->whereIn('id', $configIds)
            ->get();

        $totalGenerated = 0;
        $totalSkipped = 0;
        $processedSemesters = [];
        $processedYears = [];

        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $m = (int) $cursor->format('m');
            $y = (int) $cursor->format('Y');

            foreach ($configs as $config) {
                $interval = $config->interval ?? 'monthly';

                if (in_array($interval, ['once', 'insidental', 'event', 'sekali'])) {
                    continue;
                }

                if ($interval === 'monthly') {
                    $res = $this->billingService->generateBillsFromConfig($config->id, $m, $y, $createdByUserId, null, null, $genderScope, $dormitoryId);
                    $totalGenerated += (int) ($res['generated'] ?? 0);
                    $totalSkipped += (int) ($res['skipped'] ?? 0);
                } elseif (in_array($interval, ['biweekly', '2x_monthly'])) {
                    foreach ([1, 2] as $sub) {
                        $res = $this->billingService->generateBillsFromConfig($config->id, $m, $y, $createdByUserId, $sub, null, $genderScope, $dormitoryId);
                        $totalGenerated += (int) ($res['generated'] ?? 0);
                        $totalSkipped += (int) ($res['skipped'] ?? 0);
                    }
                } elseif (in_array($interval, ['semester', '2x_yearly'])) {
                    // Pengaman akhir tahun ajaran: jangan terbitkan semester baru kecuali sengaja diaktifkan
                    if (!$includeUpcomingSemester) {
                        continue;
                    }
                    $sem = $m <= 6 ? 1 : 2;
                    $semKey = "{$config->id}:{$y}:{$sem}";
                    if (!isset($processedSemesters[$semKey])) {
                        $processedSemesters[$semKey] = true;
                        $semMonth = $sem === 1 ? 1 : 7;
                        $res = $this->billingService->generateBillsFromConfig($config->id, $semMonth, $y, $createdByUserId, $sem, null, $genderScope, $dormitoryId);
                        $totalGenerated += (int) ($res['generated'] ?? 0);
                        $totalSkipped += (int) ($res['skipped'] ?? 0);
                    }
                } elseif ($interval === 'yearly') {
                    // Pengaman akhir tahun ajaran: jangan terbitkan tagihan tahunan baru kecuali sengaja diaktifkan
                    if (!$includeUpcomingSemester) {
                        continue;
                    }
                    $yearKey = "{$config->id}:{$y}";
                    if (!isset($processedYears[$yearKey])) {
                        $processedYears[$yearKey] = true;
                        $res = $this->billingService->generateBillsFromConfig($config->id, 1, $y, $createdByUserId, null, null, $genderScope, $dormitoryId);
                        $totalGenerated += (int) ($res['generated'] ?? 0);
                        $totalSkipped += (int) ($res['skipped'] ?? 0);
                    }
                }
            }

            // Generate tagihan majek khusus santri yang memang sudah terdaftar di bulan tersebut
            if ($includeMajek) {
                $majekRes = $this->majekService->generateMajekBills($m, $y, $createdByUserId, $genderScope, $dormitoryId);
                $totalGenerated += (int) ($majekRes['generated'] ?? 0);
            }

            $cursor->addMonth();
        }

        return [
            'generated' => $totalGenerated,
            'skipped'   => $totalSkipped,
            'months'    => $start->diffInMonths($end) + 1,
        ];
    }

    /**
     * Hitung preview untuk 1 santri tertentu (digunakan modal intip rincian agar state Livewire ringan).
     */
    public function previewSingleCandidate(string $personId, array $options): ?array
    {
        $options['only_person_id'] = $personId;
        $options['min_total'] = 0;
        return $this->previewCandidates($options)->first();
    }

    /**
     * Hitung preview seluruh kandidat santri aktif beserta ringkasan Bagian A (Tunggakan) & Bagian B (Mendatang).
     */
    public function previewCandidates(array $options): Collection
    {
        $cutoffMonth = (int) ($options['cutoff_month'] ?? now()->format('m'));
        $cutoffYear  = (int) ($options['cutoff_year'] ?? now()->format('Y'));
        $targetMonth = (int) ($options['target_period_month'] ?? $cutoffMonth);
        $targetYear  = (int) ($options['target_period_year'] ?? $cutoffYear);

        // Pengaman: target periode tidak boleh lebih kecil dari bulan berjalan (cutoff)
        if (($targetYear * 100 + $targetMonth) < ($cutoffYear * 100 + $cutoffMonth)) {
            $targetMonth = $cutoffMonth;
            $targetYear  = $cutoffYear;
        }

        $onlyPersonId             = $options['only_person_id'] ?? null;
        $genderScope              = $options['gender_scope'] ?? null;
        $dormitoryId              = $options['dormitory_id'] ?? null;
        $kelasId                  = $options['kelas_id'] ?? null;
        $search                   = trim((string) ($options['search'] ?? ''));
        $minTotal                 = (float) ($options['min_total'] ?? 1);
        $includedConfigIds        = array_values(array_filter((array) ($options['included_config_ids'] ?? [])));
        $includeEventBills        = (bool) ($options['include_event_bills'] ?? true);
        $includeMajek             = (bool) ($options['include_majek'] ?? true);
        $includeLoans             = (bool) ($options['include_loans'] ?? true);
        $includePrivateLoans      = (bool) ($options['include_private_loans'] ?? false);
        $includeUnconfiguredBills = (bool) ($options['include_unconfigured_bills'] ?? true);
        $includeUpcomingSemester  = (bool) ($options['include_upcoming_semester'] ?? false);

        // 1. Ambil santri aktif sesuai filter
        $santriQuery = Person::with([
            'santriProfile',
            'activeRoomAssignment.room.dormitory',
            'activeMadrasahEnrollment.kelas',
        ])
        ->whereHas('activeRoles', function ($q) {
            $q->where('role_type', 'santri')
              ->where('enrollment_status', 'aktif');
        })
        ->when($onlyPersonId, fn($q, $pid) => $q->where('id', $pid))
        ->when($genderScope, fn($q, $g) => $q->where('gender', $g))
        ->when($dormitoryId, function ($q, $dId) {
            $q->whereHas('activeRoomAssignment.room', fn($rq) => $rq->where('dormitory_id', $dId));
        })
        ->when($kelasId, function ($q, $kId) {
            $q->whereHas('activeMadrasahEnrollment', fn($eq) => $eq->where('kelas_id', $kId));
        })
        ->when($search !== '', function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%");
        });

        $santriList = $santriQuery->get();
        if ($santriList->isEmpty()) {
            return collect();
        }

        $personIds = $santriList->pluck('id')->all();

        // 2. Tarik seluruh Bill belum lunas untuk santri terpilih (hindari double-count parent cicilan)
        $billsByPerson = Bill::with('config')
            ->whereIn('person_id', $personIds)
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('bill_type', '!=', 'syahriah_pengurus')
            ->whereDoesntHave('installments')
            ->get()
            ->groupBy('person_id');

        // 3. Tarik EventBillItem belum lunas jika dicentang
        $eventsByPerson = $includeEventBills
            ? EventBillItem::with('eventBill')
                ->whereIn('person_id', $personIds)
                ->where('status', 'unpaid')
                ->get()
                ->groupBy('person_id')
            : collect();

        // 4. Tarik SantriLoan belum lunas yang BELUM tersinkron ke tabel bills (bill_id IS NULL)
        // Privasi: secara default HANYA ambil yang is_visible_to_guardian = true.
        // Pinjaman privat (is_visible_to_guardian = false) HANYA disertakan jika include_private_loans = true.
        $loansByPerson = $includeLoans
            ? SantriLoan::whereIn('person_id', $personIds)
                ->whereIn('status', ['unpaid', 'partial'])
                ->whereNull('bill_id')
                ->when(!$includePrivateLoans, fn($q) => $q->where('is_visible_to_guardian', true))
                ->get()
                ->groupBy('person_id')
            : collect();

        // 5. Deteksi pengajuan transfer manual yang masih PENDING verifikasi bendahara
        $pendingTransfersByPerson = ManualTransferSubmission::whereIn('person_id', $personIds)
            ->where('status', 'pending')
            ->get()
            ->groupBy('person_id');

        // 6. Tarik tagihan berstatus PAID untuk menghitung kolom "Terakhir Membayar" per jenis iuran
        $paidBills = Bill::with('config')
            ->whereIn('person_id', $personIds)
            ->where('status', 'paid')
            ->where('bill_type', '!=', 'syahriah_pengurus')
            ->whereDoesntHave('installments')
            ->get();

        $lastPaidMap = []; // [person_id][group_key] => ['score' => int, 'label' => string]
        foreach ($paidBills as $pb) {
            $gKey = $this->billGroupKey($pb);
            $score = ((int) ($pb->period_year ?? 0)) * 10000 + ((int) ($pb->period_month ?? 0)) * 100 + ((int) ($pb->period_sub ?? 0));
            $existing = $lastPaidMap[$pb->person_id][$gKey] ?? null;
            if (!$existing || $score > $existing['score']) {
                $lastPaidMap[$pb->person_id][$gKey] = [
                    'score' => $score,
                    'label' => $this->formatLastPaidLabel($pb),
                ];
            }
        }

        $results = collect();

        foreach ($santriList as $santri) {
            $arrearsRaw = [];
            $upcomingRaw = [];
            $sourceBillIds = [];
            $sourceEventItemIds = [];
            $sourceLoanIds = [];

            // --- A. Proses tabel bills ---
            foreach ($billsByPerson->get($santri->id, collect()) as $bill) {
                if ($bill->isPengurusBill()) {
                    continue;
                }

                $remaining = max(0, (float) $bill->amount - (float) $bill->amount_paid);
                if ($remaining <= 0) {
                    continue;
                }

                if (!$this->shouldIncludeBill($bill, $includedConfigIds, $includeMajek, $includeLoans, $includeUnconfiguredBills)) {
                    continue;
                }

                $bucket = $this->classifyBillForNotice($bill, $cutoffMonth, $cutoffYear, $targetMonth, $targetYear, $includeUpcomingSemester);
                if ($bucket === 'exclude') {
                    continue;
                }

                $sourceBillIds[] = $bill->id;

                $entry = [
                    'group_key'    => $this->billGroupKey($bill),
                    'label'        => $this->billDisplayLabel($bill),
                    'unit_tariff'  => $this->isMonthlyBill($bill) ? (float) ($bill->config?->amount ?? $bill->amount) : null,
                    'priority'     => $this->billPriority($bill->bill_type),
                    'period_year'  => $bill->period_year,
                    'period_month' => $bill->period_month,
                    'period_label' => $bill->period_formatted,
                    'is_monthly'   => $this->isMonthlyBill($bill),
                    'is_partial'   => ((float) $bill->amount_paid > 0),
                    'amount'       => $remaining,
                ];

                if ($bucket === 'upcoming') {
                    $upcomingRaw[] = $entry;
                } else {
                    $arrearsRaw[] = $entry;
                }
            }

            // --- B. Proses tabel event_bill_items ---
            foreach ($eventsByPerson->get($santri->id, collect()) as $eventItem) {
                $amount = max(0, (float) $eventItem->final_amount);
                if ($amount <= 0) {
                    continue;
                }

                $sourceEventItemIds[] = $eventItem->id;
                $eventName = $eventItem->eventBill?->event_name ?: 'Iuran Kegiatan';
                $eventDate = $eventItem->eventBill?->event_date
                    ? Carbon::parse($eventItem->eventBill->event_date)->locale('id')->translatedFormat('M Y')
                    : 'Kegiatan';

                $arrearsRaw[] = [
                    'group_key'    => 'event_bill:' . ($eventItem->event_bill_id ?? $eventItem->id),
                    'label'        => $eventName,
                    'priority'     => 70,
                    'period_year'  => $eventItem->eventBill?->event_date ? (int) Carbon::parse($eventItem->eventBill->event_date)->format('Y') : null,
                    'period_month' => $eventItem->eventBill?->event_date ? (int) Carbon::parse($eventItem->eventBill->event_date)->format('m') : null,
                    'period_label' => $eventDate,
                    'is_monthly'   => false,
                    'is_partial'   => false,
                    'amount'       => $amount,
                ];
            }

            // --- C. Proses tabel santri_loans (yang tidak tersinkron ke bills) ---
            foreach ($loansByPerson->get($santri->id, collect()) as $loan) {
                $remaining = max(0, (float) $loan->amount - (float) $loan->amount_paid);
                if ($remaining <= 0) {
                    continue;
                }

                $sourceLoanIds[] = $loan->id;
                $reason = $loan->reason ? Str::limit($loan->reason, 35) : 'Dana Talangan';
                $dateFmt = $loan->borrowed_at ? Carbon::parse($loan->borrowed_at)->locale('id')->translatedFormat('d M Y') : '';

                $arrearsRaw[] = [
                    'group_key'    => 'pinjaman_santri',
                    'label'        => 'Pinjaman Santri',
                    'priority'     => 80,
                    'period_year'  => $loan->borrowed_at ? (int) Carbon::parse($loan->borrowed_at)->format('Y') : null,
                    'period_month' => $loan->borrowed_at ? (int) Carbon::parse($loan->borrowed_at)->format('m') : null,
                    'period_label' => trim($reason . ($dateFmt ? " ({$dateFmt})" : '')),
                    'is_monthly'   => false,
                    'is_partial'   => ((float) $loan->amount_paid > 0),
                    'amount'       => $remaining,
                ];
            }

            $personLastPaid = $lastPaidMap[$santri->id] ?? [];
            $arrearsSummary = $this->summarizeEntries($arrearsRaw, $personLastPaid, false);
            $upcomingSummary = $this->summarizeEntries($upcomingRaw, $personLastPaid, true);

            $arrearsTotal = round(collect($arrearsSummary)->sum('amount'), 2);
            $upcomingTotal = round(collect($upcomingSummary)->sum('amount'), 2);
            $grandTotal = round($arrearsTotal + $upcomingTotal, 2);

            if ($grandTotal < $minTotal) {
                continue;
            }

            $roomAssign = $santri->activeRoomAssignment;
            $dormitory = $roomAssign?->room?->dormitory;
            $kelas = $santri->activeMadrasahEnrollment?->kelas;
            $profile = $santri->santriProfile;

            $guardianName = $profile?->father_name ?: ($profile?->mother_name ?: null);
            $guardianPhone = $profile?->father_phone ?: ($profile?->mother_phone ?: ($santri->phone ?: null));

            $pendingSubs = $pendingTransfersByPerson->get($santri->id, collect());
            $pendingTransferCount = $pendingSubs->count();
            $pendingTransferAmount = round((float) $pendingSubs->sum('total_transfer_amount'), 2);

            $results->push([
                'person_id'               => $santri->id,
                'santri_name'             => $santri->name,
                'santri_nis'              => $santri->nis,
                'santri_gender'           => $santri->gender,
                'dormitory_id'            => $dormitory?->id,
                'dormitory_name'          => $dormitory?->name ?? 'Tanpa Komplek',
                'room_name'               => $roomAssign?->room?->name ?? '-',
                'kelas_name'              => $kelas?->name ?? '-',
                'guardian_name'           => $guardianName,
                'guardian_phone'          => $guardianPhone,
                'arrears_total'           => $arrearsTotal,
                'upcoming_total'          => $upcomingTotal,
                'grand_total'             => $grandTotal,
                'arrears_summary'         => $arrearsSummary,
                'upcoming_summary'        => $upcomingSummary,
                'source_bill_ids'         => array_values(array_unique($sourceBillIds)),
                'source_event_item_ids'   => array_values(array_unique($sourceEventItemIds)),
                'source_loan_ids'         => array_values(array_unique($sourceLoanIds)),
                'pending_transfer_count'  => $pendingTransferCount,
                'pending_transfer_amount' => $pendingTransferAmount,
            ]);
        }

        // Urutkan rapi: Komplek -> Kamar -> Nama Santri agar gampang dibagikan saat cetak batch
        return $results->sort(function ($a, $b) {
            return [$a['dormitory_name'], $a['room_name'], $a['santri_name']]
                <=> [$b['dormitory_name'], $b['room_name'], $b['santri_name']];
        })->values();
    }

    /**
     * Simpan gelombang surat & arsip snapshot seluruh santri terpilih ke database.
     */
    public function createBatchAndSnapshot(
        array $batchData,
        Collection $candidates,
        array $selectedPersonIds,
        string $createdByUserId
    ): BillingNoticeBatch {
        $selectedSet = array_flip(array_map('strval', $selectedPersonIds));
        $chosen = $candidates->filter(fn($c) => isset($selectedSet[(string) $c['person_id']]))->values();

        if ($chosen->isEmpty()) {
            throw new \InvalidArgumentException('Minimal pilih 1 santri untuk menerbitkan arsip surat tagihan.');
        }

        $cmsContents = LandingPageContent::all()->pluck('value', 'key')->toArray();

        return DB::transaction(function () use ($batchData, $chosen, $createdByUserId, $cmsContents) {
            $cutoffAt = now();

            $batch = BillingNoticeBatch::create([
                'title'                      => $batchData['title'],
                'letter_number'              => $batchData['letter_number'],
                'letter_date'                => $batchData['letter_date'],
                'due_date'                   => !empty($batchData['due_date']) ? $batchData['due_date'] : null,
                'subject'                    => $batchData['subject'],
                'target_period_month'        => (int) $batchData['target_period_month'],
                'target_period_year'         => (int) $batchData['target_period_year'],
                'cutoff_month'               => (int) $batchData['cutoff_month'],
                'cutoff_year'                => (int) $batchData['cutoff_year'],
                'cutoff_at'                  => $cutoffAt,
                'gender_scope'               => $batchData['gender_scope'] ?? null,
                'included_config_ids'        => $batchData['included_config_ids'] ?? [],
                'include_event_bills'        => (bool) ($batchData['include_event_bills'] ?? true),
                'include_majek'              => (bool) ($batchData['include_majek'] ?? true),
                'include_loans'              => (bool) ($batchData['include_loans'] ?? true),
                'include_unconfigured_bills' => (bool) ($batchData['include_unconfigured_bills'] ?? true),
                'institution_name'           => $batchData['institution_name'],
                'institution_subtitle'       => $batchData['institution_subtitle'] ?? null,
                'institution_address'        => $batchData['institution_address'] ?? null,
                'opening_text'               => $batchData['opening_text'],
                'closing_text'               => $batchData['closing_text'],
                'payment_notes'              => $batchData['payment_notes'] ?? null,
                'table_note'                 => $batchData['table_note'] ?? null,
                'show_payment_box'           => (bool) ($batchData['show_payment_box'] ?? true),
                'show_qr_code'               => (bool) ($batchData['show_qr_code'] ?? true),
                'show_cutoff_note'           => (bool) ($batchData['show_cutoff_note'] ?? true),
                'signatory_city'             => $batchData['signatory_city'] ?? 'Bantul',
                'signatory_title'            => $batchData['signatory_title'] ?? 'Bendahara',
                'signatory_name'             => $batchData['signatory_name'] ?? 'Bendahara',
                'secondary_signatory_title'  => $batchData['secondary_signatory_title'] ?? null,
                'secondary_signatory_name'   => $batchData['secondary_signatory_name'] ?? null,
                'primary_signature_path'     => $batchData['primary_signature_path'] ?? null,
                'secondary_signature_path'   => $batchData['secondary_signature_path'] ?? null,
                'total_recipients'           => $chosen->count(),
                'total_arrears_amount'       => round($chosen->sum('arrears_total'), 2),
                'total_upcoming_amount'      => round($chosen->sum('upcoming_total'), 2),
                'total_grand_amount'         => round($chosen->sum('grand_total'), 2),
                'created_by'                 => $createdByUserId,
            ]);

            foreach ($chosen as $item) {
                $isPutri = strtoupper((string) ($item['santri_gender'] ?? '')) === 'P';

                BillingNotice::create([
                    'batch_id'              => $batch->id,
                    'person_id'             => $item['person_id'],
                    'santri_name'           => $item['santri_name'],
                    'santri_nis'            => $item['santri_nis'],
                    'santri_gender'         => $item['santri_gender'],
                    'dormitory_id'          => $item['dormitory_id'],
                    'dormitory_name'        => $item['dormitory_name'],
                    'room_name'             => $item['room_name'],
                    'kelas_name'            => $item['kelas_name'],
                    'guardian_name'         => $item['guardian_name'],
                    'guardian_phone'        => $item['guardian_phone'],
                    'arrears_total'         => $item['arrears_total'],
                    'upcoming_total'        => $item['upcoming_total'],
                    'grand_total'           => $item['grand_total'],
                    'arrears_summary'       => $item['arrears_summary'],
                    'upcoming_summary'      => $item['upcoming_summary'],
                    'source_bill_ids'       => $item['source_bill_ids'],
                    'source_event_item_ids' => $item['source_event_item_ids'],
                    'source_loan_ids'       => $item['source_loan_ids'],
                    'payment_info'          => $this->resolvePaymentInfo($cmsContents, $isPutri),
                ]);
            }

            return $batch;
        });
    }

    /**
     * Hitung realisasi pelunasan live untuk seluruh notice dalam satu batch (bebas N+1 query).
     */
    public function computeBatchRealization(BillingNoticeBatch $batch): array
    {
        $notices = $batch->relationLoaded('notices')
            ? $batch->notices
            : $batch->notices()->get();

        $allBillIds = [];
        $allEventIds = [];
        $allLoanIds = [];

        foreach ($notices as $notice) {
            foreach ((array) ($notice->source_bill_ids ?? []) as $id) {
                $allBillIds[$id] = true;
            }
            foreach ((array) ($notice->source_event_item_ids ?? []) as $id) {
                $allEventIds[$id] = true;
            }
            foreach ((array) ($notice->source_loan_ids ?? []) as $id) {
                $allLoanIds[$id] = true;
            }
        }

        $billsMap = !empty($allBillIds)
            ? Bill::whereIn('id', array_keys($allBillIds))->get()->keyBy('id')
            : collect();

        $eventsMap = !empty($allEventIds)
            ? EventBillItem::whereIn('id', array_keys($allEventIds))->get()->keyBy('id')
            : collect();

        $loansMap = !empty($allLoanIds)
            ? SantriLoan::whereIn('id', array_keys($allLoanIds))->get()->keyBy('id')
            : collect();

        $perNotice = [];
        $settledCount = 0;
        $partialCount = 0;
        $unpaidCount = 0;
        $totalSnapshot = 0.0;
        $totalRemaining = 0.0;
        $totalCollected = 0.0;

        foreach ($notices as $notice) {
            $remaining = 0.0;

            foreach ((array) ($notice->source_bill_ids ?? []) as $billId) {
                $b = $billsMap->get($billId);
                if ($b && in_array($b->status, ['unpaid', 'partial'])) {
                    $remaining += max(0, (float) $b->amount - (float) $b->amount_paid);
                }
            }

            foreach ((array) ($notice->source_event_item_ids ?? []) as $evId) {
                $ev = $eventsMap->get($evId);
                if ($ev && $ev->status === 'unpaid') {
                    $remaining += max(0, (float) $ev->final_amount);
                }
            }

            foreach ((array) ($notice->source_loan_ids ?? []) as $loanId) {
                $ln = $loansMap->get($loanId);
                if ($ln && in_array($ln->status, ['unpaid', 'partial'])) {
                    $remaining += max(0, (float) $ln->amount - (float) $ln->amount_paid);
                }
            }

            $snapshot = (float) $notice->grand_total;
            $remaining = round(min($snapshot, $remaining), 2);
            $paid = round(max(0, $snapshot - $remaining), 2);

            if ($remaining <= 0) {
                $status = 'settled';
                $settledCount++;
            } elseif ($paid > 0) {
                $status = 'partial';
                $partialCount++;
            } else {
                $status = 'unpaid';
                $unpaidCount++;
            }

            $totalSnapshot += $snapshot;
            $totalRemaining += $remaining;
            $totalCollected += $paid;

            $perNotice[$notice->id] = [
                'snapshot'  => $snapshot,
                'paid'      => $paid,
                'remaining' => $remaining,
                'status'    => $status,
                'percent'   => $snapshot > 0 ? (int) round(($paid / $snapshot) * 100) : 100,
            ];
        }

        return [
            'per_notice'      => $perNotice,
            'total_recipients'=> $notices->count(),
            'settled_count'   => $settledCount,
            'partial_count'   => $partialCount,
            'unpaid_count'    => $unpaidCount,
            'total_snapshot'  => round($totalSnapshot, 2),
            'total_collected' => round($totalCollected, 2),
            'total_remaining' => round($totalRemaining, 2),
            'percent'         => $totalSnapshot > 0 ? (int) round(($totalCollected / $totalSnapshot) * 100) : 0,
        ];
    }

    /**
     * Buat URL direct WhatsApp (wa.me) untuk kirim pemberitahuan manual per santri (gratis & anti-blokir).
     */
    public function buildDirectWaUrl(BillingNotice $notice): ?string
    {
        $phone = $notice->guardian_phone;
        if (empty($phone)) {
            return null;
        }

        $wa = app(WhatsAppService::class);
        $formatted = $wa->formatPhoneNumber($phone);
        if (empty($formatted)) {
            return null;
        }

        $batch = $notice->batch;
        $portalUrl = route('portal-wali.dashboard', $notice->person_id) . '?show_future=1';
        $totalFmt = number_format((float) $notice->grand_total, 0, ',', '.');
        $arrearsFmt = number_format((float) $notice->arrears_total, 0, ',', '.');
        $upcomingFmt = number_format((float) $notice->upcoming_total, 0, ',', '.');
        $targetLabel = $batch?->target_period_label ?? '';
        $dueLabel = $batch?->due_date ? $batch->due_date->locale('id')->translatedFormat('d F Y') : null;

        $lines = [
            "Assalamu'alaikum Warahmatullahi Wabarakatuh.",
            "",
            "Yth. Bapak/Ibu Wali Santri dari ananda *{$notice->santri_name}* ({$notice->location_label}).",
            "",
            "Bersama ini kami sampaikan pemberitahuan penyelesaian administrasi akhir tahun ajaran ({$batch?->title}) hingga periode *{$targetLabel}*:",
        ];

        if ((float) $notice->arrears_total > 0) {
            $lines[] = "• Kekurangan s.d. {$batch?->cutoff_period_label}: *Rp {$arrearsFmt}*";
        } else {
            $lines[] = "• Kekurangan s.d. {$batch?->cutoff_period_label}: *Alhamdulillah Lunas (Rp 0)*";
        }

        if ((float) $notice->upcoming_total > 0) {
            $lines[] = "• Kewajiban lanjutan s.d. {$targetLabel}: *Rp {$upcomingFmt}*";
        }

        $lines[] = "• *Total Penyelesaian: Rp {$totalFmt}*";

        if ($dueLabel) {
            $lines[] = "• Batas waktu pelunasan: *{$dueLabel}*";
        }

        $lines[] = "";
        $lines[] = "Cek rincian tagihan secara real-time & cara pembayaran melalui Portal Wali:";
        $lines[] = $portalUrl;
        $lines[] = "";
        $lines[] = "_Apabila Bapak/Ibu telah melakukan pembayaran setelah surat ini diterbitkan, mohon abaikan pesan ini atau lakukan konfirmasi ke bendahara. Jazakumullahu khairan katsiran._";
        $lines[] = "— *{$batch?->signatory_title} {$batch?->institution_name}*";

        return "https://wa.me/{$formatted}?text=" . rawurlencode(implode("\n", $lines));
    }

    /**
     * Terbilang rupiah dalam Bahasa Indonesia formal.
     */
    public static function terbilang(float|int $number): string
    {
        $n = (int) round(abs($number));
        if ($n === 0) {
            return 'Nol Rupiah';
        }

        return trim(self::terbilangCore($n)) . ' Rupiah';
    }

    private static function terbilangCore(int $n): string
    {
        $words = [
            '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima',
            'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas',
        ];

        if ($n < 12) {
            return $words[$n];
        }
        if ($n < 20) {
            return $words[$n - 10] . ' Belas';
        }
        if ($n < 100) {
            return trim($words[intdiv($n, 10)] . ' Puluh ' . self::terbilangCore($n % 10));
        }
        if ($n < 200) {
            return trim('Seratus ' . self::terbilangCore($n - 100));
        }
        if ($n < 1000) {
            return trim($words[intdiv($n, 100)] . ' Ratus ' . self::terbilangCore($n % 100));
        }
        if ($n < 2000) {
            return trim('Seribu ' . self::terbilangCore($n - 1000));
        }
        if ($n < 1000000) {
            return trim(self::terbilangCore(intdiv($n, 1000)) . ' Ribu ' . self::terbilangCore($n % 1000));
        }
        if ($n < 1000000000) {
            return trim(self::terbilangCore(intdiv($n, 1000000)) . ' Juta ' . self::terbilangCore($n % 1000000));
        }
        if ($n < 1000000000000) {
            return trim(self::terbilangCore(intdiv($n, 1000000000)) . ' Miliar ' . self::terbilangCore($n % 1000000000));
        }

        return (string) $n;
    }

    private function shouldIncludeBill(
        Bill $bill,
        array $includedConfigIds,
        bool $includeMajek,
        bool $includeLoans,
        bool $includeUnconfiguredBills
    ): bool {
        if ($bill->bill_type === 'pinjaman') {
            return $includeLoans;
        }

        if (in_array($bill->bill_type, ['majek_pagi', 'majek_sore'])) {
            return $includeMajek;
        }

        if ($bill->billing_config_id) {
            return in_array((string) $bill->billing_config_id, array_map('strval', $includedConfigIds), true);
        }

        return $includeUnconfiguredBills;
    }

    /**
     * Tentukan apakah bill masuk 'arrears' (Bagian A), 'upcoming' (Bagian B), atau 'exclude' (lewat target).
     */
    private function classifyBillForNotice(
        Bill $bill,
        int $cutoffMonth,
        int $cutoffYear,
        int $targetMonth,
        int $targetYear,
        bool $includeUpcomingSemester = false
    ): string {
        $interval = $bill->config?->interval ?? '';
        $isNonPeriodic = in_array($interval, ['once', 'insidental', 'event', 'sekali'])
            || in_array($bill->bill_type, ['kitab', 'pendaftaran', 'event_iuran', 'pinjaman']);

        if ($isNonPeriodic) {
            return 'arrears';
        }

        $bYear = (int) ($bill->period_year ?? $cutoffYear);
        $bMonth = (int) ($bill->period_month ?? 0);

        if (in_array($interval, ['semester', '2x_yearly']) || in_array($bill->bill_type, ['syahriah_madrasah', 'kebersihan'])) {
            $billSem = $bill->period_sub ?: (($bMonth === 2 || $bMonth >= 7) ? 2 : 1);
            $cutoffSem = $cutoffMonth <= 6 ? 1 : 2;
            $targetSem = $targetMonth <= 6 ? 1 : 2;

            $billScore = $bYear * 10 + $billSem;
            $cutoffScore = $cutoffYear * 10 + $cutoffSem;
            $targetScore = $targetYear * 10 + $targetSem;

            if ($billScore > $cutoffScore) {
                if (!$includeUpcomingSemester || $billScore > $targetScore) {
                    return 'exclude';
                }
                return 'upcoming';
            }
            return 'arrears';
        }

        if ($interval === 'yearly') {
            if ($bYear > $cutoffYear) {
                if (!$includeUpcomingSemester || $bYear > $targetYear) {
                    return 'exclude';
                }
                return 'upcoming';
            }
            return 'arrears';
        }

        // Bulanan & sub-bulanan (default)
        if ($bMonth <= 0) {
            return $bYear > $targetYear ? 'exclude' : ($bYear > $cutoffYear ? 'upcoming' : 'arrears');
        }

        $billScore = $bYear * 100 + $bMonth;
        $cutoffScore = $cutoffYear * 100 + $cutoffMonth;
        $targetScore = $targetYear * 100 + $targetMonth;

        if ($billScore > $targetScore) {
            return 'exclude';
        }

        return $billScore > $cutoffScore ? 'upcoming' : 'arrears';
    }

    /**
     * Ringkas entry tagihan per jenis agar tabel di F4 selalu rapi dan muat 1 halaman.
     */
    private function summarizeEntries(array $entries, array $personLastPaid = [], bool $isUpcomingSection = false): array
    {
        if (empty($entries)) {
            return [];
        }

        $grouped = [];
        foreach ($entries as $entry) {
            $key = $entry['group_key'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'group_key'   => $key,
                    'label'       => $entry['label'],
                    'unit_tariff' => $entry['unit_tariff'] ?? null,
                    'priority'    => $entry['priority'],
                    'items'       => [],
                ];
            }
            $grouped[$key]['items'][] = $entry;
        }

        $summary = [];
        foreach ($grouped as $group) {
            $items = $group['items'];
            $count = count($items);
            $totalAmount = round(array_sum(array_column($items, 'amount')), 2);
            $hasPartial = in_array(true, array_column($items, 'is_partial'), true);
            $allMonthly = !in_array(false, array_column($items, 'is_monthly'), true);

            if ($allMonthly) {
                $periodDesc = $this->formatMonthlyRange($items);
            } else {
                $labels = array_values(array_unique(array_filter(array_column($items, 'period_label'))));
                if (count($labels) <= 3) {
                    $periodDesc = implode(', ', $labels);
                } else {
                    $periodDesc = implode(', ', array_slice($labels, 0, 2)) . ' (+' . (count($labels) - 2) . ' lainnya)';
                }
            }

            if ($hasPartial) {
                $periodDesc .= $periodDesc !== '' ? ' • sisa cicilan' : 'Sisa cicilan';
            }

            // Kolom "Periode Tagihan" menampilkan rentang bulan/periode secara sopan & jelas (tanpa kata "BELUM PERNAH")
            if ($allMonthly) {
                $compactRange = $this->formatMonthlyRangeCompact($items);
                $lastPaidLabel = strtoupper($compactRange !== '' ? $compactRange : '-');
                if ($hasPartial) {
                    $lastPaidLabel .= ' (Sisa)';
                }
            } else {
                $lastPaidLabel = $periodDesc !== '' ? $periodDesc : '-';
            }

            $countLabel = $allMonthly
                ? ($count . ' bln' . ($hasPartial ? '*' : ''))
                : ($count . ($hasPartial ? ' (cicilan)' : ''));

            $summary[] = [
                'label'           => $group['label'],
                'unit_tariff'     => $group['unit_tariff'],
                'last_paid_label' => $lastPaidLabel,
                'period_desc'     => $periodDesc !== '' ? $periodDesc : '-',
                'count'           => $count,
                'count_label'     => $countLabel,
                'amount'          => $totalAmount,
                'priority'        => $group['priority'],
            ];
        }

        usort($summary, fn($a, $b) => [$a['priority'], $a['label']] <=> [$b['priority'], $b['label']]);

        return array_map(fn($row) => [
            'label'           => $row['label'],
            'unit_tariff'     => $row['unit_tariff'],
            'last_paid_label' => $row['last_paid_label'],
            'period_desc'     => $row['period_desc'],
            'count'           => $row['count'],
            'count_label'     => $row['count_label'],
            'amount'          => $row['amount'],
        ], $summary);
    }

    private function formatLastPaidLabel(Bill $bill): string
    {
        if (!empty($bill->period_month) && !empty($bill->period_year) && isset(self::FULL_MONTHS[$bill->period_month])) {
            return strtoupper(self::FULL_MONTHS[$bill->period_month] . ' ' . $bill->period_year);
        }
        return strtoupper((string) ($bill->period_formatted ?: '-'));
    }

    private function formatMonthlyRangeCompact(array $items): string
    {
        $text = $this->formatMonthlyRange($items);
        return preg_replace('/\s*\(\d+\s*bln\)$/', '', $text) ?: $text;
    }

    /**
     * Format daftar bulan menjadi rentang ringkas: misal "Agt – Des 2026 (5 bln)" atau "Nov 2026 – Feb 2027 (4 bln)".
     */
    private function formatMonthlyRange(array $items): string
    {
        $ymList = [];
        foreach ($items as $item) {
            $y = (int) ($item['period_year'] ?? 0);
            $m = (int) ($item['period_month'] ?? 0);
            if ($y > 0 && $m >= 1 && $m <= 12) {
                $ymList[] = $y * 12 + ($m - 1);
            }
        }

        if (empty($ymList)) {
            return count($items) . ' periode';
        }

        $totalItems = count($items);
        $uniqueYm = array_values(array_unique($ymList));
        sort($uniqueYm);

        // Kelompokkan bulan-bulan yang berurutan menjadi segmen [start, end]
        $segments = [];
        $segStart = $uniqueYm[0];
        $segPrev = $uniqueYm[0];

        for ($i = 1; $i < count($uniqueYm); $i++) {
            if ($uniqueYm[$i] === $segPrev + 1) {
                $segPrev = $uniqueYm[$i];
            } else {
                $segments[] = [$segStart, $segPrev];
                $segStart = $uniqueYm[$i];
                $segPrev = $uniqueYm[$i];
            }
        }
        $segments[] = [$segStart, $segPrev];

        $parts = [];
        foreach ($segments as [$s, $e]) {
            $sY = intdiv($s, 12);
            $sM = ($s % 12) + 1;
            $eY = intdiv($e, 12);
            $eM = ($e % 12) + 1;

            if ($s === $e) {
                $parts[] = self::SHORT_MONTHS[$sM] . ' ' . $sY;
            } elseif ($sY === $eY) {
                $parts[] = self::SHORT_MONTHS[$sM] . ' – ' . self::SHORT_MONTHS[$eM] . ' ' . $eY;
            } else {
                $parts[] = self::SHORT_MONTHS[$sM] . ' ' . $sY . ' – ' . self::SHORT_MONTHS[$eM] . ' ' . $eY;
            }
        }

        $rangeText = implode(', ', $parts);
        if ($totalItems > 1) {
            $rangeText .= " ({$totalItems} bln)";
        }

        return $rangeText;
    }

    private function billGroupKey(Bill $bill): string
    {
        if ($bill->bill_type === 'pinjaman') {
            return 'pinjaman_santri';
        }
        if ($bill->billing_config_id) {
            return 'cfg:' . $bill->billing_config_id;
        }
        return 'type:' . ($bill->bill_type ?: 'lainnya');
    }

    private function billDisplayLabel(Bill $bill): string
    {
        if ($bill->bill_type === 'pinjaman') {
            return 'Pinjaman Santri';
        }
        if ($bill->config?->label) {
            return $bill->config->label;
        }
        return match ($bill->bill_type) {
            'syahriah_pondok'   => 'Syahriah Pondok',
            'syahriah_madrasah' => 'Syahriah Madrasah',
            'kas_komplek'       => 'Kas Komplek',
            'kebersihan'        => 'Iuran Kebersihan',
            'majek_pagi'        => 'Majek (Makan Pagi)',
            'majek_sore'        => 'Majek (Makan Sore)',
            'kitab'             => 'Biaya Kitab',
            'pendaftaran'       => 'Biaya Pendaftaran',
            'event_iuran'       => 'Iuran Kegiatan',
            default             => ucwords(str_replace('_', ' ', (string) $bill->bill_type)),
        };
    }

    private function isMonthlyBill(Bill $bill): bool
    {
        $interval = $bill->config?->interval ?? '';
        if (in_array($interval, ['semester', '2x_yearly', 'caturwulan', '3x_yearly', 'triwulan', '4x_yearly', 'bimulanan', '6x_yearly', 'once', 'insidental', 'event', 'sekali', 'yearly'])) {
            return false;
        }
        if (in_array($bill->bill_type, ['syahriah_madrasah', 'kebersihan', 'kitab', 'pendaftaran', 'event_iuran', 'pinjaman'])) {
            return false;
        }
        return !empty($bill->period_month) && !empty($bill->period_year);
    }

    private function billPriority(?string $billType): int
    {
        return match ($billType) {
            'syahriah_pondok'   => 10,
            'kas_komplek'       => 20,
            'syahriah_madrasah' => 30,
            'kebersihan'        => 40,
            'majek_pagi'        => 50,
            'majek_sore'        => 55,
            'kitab'             => 60,
            'pendaftaran'       => 65,
            'event_iuran'       => 70,
            'pinjaman'          => 80,
            default             => 90,
        };
    }

    private function resolvePaymentInfo(array $contents, bool $isPutri): array
    {
        if ($isPutri) {
            $bank1Name = $contents['wali_bank1_name_putri'] ?? 'Bank Syariah Indonesia (BSI)';
            $bank1No   = $contents['wali_bsi_putri'] ?? '';
            $bank1An   = $contents['wali_bsi_putri_an'] ?? 'Pesantren Al-Fithroh Putri';
            $bank2Name = $contents['wali_bank2_name_putri'] ?? 'Bank BRI';
            $bank2No   = $contents['wali_bri_putri'] ?? '';
            $bank2An   = $contents['wali_bri_putri_an'] ?? 'Yayasan Al-Fithroh Putri';
            $waNumber  = $contents['wali_wa_putri'] ?? '';
            $waName    = $contents['wali_wa_putri_name'] ?? 'Bendahara Putri';
        } else {
            $bank1Name = $contents['wali_bank1_name_putra'] ?? 'Bank Syariah Indonesia (BSI)';
            $bank1No   = $contents['wali_bsi_putra'] ?? '';
            $bank1An   = $contents['wali_bsi_putra_an'] ?? 'Pesantren Al-Fithroh Putra';
            $bank2Name = $contents['wali_bank2_name_putra'] ?? 'Bank BRI';
            $bank2No   = $contents['wali_bri_putra'] ?? '';
            $bank2An   = $contents['wali_bri_putra_an'] ?? 'Yayasan Al-Fithroh Putra';
            $waNumber  = $contents['wali_wa_putra'] ?? '';
            $waName    = $contents['wali_wa_putra_name'] ?? 'Bendahara Putra';
        }

        $banks = [];
        if (!empty($bank1No)) {
            $banks[] = ['bank' => $bank1Name, 'account' => $bank1No, 'holder' => $bank1An];
        }
        if (!empty($bank2No)) {
            $banks[] = ['bank' => $bank2Name, 'account' => $bank2No, 'holder' => $bank2An];
        }

        return [
            'banks'     => $banks,
            'wa_number' => $waNumber,
            'wa_name'   => $waName,
        ];
    }

    private function toRoman(int $number): string
    {
        return match ($number) {
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
            default => (string) $number,
        };
    }
}
