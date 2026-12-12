<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serve the user profile photo from local (non-public) storage.
 *
 * Falls back to the linked staff member's photo when the user has no photo
 * of their own. Only authenticated users who hold `users.view` or who are
 * fetching their own photo may access this endpoint.
 *
 * Cache-Control is set to `private, max-age=300` (5 minutes) so browsers
 * do not make a round-trip on every page load while still preventing shared
 * or proxy caches from storing sensitive images.
 *
 * @uc UC-35 @fr FR-8.1
 */
class UserPhotoController extends Controller
{
    public function show(User $user): Response
    {
        // ------------------------------------------------------------------ auth
        abort_unless(auth()->check(), 403);

        /** @var User $viewer */
        $viewer = auth()->user();

        $canView = $viewer->hasPermission('users.view') || $viewer->id === $user->id;
        abort_unless($canView, 403);

        // ------------------------------------------------------------------ path resolution
        $path = $user->profile_photo_path;

        // Fall back to the linked staff member's photo when the user has none.
        if (empty($path) && $user->staff && $user->staff->photo_path) {
            $path = $user->staff->photo_path;
        }

        // ------------------------------------------------------------------ path safety
        abort_if(empty($path) || str_contains($path, '..'), 404);

        $disk = Storage::disk('local');
        abort_if(! $disk->exists($path), 404);

        // ------------------------------------------------------------------ response
        $mime    = $disk->mimeType($path) ?: 'image/jpeg';
        $headers = [
            'Content-Type'           => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, max-age=300',
        ];

        return $disk->response($path, basename($path), $headers);
    }
}
