<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Models\UserDocument;
use App\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Upload a document to a user account and persist the metadata.
 *
 * Files are always stored on the `private` disk under a path derived from the
 * target user's ID. The public disk is explicitly forbidden. MIME type is
 * validated both by extension and by finfo_file inspection of the actual bytes.
 *
 * @uc UC-35 @fr FR-8.1 @ac AC-28
 * Audit: user.document.uploaded
 */
class UploadUserDocument
{
    /**
     * Upload a document file and create the associated UserDocument record.
     *
     * @param  array<string, mixed>  $data  Keys: type (document_type), file (UploadedFile),
     *                                      document_name, issued_at, expires_at,
     *                                      issuing_authority, notes.
     *
     * @throws ValidationException
     */
    public function execute(User $actor, User $target, array $data): UserDocument
    {
        $canManage = Gate::forUser($actor)->check('users.manage');
        $isSelf    = $actor->id === $target->id;

        if (! $canManage && ! $isSelf) {
            Gate::forUser($actor)->authorize('users.manage');
        }

        // ------------------------------------------------------------------ validation
        $v = Validator::make($data, [
            'type'              => ['required', 'string', 'in:' . implode(',', UserDocument::TYPES)],
            'file'              => ['required', 'file', 'max:5120', 'mimes:pdf,png,jpg,jpeg,webp'],
            'document_name'     => ['required', 'string', 'max:255'],
            'issued_at'         => ['nullable', 'date'],
            'expires_at'        => ['nullable', 'date'],
            'issuing_authority' => ['nullable', 'string', 'max:255'],
            'notes'             => ['nullable', 'string', 'max:1000'],
        ]);

        $v->validate();

        /** @var UploadedFile $file */
        $file = $data['file'];

        // ------------------------------------------------------------------ MIME verification
        // Validate the actual byte signature – not just the client-supplied extension.
        $this->verifyMimeType($file);

        // ------------------------------------------------------------------ transaction
        return DB::transaction(function () use ($actor, $target, $data, $file) {
            $documentName = $data['document_name'] ?? 'doc';
            $extension    = strtolower($file->getClientOriginalExtension());

            $filename = uniqid('', true) . '_' . Str::slug($documentName) . '.' . $extension;
            $directory = 'user-docs/' . $target->id;

            // Store on the PRIVATE disk only – never public.
            $path = $file->storeAs($directory, $filename, 'private');

            if ($path === false) {
                throw ValidationException::withMessages(['file' => __('users.error.file_store_failed')]);
            }

            $document = UserDocument::create([
                'user_id'              => $target->id,
                'document_type'        => $data['type'],
                'document_name'        => $documentName,
                'file_path'            => $path,
                'file_size'            => $file->getSize(),
                'mime_type'            => $file->getMimeType(),
                'issued_at'            => $data['issued_at'] ?? null,
                'expires_at'           => $data['expires_at'] ?? null,
                'issuing_authority'    => $data['issuing_authority'] ?? null,
                'notes'                => $data['notes'] ?? null,
                'verification_status'  => UserDocument::STATUS_PENDING,
                'uploaded_by'          => $actor->id,
            ]);

            AuditLogger::record(
                'user.document.uploaded',
                $document,
                [],
                [],
                [
                    'type'      => $data['type'],
                    'name'      => $documentName,
                    'target_id' => $target->id,
                ],
                $actor,
            );

            return $document;
        });
    }

    /**
     * Inspect the actual file bytes with finfo to confirm the MIME type matches
     * the allowed set. Throws a ValidationException when it does not.
     *
     * @throws ValidationException
     */
    private function verifyMimeType(UploadedFile $file): void
    {
        $allowed = [
            'application/pdf',
            'image/png',
            'image/jpeg',
            'image/webp',
        ];

        // Prefer finfo_file for server-side byte inspection.
        if (function_exists('finfo_open')) {
            $finfo    = finfo_open(FILEINFO_MIME_TYPE);
            $realMime = finfo_file($finfo, $file->getRealPath());
            finfo_close($finfo);
        } else {
            // Fall back to Symfony's getMimeType() (still reads bytes, not client header).
            $realMime = $file->getMimeType();
        }

        if (! in_array($realMime, $allowed, true)) {
            throw ValidationException::withMessages([
                'file' => __('users.error.invalid_mime_type', ['mime' => $realMime]),
            ]);
        }
    }
}
