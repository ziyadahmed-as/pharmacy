<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Models\UserEducation;
use App\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Manage educational qualification records attached to a user account.
 *
 * All file storage targets the 'private' disk only. MIME types are verified by
 * reading the actual file bytes (finfo) rather than trusting the client header.
 *
 * Authorization flows through UserPolicy::update (which also covers document
 * management via the manageDocuments alias that delegates to update).
 *
 * Audit events:
 *   user.education.added
 *   user.education.updated
 *   user.education.verified
 *   user.education.rejected
 *   user.education.deleted
 */
class ManageUserEducation
{
    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Add a new educational qualification to the target user's profile.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function add(User $actor, User $target, array $data): UserEducation
    {
        Gate::forUser($actor)->authorize('update', $target);

        $validated = $this->validateAdd($data);

        $fileAttributes = [];
        if (isset($data['file']) && $data['file'] instanceof UploadedFile) {
            $fileAttributes = $this->storeFile($data['file'], "user-education/{$target->id}");
        }

        return DB::transaction(function () use ($actor, $target, $validated, $fileAttributes) {
            /** @var UserEducation $education */
            $education = UserEducation::create(array_merge(
                [
                    'user_id'              => $target->id,
                    'uploaded_by'          => $actor->id,
                    'verification_status'  => UserEducation::STATUS_PENDING,
                    'education_level'      => $validated['education_level'],
                    'qualification_title'  => $validated['qualification_title'],
                    'field_of_study'       => $validated['field_of_study']       ?? null,
                    'institution_name'     => $validated['institution_name'],
                    'institution_country'  => $validated['institution_country']  ?? null,
                    'graduation_year'      => $validated['graduation_year']      ?? null,
                    'certificate_reference' => $validated['certificate_reference'] ?? null,
                    'notes'                => $validated['notes']                ?? null,
                ],
                $fileAttributes,
            ));

            AuditLogger::record(
                'user.education.added',
                $education,
                [],
                [
                    'education_level'       => $education->education_level,
                    'qualification_title'   => $education->qualification_title,
                    'field_of_study'        => $education->field_of_study,
                    'institution_name'      => $education->institution_name,
                    'institution_country'   => $education->institution_country,
                    'graduation_year'       => $education->graduation_year,
                    'certificate_reference' => $education->certificate_reference,
                    'has_document'          => ! empty($education->file_path),
                ],
                ['target_user_id' => $target->id],
                $actor,
            );

            return $education;
        });
    }

    /**
     * Update an existing educational qualification record.
     *
     * Only fields that are present in $data are changed (partial update). If a
     * new file is supplied the old one is removed from the private disk.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function update(User $actor, UserEducation $education, array $data): UserEducation
    {
        Gate::forUser($actor)->authorize('update', $education->user);

        $validated = $this->validateUpdate($data);

        $newFileAttributes = [];
        $oldFilePath       = null;

        if (isset($data['file']) && $data['file'] instanceof UploadedFile) {
            $oldFilePath       = $education->file_path ?: null;
            $newFileAttributes = $this->storeFile($data['file'], "user-education/{$education->user_id}");
        }

        return DB::transaction(function () use ($actor, $education, $validated, $newFileAttributes, $oldFilePath) {
            $old = [
                'education_level'       => $education->education_level,
                'qualification_title'   => $education->qualification_title,
                'field_of_study'        => $education->field_of_study,
                'institution_name'      => $education->institution_name,
                'institution_country'   => $education->institution_country,
                'graduation_year'       => $education->graduation_year,
                'certificate_reference' => $education->certificate_reference,
                'notes'                 => $education->notes,
                'has_document'          => ! empty($education->file_path),
            ];

            // Build the fill array from only what was validated (partial update).
            $fill = array_filter(
                array_intersect_key($validated, array_flip([
                    'education_level',
                    'qualification_title',
                    'field_of_study',
                    'institution_name',
                    'institution_country',
                    'graduation_year',
                    'certificate_reference',
                    'notes',
                ])),
                fn ($v) => $v !== null,
            );

            // Nullable fields that are explicitly set to null must be honored.
            foreach (['field_of_study', 'institution_country', 'graduation_year', 'certificate_reference', 'notes'] as $nullable) {
                if (array_key_exists($nullable, $validated) && $validated[$nullable] === null) {
                    $fill[$nullable] = null;
                }
            }

            $fill = array_merge($fill, $newFileAttributes);

            $education->forceFill($fill)->save();

            // Remove the old file after a successful save so we never orphan the new one.
            if ($oldFilePath !== null && Storage::disk('private')->exists($oldFilePath)) {
                Storage::disk('private')->delete($oldFilePath);
            }

            $new = [
                'education_level'       => $education->education_level,
                'qualification_title'   => $education->qualification_title,
                'field_of_study'        => $education->field_of_study,
                'institution_name'      => $education->institution_name,
                'institution_country'   => $education->institution_country,
                'graduation_year'       => $education->graduation_year,
                'certificate_reference' => $education->certificate_reference,
                'notes'                 => $education->notes,
                'has_document'          => ! empty($education->file_path),
            ];

            AuditLogger::record(
                'user.education.updated',
                $education,
                $old,
                $new,
                ['target_user_id' => $education->user_id],
                $actor,
            );

            return $education->refresh();
        });
    }

    /**
     * Verify or reject an educational qualification.
     *
     * Requires the actor to hold `users.manage` on top of the standard
     * UserPolicy::update gate so that only privileged managers can verify.
     *
     * @throws ValidationException
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function verify(
        User $actor,
        UserEducation $education,
        string $status,
        ?string $notes = null,
    ): UserEducation {
        Gate::forUser($actor)->authorize('update', $education->user);

        if (! $actor->hasPermission('users.manage')) {
            abort(403, __('users.error.insufficient_permission'));
        }

        if (! in_array($status, [UserEducation::STATUS_VERIFIED, UserEducation::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'status' => __('users.error.invalid_verification_status'),
            ]);
        }

        return DB::transaction(function () use ($actor, $education, $status, $notes) {
            /** @var UserEducation $fresh */
            $fresh = UserEducation::whereKey($education->id)->lockForUpdate()->firstOrFail();

            $old = [
                'verification_status' => $fresh->verification_status,
                'verified_by'         => $fresh->verified_by,
                'verified_at'         => $fresh->verified_at?->toIso8601String(),
                'notes'               => $fresh->notes,
            ];

            // Append the new notes to any that already exist.
            $updatedNotes = $fresh->notes;
            if ($notes !== null && trim($notes) !== '') {
                $updatedNotes = $fresh->notes !== null
                    ? $fresh->notes . "\n" . trim($notes)
                    : trim($notes);
            }

            $fresh->forceFill([
                'verification_status'  => $status,
                'verified_by'          => $actor->id,
                'verified_at'          => now(),
                'verification_notes'   => $updatedNotes,
            ])->save();

            $new = [
                'verification_status' => $status,
                'verified_by'         => $actor->id,
                'verified_at'         => $fresh->verified_at?->toIso8601String(),
                'notes'               => $updatedNotes,
            ];

            $auditAction = $status === UserEducation::STATUS_VERIFIED
                ? 'user.education.verified'
                : 'user.education.rejected';

            AuditLogger::record(
                $auditAction,
                $fresh,
                $old,
                $new,
                [
                    'target_user_id' => $fresh->user_id,
                    'notes'          => $notes,
                ],
                $actor,
            );

            $education->setRawAttributes($fresh->getAttributes());

            return $education->refresh();
        });
    }

    /**
     * Permanently delete an educational qualification and its associated document.
     *
     * The audit entry is written inside the transaction before the row is
     * deleted so the subject key is still resolvable if audit reads it back.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function delete(User $actor, UserEducation $education): void
    {
        Gate::forUser($actor)->authorize('update', $education->user);

        DB::transaction(function () use ($actor, $education) {
            $filePath = $education->file_path ?: null;

            AuditLogger::record(
                'user.education.deleted',
                $education,
                [
                    'education_level'       => $education->education_level,
                    'qualification_title'   => $education->qualification_title,
                    'institution_name'      => $education->institution_name,
                    'graduation_year'       => $education->graduation_year,
                    'verification_status'   => $education->verification_status,
                    'had_document'          => ! empty($filePath),
                ],
                [],
                ['target_user_id' => $education->user_id],
                $actor,
            );

            $education->delete();

            // Remove the file from disk after the row is gone so a rollback
            // would re-create the row but cannot restore the file (acceptable:
            // the row is the authoritative record; the file is supplementary).
            if ($filePath !== null && Storage::disk('private')->exists($filePath)) {
                Storage::disk('private')->delete($filePath);
            }
        });
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Validate data for a new education record (all required fields enforced).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validateAdd(array $data): array
    {
        $v = Validator::make($data, [
            'education_level'      => ['required', 'string', 'in:' . implode(',', UserEducation::LEVELS)],
            'qualification_title'  => ['required', 'string', 'max:200'],
            'field_of_study'       => ['nullable', 'string', 'max:200'],
            'institution_name'     => ['required', 'string', 'max:300'],
            'institution_country'  => ['nullable', 'string', 'max:100'],
            'graduation_year'      => ['nullable', 'integer', 'min:1950', 'max:' . date('Y')],
            'certificate_reference' => ['nullable', 'string', 'max:100'],
            'file'                 => ['nullable', 'file', 'max:5120', 'mimes:pdf,png,jpg,jpeg'],
            'notes'                => ['nullable', 'string', 'max:1000'],
        ]);

        return $v->validate();
    }

    /**
     * Validate data for an update (all fields nullable for partial updates).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validateUpdate(array $data): array
    {
        $v = Validator::make($data, [
            'education_level'      => ['nullable', 'string', 'in:' . implode(',', UserEducation::LEVELS)],
            'qualification_title'  => ['nullable', 'string', 'max:200'],
            'field_of_study'       => ['nullable', 'string', 'max:200'],
            'institution_name'     => ['nullable', 'string', 'max:300'],
            'institution_country'  => ['nullable', 'string', 'max:100'],
            'graduation_year'      => ['nullable', 'integer', 'min:1950', 'max:' . date('Y')],
            'certificate_reference' => ['nullable', 'string', 'max:100'],
            'file'                 => ['nullable', 'file', 'max:5120', 'mimes:pdf,png,jpg,jpeg'],
            'notes'                => ['nullable', 'string', 'max:1000'],
        ]);

        return $v->validate();
    }

    /**
     * Validate the actual file bytes via finfo, then store to the private disk.
     *
     * @return array<string, mixed>  File-related columns ready for model fill.
     *
     * @throws ValidationException
     */
    private function storeFile(UploadedFile $file, string $directory): array
    {
        $this->verifyMimeType($file);

        $extension = strtolower($file->getClientOriginalExtension());
        $filename  = uniqid('', true) . '.' . $extension;

        $path = $file->storeAs($directory, $filename, 'private');

        if ($path === false) {
            throw ValidationException::withMessages([
                'file' => __('users.error.file_store_failed'),
            ]);
        }

        return [
            'file_path'  => $path,
            'file_name'  => $file->getClientOriginalName(),
            'file_size'  => $file->getSize(),
            'mime_type'  => $file->getMimeType(),
        ];
    }

    /**
     * Inspect actual file bytes with finfo to confirm the MIME type is allowed.
     *
     * @throws ValidationException
     */
    private function verifyMimeType(UploadedFile $file): void
    {
        $allowed = [
            'application/pdf',
            'image/png',
            'image/jpeg',
        ];

        if (function_exists('finfo_open')) {
            $finfo    = finfo_open(FILEINFO_MIME_TYPE);
            $realMime = finfo_file($finfo, $file->getRealPath());
            finfo_close($finfo);
        } else {
            $realMime = $file->getMimeType();
        }

        if (! in_array($realMime, $allowed, true)) {
            throw ValidationException::withMessages([
                'file' => __('users.error.invalid_mime_type', ['mime' => $realMime]),
            ]);
        }
    }
}
