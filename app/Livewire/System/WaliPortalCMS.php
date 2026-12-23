<?php

namespace App\Livewire\System;

use Livewire\Component;
use App\Modules\Core\Models\LandingPageContent;
use App\Livewire\Concerns\SendsToast;

class WaliPortalCMS extends Component
{
    use SendsToast;

    // Putra Settings
    public string $bank1_name_putra = '';
    public string $rekening_bsi_putra = '';
    public string $rekening_bsi_putra_an = '';

    public string $bank2_name_putra = '';
    public string $rekening_bri_putra = '';
    public string $rekening_bri_putra_an = '';

    public string $wa_bendahara_putra = '';
    public string $wa_bendahara_putra_name = '';

    // Putri Settings
    public string $bank1_name_putri = '';
    public string $rekening_bsi_putri = '';
    public string $rekening_bsi_putri_an = '';

    public string $bank2_name_putri = '';
    public string $rekening_bri_putri = '';
    public string $rekening_bri_putri_an = '';

    public string $wa_bendahara_putri = '';
    public string $wa_bendahara_putri_name = '';

    // General Announcement for Wali
    public string $wali_announcement = '';
    public bool $wali_popup_announcement_enabled = false;
    public string $wali_popup_announcement_title = 'Pemberitahuan Penting';
    public string $wali_popup_announcement_message = '';
    public string $wali_popup_announcement_start = '';
    public string $wali_popup_announcement_end = '';

    // Info Jadwal Rekap Bendahara (Banner Biru)
    public string $wali_rekap_info   = '';
    public string $wali_bill_period_cutoff = '2027-03-01';

    // FAQ Items
    public array $faqItems = [];

    public function mount()
    {
        // Enforce Authorization: Hanya Super Admin & Manajemen
        if (!auth()->check() || (!auth()->user()->hasRole('super-admin') && !auth()->user()->hasRole('manajemen') && !auth()->user()->can('manage-roles'))) {
            abort(403, 'Anda tidak memiliki wewenang untuk mengelola CMS Portal Wali.');
        }

        $contents = LandingPageContent::all()->pluck('value', 'key')->toArray();

        // Putra Defaults
        $this->bank1_name_putra        = $contents['wali_bank1_name_putra'] ?? 'Bank Syariah Indonesia (BSI)';
        $this->rekening_bsi_putra      = $contents['wali_bsi_putra'] ?? '7123456789';
        $this->rekening_bsi_putra_an   = $contents['wali_bsi_putra_an'] ?? 'Pesantren Al-Fithroh Putra';

        $this->bank2_name_putra        = $contents['wali_bank2_name_putra'] ?? '';
        $this->rekening_bri_putra      = $contents['wali_bri_putra'] ?? '';
        $this->rekening_bri_putra_an   = $contents['wali_bri_putra_an'] ?? '';

        $this->wa_bendahara_putra      = $contents['wali_wa_putra'] ?? '6281234567890';
        $this->wa_bendahara_putra_name = $contents['wali_wa_putra_name'] ?? 'Bendahara Putra Al-Fithroh';

        // Putri Defaults
        $this->bank1_name_putri        = $contents['wali_bank1_name_putri'] ?? 'Bank Syariah Indonesia (BSI)';
        $this->rekening_bsi_putri      = $contents['wali_bsi_putri'] ?? '7987654321';
        $this->rekening_bsi_putri_an   = $contents['wali_bsi_putri_an'] ?? 'Pesantren Al-Fithroh Putri';

        $this->bank2_name_putri        = $contents['wali_bank2_name_putri'] ?? '';
        $this->rekening_bri_putri      = $contents['wali_bri_putri'] ?? '';
        $this->rekening_bri_putri_an   = $contents['wali_bri_putri_an'] ?? '';

        $this->wa_bendahara_putri      = $contents['wali_wa_putri'] ?? '6285713285438';
        $this->wa_bendahara_putri_name = $contents['wali_wa_putri_name'] ?? 'Bendahara Putri Al-Fithroh';

        // Pengumuman
        $this->wali_announcement       = $contents['wali_announcement'] ?? 'Pembayaran tagihan santri dilakukan sebelum tanggal 10 setiap bulannya.';
        $this->wali_popup_announcement_enabled = ($contents['wali_popup_announcement_enabled'] ?? '0') === '1';
        $this->wali_popup_announcement_title = $contents['wali_popup_announcement_title'] ?? 'Pemberitahuan Penting';
        $this->wali_popup_announcement_message = $contents['wali_popup_announcement_message'] ?? '';
        $this->wali_popup_announcement_start = $contents['wali_popup_announcement_start'] ?? '';
        $this->wali_popup_announcement_end = $contents['wali_popup_announcement_end'] ?? '';

        // Info Jadwal Rekap
        $this->wali_rekap_info         = $contents['wali_rekap_info'] ?? 'Data tagihan diperbarui oleh bendahara setiap Tanggal 1 dan 15 setiap bulannya. Jika Bapak/Ibu sudah melakukan transfer namun status tagihan belum berubah, mohon bersabar hingga tanggal pembaruan berikutnya.';
        $storedCutoff = $contents['wali_future_bill_cutoff'] ?? '2027-03';
        $this->wali_bill_period_cutoff = $storedCutoff !== '' ? substr($storedCutoff, 0, 7) . '-01' : '';

        // FAQ Items
        $rawFaq = $contents['wali_faq_items'] ?? null;
        if (!empty($rawFaq)) {
            $decoded = is_string($rawFaq) ? json_decode($rawFaq, true) : $rawFaq;
            $this->faqItems = is_array($decoded) ? array_values($decoded) : [];
        }

        if (empty($this->faqItems)) {
            $this->faqItems = [
                [
                    'id' => 'faq_' . uniqid(),
                    'question' => 'Bagaimana cara konfirmasi bukti pembayaran?',
                    'answer' => 'Setelah melakukan transfer manual ke rekening pondok, Bapak/Ibu dapat mengunggah foto resi/struk transfer secara langsung melalui fitur "Unggah Bukti Transfer" pada portal ini, atau mengirimkannya via WhatsApp ke nomor Bendahara Pondok.',
                ],
                [
                    'id' => 'faq_' . uniqid(),
                    'question' => 'Apakah bisa membayar via online (Virtual Account atau QRIS)?',
                    'answer' => 'Untuk saat ini pembayaran online otomatis (Virtual Account & QRIS) belum bisa digunakan, namun sistem ini akan terus kami usahakan dan kembangkan. Mohon menunggu informasi resmi lebih lanjut.',
                ],
                [
                    'id' => 'faq_' . uniqid(),
                    'question' => 'Apakah bisa membayar secara offline / tunai langsung?',
                    'answer' => 'Bisa. Pembayaran tunai dapat dititipkan langsung ke santri yang bersangkutan atau datang langsung menemui pengurus pusat / bendahara pondok di kantor kasir pesantren.',
                ],
                [
                    'id' => 'faq_' . uniqid(),
                    'question' => 'Apakah bisa menyicil tagihan yang nominalnya cukup besar?',
                    'answer' => 'Bisa. Pada daftar tagihan santri, pilih tagihan yang ingin dibayar lalu tekan tombol bayar sebagian / cicil dan masukkan nominal yang ingin dibayarkan terlebih dahulu.',
                ],
                [
                    'id' => 'faq_' . uniqid(),
                    'question' => 'Apakah bisa menitipkan uang saku santri bersamaan dengan pembayaran?',
                    'answer' => 'Bisa. Wali santri dapat menitipkan uang saku santri bersamaan saat melakukan konfirmasi pembayaran ke bendahara atau melalui layanan kasir pondok.',
                ],
            ];
        }
    }

    public function addFaqItem(): void
    {
        $this->faqItems[] = [
            'id' => 'faq_' . uniqid(),
            'question' => '',
            'answer' => '',
        ];
    }

    public function removeFaqItem(int $index): void
    {
        if (isset($this->faqItems[$index])) {
            unset($this->faqItems[$index]);
            $this->faqItems = array_values($this->faqItems);
        }
    }

    public function moveFaqUp(int $index): void
    {
        if ($index > 0 && isset($this->faqItems[$index])) {
            $temp = $this->faqItems[$index - 1];
            $this->faqItems[$index - 1] = $this->faqItems[$index];
            $this->faqItems[$index] = $temp;
        }
    }

    public function moveFaqDown(int $index): void
    {
        if ($index < count($this->faqItems) - 1 && isset($this->faqItems[$index])) {
            $temp = $this->faqItems[$index + 1];
            $this->faqItems[$index + 1] = $this->faqItems[$index];
            $this->faqItems[$index] = $temp;
        }
    }

    public function save()
    {
        // Enforce Authorization lagi saat menyimpan
        if (!auth()->check() || (!auth()->user()->hasRole('super-admin') && !auth()->user()->hasRole('manajemen') && !auth()->user()->can('manage-roles'))) {
            abort(403, 'Anda tidak memiliki wewenang untuk mengelola CMS Portal Wali.');
        }

        $this->validate([
            'bank1_name_putra'        => 'required|string|max:100',
            'rekening_bsi_putra'      => 'required|string|max:50',
            'rekening_bsi_putra_an'   => 'required|string|max:100',

            'bank2_name_putra'        => 'nullable|string|max:100',
            'rekening_bri_putra'      => 'nullable|string|max:50',
            'rekening_bri_putra_an'   => 'nullable|string|max:100',

            'wa_bendahara_putra'      => 'required|string|max:20',
            'wa_bendahara_putra_name' => 'required|string|max:100',

            'bank1_name_putri'        => 'required|string|max:100',
            'rekening_bsi_putri'      => 'required|string|max:50',
            'rekening_bsi_putri_an'   => 'required|string|max:100',

            'bank2_name_putri'        => 'nullable|string|max:100',
            'rekening_bri_putri'      => 'nullable|string|max:50',
            'rekening_bri_putri_an'   => 'nullable|string|max:100',

            'wa_bendahara_putri'      => 'required|string|max:20',
            'wa_bendahara_putri_name' => 'required|string|max:100',

            'wali_announcement'       => 'nullable|string|max:500',
            'wali_popup_announcement_enabled' => 'boolean',
            'wali_popup_announcement_title' => $this->wali_popup_announcement_enabled ? 'required|string|max:150' : 'nullable|string|max:150',
            'wali_popup_announcement_message' => $this->wali_popup_announcement_enabled ? 'required|string|max:2000' : 'nullable|string|max:2000',
            'wali_popup_announcement_start' => 'nullable|date_format:Y-m-d',
            'wali_popup_announcement_end' => 'nullable|date_format:Y-m-d|after_or_equal:wali_popup_announcement_start',
            'wali_rekap_info'         => 'nullable|string|max:800',
            'wali_bill_period_cutoff' => 'nullable|date_format:Y-m-d',

            'faqItems'                => 'nullable|array',
            'faqItems.*.question'     => 'required|string|max:300',
            'faqItems.*.answer'       => 'required|string|max:1500',
        ], [
            'bank1_name_putra.required'    => 'Nama Bank 1 Putra wajib diisi.',
            'rekening_bsi_putra.required'  => 'Nomor Rekening Bank 1 Putra wajib diisi.',
            'bank1_name_putri.required'    => 'Nama Bank 1 Putri wajib diisi.',
            'rekening_bsi_putri.required'  => 'Nomor Rekening Bank 1 Putri wajib diisi.',
            'faqItems.*.question.required' => 'Pertanyaan FAQ wajib diisi.',
            'faqItems.*.answer.required'   => 'Jawaban FAQ wajib diisi.',
        ]);

        // Normalisasi nomor WhatsApp agar valid untuk wa.me
        $this->wa_bendahara_putra = static::normalizeWaNumber($this->wa_bendahara_putra);
        $this->wa_bendahara_putri = static::normalizeWaNumber($this->wa_bendahara_putri);

        $fields = [
            'wali_bank1_name_putra'  => ['section' => 'wali_portal', 'title' => 'Nama Bank 1 Putra', 'type' => 'text', 'value' => $this->bank1_name_putra],
            'wali_bsi_putra'         => ['section' => 'wali_portal', 'title' => 'No Rekening Bank 1 Putra', 'type' => 'text', 'value' => $this->rekening_bsi_putra],
            'wali_bsi_putra_an'      => ['section' => 'wali_portal', 'title' => 'Atas Nama Bank 1 Putra', 'type' => 'text', 'value' => $this->rekening_bsi_putra_an],

            'wali_bank2_name_putra'  => ['section' => 'wali_portal', 'title' => 'Nama Bank 2 Putra', 'type' => 'text', 'value' => $this->bank2_name_putra],
            'wali_bri_putra'         => ['section' => 'wali_portal', 'title' => 'No Rekening Bank 2 Putra', 'type' => 'text', 'value' => $this->rekening_bri_putra],
            'wali_bri_putra_an'      => ['section' => 'wali_portal', 'title' => 'Atas Nama Bank 2 Putra', 'type' => 'text', 'value' => $this->rekening_bri_putra_an],

            'wali_wa_putra'          => ['section' => 'wali_portal', 'title' => 'WA Bendahara Putra', 'type' => 'text', 'value' => $this->wa_bendahara_putra],
            'wali_wa_putra_name'     => ['section' => 'wali_portal', 'title' => 'Nama Bendahara Putra', 'type' => 'text', 'value' => $this->wa_bendahara_putra_name],

            'wali_bank1_name_putri'  => ['section' => 'wali_portal', 'title' => 'Nama Bank 1 Putri', 'type' => 'text', 'value' => $this->bank1_name_putri],
            'wali_bsi_putri'         => ['section' => 'wali_portal', 'title' => 'No Rekening Bank 1 Putri', 'type' => 'text', 'value' => $this->rekening_bsi_putri],
            'wali_bsi_putri_an'      => ['section' => 'wali_portal', 'title' => 'Atas Nama Bank 1 Putri', 'type' => 'text', 'value' => $this->rekening_bsi_putri_an],

            'wali_bank2_name_putri'  => ['section' => 'wali_portal', 'title' => 'Nama Bank 2 Putri', 'type' => 'text', 'value' => $this->bank2_name_putri],
            'wali_bri_putri'         => ['section' => 'wali_portal', 'title' => 'No Rekening Bank 2 Putri', 'type' => 'text', 'value' => $this->rekening_bri_putri],
            'wali_bri_putri_an'      => ['section' => 'wali_portal', 'title' => 'Atas Nama Bank 2 Putri', 'type' => 'text', 'value' => $this->rekening_bri_putri_an],

            'wali_wa_putri'          => ['section' => 'wali_portal', 'title' => 'WA Bendahara Putri', 'type' => 'text', 'value' => $this->wa_bendahara_putri],
            'wali_wa_putri_name'     => ['section' => 'wali_portal', 'title' => 'Nama Bendahara Putri', 'type' => 'text', 'value' => $this->wa_bendahara_putri_name],

            'wali_announcement'      => ['section' => 'wali_portal', 'title' => 'Pengumuman Portal Wali', 'type' => 'text', 'value' => $this->wali_announcement],
            'wali_popup_announcement_enabled' => ['section' => 'wali_portal', 'title' => 'Aktifkan Popup Pengumuman Portal Wali', 'type' => 'boolean', 'value' => $this->wali_popup_announcement_enabled ? '1' : '0'],
            'wali_popup_announcement_title' => ['section' => 'wali_portal', 'title' => 'Judul Popup Pengumuman Portal Wali', 'type' => 'text', 'value' => $this->wali_popup_announcement_title],
            'wali_popup_announcement_message' => ['section' => 'wali_portal', 'title' => 'Isi Popup Pengumuman Portal Wali', 'type' => 'textarea', 'value' => $this->wali_popup_announcement_message],
            'wali_popup_announcement_start' => ['section' => 'wali_portal', 'title' => 'Tanggal Mulai Popup Pengumuman Portal Wali', 'type' => 'date', 'value' => $this->wali_popup_announcement_start],
            'wali_popup_announcement_end' => ['section' => 'wali_portal', 'title' => 'Tanggal Akhir Popup Pengumuman Portal Wali', 'type' => 'date', 'value' => $this->wali_popup_announcement_end],
            'wali_rekap_info'        => ['section' => 'wali_portal', 'title' => 'Info Jadwal Rekap Bendahara', 'type' => 'text', 'value' => $this->wali_rekap_info],
            'wali_future_bill_cutoff' => ['section' => 'wali_portal', 'title' => 'Batas Periode Tagihan Pondok dan Kas Komplek Portal Wali', 'type' => 'month', 'value' => $this->wali_bill_period_cutoff !== '' ? substr($this->wali_bill_period_cutoff, 0, 7) : ''],
        ];

        foreach ($fields as $key => $data) {
            LandingPageContent::updateOrCreate(
                ['key' => $key],
                [
                    'value'   => $data['value'],
                    'type'    => $data['type'],
                    'section' => $data['section'],
                    'title'   => $data['title'],
                ]
            );
        }

        // Clean & Save FAQ items
        $cleanFaq = [];
        foreach ($this->faqItems as $item) {
            $q = trim($item['question'] ?? '');
            $a = trim($item['answer'] ?? '');
            if ($q !== '' && $a !== '') {
                $cleanFaq[] = [
                    'id' => $item['id'] ?? ('faq_' . uniqid()),
                    'question' => $q,
                    'answer' => $a,
                ];
            }
        }

        LandingPageContent::updateOrCreate(
            ['key' => 'wali_faq_items'],
            [
                'value'   => json_encode($cleanFaq, JSON_UNESCAPED_UNICODE),
                'type'    => 'json',
                'section' => 'wali_portal',
                'title'   => 'Daftar Tanya Jawab (FAQ) Portal Wali',
            ]
        );

        activity('security')
            ->causedBy(auth()->user())
            ->log("Telah memperbarui konfigurasi Nama Bank, Rekening, WA Bendahara & FAQ CMS Portal Wali.");

        $this->toastSuccess('Pengaturan CMS Portal Wali (Bank, Rekening, WhatsApp & FAQ) berhasil disimpan.');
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

    public function render()
    {
        return view('livewire.system.wali-portal-cms')->layout('layouts.app');
    }
}
