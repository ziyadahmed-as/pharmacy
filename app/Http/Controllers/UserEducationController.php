<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserEducation;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Securely serve private education-document files from the non-public storage disk.
 *
 * Access rules:
 *   - Caller must be authenticated.
 *   - Caller must hold `users.view` permission OR be the owner of the record.
 *   - The UserEducation record must belong to the User named in the URL.
 *   - File path must be safe (no directory traversal) and exist on disk.
 *
 * Safe MIME types (PDF, JPEG, PNG, WebP) are served inline; everything else is
 * forced to download, reducing XSS exposure via browser auto-open.
 *
 * Headers applied to every response:
 *   X-Content-Type-Options: nosniff
 *   Cache-Control: no-store, private
 *
 * Audit event: user.education.document.accessed
 */
class UserEducationController extends Controller
{
    /**
     * Serve the document file attached to the given education record.
     *
     * Route model binding resolves {user} → User and {education} → UserEducation.
     */
    public function show(User $user, UserEducation $education): Response
    {
        // ------------------------------------------------------------------ auth
        abort_unless(auth()->check(), 403);

        /** @var User $viewer */
        $viewer = auth()->user();

        $canView = $viewer->hasPermission('users.view') || $viewer->id === $user->id;
        abort_unless($canView, 403);

        // ------------------------------------------------------------------ ownership
        // Confirm the education record actually belongs to the user in the URL.
        // Mismatch is a 404, not a 403, to avoid leaking record existence.
        abort_if((int) $education->user_id !== (int) $user->id, 404);

        // ------------------------------------------------------------------ path safety
        $path = $education->file_path ?? '';

        abort_if($path === '', 404);
        abort_if(str_contains($path, '..'), 404);

        abort_unless(Storage::disk('private')->exists($path), 404);

        // ------------------------------------------------------------------ response
        $mime       = Storage::disk('private')->mimeType($path) ?: 'application/octet-stream';
        $safeInline = in_array($mime, [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
        ], true);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'no-store, private',
        ];

        // ------------------------------------------------------------------ audit
        AuditLogger::record(
            'user.education.document.accessed',
            $education,
            [],
            [],
            [
                'education_level'     => $education->education_level,
                'qualification_title' => $education->qualification_title,
                'target_user_id'      => $user->id,
            ],
            $viewer,
        );

        // ------------------------------------------------------------------ serve
        $filename = $education->file_name ?? basename($path);

        return $safeInline
            ? Storage::disk('private')->response($path, $filename, $headers)
            : Storage::disk('private')->download($path, $filename, $headers);
    }
}
