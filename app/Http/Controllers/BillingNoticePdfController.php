<?php

namespace App\Http\Controllers;

use App\Modules\Keuangan\Models\BillingNotice;
use App\Modules\Keuangan\Models\BillingNoticeBatch;
use App\Modules\Keuangan\Services\BillingNoticeService;
use App\Traits\HasGenderScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BillingNoticePdfController extends Controller
{
    use HasGenderScope;

    /**
     * Ukuran kertas F4 / Folio Indonesia (215mm x 330mm) dalam satuan points (72 pt = 25.4 mm).
     */
    private const F4_PAPER = [0, 0, 609.45, 935.43];

    public function __construct(
        private BillingNoticeService $noticeService
    ) {}

    /**
     * Cetak / Unduh PDF F4 Massal untuk satu gelombang (bisa difilter per komplek, kelas, chunk, atau status belum lunas).
     */
    public function batchPdf(Request $request, string $batchId)
    {
        $this->authorizeKeuanganAccess();

        $batch = BillingNoticeBatch::findOrFail($batchId);
        $this->guardGenderScope($batch->gender_scope);

        $dormitoryId = $request->query('dormitory_id');
        $kelasName   = $request->query('kelas');
        $onlyUnpaid  = $request->boolean('only_unpaid', false);
        $mode        = $request->query('mode', 'stream'); // stream | download
        $chunk       = max(0, (int) $request->query('chunk', 0));
        $perChunk    = min(150, max(10, (int) $request->query('per_chunk', 50)));

        $notices = $batch->notices()
            ->when($dormitoryId, fn($q, $dId) => $q->where('dormitory_id', $dId))
            ->when($kelasName, fn($q, $k) => $q->where('kelas_name', $k))
            ->orderBy('dormitory_name')
            ->orderBy('room_name')
            ->orderBy('santri_name')
            ->get();

        if ($onlyUnpaid && $notices->isNotEmpty()) {
            $realization = $this->noticeService->computeBatchRealization($batch);
            $perNotice = $realization['per_notice'] ?? [];
            $notices = $notices->filter(function ($n) use ($perNotice) {
                $st = $perNotice[$n->id]['status'] ?? 'unpaid';
                return $st !== 'settled';
            })->values();
        }

        if ($chunk > 0) {
            $notices = $notices->forPage($chunk, $perChunk)->values();
        }

        if ($notices->isEmpty()) {
            abort(404, 'Tidak ada surat tagihan yang sesuai dengan filter untuk dicetak.');
        }

        // Update tracking cetak
        BillingNotice::whereIn('id', $notices->pluck('id')->all())->update([
            'last_printed_at' => now(),
        ]);
        BillingNotice::whereIn('id', $notices->pluck('id')->all())->increment('print_count');

        // Perpanjang batas memori & waktu untuk batch ratusan halaman F4
        @set_time_limit(180);
        @ini_set('memory_limit', '512M');

        $pdf = $this->buildPdf($batch, $notices);

        $slug = Str::slug(
            $batch->title
            . ($dormitoryId ? '-' . ($notices->first()?->dormitory_name ?? 'komplek') : '')
            . ($chunk > 0 ? "-bagian-{$chunk}" : '')
        );
        $filename = "Surat-Tagihan-F4-{$slug}.pdf";

        return $mode === 'download'
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }

    /**
     * Cetak / Unduh PDF F4 Satuan untuk 1 santri dari arsip.
     */
    public function noticePdf(Request $request, string $noticeId)
    {
        $this->authorizeKeuanganAccess();

        $notice = BillingNotice::with('batch')->findOrFail($noticeId);
        $batch = $notice->batch;

        $this->guardGenderScope($notice->santri_gender ?: $batch?->gender_scope);

        $notice->increment('print_count');
        $notice->update(['last_printed_at' => now()]);

        $mode = $request->query('mode', 'stream');
        $pdf = $this->buildPdf($batch, collect([$notice]));

        $filename = 'Surat-Tagihan-' . Str::slug($notice->santri_name) . '.pdf';

        return $mode === 'download'
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }

    private function buildPdf(BillingNoticeBatch $batch, Collection $notices)
    {
        $qrMap = [];
        if ($batch->show_qr_code ?? true) {
            foreach ($notices as $n) {
                $portalUrl = route('portal-wali.dashboard', $n->person_id) . '?show_future=1';
                $qrMap[$n->id] = BillingNoticeService::generateQrDataUri($portalUrl);
            }
        }

        $dompdfTempDir = storage_path('app/dompdf-temp');
        if (!is_dir($dompdfTempDir)) {
            @mkdir($dompdfTempDir, 0775, true);
        }

        return Pdf::loadView('pdf.surat-tagihan-f4', [
            'batch'               => $batch,
            'notices'             => $notices,
            'qrMap'               => $qrMap,
            'logoBase64'          => \App\Support\KopResmiAlFithroh::logoBase64(),
            'salamPembukaBase64'  => $this->loadPublicImageBase64('images/salam-pembuka.png'),
            'salamPenutupBase64'  => $this->loadPublicImageBase64('images/salam-penutup.png'),
            'primarySigBase64'    => $this->loadStorageImageBase64($batch->primary_signature_path),
            'secondarySigBase64'  => $this->loadStorageImageBase64($batch->secondary_signature_path),
            'portalBase'          => url('/portal-wali'),
        ])
        ->setPaper(self::F4_PAPER, 'portrait')
        ->setOption('tempDir', $dompdfTempDir)
        ->setOption('isHtml5ParserEnabled', true)
        ->setOption('isRemoteEnabled', false)
        ->setOption('defaultFont', 'DejaVu Serif');
    }

    private function loadPublicImageBase64(string $relativePath): ?string
    {
        $path = public_path($relativePath);
        return $this->encodeImageFile($path);
    }

    private function loadStorageImageBase64(?string $storagePath): ?string
    {
        if (empty($storagePath)) {
            return null;
        }
        $path = storage_path('app/public/' . ltrim($storagePath, '/'));
        return $this->encodeImageFile($path);
    }

    private function encodeImageFile(string $path): ?string
    {
        if (!file_exists($path) || !is_file($path)) {
            return null;
        }
        $data = @file_get_contents($path);
        if (!$data) {
            return null;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp'        => 'image/webp',
            'svg'         => 'image/svg+xml',
            default       => 'image/png',
        };
        return "data:{$mime};base64," . base64_encode($data);
    }

    private function authorizeKeuanganAccess(): void
    {
        $user = auth()->user();
        if (!$user) {
            abort(403);
        }

        $allowed = $user->hasRole([
            'super-admin', 'admin', 'manajemen', 'pengasuh',
            'bendahara', 'bendahara-pondok', 'bendahara-pusat',
            'bendahara-unit', 'bendahara-putra', 'bendahara-putri',
        ]) || $user->canAny([
            'view-tagihan', 'record-pembayaran', 'manage-billing-config', 'manage-setoran-kolektif',
        ]);

        if (!$allowed) {
            abort(403, 'Anda tidak memiliki izin mengakses surat tagihan keuangan.');
        }
    }

    private function guardGenderScope(?string $targetGender): void
    {
        $scope = $this->genderScope();
        if ($scope && $targetGender && $scope !== $targetGender) {
            abort(403, 'Akses dibatasi sesuai unit Putra/Putri Anda.');
        }
    }
}
