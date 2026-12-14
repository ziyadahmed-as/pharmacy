<?php

namespace App\Livewire\Users;

use App\Actions\Users\UpdateUserProfile;
use App\Models\Role;
use App\Models\Staff;
use App\Models\StaffLicence;
use App\Models\User;
use App\Models\UserEducation;
use App\Policies\UserPolicy;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Multi-section create / edit form for user accounts.
 *
 * Sections: personal | employment | education | licence | credentials | roles
 *
 * Create mode (userId = null): full form with password, inline education +
 *   licence capture, and role assignment in one transaction.
 * Edit mode (userId = set): personal fields delegate to UpdateUserProfile;
 *   password is never touched here; roles are re-synced with policy guard.
 *
 * @uc UC-35  @fr FR-8.1,FR-8.2  @ac AC-28
 */
class CreateEdit extends Component
{
    use WithFileUploads;

    // -------------------------------------------------------------------------
    // Identity
    // -------------------------------------------------------------------------

    #[Locked]
    public ?int $userId = null;

    public string $activeSection = 'personal';

    // -------------------------------------------------------------------------
    // Personal
    // -------------------------------------------------------------------------

    public string $firstName             = '';
    public string $middleName            = '';
    public string $lastName              = '';
    public string $gender                = '';
    public string $dateOfBirth           = '';
    public string $phone                 = '';
    public string $email                 = '';
    public string $address               = '';
    public string $emergencyContactName  = '';
    public string $emergencyContactPhone = '';
    public string $locale                = '';
    public string $notes                 = '';

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $profilePhoto = null;

    // -------------------------------------------------------------------------
    // Employment (name & phone derived automatically from Personal Information)
    // -------------------------------------------------------------------------

    public ?int   $staffId        = null;
    public bool   $createNewStaff = true;
    public string $staffTitle     = '';
    public string $staffDepartment = '';
    public string $employeeNumber = '';
    public string $staffIdNumber  = '';
    public string $employmentType = 'full_time';
    public string $staffHireDate  = '';
    public string $staffStatus    = 'active';

    // -------------------------------------------------------------------------
    // Education (multiple qualifications & all educational documents on create)
    // -------------------------------------------------------------------------

    /** @var array<int, array<string, mixed>> */
    public array $educations = [];

    // -------------------------------------------------------------------------
    // Professional licence (one record captured on create)
    // -------------------------------------------------------------------------

    public string $licType                 = '';
    public string $licNumber               = '';   // NEVER auto-generated
    public string $licIssuingBody          = '';
    public string $licRegistrationAuthority = '';
    public string $licCategory             = '';
    public string $licIssuedAt             = '';
    public string $licExpiresAt            = '';

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $licFile  = null;
    public string $licNotes = '';

    // -------------------------------------------------------------------------
    // Credentials
    // -------------------------------------------------------------------------

    public string $username             = '';
    public string $password             = '';
    public string $passwordConfirmation = '';
    public bool   $generatePassword     = false;
    public bool   $mustChangePassword   = true;
    public string $accountStatus        = 'active';
    public string $expiresAt            = '';

    // -------------------------------------------------------------------------
    // Roles
    // -------------------------------------------------------------------------

    /** @var list<string> */
    public array $selectedRoles = [];

    // -------------------------------------------------------------------------
    // Lifecycle
    // -------------------------------------------------------------------------

    public function mount(?User $user = null): void
    {
        Gate::authorize('update', $user ?? new User);

        if ($user && $user->exists) {
            $this->userId = $user->id;

            // Personal
            $this->firstName             = $user->first_name ?? '';
            $this->middleName            = $user->middle_name ?? '';
            $this->lastName              = $user->last_name  ?? '';
            $this->gender                = $user->gender     ?? '';
            $this->dateOfBirth           = $user->date_of_birth?->toDateString() ?? '';
            $this->phone                 = $user->phone      ?? '';
            $this->email                 = $user->email      ?? '';
            $this->address               = $user->address    ?? '';
            $this->emergencyContactName  = $user->emergency_contact_name  ?? '';
            $this->emergencyContactPhone = $user->emergency_contact_phone ?? '';
            $this->locale                = $user->locale ?? '';
            $this->notes                 = $user->notes  ?? '';

            // Credentials
            $this->username           = $user->username;
            $this->accountStatus      = $user->account_status;
            $this->expiresAt          = $user->expires_at?->toDateString() ?? '';
            $this->mustChangePassword = (bool) $user->must_change_password;

            // Roles
            $this->selectedRoles = $user->roles->pluck('slug')->toArray();

            // Employment – link to existing staff record
            $this->createNewStaff = false;
            if ($user->staff) {
                $staff                   = $user->staff;
                $this->staffId           = $staff->id;
                $this->staffTitle        = $staff->title          ?? '';
                $this->staffDepartment   = $staff->department     ?? '';
                $this->employeeNumber    = $staff->employee_number ?? '';
                $this->employmentType    = $staff->employment_type ?? 'full_time';
                $this->staffHireDate     = $staff->hire_date?->toDateString() ?? '';
                $this->staffStatus       = $staff->status         ?? 'active';
            } else {
                $this->createNewStaff = true;
            }
        } else {
            // Create-mode defaults: register Staff record during account creation
            $this->mustChangePassword = true;
            $this->accountStatus      = 'active';
            $this->createNewStaff     = true;
            $this->educations         = [$this->blankEducationRow()];
        }
    }

    // -------------------------------------------------------------------------
    // Watchers & Education Rows
    // -------------------------------------------------------------------------

    public function addEducation(): void
    {
        $this->educations[] = $this->blankEducationRow();
    }

    public function removeEducation(int $index): void
    {
        if (count($this->educations) <= 1) {
            $this->educations = [$this->blankEducationRow()];

            return;
        }
        unset($this->educations[$index]);
        $this->educations = array_values($this->educations);
    }

    public function removeEducationFile(int $index, int $fileIndex): void
    {
        if (! isset($this->educations[$index]['files'][$fileIndex])) {
            return;
        }
        unset($this->educations[$index]['files'][$fileIndex]);
        $this->educations[$index]['files'] = array_values($this->educations[$index]['files']);
    }

    /** @return array<string, mixed> */
    private function blankEducationRow(): array
    {
        return [
            'education_level' => '',
            'qualification_title' => '',
            'field_of_study' => '',
            'institution_name' => '',
            'institution_country' => '',
            'graduation_year' => '',
            'certificate_reference' => '',
            'notes' => '',
            'files' => [],
        ];
    }

    private function fullNameFromPersonal(): string
    {
        return trim(implode(' ', array_filter([
            $this->firstName,
            $this->middleName,
            $this->lastName,
        ])));
    }

    public function updatedGeneratePassword(): void
    {
        if ($this->generatePassword) {
            $generated                  = Str::password(14, symbols: false);
            $this->password             = $generated;
            $this->passwordConfirmation = $generated;
        }
    }

    // -------------------------------------------------------------------------
    // Validation helpers
    // -------------------------------------------------------------------------

    private function validationRules(): array
    {
        $isCreate = $this->userId === null;

        $rules = [
            // Personal
            'firstName'  => ['required', 'string', 'max:80'],
            'lastName'   => ['required', 'string', 'max:80'],
            'middleName' => ['nullable', 'string', 'max:80'],
            'gender'     => ['nullable', 'in:male,female,other'],
            'dateOfBirth' => ['nullable', 'date', 'before:today'],
            'phone'      => ['nullable', 'string', 'max:40'],
            'address'    => ['nullable', 'string', 'max:500'],
            'emergencyContactName'  => ['nullable', 'string', 'max:150'],
            'emergencyContactPhone' => ['nullable', 'string', 'max:40'],
            'locale'     => ['nullable', 'string', 'max:5'],
            'notes'      => ['nullable', 'string'],
            'profilePhoto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            // Email & username (uniqueness ignores current record in edit mode)
            'email' => [
                'nullable', 'email', 'max:255',
                $isCreate
                    ? Rule::unique('users', 'email')
                    : Rule::unique('users', 'email')->ignore($this->userId),
            ],
            'username' => [
                'required', 'string', 'min:3', 'max:50',
                'regex:/^[A-Za-z0-9._-]+$/',
                $isCreate
                    ? Rule::unique('users', 'username')
                    : Rule::unique('users', 'username')->ignore($this->userId),
            ],

            // Account
            'accountStatus' => ['required', 'in:active,pending_approval,deactivated'],
            'expiresAt'     => ['nullable', 'date'],

            // Roles
            'selectedRoles'   => ['required', 'array', 'min:1'],
            'selectedRoles.*' => ['in:owner,pharmacy_manager,pharmacy_staff'],

            // Employment fields (Employee Name & Phone automatically use Personal Information)
            'staffId'        => ['nullable', 'integer', 'exists:staff,id'],
            'staffTitle'     => ['nullable', 'string', 'max:100'],
            'staffDepartment' => ['nullable', 'string', 'max:100'],
            'employeeNumber' => ['nullable', 'string', 'max:50'],
            'staffIdNumber'  => ['nullable', 'string', 'max:60'],
            'employmentType' => ['nullable', 'in:full_time,part_time,contract,casual,intern'],
            'staffHireDate'  => ['nullable', 'date'],
            'staffStatus'    => ['required', 'in:active,on_leave'],

            // Multiple educational qualifications & all supporting documents on create
            'educations'                          => ['array'],
            'educations.*.education_level'        => ['nullable', 'in:bachelor,master,phd,diploma,certificate,other'],
            'educations.*.qualification_title'    => ['nullable', 'string', 'max:200'],
            'educations.*.field_of_study'         => ['nullable', 'string', 'max:200'],
            'educations.*.institution_name'       => ['nullable', 'string', 'max:300'],
            'educations.*.institution_country'    => ['nullable', 'string', 'max:100'],
            'educations.*.graduation_year'        => ['nullable', 'integer', 'min:1950', 'max:'.(int) date('Y')],
            'educations.*.certificate_reference'  => ['nullable', 'string', 'max:100'],
            'educations.*.notes'                  => ['nullable', 'string', 'max:1000'],
            'educations.*.files'                  => ['nullable', 'array'],
            'educations.*.files.*'                => ['file', 'max:5120', 'mimes:pdf,png,jpg,jpeg'],

            // Professional licence (optional on create; not re-captured on edit)
            'licType'       => ['nullable', 'in:pharmacist_licence,pharmacy_technician_licence,other'],
            'licNumber'     => ['required_with:licType', 'nullable', 'string', 'max:100'],
            'licIssuingBody' => ['required_with:licType', 'nullable', 'string', 'max:200'],
            'licExpiresAt'  => ['required_with:licType', 'nullable', 'date'],
            'licFile'       => ['nullable', 'file', 'max:5120', 'mimes:pdf,png,jpg,jpeg'],
        ];

        // Password only required in create mode
        if ($isCreate) {
            $rules['password'] = ['required', 'string', 'min:8', 'same:passwordConfirmation'];
        }

        // Education + licence not re-validated in edit mode
        if (! $isCreate) {
            foreach ([
                'educations', 'educations.*.education_level', 'educations.*.qualification_title',
                'educations.*.field_of_study', 'educations.*.institution_name',
                'educations.*.institution_country', 'educations.*.graduation_year',
                'educations.*.certificate_reference', 'educations.*.notes',
                'educations.*.files', 'educations.*.files.*',
                'licType', 'licNumber', 'licIssuingBody', 'licExpiresAt', 'licFile',
            ] as $field) {
                unset($rules[$field]);
            }
        }

        return $rules;
    }

    public function save(): mixed
    {
        Gate::authorize('users.manage');

        $this->validate($this->validationRules());

        if ($this->userId === null) {
            $this->validatePopulatedEducations();

            return $this->saveCreate();
        }

        return $this->saveEdit();
    }

    private function validatePopulatedEducations(): void
    {
        $errors = [];

        foreach ($this->educations as $idx => $row) {
            $hasFiles = ! empty($row['files']) && count($row['files']) > 0;
            $hasAny = $hasFiles
                || trim((string) ($row['education_level'] ?? '')) !== ''
                || trim((string) ($row['qualification_title'] ?? '')) !== ''
                || trim((string) ($row['institution_name'] ?? '')) !== ''
                || trim((string) ($row['field_of_study'] ?? '')) !== ''
                || trim((string) ($row['certificate_reference'] ?? '')) !== '';

            if (! $hasAny) {
                continue;
            }

            if (trim((string) ($row['education_level'] ?? '')) === '') {
                $errors["educations.{$idx}.education_level"] = __('validation.required', ['attribute' => __('users.edu_level')]);
            }
            if (trim((string) ($row['qualification_title'] ?? '')) === '') {
                $errors["educations.{$idx}.qualification_title"] = __('validation.required', ['attribute' => __('users.edu_qualification_title')]);
            }
            if (trim((string) ($row['institution_name'] ?? '')) === '') {
                $errors["educations.{$idx}.institution_name"] = __('validation.required', ['attribute' => __('users.edu_institution_name')]);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    // ---- Create mode --------------------------------------------------------

    private function saveCreate(): mixed
    {
        $user = DB::transaction(function (): User {

            // 1. Compose full name
            $fullName = trim(implode(' ', array_filter([
                $this->firstName,
                $this->middleName,
                $this->lastName,
            ])));

            // 2. Create User row
            $user = User::create([
                'name'                 => $fullName,
                'first_name'           => $this->firstName,
                'middle_name'          => $this->middleName ?: null,
                'last_name'            => $this->lastName,
                'gender'               => $this->gender       ?: null,
                'date_of_birth'        => $this->dateOfBirth  ?: null,
                'phone'                => $this->phone        ?: null,
                'email'                => $this->email        ?: null,
                'address'              => $this->address      ?: null,
                'emergency_contact_name'  => $this->emergencyContactName  ?: null,
                'emergency_contact_phone' => $this->emergencyContactPhone ?: null,
                'locale'               => $this->locale  ?: null,
                'notes'                => $this->notes   ?: null,
                'username'             => $this->username,
                'password'             => $this->password,
                'is_active'            => $this->accountStatus === User::STATUS_ACTIVE,
                'account_status'       => $this->accountStatus,
                'must_change_password' => $this->mustChangePassword,
                'expires_at'           => $this->expiresAt ?: null,
            ]);

            // 3. Role assignment – guarded by policy
            $this->authorizeRoleAssignment($user, $this->selectedRoles);
            $roleIds = Role::whereIn('slug', $this->selectedRoles)->pluck('id');
            $user->roles()->sync($roleIds);

            // 4. Profile photo
            if ($this->profilePhoto) {
                $ext  = $this->profilePhoto->getClientOriginalExtension();
                $path = $this->profilePhoto->storeAs(
                    "user-photos/{$user->id}",
                    "profile.{$ext}",
                    'private',
                );
                $user->forceFill(['profile_photo_path' => $path])->save();
            }

            // 5. Staff record (registered during Create Account or linked)
            $this->handleStaffLink($user, $fullName);

            // 6. Education records + all uploaded educational documents (optional on create)
            foreach ($this->educations as $row) {
                $level = trim((string) ($row['education_level'] ?? ''));
                $title = trim((string) ($row['qualification_title'] ?? ''));
                $institution = trim((string) ($row['institution_name'] ?? ''));

                if ($level === '' || $title === '' || $institution === '') {
                    continue;
                }

                $files = array_values(array_filter($row['files'] ?? []));
                $baseData = [
                    'user_id'               => $user->id,
                    'education_level'       => $level,
                    'qualification_title'   => $title,
                    'field_of_study'        => trim((string) ($row['field_of_study'] ?? '')) ?: null,
                    'institution_name'      => $institution,
                    'institution_country'   => trim((string) ($row['institution_country'] ?? '')) ?: null,
                    'graduation_year'       => ! empty($row['graduation_year']) ? (int) $row['graduation_year'] : null,
                    'certificate_reference' => trim((string) ($row['certificate_reference'] ?? '')) ?: null,
                    'notes'                 => trim((string) ($row['notes'] ?? '')) ?: null,
                    'verification_status'   => UserEducation::STATUS_PENDING,
                    'uploaded_by'           => Auth::id(),
                ];

                if ($files === []) {
                    UserEducation::create($baseData);
                    continue;
                }

                foreach ($files as $fIdx => $file) {
                    $ext = $file->getClientOriginalExtension();
                    $path = $file->storeAs(
                        "user-education/{$user->id}",
                        uniqid('edu_', true).'.'.$ext,
                        'private',
                    );

                    $rowPayload = $baseData;
                    if ($fIdx > 0) {
                        $rowPayload['qualification_title'] = Str::limit($title.' (Document '.($fIdx + 1).')', 200, '');
                    }
                    $rowPayload['file_path'] = $path;
                    $rowPayload['file_name'] = $file->getClientOriginalName();
                    $rowPayload['file_size'] = $file->getSize();
                    $rowPayload['mime_type'] = $file->getMimeType();

                    UserEducation::create($rowPayload);
                }
            }

            // 7. Licence record (requires a linked staff row)
            $freshStaff = $user->fresh()->staff;
            if ($freshStaff && $this->licType && $this->licNumber && $this->licIssuingBody) {
                $licData = [
                    'staff_id'              => $freshStaff->id,
                    'licence_type'          => $this->licType,
                    'number'                => $this->licNumber,
                    'issuing_body'          => $this->licIssuingBody,
                    'registration_authority' => $this->licRegistrationAuthority ?: null,
                    'category'              => $this->licCategory   ?: null,
                    'issued_at'             => $this->licIssuedAt   ?: null,
                    'expires_at'            => $this->licExpiresAt  ?: null,
                    'notes'                 => $this->licNotes      ?: null,
                    'verification_status'   => StaffLicence::STATUS_PENDING,
                    'is_current'            => true,
                ];

                if ($this->licFile) {
                    $ext  = $this->licFile->getClientOriginalExtension();
                    $path = $this->licFile->storeAs(
                        "staff-licences/{$freshStaff->id}",
                        uniqid('lic_', true).'.'.$ext,
                        'private',
                    );
                    $licData['file_path'] = $path;
                    $licData['file_name'] = $this->licFile->getClientOriginalName();
                    $licData['file_size'] = $this->licFile->getSize();
                    $licData['mime_type'] = $this->licFile->getMimeType();
                }

                StaffLicence::create($licData);
            }

            AuditLogger::record(
                'user.account.created',
                $user,
                [],
                ['username' => $user->username, 'roles' => $this->selectedRoles],
                ['created_by' => Auth::id()],
                Auth::user(),
            );

            return $user;
        });

        session()->flash('status', __('users.created'));

        return redirect()->route('users.show', $user);
    }

    // ---- Edit mode ----------------------------------------------------------

    private function saveEdit(): mixed
    {
        DB::transaction(function (): void {
            /** @var User $user */
            $user = User::with(['roles', 'staff'])->findOrFail($this->userId);

            // Personal fields via action (handles own audit + fine-grained rules)
            $fullName = trim(implode(' ', array_filter([
                $this->firstName,
                $this->middleName,
                $this->lastName,
            ])));

            app(UpdateUserProfile::class)->execute(Auth::user(), $user, array_filter([
                'name'       => $fullName,
                'first_name' => $this->firstName,
                'middle_name' => $this->middleName ?: null,
                'last_name'  => $this->lastName,
                'gender'     => $this->gender      ?: null,
                'date_of_birth' => $this->dateOfBirth ?: null,
                'phone'      => $this->phone  ?: null,
                'email'      => $this->email  ?: null,
                'address'    => $this->address ?: null,
                'emergency_contact_name'  => $this->emergencyContactName  ?: null,
                'emergency_contact_phone' => $this->emergencyContactPhone ?: null,
                'locale'     => $this->locale ?: null,
                'notes'      => $this->notes  ?: null,
                'username'   => $this->username,
                'expires_at' => $this->expiresAt ?: null,
            ], fn ($v) => $v !== null));

            // Privileged account fields UpdateUserProfile does not manage
            $user->refresh()->forceFill([
                'account_status'       => $this->accountStatus,
                'is_active'            => $this->accountStatus === User::STATUS_ACTIVE,
                'must_change_password' => $this->mustChangePassword,
            ])->save();

            // Profile photo
            if ($this->profilePhoto) {
                $ext  = $this->profilePhoto->getClientOriginalExtension();
                $path = $this->profilePhoto->storeAs(
                    "user-photos/{$user->id}",
                    "profile.{$ext}",
                    'private',
                );
                $user->forceFill(['profile_photo_path' => $path])->save();
            }

            // Roles – guarded by policy
            $this->authorizeRoleAssignment($user, $this->selectedRoles);
            $roleIds = Role::whereIn('slug', $this->selectedRoles)->pluck('id');
            $user->roles()->sync($roleIds);

            // Staff link updates (name & phone synced from Personal Information)
            $this->handleStaffLinkEdit($user, $fullName);

            AuditLogger::record(
                'user.account.updated',
                $user,
                [],
                [
                    'username'       => $user->username,
                    'account_status' => $this->accountStatus,
                    'roles'          => $this->selectedRoles,
                ],
                ['updated_by' => Auth::id()],
                Auth::user(),
            );
        });

        session()->flash('status', __('users.updated'));

        return redirect()->route('users.show', $this->userId);
    }

    // -------------------------------------------------------------------------
    // Staff helpers (shared)
    // -------------------------------------------------------------------------

    private function handleStaffLink(User $user, string $fullName): void
    {
        if (! $this->createNewStaff && $this->staffId) {
            $staff = Staff::findOrFail($this->staffId);
            if ($staff->user_id === null) {
                $staff->forceFill([
                    'user_id' => $user->id,
                    'name'    => $fullName,
                    'phone'   => $this->phone ?: $staff->phone,
                ])->save();
            }

            return;
        }

        if ($this->createNewStaff) {
            $created = Staff::create([
                'name'                    => $fullName,
                'title'                   => $this->staffTitle ?: null,
                'department'              => $this->staffDepartment ?: null,
                'employee_number'         => $this->employeeNumber ?: null,
                'id_number'               => $this->staffIdNumber ?: null,
                'employment_type'         => $this->employmentType ?: null,
                'phone'                   => $this->phone ?: null,
                'address'                 => $this->address ?: null,
                'emergency_contact_name'  => $this->emergencyContactName ?: null,
                'emergency_contact_phone' => $this->emergencyContactPhone ?: null,
                'hire_date'               => $this->staffHireDate ?: null,
                'status'                  => $this->staffStatus ?: Staff::ACTIVE,
                'user_id'                 => $user->id,
            ]);

            AuditLogger::record(
                'staff.staff.created',
                $created,
                [],
                ['name' => $created->name, 'status' => $created->status, 'user_id' => $user->id],
                ['source' => 'user_create'],
                Auth::user(),
            );
        }
    }

    private function handleStaffLinkEdit(User $user, string $fullName): void
    {
        if ($this->staffId && $user->staff?->id !== $this->staffId) {
            // Detach old link
            if ($user->staff) {
                $user->staff->forceFill(['user_id' => null])->save();
            }
            $newStaff = Staff::findOrFail($this->staffId);
            if ($newStaff->user_id === null) {
                $newStaff->forceFill([
                    'user_id' => $user->id,
                    'name'    => $fullName,
                    'phone'   => $this->phone ?: $newStaff->phone,
                ])->save();
            }

            return;
        }

        if ($user->staff) {
            $update = [
                'name'                    => $fullName,
                'title'                   => $this->staffTitle ?: null,
                'department'              => $this->staffDepartment ?: null,
                'employee_number'         => $this->employeeNumber ?: null,
                'employment_type'         => $this->employmentType ?: null,
                'phone'                   => $this->phone ?: null,
                'address'                 => $this->address ?: null,
                'emergency_contact_name'  => $this->emergencyContactName ?: null,
                'emergency_contact_phone' => $this->emergencyContactPhone ?: null,
                'hire_date'               => $this->staffHireDate ?: null,
                'status'                  => $this->staffStatus ?: Staff::ACTIVE,
            ];
            if (trim($this->staffIdNumber) !== '') {
                $update['id_number'] = trim($this->staffIdNumber);
            }
            $user->staff->forceFill($update)->save();

            return;
        }

        if ($this->createNewStaff) {
            Staff::create([
                'name'                    => $fullName,
                'title'                   => $this->staffTitle ?: null,
                'department'              => $this->staffDepartment ?: null,
                'employee_number'         => $this->employeeNumber ?: null,
                'id_number'               => $this->staffIdNumber ?: null,
                'employment_type'         => $this->employmentType ?: null,
                'phone'                   => $this->phone ?: null,
                'address'                 => $this->address ?: null,
                'emergency_contact_name'  => $this->emergencyContactName ?: null,
                'emergency_contact_phone' => $this->emergencyContactPhone ?: null,
                'hire_date'               => $this->staffHireDate ?: null,
                'status'                  => $this->staffStatus ?: Staff::ACTIVE,
                'user_id'                 => $user->id,
            ]);
        }
    }

    // -------------------------------------------------------------------------
    // Role assignment guard
    // -------------------------------------------------------------------------

    /**
     * @param  list<string>  $roles
     *
     * @throws ValidationException
     */
    private function authorizeRoleAssignment(User $user, array $roles): void
    {
        $allowed = app(UserPolicy::class)->assignRoles(Auth::user(), $user, $roles);

        if (! $allowed) {
            throw ValidationException::withMessages([
                'selectedRoles' => __('users.error.role_assignment_forbidden'),
            ]);
        }
    }

    // -------------------------------------------------------------------------
    // Render
    // -------------------------------------------------------------------------

    public function render(): \Illuminate\Contracts\View\View
    {
        Gate::authorize('users.manage');

        $user = $this->userId
            ? User::with(['roles', 'staff.licences'])->findOrFail($this->userId)
            : null;

        $availableStaff = Schema::hasTable('staff')
            ? Staff::whereNull('user_id')
                   ->where('status', '!=', Staff::ENDED)
                   ->orderBy('name')
                   ->get()
            : collect();

        $businessRoles = \App\Enums\Role::cases();
        $personalFullName = $this->fullNameFromPersonal();

        return view('livewire.users.create-edit', compact('user', 'availableStaff', 'businessRoles', 'personalFullName'))
            ->layout('layouts.app', [
                'title' => $this->userId ? __('users.edit_title') : __('users.create'),
            ]);
    }
}
