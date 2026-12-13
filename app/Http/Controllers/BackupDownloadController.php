<?php

namespace App\Http\Controllers;

use App\Models\BackupRun;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams an encrypted backup archive to the authenticated System Administrator.
 *
 * Access requirements:
 * - Authenticated System Administrator with `backup.run` permission.
 * - Rate-limited to 5 downloads per minute per user (throttle:5,1 on the route).
 * - Filename sanitised via route constraint ([A-Za-z0-9._\-]+) and additional
 *   basename() validation below to prevent path traversal.
 * - Only files that exist on the configured backup disk can be downloaded.
 *
 * @uc UC-37
 * @fr FR-8.10, FR-9.6
 * @ac AC-35
 */
class BackupDownloadController extends Controller
{
    public function download(Request $request, string $filename): StreamedResponse
    {
        /** @var \App\Models\User|null $user */
        $user = $request->user();

        // Double-check authorisation at the action level (belt-and-suspenders beyond the route middleware).
        abort_if(! $user || ! $user->isSystemAdmin() || ! $user->hasPermission('backup.run'), 403);

        // Sanitise the filename: strip directory components.
        $filename = basename($filename);

        if ($filename === '' || $filename === '.' || $filename === '..') {
            abort(400, 'Invalid backup filename.');
        }

        $diskName = (string) config('backup.disk', 'backup');
        $disk     = Storage::disk($diskName);

        if (! $disk->exists($filename)) {
            abort(404, 'Backup archive not found on disk.');
        }

        // Verify the file corresponds to a known BackupRun record (prevents downloading
        // files that were placed on the disk outside of the backup system).
        $run = BackupRun::where('filename', $filename)->first();
        if (! $run) {
            abort(404, 'Backup record not found.');
        }

        // Audit the download.
        AuditLogger::record(
            action: 'backup.downloaded',
            subject: $run,
            old: [],
            new: ['filename' => $filename],
            metadata: [
                'ip'      => $request->ip(),
                'user_id' => $user->id,
            ],
            user: $user,
            description: "Backup archive downloaded: {$filename}"
        );

        Log::info('Backup archive download', [
            'filename' => $filename,
            'user_id'  => $user->id,
            'ip'       => $request->ip(),
        ]);

        // Stream the file so it never touches the web root.
        return $disk->download($filename, $filename, [
            'Content-Type'              => 'application/octet-stream',
            'X-Content-Type-Options'    => 'nosniff',
            'Cache-Control'             => 'no-store, private',
            'Content-Security-Policy'   => "default-src 'none'",
        ]);
    }
}
