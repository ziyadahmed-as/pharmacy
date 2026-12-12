<?php

namespace App\Actions\Staff;

use App\Models\Staff;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Create or update a staff record.
 * Owner and Pharmacy Manager only (staff.manage permission).
 *
 * @uc UC-39 @fr FR-10.1,FR-10.2 @br BR-13 @ac AC-32
 */
class SaveStaffRecord
{
    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function execute(User $actor, array $data, ?Staff $staff = null): Staff
    {
        Gate::forUser($actor)->authorize('staff.manage');

        $validated = validator($data, [
            'name'                    => ['required', 'string', 'max:150'],
            'phone'                   => ['nullable', 'string', 'max:40'],
            'address'                 => ['nullable', 'string', 'max:500'],
            'id_number'               => ['nullable', 'string', 'max:60'],
            'title'                   => ['nullable', 'string', 'max:100'],
            'department'              => ['nullable', 'string', 'max:100'],
            'employee_number'         => ['nullable', 'string', 'max:50'],
            'employment_type'         => ['nullable', Rule::in(['full_time','part_time','contract','casual','intern'])],
            'hire_date'               => ['nullable', 'date'],
            'status'                  => ['required', Rule::in([Staff::ACTIVE, Staff::ON_LEAVE])],
            'emergency_contact_name'  => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'photo_path'              => ['nullable', 'string', 'max:255'],
        ])->validate();

        if ($staff && $staff->status === Staff::ENDED) {
            throw ValidationException::withMessages(['status' => __('staff.error.ended_locked')]);
        }

        return DB::transaction(function () use ($actor, $validated, $staff) {
            // Empty id_number means "keep existing" on update.
            if ($staff && ($validated['id_number'] ?? null) === null) {
                unset($validated['id_number']);
            }

            if ($staff) {
                $old = $staff->only(['name','title','department','phone','status','employment_type','employee_number']);
                $staff->update($validated);
                AuditLogger::record('staff.staff.updated', $staff->refresh(), $old, $staff->only(array_keys($old)), [], $actor);
                return $staff->refresh();
            }

            $created = Staff::create($validated);
            AuditLogger::record('staff.staff.created', $created, [], ['name' => $created->name, 'title' => $created->title], [], $actor);
            return $created;
        });
    }
}
