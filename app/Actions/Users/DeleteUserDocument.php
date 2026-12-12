<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Models\UserDocument;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Delete a user document record and its backing file from private storage.
 *
 * The actor must hold `users.manage`. An actor cannot delete their own
 * national_id document – that requires a manager or system admin who is a
 * different person from the document owner.
 *
 * @uc UC-35 @fr FR-8.1 @ac AC-28
 * Audit: user.document.deleted
 */
class DeleteUserDocument
{
    /**
     * Delete the given document (file + DB record).
     *
     * @throws ValidationException
     */
    public function execute(User $actor, UserDocument $document): void
    {
        Gate::forUser($actor)->authorize('users.manage');

        // ------------------------------------------------------------------ validation
        // An actor may not delete their own national_id document; only another
        // manager / SA who is not the document owner may do so.
        if (
            $document->user_id === $actor->id
            && $document->document_type === UserDocument::TYPE_NATIONAL_ID
        ) {
            throw ValidationException::withMessages([
                'document' => __('users.error.cannot_delete_own_national_id'),
            ]);
        }

        // ------------------------------------------------------------------ transaction
        DB::transaction(function () use ($actor, $document) {
            // Capture the full state before deletion for the audit trail.
            $old = [
                'id'                  => $document->id,
                'user_id'             => $document->user_id,
                'document_type'       => $document->document_type,
                'document_name'       => $document->document_name,
                'file_path'           => $document->file_path,
                'file_size'           => $document->file_size,
                'mime_type'           => $document->mime_type,
                'verification_status' => $document->verification_status,
                'uploaded_by'         => $document->uploaded_by,
                'issued_at'           => $document->issued_at?->toDateString(),
                'expires_at'          => $document->expires_at?->toDateString(),
            ];

            // Delete the backing file from private storage if it exists.
            if ($document->file_path && Storage::disk('private')->exists($document->file_path)) {
                Storage::disk('private')->delete($document->file_path);
            }

            // Write the audit entry before deleting the record so the subject
            // model is still a valid, persisted instance with a primary key.
            AuditLogger::record(
                'user.document.deleted',
                $document,
                $old,
                [],
                [
                    'type'        => $document->document_type,
                    'name'        => $document->document_name,
                    'target_id'   => $document->user_id,
                    'uploaded_by' => $document->uploaded_by,
                ],
                $actor,
            );

            $document->delete();
        });
    }
}
