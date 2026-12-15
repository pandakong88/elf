<?php

namespace App\Support;

/**
 * Konfigurasi & helper terpusat Kop Surat Resmi Pondok Pesantren Putra-Putri Al-Fithroh.
 *
 * Dapat digunakan kembali oleh seluruh fitur cetak surat/dokumen PDF di sistem
 * melalui `@include('pdf.components.kop-resmi-alfithroh', ['unit' => 'L'|'P'|null])`.
 */
class KopResmiAlFithroh
{
    public const SUBTITLE     = 'PONDOK PESANTREN PUTRA-PUTRI';
    public const NAME         = 'AL-FITHROH';
    public const BASE_ADDRESS = 'Jejeran, Wonokromo, Pleret, Bantul, Yogyakarta';
    public const PHONE_PUTRA  = '0898-6626-0009';
    public const PHONE_PUTRI  = '0857-1328-5438';
    public const CITY         = 'Bantul';

    private static ?string $cachedLogoBase64 = null;

    /**
     * Alamat & nomor telepon resmi 1 baris yang otomatis menyesuaikan unit Putra / Putri.
     */
    public static function addressForUnit(?string $unit = null): string
    {
        $normalized = strtoupper(trim((string) $unit));

        return match ($normalized) {
            'L', 'PA', 'PUTRA' => self::BASE_ADDRESS . ' Telp. ' . self::PHONE_PUTRA,
            'P', 'PI', 'PUTRI' => self::BASE_ADDRESS . ' Telp. ' . self::PHONE_PUTRI,
            default            => self::BASE_ADDRESS . ' Telp. ' . self::PHONE_PUTRA . ' (Pa) / ' . self::PHONE_PUTRI . ' (Pi)',
        };
    }

    /**
     * Jika alamat memakai alamat standar Al-Fithroh (atau kosong), otomatis gunakan nomor telepon sesuai unit santri.
     * Jika admin menuliskan alamat kustom lain, tetap pertahankan alamat kustom tersebut.
     */
    public static function resolveAddress(?string $customAddress = null, ?string $unit = null): string
    {
        $trimmed = trim((string) $customAddress);
        if ($trimmed === '') {
            return self::addressForUnit($unit);
        }

        // Deteksi alamat standar Al-Fithroh agar nomor telepon otomatis menyesuaikan santri Putra vs Putri
        $isStandardAlFithroh = stripos($trimmed, 'Jejeran') !== false
            && stripos($trimmed, 'Wonokromo') !== false;

        if ($isStandardAlFithroh && in_array(strtoupper(trim((string) $unit)), ['L', 'P', 'PA', 'PI', 'PUTRA', 'PUTRI'], true)) {
            return self::addressForUnit($unit);
        }

        return $trimmed;
    }

    /**
     * Ambil Logo Resmi Hitam-Putih Al-Fithroh dalam format Data URI base64 (di-cache di memori untuk cetak massal).
     */
    public static function logoBase64(): ?string
    {
        if (self::$cachedLogoBase64 !== null) {
            return self::$cachedLogoBase64;
        }

        $bwPath = public_path('images/logo-alfithroh-bw.png');
        $fallbackPath = public_path('images/logo-alfithroh.png');
        $path = file_exists($bwPath) ? $bwPath : (file_exists($fallbackPath) ? $fallbackPath : null);

        if (!$path) {
            return null;
        }

        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }

        self::$cachedLogoBase64 = 'data:image/png;base64,' . base64_encode($raw);

        return self::$cachedLogoBase64;
    }
}
