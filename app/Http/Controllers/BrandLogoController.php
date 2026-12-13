<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serve the configured pharmacy logo (`profile.logo`) from private/local storage.
 *
 * Strictly serves only the active setting file, verifies path traversal safety,
 * validates allowed image MIME types, and sends `nosniff` + cache headers.
 */
class BrandLogoController extends Controller
{
    private const ALLOWED_MIMES = [
        'image/png',
        'image/jpeg',
        'image/webp',
        'image/gif',
    ];

    public function __invoke(): Response
    {
        $resolved = pharmacy_logo_disk_and_path();
        abort_if($resolved === null, 404);

        [$diskName, $path] = $resolved;
        $disk = Storage::disk($diskName);
        $mime = $disk->mimeType($path) ?: 'image/png';

        abort_unless(in_array($mime, self::ALLOWED_MIMES, true), 404);

        return $disk->response($path, basename($path), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
