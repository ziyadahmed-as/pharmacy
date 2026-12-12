<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Update a user's personal and account information.
 *
 * Password changes and role assignments are handled by dedicated actions.
 * Any authenticated user may update their own safe fields (name, phone, email,
 * locale). Privileged fields (username, notes, expires_at) require the actor to
 * hold `users.manage`. An actor with `users.manage` may also update other users.
 *
 * @uc UC-35 @fr FR-8.1 @ac AC-28
 * Audit: user.account.updated
 */
class UpdateUserProfile
{
    /**
     * @param  array<string, mixed>  $data  Partial map of fields to update.
     *
     * @throws ValidationException
     */
    public function execute(User $actor, User $target, array $data): User
    {
        $canManage = Gate::forUser($actor)->check('users.manage');
        $isSelf    = $actor->id === $target->id;

        // Authorization: must be able to manage users OR be updating own account.
        if (! $canManage && ! $isSelf) {
            Gate::forUser($actor)->authorize('users.manage');
        }

        // ------------------------------------------------------------------ build rules
        $rules = [];

        // Fields any user may update on their own account.
        if (isset($data['name'])) {
            $rules['name'] = ['required', 'string', 'max:150'];
        }
        if (isset($data['phone'])) {
            $rules['phone'] = ['nullable', 'string', 'max:40'];
        }
        if (isset($data['email'])) {
            $rules['email'] = [
                'nullable', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($target->id),
            ];
        }
        if (isset($data['locale'])) {
            $rules['locale'] = ['nullable', 'string', 'max:5'];
        }

        // profile_photo_path: caller manages the actual upload; we just persist the path.
        if (isset($data['profile_photo_path'])) {
            $rules['profile_photo_path'] = ['nullable', 'string', 'max:500'];
        }

        // Privileged fields: only actors with users.manage may supply these.
        if (isset($data['username'])) {
            if (! $canManage) {
                throw ValidationException::withMessages(['username' => __('users.error.username_requires_manage')]);
            }
            $rules['username'] = [
                'required', 'string', 'min:3', 'max:50',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($target->id),
            ];
        }
        if (isset($data['notes'])) {
            if (! $canManage) {
                throw ValidationException::withMessages(['notes' => __('users.error.notes_requires_manage')]);
            }
            $rules['notes'] = ['nullable', 'string'];
        }
        if (isset($data['expires_at'])) {
            if (! $canManage) {
                throw ValidationException::withMessages(['expires_at' => __('users.error.expires_requires_manage')]);
            }
            $rules['expires_at'] = ['nullable', 'date'];
        }

        // Run validation.
        $validated = Validator::make($data, $rules)->validate();

        if (empty($validated)) {
            // Nothing to update – return current state without touching the DB.
            return $target;
        }

        // ------------------------------------------------------------------ transaction
        DB::transaction(function () use ($actor, $target, $validated) {
            /** @var User $fresh */
            $fresh = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            // Capture old values only for the keys being updated.
            $old = collect($validated)
                ->keys()
                ->mapWithKeys(fn ($k) => [$k => $fresh->getAttribute($k)])
                ->all();

            $fresh->forceFill($validated)->save();

            // New values after the write.
            $new = collect($validated)
                ->keys()
                ->mapWithKeys(fn ($k) => [$k => $fresh->getAttribute($k)])
                ->all();

            AuditLogger::record(
                'user.account.updated',
                $fresh,
                $old,
                $new,
                ['target_username' => $fresh->username],
                $actor,
            );

            $target->setRawAttributes($fresh->getAttributes());
        });

        return $target->refresh();
    }
}
