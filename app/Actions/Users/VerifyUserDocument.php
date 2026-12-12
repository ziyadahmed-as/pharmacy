<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Models\UserDocument;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mark a user document as verified or rejected.
 *
 * The actor must hold `users.manage`. Once verified or rejected, the document
 * retains the decision permanently in the audit trail; the action may be called
 * again to reverse a previous decision (e.g. to change from rejected → verified).
 *
 * @uc UC-35 @fr FR-8.1 @ac AC-28
 * Audit: user.document.verified | user.document.rejected
 */
class VerifyUserDocument
{
    /**
     * Verify or reject the given document.
     *
     * @param  string       $status  Must be `'verified'` or `'rejected'`.
     * @param  string|null  $notes   Optional notes; appended to any existing notes.
     *
     * @throws ValidationException
     */
    public function execute(
        User $actor,
        UserDocument $document,
        string $status,
        ?string $notes = null,
    ): UserDocument {
        Gate::forUser($actor)->authorize('users.manage');

        // ------------------------------------------------------------------ validation
        if (! in_array($status, [UserDocument::STATUS_VERIFIED, UserDocument::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'status' => __('users.error.invalid_verification_status'),
            ]);
        }

        // ------------------------------------------------------------------ transaction
        DB::transaction(function () use ($actor, $document, $status, $notes) {
            /** @var UserDocument $fresh */
            $fresh = UserDocument::whereKey($document->id)->lockForUpdate()->firstOrFail();

            $old = [
                'verification_status' => $fresh->verification_status,
                'verified_by'         => $fresh->verified_by,
                'verified_at'         => $fresh->verified_at?->toIso8601String(),
                'notes'               => $fresh->notes,
            ];

            // Build the new notes value: append to existing when both are present.
            $updatedNotes = $fresh->notes;
            if ($notes !== null && trim($notes) !== '') {
                $updatedNotes = $fresh->notes !== null
                    ? $fresh->notes . "\n" . trim($notes)
                    : trim($notes);
            }

            $fill = [
                'verification_status' => $status,
                'verified_by'         => $actor->id,
                'verified_at'         => now(),
                'notes'               => $updatedNotes,
            ];

            $fresh->forceFill($fill)->save();

            $new = [
                'verification_status' => $status,
                'verified_by'         => $actor->id,
                'verified_at'         => $fresh->verified_at?->toIso8601String(),
                'notes'               => $updatedNotes,
            ];

            $auditAction = $status === UserDocument::STATUS_VERIFIED
                ? 'user.document.verified'
                : 'user.document.rejected';

            AuditLogger::record(
                $auditAction,
                $fresh,
                $old,
                $new,
                [
                    'type'      => $fresh->document_type,
                    'name'      => $fresh->document_name,
                    'target_id' => $fresh->user_id,
                    'notes'     => $notes,
                ],
                $actor,
            );

            $document->setRawAttributes($fresh->getAttributes());
        });

        return $document->refresh();
    }
}
