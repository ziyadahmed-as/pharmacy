<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserDocument;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Securely serve private user documents from the non-public storage disk.
 *
 * Access rules:
 * - Caller must be authenticated.
 * - Caller must hold `users.manage` OR be the owner of the document.
 * - The document must belong to the route-bound user.
 * - File path must be safe (no directory traversal) and must exist on disk.
 *
 * Safe MIME types (images and PDF) are served inline; everything else is
 * forced to download, reducing XSS surface via browser auto-open.
 *
 * @uc UC-35 @fr FR-8.3
 * Audit: user.document.accessed
 */
class UserDocumentController extends Controller
{
    public function show(User $user, UserDocument $document): Response
    {
        // ------------------------------------------------------------------ auth
        abort_unless(auth()->check(), 403);

        /** @var User $viewer */
        $viewer = auth()->user();

        $canView = $viewer->hasPermission('users.manage') || $viewer->id === $user->id;
        abort_unless($canView, 403);

        // ------------------------------------------------------------------ ownership
        // Document must belong to the user named in the URL.
        abort_if($document->user_id !== $user->id, 404);

        // ------------------------------------------------------------------ path safety
        $path = $document->file_path;
        abort_if(empty($path) || str_contains($path, '..'), 404);
        abort_if(! Storage::disk('private')->exists($path), 404);

        // ------------------------------------------------------------------ response
        $mime       = Storage::disk('private')->mimeType($path) ?: 'application/octet-stream';
        $safeInline = in_array($mime, [
            'image/jpeg',
            'image/png',
            'image/webp',
            'application/pdf',
        ], true);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'no-store, private',
        ];

        AuditLogger::record(
            'user.document.accessed',
            $document,
            [],
            [],
            [
                'document_type'  => $document->document_type,
                'target_user_id' => $user->id,
            ],
            $viewer,
        );

        $filename = $document->file_name ?? basename($path);

        return $safeInline
            ? Storage::disk('private')->response($path, $filename, $headers)
            : Storage::disk('private')->download($path, $filename, $headers);
    }
}
