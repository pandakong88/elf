<?php

namespace App\Livewire\Keuangan;

use App\Livewire\Concerns\SendsToast;
use App\Modules\Kepengasuhan\Models\Dormitory;
use App\Modules\Keuangan\Models\BillingNotice;
use App\Modules\Keuangan\Models\BillingNoticeBatch;
use App\Modules\Keuangan\Services\BillingNoticeService;
use App\Modules\Madrasah\Models\MadrasahKelas;
use App\Traits\HasGenderScope;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class SuratTagihanManager extends Component
{
    use SendsToast, HasGenderScope, WithFileUploads;

    #[Url(as: 'tab')]
    public string $activeTab = 'create'; // 'create' | 'archives'

    // ─── Form Step 1: Periode & Sumber Tagihan ────────────────────────────────
    public int $targetMonth;
    public int $targetYear;
    public string $genderFilter = ''; // '' | 'L' | 'P'
    public string $dormitoryId = '';
    public string $kelasId = '';
    public string $previewSearch = '';
    public float $minTotal = 1;

    public array $includedConfigIds = [];
    public bool $includeEventBills = true;
    public bool $includeMajek = true;
    public bool $includeLoans = true;
    public bool $includePrivateLoans = false; // Default OFF demi privasi pinjaman non-portal
    public bool $includeUnconfiguredBills = true;
    public bool $includeUpcomingSemester = false; // Default OFF agar semester/tahun ajaran baru tidak ikut terbit sebelum kenaikan tarif/kelas

    // ─── Form Step 2: Redaksi & Kop Surat F4 ─────────────────────────────────
    public bool $showLetterEditor = false;
    public string $title = '';
    public string $letterNumber = '';
    public string $letterDate = '';
    public string $dueDate = '';
    public string $subject = '';
    public string $institutionName = '';
    public string $institutionSubtitle = '';
    public string $institutionAddress = '';
    public string $openingText = '';
    public string $closingText = '';
    public string $paymentNotes = '';
    public string $tableNote = '';
    public bool $showPaymentBox = true;
    public bool $showQrCode = true;
    public bool $showCutoffNote = true;
    public string $signatoryCity = '';
    public string $signatoryTitle = '';
    public string $signatoryName = '';
    public string $secondarySignatoryTitle = '';
    public string $secondarySignatoryName = '';
    public ?string $primarySignaturePath = null;
    public ?string $secondarySignaturePath = null;
    public $primarySignatureUpload = null;
    public $secondarySignatureUpload = null;

    // ─── Preview Kandidat Ringan & Pilihan Santri ─────────────────────────────
    public array $previewCandidates = [];
    public array $selectedPersonIds = [];
    public bool $hasLoadedPreview = false;
    public ?array $inspectingCandidate = null;
    public ?string $lastGenerateInfo = null;

    // ─── Tab 2: Arsip Gelombang & Detail Monitoring ──────────────────────────
    public ?string $selectedBatchId = null;
    public string $archiveSearch = '';
    public string $archiveDormitoryFilter = '';
    public string $archiveKelasFilter = '';
    public string $archiveStatusFilter = 'all'; // all | unpaid | partial | settled
    public bool $onlyUnpaidPdf = false;
    public ?string $confirmDeleteBatchId = null;

    // ─── Modal Edit Redaksi Arsip yang Sudah Tersimpan ───────────────────────
    public bool $showEditBatchModal = false;
    public string $editTitle = '';
    public string $editLetterNumber = '';
    public string $editLetterDate = '';
    public string $editDueDate = '';
    public string $editSubject = '';
    public string $editInstitutionName = '';
    public string $editInstitutionSubtitle = '';
    public string $editInstitutionAddress = '';
    public string $editOpeningText = '';
    public string $editClosingText = '';
    public string $editPaymentNotes = '';
    public string $editTableNote = '';
    public bool $editShowPaymentBox = true;
    public bool $editShowQrCode = true;
    public bool $editShowCutoffNote = true;
    public string $editSignatoryCity = '';
    public string $editSignatoryTitle = '';
    public string $editSignatoryName = '';
    public string $editSecondarySignatoryTitle = '';
    public string $editSecondarySignatoryName = '';

    public function mount(BillingNoticeService $service): void
    {
        $this->authorizeAccess();

        $scope = $this->genderScope();
        if ($scope) {
            $this->genderFilter = $scope;
        }

        // Default target periode: 2 bulan ke depan (misal mencakup Ramadhan & habis Lebaran)
        $defaultTarget = now()->copy()->addMonths(2);
        $this->targetMonth = (int) $defaultTarget->format('m');
        $this->targetYear = (int) $defaultTarget->format('Y');

        // Jika pengguna hanya punya izin lihat/cetak (tanpa kelola), langsung arahkan ke tab Arsip
        if (!$this->canManageSuratTagihan()) {
            $this->activeTab = 'archives';
            return;
        }

        // Default centang semua konfigurasi aktif santri
        $configs = $service->getSelectableConfigurations();
        $this->includedConfigIds = $configs->pluck('id')->map('strval')->all();

        // Isi default redaksi surat
        $this->applyDefaults($service);

        // Muat preview awal
        $this->loadPreview($service);
    }

    public function updatedTargetMonth(BillingNoticeService $service): void
    {
        $this->enforceMinimumTargetPeriod();
        $this->lastGenerateInfo = null;
        $this->loadPreview($service);
    }

    public function updatedTargetYear(BillingNoticeService $service): void
    {
        $this->enforceMinimumTargetPeriod();
        $this->lastGenerateInfo = null;
        $this->loadPreview($service);
    }

    public function updatedGenderFilter(BillingNoticeService $service): void
    {
        $effectiveScope = $this->effectiveGenderScope();
        if ($this->dormitoryId !== '' && $effectiveScope) {
            $validDorm = Dormitory::where('id', $this->dormitoryId)
                ->where('gender', $effectiveScope)
                ->exists();
            if (!$validDorm) {
                $this->dormitoryId = '';
            }
        }
        $this->lastGenerateInfo = null;
        $this->loadPreview($service);
    }

    public function updatedDormitoryId(BillingNoticeService $service): void
    {
        $this->lastGenerateInfo = null;
        $this->loadPreview($service);
    }

    public function updatedKelasId(BillingNoticeService $service): void
    {
        $this->loadPreview($service);
    }

    public function updatedMinTotal(BillingNoticeService $service): void
    {
        if (!is_numeric($this->minTotal) || (float) $this->minTotal < 1) {
            $this->minTotal = 1;
        }
        $this->loadPreview($service);
    }

    public function updatedIncludedConfigIds(BillingNoticeService $service): void
    {
        $this->lastGenerateInfo = null;
        $this->loadPreview($service);
    }

    public function updatedIncludeEventBills(BillingNoticeService $service): void
    {
        $this->loadPreview($service);
    }

    public function updatedIncludeMajek(BillingNoticeService $service): void
    {
        $this->lastGenerateInfo = null;
        $this->loadPreview($service);
    }

    public function updatedIncludeLoans(BillingNoticeService $service): void
    {
        if (!$this->includeLoans) {
            $this->includePrivateLoans = false;
        }
        $this->loadPreview($service);
    }

    public function updatedIncludePrivateLoans(BillingNoticeService $service): void
    {
        $this->loadPreview($service);
    }

    public function updatedIncludeUnconfiguredBills(BillingNoticeService $service): void
    {
        $this->loadPreview($service);
    }

    public function updatedIncludeUpcomingSemester(BillingNoticeService $service): void
    {
        $this->lastGenerateInfo = null;
        $this->loadPreview($service);
    }

    private function enforceMinimumTargetPeriod(): void
    {
        $currM = (int) now()->format('m');
        $currY = (int) now()->format('Y');

        if (($this->targetYear * 100 + $this->targetMonth) < ($currY * 100 + $currM)) {
            $this->targetMonth = $currM;
            $this->targetYear = $currY;
            $this->toastWarning('Target periode minimal sama dengan bulan berjalan (' . BillingNoticeBatch::monthName($currM) . ' ' . $currY . ').');
        }
    }

    private function applyDefaults(BillingNoticeService $service): void
    {
        $defaults = $service->defaultLetterConfig($this->effectiveGenderScope());
        $this->title                   = $defaults['title'];
        $this->letterNumber            = $defaults['letter_number'];
        $this->letterDate              = $defaults['letter_date'];
        $this->dueDate                 = $defaults['due_date'];
        $this->subject                 = $defaults['subject'];
        $this->institutionName         = $defaults['institution_name'];
        $this->institutionSubtitle     = $defaults['institution_subtitle'];
        $this->institutionAddress      = $defaults['institution_address'];
        $this->openingText             = $defaults['opening_text'];
        $this->closingText             = $defaults['closing_text'];
        $this->paymentNotes            = $defaults['payment_notes'];
        $this->tableNote               = $defaults['table_note'] ?? '';
        $this->showPaymentBox          = (bool) ($defaults['show_payment_box'] ?? true);
        $this->showQrCode              = (bool) ($defaults['show_qr_code'] ?? true);
        $this->showCutoffNote          = (bool) ($defaults['show_cutoff_note'] ?? true);
        $this->signatoryCity           = $defaults['signatory_city'];
        $this->signatoryTitle          = $defaults['signatory_title'];
        $this->signatoryName           = $defaults['signatory_name'];
        $this->secondarySignatoryTitle = $defaults['secondary_signatory_title'];
        $this->secondarySignatoryName  = $defaults['secondary_signatory_name'];
        $this->primarySignaturePath    = $defaults['primary_signature_path'] ?? null;
        $this->secondarySignaturePath  = $defaults['secondary_signature_path'] ?? null;
    }

    public function updatedPrimarySignatureUpload(BillingNoticeService $service): void
    {
        $this->authorizeManage();

        $this->validate([
            'primarySignatureUpload' => 'image|mimes:png,jpg,jpeg,webp|max:2048',
        ], [
            'primarySignatureUpload.image' => 'File TTD harus berupa gambar (PNG/JPG/WEBP).',
            'primarySignatureUpload.max'   => 'Ukuran gambar TTD maksimal 2 MB.',
        ]);

        $path = $this->primarySignatureUpload->store('signatures/surat-tagihan', 'public');
        $this->primarySignaturePath = $path;
        $this->primarySignatureUpload = null;
        $service->saveSignaturePreference('notice_primary_sig_path', $path);

        // Jika sedang membuka detail arsip, sinkronkan juga ke batch aktif
        if ($this->selectedBatchId && $this->showEditBatchModal) {
            BillingNoticeBatch::where('id', $this->selectedBatchId)->update(['primary_signature_path' => $path]);
        }

        $this->toastSuccess('Gambar TTD Bendahara berhasil diunggah & disimpan permanen.');
    }

    public function updatedSecondarySignatureUpload(BillingNoticeService $service): void
    {
        $this->authorizeManage();

        $this->validate([
            'secondarySignatureUpload' => 'image|mimes:png,jpg,jpeg,webp|max:2048',
        ], [
            'secondarySignatureUpload.image' => 'File TTD harus berupa gambar (PNG/JPG/WEBP).',
            'secondarySignatureUpload.max'   => 'Ukuran gambar TTD maksimal 2 MB.',
        ]);

        $path = $this->secondarySignatureUpload->store('signatures/surat-tagihan', 'public');
        $this->secondarySignaturePath = $path;
        $this->secondarySignatureUpload = null;
        $service->saveSignaturePreference('notice_secondary_sig_path', $path);

        if ($this->selectedBatchId && $this->showEditBatchModal) {
            BillingNoticeBatch::where('id', $this->selectedBatchId)->update(['secondary_signature_path' => $path]);
        }

        $this->toastSuccess('Gambar TTD Ketua/Lurah berhasil diunggah & disimpan permanen.');
    }

    public function removeSignature(string $slot, BillingNoticeService $service): void
    {
        $this->authorizeManage();

        if ($slot === 'primary') {
            $this->primarySignaturePath = null;
            $service->saveSignaturePreference('notice_primary_sig_path', null);
            if ($this->selectedBatchId && $this->showEditBatchModal) {
                BillingNoticeBatch::where('id', $this->selectedBatchId)->update(['primary_signature_path' => null]);
            }
            $this->toastInfo('Gambar TTD Bendahara dihapus (kembali ke ruang TTD basah).');
        } elseif ($slot === 'secondary') {
            $this->secondarySignaturePath = null;
            $service->saveSignaturePreference('notice_secondary_sig_path', null);
            if ($this->selectedBatchId && $this->showEditBatchModal) {
                BillingNoticeBatch::where('id', $this->selectedBatchId)->update(['secondary_signature_path' => null]);
            }
            $this->toastInfo('Gambar TTD Ketua/Lurah dihapus (kembali ke ruang TTD basah).');
        }
    }

    public function switchTab(string $tab): void
    {
        if ($tab === 'create' && !$this->canManageSuratTagihan()) {
            $this->activeTab = 'archives';
            $this->toastWarning('Akun Anda hanya memiliki izin lihat & cetak arsip surat tagihan.');
            return;
        }

        $this->activeTab = in_array($tab, ['create', 'archives']) ? $tab : 'create';
        if ($this->activeTab === 'create') {
            $this->selectedBatchId = null;
        }
    }

    /**
     * Generate tagihan rutin bulan mendatang s.d. target periode (menghormati gender scope & irisan komplek).
     */
    public function generateUpcomingBills(BillingNoticeService $service): void
    {
        $this->authorizeManage();
        $this->enforceMinimumTargetPeriod();

        if (empty($this->includedConfigIds) && !$this->includeMajek) {
            $this->toastWarning('Centang minimal 1 konfigurasi tagihan atau Majek terlebih dahulu.');
            return;
        }

        try {
            $effectiveScope = $this->effectiveGenderScope();
            $selectedDormId = $this->dormitoryId ?: null;

            $res = $service->generateUpcomingBillsUpTo(
                configIds: $this->includedConfigIds,
                targetMonth: $this->targetMonth,
                targetYear: $this->targetYear,
                includeMajek: $this->includeMajek,
                createdByUserId: (string) auth()->id(),
                genderScope: $effectiveScope,
                includeUpcomingSemester: $this->includeUpcomingSemester,
                dormitoryId: $selectedDormId,
            );

            $targetLabel = BillingNoticeBatch::monthName($this->targetMonth) . ' ' . $this->targetYear;
            $scopeParts = [];
            if ($effectiveScope === 'L') {
                $scopeParts[] = 'Unit Putra';
            } elseif ($effectiveScope === 'P') {
                $scopeParts[] = 'Unit Putri';
            }
            if ($selectedDormId) {
                $dormName = Dormitory::where('id', $selectedDormId)->value('name');
                if ($dormName) {
                    $scopeParts[] = $dormName;
                }
            }
            $scopeSuffix = !empty($scopeParts) ? ' (' . implode(' • ', $scopeParts) . ')' : '';
            $semNote = $this->includeUpcomingSemester
                ? ' (termasuk semesteran/tahunan)'
                : ' — khusus bulanan & Majek (semesteran/tahunan aman tidak ikut diterbitkan)';
            $this->lastGenerateInfo = "Berhasil menerbitkan {$res['generated']} tagihan baru s.d. {$targetLabel}{$scopeSuffix} ({$res['skipped']} sudah ada sebelumnya){$semNote}.";
            $this->toastSuccess($this->lastGenerateInfo, 'Tagihan Mendatang Diterbitkan');

            $this->loadPreview($service);
        } catch (\Throwable $e) {
            $this->toastError('Gagal menerbitkan tagihan mendatang: ' . $e->getMessage());
        }
    }

    /**
     * Muat ulang preview kandidat santri (disimpan versi ringkas agar payload Livewire tetap sangat ringan).
     */
    public function loadPreview(BillingNoticeService $service): void
    {
        $this->enforceMinimumTargetPeriod();

        $candidates = $service->previewCandidates($this->buildPreviewOptions());

        // Simpan hanya field ringan di state Livewire agar cepat walau santri ribuan
        $this->previewCandidates = $candidates->map(fn($c) => [
            'person_id'               => $c['person_id'],
            'santri_name'             => $c['santri_name'],
            'santri_nis'              => $c['santri_nis'],
            'santri_gender'           => $c['santri_gender'],
            'dormitory_name'          => $c['dormitory_name'],
            'room_name'               => $c['room_name'],
            'kelas_name'              => $c['kelas_name'],
            'arrears_total'           => $c['arrears_total'],
            'upcoming_total'          => $c['upcoming_total'],
            'grand_total'             => $c['grand_total'],
            'pending_transfer_count'  => $c['pending_transfer_count'] ?? 0,
            'pending_transfer_amount' => $c['pending_transfer_amount'] ?? 0,
        ])->all();

        $this->selectedPersonIds = $candidates->pluck('person_id')->map('strval')->all();
        $this->hasLoadedPreview = true;
    }

    public function selectAllCandidates(): void
    {
        $this->selectedPersonIds = collect($this->filteredPreviewCandidates())
            ->pluck('person_id')
            ->map('strval')
            ->all();
    }

    public function deselectAllCandidates(): void
    {
        $this->selectedPersonIds = [];
    }

    public function deselectPendingTransferCandidates(): void
    {
        $pendingIds = collect($this->previewCandidates)
            ->filter(fn($c) => ($c['pending_transfer_count'] ?? 0) > 0)
            ->pluck('person_id')
            ->map('strval')
            ->all();

        if (empty($pendingIds)) {
            return;
        }

        $this->selectedPersonIds = array_values(array_diff($this->selectedPersonIds, $pendingIds));
        $this->toastInfo(count($pendingIds) . ' santri yang memiliki transfer pending dilewati dari pilihan cetak.');
    }

    public function toggleCandidate(string $personId): void
    {
        if (in_array($personId, $this->selectedPersonIds, true)) {
            $this->selectedPersonIds = array_values(array_diff($this->selectedPersonIds, [$personId]));
        } else {
            $this->selectedPersonIds[] = $personId;
        }
    }

    /**
     * Load detail rincian 1 santri secara on-demand untuk modal Preview.
     */
    public function inspectCandidate(string $personId, BillingNoticeService $service): void
    {
        $this->inspectingCandidate = $service->previewSingleCandidate($personId, $this->buildPreviewOptions());
    }

    public function closeInspectModal(): void
    {
        $this->inspectingCandidate = null;
    }

    /**
     * Simpan gelombang surat & arsip snapshot ke database, lalu langsung buka halaman cetak PDF F4.
     */
    public function saveBatchArchive(BillingNoticeService $service): void
    {
        $this->authorizeManage();
        $this->enforceMinimumTargetPeriod();

        $this->validate([
            'title'           => 'required|string|max:200',
            'letterNumber'    => 'required|string|max:120',
            'letterDate'      => 'required|date',
            'dueDate'         => 'nullable|date',
            'subject'         => 'required|string|max:255',
            'institutionName' => 'required|string|max:200',
            'openingText'     => 'required|string',
            'closingText'     => 'required|string',
            'signatoryCity'   => 'required|string|max:100',
            'signatoryTitle'  => 'required|string|max:150',
            'signatoryName'   => 'nullable|string|max:150',
        ], [
            'title.required'        => 'Judul gelombang surat wajib diisi.',
            'letterNumber.required' => 'Nomor surat wajib diisi.',
        ]);

        if (empty($this->selectedPersonIds)) {
            $this->toastWarning('Pilih minimal 1 santri penerima surat sebelum menyimpan arsip.');
            return;
        }

        try {
            $freshCandidates = $service->previewCandidates($this->buildPreviewOptions());

            $now = now();
            $batch = $service->createBatchAndSnapshot(
                batchData: [
                    'title'                      => $this->title,
                    'letter_number'              => $this->letterNumber,
                    'letter_date'                => $this->letterDate,
                    'due_date'                   => $this->dueDate ?: null,
                    'subject'                    => $this->subject,
                    'target_period_month'        => $this->targetMonth,
                    'target_period_year'         => $this->targetYear,
                    'cutoff_month'               => (int) $now->format('m'),
                    'cutoff_year'                => (int) $now->format('Y'),
                    'gender_scope'               => $this->effectiveGenderScope(),
                    'included_config_ids'        => $this->includedConfigIds,
                    'include_event_bills'        => $this->includeEventBills,
                    'include_majek'              => $this->includeMajek,
                    'include_loans'              => $this->includeLoans,
                    'include_unconfigured_bills' => $this->includeUnconfiguredBills,
                    'institution_name'           => $this->institutionName,
                    'institution_subtitle'       => $this->institutionSubtitle ?: null,
                    'institution_address'        => $this->institutionAddress ?: null,
                    'opening_text'               => $this->openingText,
                    'closing_text'               => $this->closingText,
                    'payment_notes'              => $this->paymentNotes ?: null,
                    'table_note'                 => $this->tableNote ?: null,
                    'show_payment_box'           => $this->showPaymentBox,
                    'show_qr_code'               => $this->showQrCode,
                    'show_cutoff_note'           => $this->showCutoffNote,
                    'signatory_city'             => $this->signatoryCity,
                    'signatory_title'            => $this->signatoryTitle,
                    'signatory_name'             => $this->signatoryName ?: $this->signatoryTitle,
                    'secondary_signatory_title'  => $this->secondarySignatoryTitle ?: null,
                    'secondary_signatory_name'   => $this->secondarySignatoryName ?: null,
                    'primary_signature_path'     => $this->primarySignaturePath,
                    'secondary_signature_path'   => $this->secondarySignaturePath,
                ],
                candidates: $freshCandidates,
                selectedPersonIds: $this->selectedPersonIds,
                createdByUserId: (string) auth()->id(),
            );

            // Simpan nama & jabatan penandatangan sebagai default agar gelombang berikutnya langsung terisi
            $service->saveSignaturePreference('notice_primary_sig_title', $this->signatoryTitle);
            $service->saveSignaturePreference('notice_primary_sig_name', $this->signatoryName);
            $service->saveSignaturePreference('notice_secondary_sig_title', $this->secondarySignatoryTitle ?: null);
            $service->saveSignaturePreference('notice_secondary_sig_name', $this->secondarySignatoryName ?: null);

            $this->toastSuccess(
                "Arsip gelombang \"{$batch->title}\" ({$batch->total_recipients} santri) berhasil disimpan & siap dicetak F4!",
                'Arsip Surat Terbit'
            );

            $this->applyDefaults($service);
            $this->selectedBatchId = $batch->id;
            $this->activeTab = 'archives';
            $this->resetArchiveFilters();
        } catch (\Throwable $e) {
            $this->toastError('Gagal menyimpan arsip surat: ' . $e->getMessage());
        }
    }

    public function openBatchDetail(string $batchId): void
    {
        $batch = BillingNoticeBatch::find($batchId);
        if (!$batch || !$this->canAccessGender($batch->gender_scope)) {
            $this->toastError('Arsip gelombang tidak ditemukan atau berada di luar unit Anda.');
            return;
        }

        $this->selectedBatchId = $batch->id;
        $this->activeTab = 'archives';
        $this->resetArchiveFilters();
    }

    public function backToArchiveList(): void
    {
        $this->selectedBatchId = null;
        $this->showEditBatchModal = false;
        $this->resetArchiveFilters();
    }

    public function openEditBatchModal(): void
    {
        $this->authorizeManage();

        if (!$this->selectedBatchId) {
            return;
        }

        $batch = BillingNoticeBatch::find($this->selectedBatchId);
        if (!$batch || !$this->canAccessGender($batch->gender_scope)) {
            $this->toastError('Anda tidak diizinkan mengubah arsip ini.');
            return;
        }

        $this->editTitle                   = (string) $batch->title;
        $this->editLetterNumber            = (string) $batch->letter_number;
        $this->editLetterDate              = $batch->letter_date ? $batch->letter_date->toDateString() : now()->toDateString();
        $this->editDueDate                 = $batch->due_date ? $batch->due_date->toDateString() : '';
        $this->editSubject                 = (string) $batch->subject;
        $this->editInstitutionName         = (string) $batch->institution_name;
        $this->editInstitutionSubtitle     = (string) ($batch->institution_subtitle ?? '');
        $this->editInstitutionAddress      = (string) ($batch->institution_address ?? '');
        $this->editOpeningText             = (string) $batch->opening_text;
        $this->editClosingText             = (string) $batch->closing_text;
        $this->editPaymentNotes            = (string) ($batch->payment_notes ?? '');
        $this->editTableNote               = (string) ($batch->table_note ?? '');
        $this->editShowPaymentBox          = (bool) ($batch->show_payment_box ?? true);
        $this->editShowQrCode              = (bool) ($batch->show_qr_code ?? true);
        $this->editShowCutoffNote          = (bool) ($batch->show_cutoff_note ?? true);
        $this->editSignatoryCity           = (string) $batch->signatory_city;
        $this->editSignatoryTitle          = (string) $batch->signatory_title;
        $this->editSignatoryName           = (string) $batch->signatory_name;
        $this->editSecondarySignatoryTitle = (string) ($batch->secondary_signatory_title ?? '');
        $this->editSecondarySignatoryName  = (string) ($batch->secondary_signatory_name ?? '');
        $this->primarySignaturePath        = $batch->primary_signature_path;
        $this->secondarySignaturePath      = $batch->secondary_signature_path;
        $this->showEditBatchModal = true;
    }

    public function closeEditBatchModal(): void
    {
        $this->showEditBatchModal = false;
    }

    /**
     * 1-klik terapkan Kop & Kota resmi Al-Fithroh Bantul pada arsip lama (yang sempat tersimpan dengan default Kudus).
     */
    public function applyAlFithrohKopToEdit(): void
    {
        $this->authorizeManage();

        $batch = $this->selectedBatchId ? BillingNoticeBatch::find($this->selectedBatchId) : null;
        $this->editInstitutionSubtitle = \App\Support\KopResmiAlFithroh::SUBTITLE;
        $this->editInstitutionName     = \App\Support\KopResmiAlFithroh::NAME;
        $this->editInstitutionAddress  = \App\Support\KopResmiAlFithroh::addressForUnit($batch?->gender_scope);
        $this->editSignatoryCity       = \App\Support\KopResmiAlFithroh::CITY;
        $this->editSubject             = 'Pemberitahuan';
        $this->toastInfo('Kop & Kota resmi Al-Fithroh Bantul diterapkan. Klik Simpan Perubahan untuk menyimpan.');
    }

    /**
     * Simpan perubahan redaksi/nomor/TTD arsip gelombang (nominal snapshot tetap terkunci).
     */
    public function saveBatchEdits(): void
    {
        $this->authorizeManage();

        if (!$this->selectedBatchId) {
            return;
        }

        $batch = BillingNoticeBatch::find($this->selectedBatchId);
        if (!$batch || !$this->canAccessGender($batch->gender_scope)) {
            $this->toastError('Anda tidak diizinkan mengubah arsip ini.');
            return;
        }

        $this->validate([
            'editTitle'           => 'required|string|max:200',
            'editLetterNumber'    => 'required|string|max:120',
            'editLetterDate'      => 'required|date',
            'editDueDate'         => 'nullable|date',
            'editSubject'         => 'required|string|max:255',
            'editInstitutionName' => 'required|string|max:200',
            'editOpeningText'     => 'required|string',
            'editClosingText'     => 'required|string',
            'editSignatoryCity'   => 'required|string|max:100',
            'editSignatoryTitle'  => 'required|string|max:150',
            'editSignatoryName'   => 'nullable|string|max:150',
        ]);

        $batch->update([
            'title'                     => $this->editTitle,
            'letter_number'             => $this->editLetterNumber,
            'letter_date'               => $this->editLetterDate,
            'due_date'                  => $this->editDueDate ?: null,
            'subject'                   => $this->editSubject,
            'institution_name'          => $this->editInstitutionName,
            'institution_subtitle'      => $this->editInstitutionSubtitle ?: null,
            'institution_address'       => $this->editInstitutionAddress ?: null,
            'opening_text'              => $this->editOpeningText,
            'closing_text'              => $this->editClosingText,
            'payment_notes'             => $this->editPaymentNotes ?: null,
            'table_note'                => $this->editTableNote ?: null,
            'show_payment_box'          => $this->editShowPaymentBox,
            'show_qr_code'              => $this->editShowQrCode,
            'show_cutoff_note'          => $this->editShowCutoffNote,
            'signatory_city'            => $this->editSignatoryCity,
            'signatory_title'           => $this->editSignatoryTitle,
            'signatory_name'            => $this->editSignatoryName,
            'secondary_signatory_title' => $this->editSecondarySignatoryTitle ?: null,
            'secondary_signatory_name'  => $this->editSecondarySignatoryName ?: null,
            'primary_signature_path'    => $this->primarySignaturePath,
            'secondary_signature_path'  => $this->secondarySignaturePath,
        ]);

        $this->showEditBatchModal = false;
        $this->toastSuccess('Redaksi, nomor surat, dan penandatangan berhasil diperbarui (snapshot nominal tetap terjaga).');
    }

    public function markWaSent(string $noticeId): void
    {
        $notice = BillingNotice::with('batch')->find($noticeId);
        if (!$notice || !$this->canAccessGender($notice->santri_gender ?: $notice->batch?->gender_scope)) {
            return;
        }
        $notice->update(['wa_sent_at' => now()]);
    }

    public function confirmDeleteBatch(string $batchId): void
    {
        $this->authorizeManage();

        $batch = BillingNoticeBatch::find($batchId);
        if (!$batch || !$this->canAccessGender($batch->gender_scope)) {
            $this->toastError('Tidak diizinkan menghapus arsip unit lain.');
            return;
        }
        $this->confirmDeleteBatchId = $batchId;
    }

    public function cancelDeleteBatch(): void
    {
        $this->confirmDeleteBatchId = null;
    }

    public function deleteBatch(): void
    {
        $this->authorizeManage();

        if (!$this->confirmDeleteBatchId) {
            return;
        }

        $batch = BillingNoticeBatch::find($this->confirmDeleteBatchId);
        if ($batch) {
            if (!$this->canAccessGender($batch->gender_scope)) {
                $this->toastError('Tidak diizinkan menghapus arsip unit lain.');
                $this->confirmDeleteBatchId = null;
                return;
            }
            $title = $batch->title;
            $batch->delete();
            if ($this->selectedBatchId === $batch->id) {
                $this->selectedBatchId = null;
            }
            $this->toastSuccess("Arsip gelombang \"{$title}\" berhasil dihapus.");
        }

        $this->confirmDeleteBatchId = null;
    }

    private function canAccessGender(?string $targetGender): bool
    {
        $scope = $this->genderScope();
        if (!$scope || !$targetGender) {
            return true;
        }
        return $scope === $targetGender;
    }

    private function resetArchiveFilters(): void
    {
        $this->archiveSearch = '';
        $this->archiveDormitoryFilter = '';
        $this->archiveKelasFilter = '';
        $this->archiveStatusFilter = 'all';
        $this->onlyUnpaidPdf = false;
    }

    private function effectiveGenderScope(): ?string
    {
        $locked = $this->genderScope();
        if ($locked) {
            return $locked;
        }
        return in_array($this->genderFilter, ['L', 'P'], true) ? $this->genderFilter : null;
    }

    private function buildPreviewOptions(): array
    {
        $now = now();
        return [
            'cutoff_month'               => (int) $now->format('m'),
            'cutoff_year'                => (int) $now->format('Y'),
            'target_period_month'        => $this->targetMonth,
            'target_period_year'         => $this->targetYear,
            'gender_scope'               => $this->effectiveGenderScope(),
            'dormitory_id'               => $this->dormitoryId ?: null,
            'kelas_id'                   => $this->kelasId ?: null,
            'min_total'                  => max(1, (float) $this->minTotal),
            'included_config_ids'        => $this->includedConfigIds,
            'include_event_bills'        => $this->includeEventBills,
            'include_majek'              => $this->includeMajek,
            'include_loans'              => $this->includeLoans,
            'include_private_loans'      => $this->includePrivateLoans,
            'include_unconfigured_bills' => $this->includeUnconfiguredBills,
            'include_upcoming_semester'  => $this->includeUpcomingSemester,
        ];
    }

    private function filteredPreviewCandidates(): array
    {
        $q = mb_strtolower(trim($this->previewSearch));
        if ($q === '') {
            return $this->previewCandidates;
        }

        return array_values(array_filter($this->previewCandidates, function ($c) use ($q) {
            return str_contains(mb_strtolower((string) ($c['santri_name'] ?? '')), $q)
                || str_contains(mb_strtolower((string) ($c['dormitory_name'] ?? '')), $q)
                || str_contains(mb_strtolower((string) ($c['room_name'] ?? '')), $q)
                || str_contains(mb_strtolower((string) ($c['kelas_name'] ?? '')), $q)
                || str_contains(mb_strtolower((string) ($c['santri_nis'] ?? '')), $q);
        }));
    }

    private function canViewSuratTagihan(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        return $user->hasRole('super-admin')
            || $user->canAny(['view-surat-tagihan', 'manage-surat-tagihan']);
    }

    private function canManageSuratTagihan(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        return $user->hasRole('super-admin')
            || $user->can('manage-surat-tagihan');
    }

    private function authorizeAccess(): void
    {
        if (!$this->canViewSuratTagihan()) {
            abort(403, 'Anda tidak memiliki izin mengakses halaman Surat Tagihan Akhir Tahun.');
        }
    }

    private function authorizeManage(): void
    {
        if (!$this->canManageSuratTagihan()) {
            abort(403, 'Anda hanya memiliki izin lihat & cetak arsip surat tagihan.');
        }
    }

    public function render(BillingNoticeService $service)
    {
        $lockedScope = $this->genderScope();
        $effectiveScope = $this->effectiveGenderScope();

        $configs = $service->getSelectableConfigurations();

        $dormitories = Dormitory::query()
            ->when($effectiveScope, fn($q, $g) => $q->where('gender', $g))
            ->orderBy('name')
            ->get();

        $kelasList = MadrasahKelas::orderBy('name')->get();

        // Preview stats (berdasarkan santri yang dicentang)
        $selectedSet = array_flip($this->selectedPersonIds);
        $allPreviewCol = collect($this->previewCandidates);
        $selectedItems = $allPreviewCol->filter(fn($c) => isset($selectedSet[(string) $c['person_id']]));

        $pendingTransferSantriCount = $selectedItems
            ->filter(fn($c) => ($c['pending_transfer_count'] ?? 0) > 0)
            ->count();

        $previewSummary = [
            'total_candidates'     => $allPreviewCol->count(),
            'selected_count'       => $selectedItems->count(),
            'arrears_total'        => $selectedItems->sum('arrears_total'),
            'upcoming_total'       => $selectedItems->sum('upcoming_total'),
            'grand_total'          => $selectedItems->sum('grand_total'),
            'pending_santri_count' => $pendingTransferSantriCount,
        ];

        // Daftar Arsip Gelombang
        $batches = BillingNoticeBatch::with('creator')
            ->when($lockedScope, function ($q, $g) {
                $q->where(function ($sub) use ($g) {
                    $sub->where('gender_scope', $g)->orWhereNull('gender_scope');
                });
            })
            ->orderByDesc('created_at')
            ->get();

        $batchRealizations = [];
        if ($this->activeTab === 'archives' && !$this->selectedBatchId) {
            foreach ($batches as $b) {
                $batchRealizations[$b->id] = $service->computeBatchRealization($b);
            }
        }

        // Detail Arsip Gelombang Terpilih
        $selectedBatch = null;
        $selectedBatchRealization = null;
        $archiveNotices = collect();
        $archiveDormitories = collect();
        $archiveKelasList = collect();
        $printableCount = 0;

        if ($this->selectedBatchId) {
            $candidateBatch = BillingNoticeBatch::with(['notices' => function ($q) {
                $q->orderBy('dormitory_name')->orderBy('room_name')->orderBy('santri_name');
            }])->find($this->selectedBatchId);

            if ($candidateBatch && $this->canAccessGender($candidateBatch->gender_scope)) {
                $selectedBatch = $candidateBatch;
                $selectedBatchRealization = $service->computeBatchRealization($selectedBatch);
                $perNotice = $selectedBatchRealization['per_notice'] ?? [];

                $archiveDormitories = $selectedBatch->notices
                    ->filter(fn($n) => !empty($n->dormitory_id))
                    ->unique('dormitory_id')
                    ->map(fn($n) => ['id' => $n->dormitory_id, 'name' => $n->dormitory_name])
                    ->sortBy('name')
                    ->values();

                $archiveKelasList = $selectedBatch->notices
                    ->pluck('kelas_name')
                    ->filter(fn($k) => !empty($k) && $k !== '-')
                    ->unique()
                    ->sort()
                    ->values();

                // Hitung jumlah surat yang akan masuk PDF sesuai filter PDF (komplek, kelas, only_unpaid)
                $printableCount = $selectedBatch->notices->filter(function ($n) use ($perNotice) {
                    if ($this->archiveDormitoryFilter && $n->dormitory_id !== $this->archiveDormitoryFilter) {
                        return false;
                    }
                    if ($this->archiveKelasFilter && $n->kelas_name !== $this->archiveKelasFilter) {
                        return false;
                    }
                    if ($this->onlyUnpaidPdf && ($perNotice[$n->id]['status'] ?? 'unpaid') === 'settled') {
                        return false;
                    }
                    return true;
                })->count();

                $archiveNotices = $selectedBatch->notices->filter(function ($n) use ($perNotice) {
                    if ($this->archiveDormitoryFilter && $n->dormitory_id !== $this->archiveDormitoryFilter) {
                        return false;
                    }
                    if ($this->archiveKelasFilter && $n->kelas_name !== $this->archiveKelasFilter) {
                        return false;
                    }
                    $liveStatus = $perNotice[$n->id]['status'] ?? 'unpaid';
                    if ($this->archiveStatusFilter !== 'all' && $liveStatus !== $this->archiveStatusFilter) {
                        return false;
                    }
                    $q = mb_strtolower(trim($this->archiveSearch));
                    if ($q !== '') {
                        $hay = mb_strtolower(implode(' ', [
                            $n->santri_name,
                            $n->santri_nis,
                            $n->dormitory_name,
                            $n->room_name,
                            $n->kelas_name,
                        ]));
                        if (!str_contains($hay, $q)) {
                            return false;
                        }
                    }
                    return true;
                })->values();
            }
        }

        $nowYear = (int) now()->format('Y');
        $yearOptions = range($nowYear, $nowYear + 2);

        $unitScopeLabel = match ($effectiveScope) {
            'L' => 'Khusus Putra',
            'P' => 'Khusus Putri',
            default => 'Semua Unit (Putra & Putri)',
        };
        $selectedDormitoryName = $this->dormitoryId
            ? ($dormitories->firstWhere('id', $this->dormitoryId)?->name ?? 'Komplek Terpilih')
            : 'Semua Komplek';

        $checkedIdsSet = array_flip(array_map('strval', $this->includedConfigIds));
        $generatableConfigsCount = $configs->filter(function ($cfg) use ($checkedIdsSet) {
            if (!isset($checkedIdsSet[(string) $cfg->id])) {
                return false;
            }
            $interval = $cfg->interval ?? 'monthly';
            if (in_array($interval, ['once', 'insidental', 'event', 'sekali'], true)) {
                return false;
            }
            if (!$this->includeUpcomingSemester && in_array($interval, ['semester', '2x_yearly', 'yearly'], true)) {
                return false;
            }
            return true;
        })->count();

        $generateSourceParts = [];
        if ($generatableConfigsCount > 0) {
            $generateSourceParts[] = "{$generatableConfigsCount} iuran rutin";
        }
        if ($this->includeMajek) {
            $generateSourceParts[] = 'Majek';
        }
        $generateSourceSummary = !empty($generateSourceParts)
            ? implode(' + ', $generateSourceParts)
            : 'Belum ada iuran rutin/Majek dicentang';

        $generateButtonScope = $this->dormitoryId
            ? $selectedDormitoryName
            : match ($effectiveScope) {
                'L' => 'Putra',
                'P' => 'Putri',
                default => 'Semua Unit',
            };

        return view('livewire.keuangan.surat-tagihan-manager', [
            'canManageSuratTagihan'    => $this->canManageSuratTagihan(),
            'lockedScope'              => $lockedScope,
            'configs'                  => $configs,
            'dormitories'              => $dormitories,
            'kelasList'                => $kelasList,
            'filteredCandidates'       => $this->filteredPreviewCandidates(),
            'previewSummary'           => $previewSummary,
            'batches'                  => $batches,
            'batchRealizations'        => $batchRealizations,
            'selectedBatch'            => $selectedBatch,
            'selectedBatchRealization' => $selectedBatchRealization,
            'archiveNotices'           => $archiveNotices,
            'archiveDormitories'       => $archiveDormitories,
            'archiveKelasList'         => $archiveKelasList,
            'printableCount'           => $printableCount,
            'months'                   => BillingNoticeService::FULL_MONTHS,
            'yearOptions'              => $yearOptions,
            'currentMonthLabel'        => BillingNoticeBatch::monthName((int) now()->format('m')) . ' ' . now()->format('Y'),
            'targetPeriodLabel'        => BillingNoticeBatch::monthName($this->targetMonth) . ' ' . $this->targetYear,
            'unitScopeLabel'           => $unitScopeLabel,
            'selectedDormitoryName'    => $selectedDormitoryName,
            'generateSourceSummary'    => $generateSourceSummary,
            'generatableConfigsCount'  => $generatableConfigsCount,
            'generateButtonScope'      => $generateButtonScope,
            'noticeService'            => $service,
        ])->layout('layouts.app');
    }
}
