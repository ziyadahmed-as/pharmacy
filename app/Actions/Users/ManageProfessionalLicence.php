<?php

namespace App\Actions\Users;

use App\Models\Staff;
use App\Models\StaffLicence;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Manage professional licence records for a staff member.
 *
 * All file storage targets the 'private' disk only. MIME types are verified by
 * reading the actual file bytes (finfo) rather than trusting the client header.
 *
 * Authorization flows through StaffPolicy::manage, which requires the
 * `staff.manage` permission (Owner and PharmacyManager only).
 *
 * Licence numbers are NEVER auto-generated: they must come from the physical
 * licence document issued by the registration authority.
 *
 * Audit events:
 *   staff.licence.added
 *   staff.licence.updated
 *   staff.licence.verified
 *   staff.licence.rejected
 *   staff.licence.renewed          (renewal = retire old + add new)
 *   staff.licence.retired          (emitted on the old licence during renewal)
 *   staff.licence.deleted
 */
class ManageProfessionalLicence
{
    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Add a new professional licence to a staff member's record.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function add(User $actor, Staff $staff, array $data): StaffLicence
    {
        Gate::forUser($actor)->authorize('manage', Staff::class);

        $validated = $this->validateAdd($data);

        $fileAttributes = [];
        if (isset($data['file']) && $data['file'] instanceof UploadedFile) {
            $fileAttributes = $this->storeFile($data['file'], "staff-licences/{$staff->id}");
        }

        return DB::transaction(function () use ($actor, $staff, $validated, $fileAttributes) {
            /** @var StaffLicence $licence */
            $licence = StaffLicence::create(array_merge(
                [
                    'staff_id'              => $staff->id,
                    'verification_status'   => StaffLicence::STATUS_PENDING,
                    'is_current'            => true,
                    'licence_type'          => $validated['licence_type'],
                    'number'                => $validated['number'],
                    'issuing_body'          => $validated['issuing_body'],
                    'registration_authority' => $validated['registration_authority'] ?? null,
                    'category'              => $validated['category']              ?? null,
                    'issued_at'             => $validated['issued_at']             ?? null,
                    'expires_at'            => $validated['expires_at'],
                    'notes'                 => $validated['notes']                 ?? null,
                ],
                $fileAttributes,
            ));

            AuditLogger::record(
                'staff.licence.added',
                $licence,
                [],
                [
                    'licence_type'           => $licence->licence_type,
                    'number'                 => $licence->number,
                    'issuing_body'           => $licence->issuing_body,
                    'registration_authority' => $licence->registration_authority,
                    'category'               => $licence->category,
                    'issued_at'              => $licence->issued_at?->toDateString(),
                    'expires_at'             => $licence->expires_at?->toDateString(),
                    'has_document'           => ! empty($licence->file_path),
                    'is_current'             => $licence->is_current,
                ],
                ['staff_id' => $staff->id],
                $actor,
            );

            return $licence;
        });
    }

    /**
     * Update an existing professional licence record.
     *
     * Only fields present in $data are changed. If a new file is supplied the
     * old one is removed from the private disk.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function update(User $actor, StaffLicence $licence, array $data): StaffLicence
    {
        Gate::forUser($actor)->authorize('manage', Staff::class);

        $validated = $this->validateUpdate($data);

        $newFileAttributes = [];
        $oldFilePath       = null;

        if (isset($data['file']) && $data['file'] instanceof UploadedFile) {
            $oldFilePath       = $licence->file_path ?: null;
            $newFileAttributes = $this->storeFile($data['file'], "staff-licences/{$licence->staff_id}");
        }

        return DB::transaction(function () use ($actor, $licence, $validated, $newFileAttributes, $oldFilePath) {
            $old = [
                'licence_type'           => $licence->licence_type,
                'number'                 => $licence->number,
                'issuing_body'           => $licence->issuing_body,
                'registration_authority' => $licence->registration_authority,
                'category'               => $licence->category,
                'issued_at'              => $licence->issued_at?->toDateString(),
                'expires_at'             => $licence->expires_at?->toDateString(),
                'notes'                  => $licence->notes,
                'has_document'           => ! empty($licence->file_path),
            ];

            // Build the fill array from only what was validated (partial update).
            $fill = array_filter(
                array_intersect_key($validated, array_flip([
                    'licence_type',
                    'number',
                    'issuing_body',
                    'registration_authority',
                    'category',
                    'issued_at',
                    'expires_at',
                    'notes',
                ])),
                fn ($v) => $v !== null,
            );

            // Nullable fields that are explicitly set to null must be honored.
            foreach (['registration_authority', 'category', 'issued_at', 'notes'] as $nullable) {
                if (array_key_exists($nullable, $validated) && $validated[$nullable] === null) {
                    $fill[$nullable] = null;
                }
            }

            $fill = array_merge($fill, $newFileAttributes);

            $licence->forceFill($fill)->save();

            // Remove the old file after a successful save.
            if ($oldFilePath !== null && Storage::disk('private')->exists($oldFilePath)) {
                Storage::disk('private')->delete($oldFilePath);
            }

            $new = [
                'licence_type'           => $licence->licence_type,
                'number'                 => $licence->number,
                'issuing_body'           => $licence->issuing_body,
                'registration_authority' => $licence->registration_authority,
                'category'               => $licence->category,
                'issued_at'              => $licence->issued_at?->toDateString(),
                'expires_at'             => $licence->expires_at?->toDateString(),
                'notes'                  => $licence->notes,
                'has_document'           => ! empty($licence->file_path),
            ];

            AuditLogger::record(
                'staff.licence.updated',
                $licence,
                $old,
                $new,
                ['staff_id' => $licence->staff_id],
                $actor,
            );

            return $licence->refresh();
        });
    }

    /**
     * Verify or reject a professional licence.
     *
     * Requires the actor to hold `users.manage` on top of the standard
     * StaffPolicy::manage gate.
     *
     * @throws ValidationException
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function verify(
        User $actor,
        StaffLicence $licence,
        string $status,
        ?string $notes = null,
    ): StaffLicence {
        Gate::forUser($actor)->authorize('manage', Staff::class);

        if (! $actor->hasPermission('users.manage')) {
            abort(403, __('users.error.insufficient_permission'));
        }

        if (! in_array($status, [StaffLicence::STATUS_VERIFIED, StaffLicence::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'status' => __('users.error.invalid_verification_status'),
            ]);
        }

        return DB::transaction(function () use ($actor, $licence, $status, $notes) {
            /** @var StaffLicence $fresh */
            $fresh = StaffLicence::whereKey($licence->id)->lockForUpdate()->firstOrFail();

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
                'verification_status' => $status,
                'verified_by'         => $actor->id,
                'verified_at'         => now(),
                'notes'               => $updatedNotes,
            ])->save();

            $new = [
                'verification_status' => $status,
                'verified_by'         => $actor->id,
                'verified_at'         => $fresh->verified_at?->toIso8601String(),
                'notes'               => $updatedNotes,
            ];

            $auditAction = $status === StaffLicence::STATUS_VERIFIED
                ? 'staff.licence.verified'
                : 'staff.licence.rejected';

            AuditLogger::record(
                $auditAction,
                $fresh,
                $old,
                $new,
                ['staff_id' => $fresh->staff_id, 'notes' => $notes],
                $actor,
            );

            $licence->setRawAttributes($fresh->getAttributes());

            return $licence->refresh();
        });
    }

    /**
     * Renew a staff member's professional licence.
     *
     * The most recent current licence is marked as no longer current, then a
     * new record is created via add() with is_current=true. Both changes are
     * wrapped in a single database transaction.
     *
     * @param  array<string, mixed>  $data  Same shape as add().
     *
     * @throws ValidationException
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function renew(User $actor, Staff $staff, array $data): StaffLicence
    {
        Gate::forUser($actor)->authorize('manage', Staff::class);

        // Validate first so we do not retire the old licence on bad input.
        $this->validateAdd($data);

        return DB::transaction(function () use ($actor, $staff, $data) {
            // Retire the most recent current licence, if one exists.
            /** @var StaffLicence|null $currentLicence */
            $currentLicence = $staff->licences()->where('is_current', true)->orderByDesc('id')->first();

            if ($currentLicence !== null) {
                $oldRetireState = [
                    'is_current'  => $currentLicence->is_current,
                    'licence_type' => $currentLicence->licence_type,
                    'number'      => $currentLicence->number,
                    'expires_at'  => $currentLicence->expires_at?->toDateString(),
                ];

                $currentLicence->forceFill(['is_current' => false])->save();

                AuditLogger::record(
                    'staff.licence.retired',
                    $currentLicence,
                    $oldRetireState,
                    ['is_current' => false],
                    ['staff_id' => $staff->id, 'reason' => 'renewal'],
                    $actor,
                );
            }

            // Create the new licence record (add() runs its own authorization + validation).
            $newLicence = $this->add($actor, $staff, $data);

            // Emit a renewal-level audit event that ties old and new together.
            AuditLogger::record(
                'staff.licence.renewed',
                $newLicence,
                [],
                [
                    'licence_type' => $newLicence->licence_type,
                    'number'       => $newLicence->number,
                    'expires_at'   => $newLicence->expires_at?->toDateString(),
                    'is_current'   => $newLicence->is_current,
                ],
                [
                    'staff_id'            => $staff->id,
                    'previous_licence_id' => $currentLicence?->id,
                ],
                $actor,
            );

            return $newLicence;
        });
    }

    /**
     * Permanently delete a professional licence record and its associated document.
     *
     * Deletion is refused if the licence is current AND it is the only licence
     * on record for this staff member (removing it would leave the member with
     * no licence history at all).
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     * @throws ValidationException
     */
    public function delete(User $actor, StaffLicence $licence): void
    {
        Gate::forUser($actor)->authorize('manage', Staff::class);

        // Guard: refuse deletion of the sole current licence.
        if ($licence->is_current) {
            $totalCount = StaffLicence::where('staff_id', $licence->staff_id)->count();
            if ($totalCount === 1) {
                throw ValidationException::withMessages([
                    'licence' => __('staff.error.cannot_delete_only_current_licence'),
                ]);
            }
        }

        DB::transaction(function () use ($actor, $licence) {
            $filePath = $licence->file_path ?: null;

            AuditLogger::record(
                'staff.licence.deleted',
                $licence,
                [
                    'licence_type'  => $licence->licence_type,
                    'number'        => $licence->number,
                    'issuing_body'  => $licence->issuing_body,
                    'expires_at'    => $licence->expires_at?->toDateString(),
                    'is_current'    => $licence->is_current,
                    'had_document'  => ! empty($filePath),
                ],
                [],
                ['staff_id' => $licence->staff_id],
                $actor,
            );

            $licence->delete();

            if ($filePath !== null && Storage::disk('private')->exists($filePath)) {
                Storage::disk('private')->delete($filePath);
            }
        });
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Validate data for a new licence record (all required fields enforced).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validateAdd(array $data): array
    {
        $licenceTypes = array_keys(StaffLicence::TYPES);

        $v = Validator::make($data, [
            'licence_type'           => ['required', 'string', 'in:' . implode(',', $licenceTypes)],
            'number'                 => ['required', 'string', 'max:100'],
            'issuing_body'           => ['required', 'string', 'max:200'],
            'registration_authority' => ['nullable', 'string', 'max:200'],
            'category'               => ['nullable', 'string', 'max:100'],
            'issued_at'              => ['nullable', 'date'],
            'expires_at'             => ['required', 'date', 'after_or_equal:today'],
            'file'                   => ['nullable', 'file', 'max:5120', 'mimes:pdf,png,jpg,jpeg'],
            'notes'                  => ['nullable', 'string', 'max:1000'],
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
        $licenceTypes = array_keys(StaffLicence::TYPES);

        $v = Validator::make($data, [
            'licence_type'           => ['nullable', 'string', 'in:' . implode(',', $licenceTypes)],
            'number'                 => ['nullable', 'string', 'max:100'],
            'issuing_body'           => ['nullable', 'string', 'max:200'],
            'registration_authority' => ['nullable', 'string', 'max:200'],
            'category'               => ['nullable', 'string', 'max:100'],
            'issued_at'              => ['nullable', 'date'],
            'expires_at'             => ['nullable', 'date', 'after_or_equal:today'],
            'file'                   => ['nullable', 'file', 'max:5120', 'mimes:pdf,png,jpg,jpeg'],
            'notes'                  => ['nullable', 'string', 'max:1000'],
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
