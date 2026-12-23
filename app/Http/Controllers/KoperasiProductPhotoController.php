<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KoperasiProductPhotoController extends Controller
{
    public function show(Request $request): StreamedResponse
    {
        $path = (string) $request->query('path', '');

        if (
            !str_starts_with($path, 'koperasi/products/')
            || str_contains($path, '..')
            || str_contains($path, '\\')
        ) {
            abort(404);
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($path)) {
            abort(404);
        }

        $stream = $disk->readStream($path);
        if (!is_resource($stream)) {
            abort(404);
        }

        $mimeType = $disk->mimeType($path) ?: 'application/octet-stream';
        if (!str_starts_with($mimeType, 'image/')) {
            fclose($stream);
            abort(404);
        }

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type'           => $mimeType,
            'Content-Disposition'    => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'public, max-age=3600',
        ]);
    }
}
