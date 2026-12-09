<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Private photos are only served to users who may view the staff record. */
class StaffPhotoController extends Controller
{
    public function __invoke(Staff $staff): StreamedResponse
    {
        Gate::authorize('view', $staff);
        $path = (string) $staff->photo_path;
        abort_if($path === '' || str_contains($path, '..') || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response(
            $path,
            basename($path),
            ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store, private']
        );
    }
}
