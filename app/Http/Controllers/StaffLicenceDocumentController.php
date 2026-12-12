<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use App\Models\StaffLicence;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Securely serve private staff-licence document files from the non-public storage disk.
 *
 * Access rules:
 *   - Caller must be authenticated.
 *   - Caller must hold `staff.manage` (Owner / PharmacyManager) OR hold
 *     `staff.view.own` AND the licence belongs to the viewer's own staff record.
 *   - The StaffLicence record must belong to the Staff member named in the URL.
 *   - File path must be safe (no directory traversal) and exist on disk.
 *
 * Safe MIME types (PDF, JPEG, PNG, WebP) are served inline; everything else is
 * forced to download, reducing XSS exposure via browser auto-open.
 *
 * Headers applied to every response:
 *   X-Content-Type-Options: nosniff
 *   Cache-Control: no-store, private
 *
 * Audit event: staff.licence.document.accessed
 */
class StaffLicenceDocumentController extends Controller
{
    /**
     * Serve the document file attached to the given staff licence record.
     *
     * Route model binding resolves {staff} → Staff and {licence} → StaffLicence.
     */
    public function show(Staff $staff, StaffLicence $licence): Response
    {
        // ------------------------------------------------------------------ auth
        abort_unless(auth()->check(), 403);

        /** @var User $viewer */
        $viewer = auth()->user();

        // Determine access:
        //   staff.manage  → full access (PM / Owner)
        //   staff.view.own → access only to their own staff record's documents
        $canManage  = $viewer->hasPermission('staff.manage');
        $canViewOwn = $viewer->hasPermission('staff.view.own');

        if ($canManage) {
            // Authorized: full access.
        } elseif ($canViewOwn) {
            // The viewer may only access documents belonging to their own staff record.
            $viewerStaff = $viewer->staff;

            abort_unless(
                $viewerStaff !== null && (int) $licence->staff_id === (int) $viewerStaff->id,
                403,
            );
        } else {
            abort(403);
        }

        // ------------------------------------------------------------------ ownership
        // Confirm the licence record actually belongs to the staff member in the URL.
        // Mismatch is a 404, not a 403, to avoid leaking record existence.
        abort_if((int) $licence->staff_id !== (int) $staff->id, 404);

        // ------------------------------------------------------------------ path safety
        $path = $licence->file_path ?? '';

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
            'staff.licence.document.accessed',
            $licence,
            [],
            [],
            [
                'licence_type' => $licence->licence_type,
                'number'       => $licence->number,
                'staff_id'     => $staff->id,
            ],
            $viewer,
        );

        // ------------------------------------------------------------------ serve
        $filename = $licence->file_name ?? basename($path);

        return $safeInline
            ? Storage::disk('private')->response($path, $filename, $headers)
            : Storage::disk('private')->download($path, $filename, $headers);
    }
}
