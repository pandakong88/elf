<?php

namespace App\Modules\Koperasi\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KoperasiImageService
{
    /**
     * Kompres gambar (resize maks 1000px & konversi ke WebP kualitas 80) lalu simpan ke disk 'public'.
     *
     * @param UploadedFile|string $source UploadedFile atau path absolut file lokal
     * @param string $directory Direktori tujuan di disk public (misal: 'koperasi/products')
     * @param string|null $baseName Nama dasar file (opsional)
     * @return array{path: string, original_kb: float, compressed_kb: float, saved_percent: int}
     */
    public static function compressAndStore(
        UploadedFile|string $source,
        string $directory = 'koperasi/products',
        ?string $baseName = null,
        int $maxDimension = 1000,
        int $quality = 80
    ): array {
        $realPath = $source instanceof UploadedFile ? $source->getRealPath() : $source;
        $originalBytes = (is_string($realPath) && file_exists($realPath)) ? (int) filesize($realPath) : 0;

        $rawContents = (is_string($realPath) && file_exists($realPath))
            ? @file_get_contents($realPath)
            : false;

        $safeBase = $baseName
            ? Str::slug($baseName, '-') . '-' . strtolower(Str::random(5))
            : 'kitab-' . now()->format('YmdHis') . '-' . strtolower(Str::random(6));

        $directory = trim($directory, '/');

        // SVG catalog covers are stored as static vector images after stripping
        // active content and external references.
        if ($rawContents !== false && strtolower(pathinfo((string) $realPath, PATHINFO_EXTENSION)) === 'svg') {
            $safeSvg = self::sanitizeSvg($rawContents);
            $storedPath = $directory . '/' . $safeBase . '.svg';
            self::storePublicFile($storedPath, $safeSvg);
            $kb = round($originalBytes / 1024, 1);

            return [
                'path'          => $storedPath,
                'original_kb'   => $kb,
                'compressed_kb' => round(strlen($safeSvg) / 1024, 1),
                'saved_percent' => $originalBytes > 0
                    ? max(0, (int) round((1 - (strlen($safeSvg) / $originalBytes)) * 100))
                    : 0,
            ];
        }

        // Fallback jika GD tidak bisa membaca gambar
        if ($rawContents === false || !function_exists('imagecreatefromstring')) {
            if ($source instanceof UploadedFile) {
                $storedPath = $source->store($directory, 'public');
                if (!$storedPath || !Storage::disk('public')->exists($storedPath)) {
                    throw new \RuntimeException('Foto gagal disimpan di storage public.');
                }
            } else {
                $ext = pathinfo((string) $realPath, PATHINFO_EXTENSION) ?: 'jpg';
                $storedPath = $directory . '/' . $safeBase . '.' . $ext;
                self::storePublicFile($storedPath, (string) $rawContents);
            }
            $kb = round($originalBytes / 1024, 1);
            return [
                'path'          => $storedPath,
                'original_kb'   => $kb,
                'compressed_kb' => $kb,
                'saved_percent' => 0,
            ];
        }

        $srcImg = @imagecreatefromstring($rawContents);
        if (!$srcImg) {
            if ($source instanceof UploadedFile) {
                $storedPath = $source->store($directory, 'public');
                if (!$storedPath || !Storage::disk('public')->exists($storedPath)) {
                    throw new \RuntimeException('Foto gagal disimpan di storage public.');
                }
            } else {
                $ext = pathinfo((string) $realPath, PATHINFO_EXTENSION) ?: 'jpg';
                $storedPath = $directory . '/' . $safeBase . '.' . $ext;
                self::storePublicFile($storedPath, $rawContents);
            }
            $kb = round($originalBytes / 1024, 1);
            return [
                'path'          => $storedPath,
                'original_kb'   => $kb,
                'compressed_kb' => $kb,
                'saved_percent' => 0,
            ];
        }

        // Perbaiki rotasi EXIF jika ada (khusus foto kamera HP)
        if (function_exists('exif_read_data') && is_string($realPath) && file_exists($realPath)) {
            $exif = @exif_read_data($realPath);
            if (!empty($exif['Orientation'])) {
                $srcImg = match ((int) $exif['Orientation']) {
                    3 => imagerotate($srcImg, 180, 0) ?: $srcImg,
                    6 => imagerotate($srcImg, -90, 0) ?: $srcImg,
                    8 => imagerotate($srcImg, 90, 0) ?: $srcImg,
                    default => $srcImg,
                };
            }
        }

        $srcWidth = imagesx($srcImg);
        $srcHeight = imagesy($srcImg);

        $targetWidth = $srcWidth;
        $targetHeight = $srcHeight;

        if ($srcWidth > $maxDimension || $srcHeight > $maxDimension) {
            $ratio = min($maxDimension / max(1, $srcWidth), $maxDimension / max(1, $srcHeight));
            $targetWidth = max(1, (int) round($srcWidth * $ratio));
            $targetHeight = max(1, (int) round($srcHeight * $ratio));
        }

        $dstImg = imagecreatetruecolor($targetWidth, $targetHeight);

        // Pertahankan latar putih bersih jika PNG transparan dikonversi
        $white = imagecolorallocate($dstImg, 255, 255, 255);
        imagefilledrectangle($dstImg, 0, 0, $targetWidth, $targetHeight, $white);
        imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $targetWidth, $targetHeight, $srcWidth, $srcHeight);

        ob_start();
        $useWebp = function_exists('imagewebp');
        if ($useWebp) {
            imagewebp($dstImg, null, $quality);
            $ext = 'webp';
        } else {
            imagejpeg($dstImg, null, $quality);
            $ext = 'jpg';
        }
        $compressedBinary = (string) ob_get_clean();

        imagedestroy($srcImg);
        imagedestroy($dstImg);

        $storedPath = $directory . '/' . $safeBase . '.' . $ext;
        self::storePublicFile($storedPath, $compressedBinary);

        $compressedBytes = strlen($compressedBinary);
        $origKb = round($originalBytes / 1024, 1);
        $compKb = round($compressedBytes / 1024, 1);
        $savedPercent = $originalBytes > 0
            ? max(0, (int) round((1 - ($compressedBytes / $originalBytes)) * 100))
            : 0;

        return [
            'path'          => $storedPath,
            'original_kb'   => $origKb,
            'compressed_kb' => $compKb,
            'saved_percent' => $savedPercent,
        ];
    }

    private static function storePublicFile(string $path, string $contents): void
    {
        $disk = Storage::disk('public');
        if (!$disk->put($path, $contents) || !$disk->exists($path)) {
            throw new \RuntimeException('Foto gagal disimpan di storage public. Periksa konfigurasi disk dan izin tulis folder storage/app/public.');
        }
    }

    private static function sanitizeSvg(string $contents): string
    {
        if (strlen($contents) > 2 * 1024 * 1024 || preg_match('/<!DOCTYPE|<!ENTITY/i', $contents)) {
            throw new \InvalidArgumentException('File SVG tidak valid atau ukurannya terlalu besar.');
        }

        if (!class_exists(\DOMDocument::class)) {
            throw new \RuntimeException('Ekstensi DOM PHP diperlukan untuk memproses SVG.');
        }

        $previous = libxml_use_internal_errors(true);
        try {
            $document = new \DOMDocument();
            $document->resolveExternals = false;
            $document->substituteEntities = false;

            if (!$document->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS)) {
                throw new \InvalidArgumentException('Isi SVG tidak dapat dibaca.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $root = $document->documentElement;
        if (!$root || strtolower($root->localName) !== 'svg' || $root->namespaceURI !== 'http://www.w3.org/2000/svg') {
            throw new \InvalidArgumentException('File harus berupa SVG.');
        }

        $allowedElements = ['svg', 'g', 'rect', 'path', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan', 'defs', 'lineargradient', 'stop'];
        $allowedAttributes = ['xmlns', 'viewbox', 'width', 'height', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'd', 'points', 'fill', 'stroke', 'stroke-width', 'opacity', 'font-family', 'font-size', 'font-weight', 'text-anchor', 'dominant-baseline', 'transform', 'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'id'];

        $sanitizeNode = function (\DOMNode $node) use (&$sanitizeNode, $allowedElements, $allowedAttributes): void {
            foreach (iterator_to_array($node->childNodes) as $child) {
                if ($child instanceof \DOMElement) {
                    if (!in_array(strtolower($child->localName), $allowedElements, true)) {
                        $node->removeChild($child);
                        continue;
                    }

                    foreach (iterator_to_array($child->attributes) as $attribute) {
                        $name = strtolower($attribute->nodeName);
                        if (!in_array($name, $allowedAttributes, true) || str_contains(strtolower($attribute->value), 'url(')) {
                            $child->removeAttributeNode($attribute);
                        }
                    }

                    $sanitizeNode($child);
                } elseif (!$child instanceof \DOMText) {
                    $node->removeChild($child);
                }
            }
        };

        $sanitizeNode($root);

        return $document->saveXML($root) ?: throw new \InvalidArgumentException('SVG gagal dibersihkan.');
    }

    /**
     * Cocokkan nama file gambar dengan SKU kitab dan nomor slot foto (1, 2, atau 3).
     *
     * Contoh nama file yang didukung:
     * - KTB-001.jpg          -> SKU: KTB-001, Slot: 1
     * - KTB-001_1.png        -> SKU: KTB-001, Slot: 1
     * - KTB-001_2.jpg        -> SKU: KTB-001, Slot: 2
     * - KTB-001-3.webp       -> SKU: KTB-001, Slot: 3
     * - KTB-001 (2).jpeg     -> SKU: KTB-001, Slot: 2
     *
     * @param string $filename Nama file beserta ekstensi
     * @param array<string, mixed> $skuMap Array associative [UPPER_SKU => KoperasiProduct]
     * @return array{sku: string, slot: int}|null
     */
    public static function matchSkuAndSlot(string $filename, array $skuMap): ?array
    {
        $nameWithoutExt = strtoupper(trim(pathinfo($filename, PATHINFO_FILENAME)));
        if ($nameWithoutExt === '') {
            return null;
        }

        // 1. Cek jika persis sama dengan SKU (Slot 1)
        if (isset($skuMap[$nameWithoutExt])) {
            return ['sku' => $nameWithoutExt, 'slot' => 1];
        }

        // 2. Cek pola akhiran _1, _2, _3, -1, -2, -3, atau (1), (2), (3)
        if (preg_match('/^(.+?)(?:[_\-\s]+|\(\s*)([123])\)?$/', $nameWithoutExt, $matches)) {
            $candidateSku = trim($matches[1]);
            $slot = (int) $matches[2];
            if (isset($skuMap[$candidateSku])) {
                return ['sku' => $candidateSku, 'slot' => $slot];
            }
        }

        return null;
    }
}
