<?php

namespace App\Livewire\Users;

use App\Actions\Users\ManageUserEducation;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserEducation;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * User profile detail page — 10-tab view with inline education management.
 *
 * Tabs: overview, personal, employment, education, licence, account, roles,
 *       documents, security, history
 *
 * The education tab supports add/edit/verify/reject inline without leaving
 * the page. All writes go through ManageUserEducation action (authorization
 * enforced server-side via UserPolicy).
 *
 * @uc UC-35 @fr FR-8.1
 */
class Show extends Component
{
    use WithFileUploads;

    // -------------------------------------------------------------------------
    // Core
    // -------------------------------------------------------------------------

    #[Locked]
    public int $userId;

    #[Url]
    public string $activeTab = 'overview';

    // -------------------------------------------------------------------------
    // Education modal state
    // -------------------------------------------------------------------------

    public bool    $eduModal    = false;
    public ?int    $eduEditId   = null;   // null = adding new, int = editing existing

    // Education form fields (used for both add and edit)
    public string $eduForm_level                = '';
    public string $eduForm_qualificationTitle   = '';
    public string $eduForm_fieldOfStudy         = '';
    public string $eduForm_institutionName      = '';
    public string $eduForm_institutionCountry   = '';
    public string $eduForm_graduationYear       = '';
    public string $eduForm_certificateReference = '';
    public string $eduForm_notes               = '';

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $eduForm_files = [];

    // -------------------------------------------------------------------------
    // Lifecycle
    // -------------------------------------------------------------------------

    public function mount(User $user): void
    {
        if (Auth::id() !== $user->id) {
            Gate::authorize('view', $user);
        }
        $this->userId = $user->id;
    }

    // -------------------------------------------------------------------------
    // Education modal helpers
    // -------------------------------------------------------------------------

    public function openEduModal(?int $eduId = null): void
    {
        $user = User::findOrFail($this->userId);
        Gate::authorize('update', $user);

        $this->resetErrorBag();
        $this->eduModal  = true;
        $this->eduEditId = $eduId;

        if ($eduId) {
            $edu = UserEducation::where('user_id', $this->userId)->findOrFail($eduId);
            $this->eduForm_level                = $edu->education_level       ?? '';
            $this->eduForm_qualificationTitle   = $edu->qualification_title   ?? '';
            $this->eduForm_fieldOfStudy         = $edu->field_of_study        ?? '';
            $this->eduForm_institutionName      = $edu->institution_name      ?? '';
            $this->eduForm_institutionCountry   = $edu->institution_country   ?? '';
            $this->eduForm_graduationYear       = (string) ($edu->graduation_year  ?? '');
            $this->eduForm_certificateReference = $edu->certificate_reference ?? '';
            $this->eduForm_notes               = $edu->notes                 ?? '';
        } else {
            $this->reset([
                'eduForm_level', 'eduForm_qualificationTitle', 'eduForm_fieldOfStudy',
                'eduForm_institutionName', 'eduForm_institutionCountry',
                'eduForm_graduationYear', 'eduForm_certificateReference',
                'eduForm_notes', 'eduForm_files',
            ]);
        }
    }

    public function closeEduModal(): void
    {
        $this->eduModal  = false;
        $this->eduEditId = null;
        $this->resetErrorBag();
        $this->reset([
            'eduForm_level', 'eduForm_qualificationTitle', 'eduForm_fieldOfStudy',
            'eduForm_institutionName', 'eduForm_institutionCountry',
            'eduForm_graduationYear', 'eduForm_certificateReference',
            'eduForm_notes', 'eduForm_files',
        ]);
    }

    public function saveEducation(ManageUserEducation $action): void
    {
        $this->validate([
            'eduForm_level'              => ['required', 'in:bachelor,master,phd,diploma,certificate,other'],
            'eduForm_qualificationTitle' => ['required', 'string', 'max:200'],
            'eduForm_institutionName'    => ['required', 'string', 'max:300'],
            'eduForm_fieldOfStudy'       => ['nullable', 'string', 'max:200'],
            'eduForm_institutionCountry' => ['nullable', 'string', 'max:100'],
            'eduForm_graduationYear'     => ['nullable', 'integer', 'min:1950', 'max:'.(int) date('Y')],
            'eduForm_certificateReference' => ['nullable', 'string', 'max:100'],
            'eduForm_notes'              => ['nullable', 'string', 'max:1000'],
            'eduForm_files'              => ['nullable', 'array'],
            'eduForm_files.*'            => ['file', 'max:5120', 'mimes:pdf,png,jpg,jpeg'],
        ]);

        $actor  = Auth::user();
        $target = User::findOrFail($this->userId);
        $files  = array_values(array_filter($this->eduForm_files));

        $baseData = [
            'education_level'       => $this->eduForm_level,
            'qualification_title'   => $this->eduForm_qualificationTitle,
            'field_of_study'        => $this->eduForm_fieldOfStudy        ?: null,
            'institution_name'      => $this->eduForm_institutionName,
            'institution_country'   => $this->eduForm_institutionCountry  ?: null,
            'graduation_year'       => $this->eduForm_graduationYear       ?: null,
            'certificate_reference' => $this->eduForm_certificateReference ?: null,
            'notes'                 => $this->eduForm_notes               ?: null,
        ];

        try {
            if ($this->eduEditId) {
                $edu = UserEducation::where('user_id', $this->userId)->findOrFail($this->eduEditId);
                $data = $baseData + ['file' => $files[0] ?? null];
                $action->update($actor, $edu, $data);

                foreach (array_slice($files, 1) as $extraIdx => $extraFile) {
                    $extraData = $baseData;
                    $extraData['qualification_title'] = \Illuminate\Support\Str::limit($this->eduForm_qualificationTitle.' (Document '.($extraIdx + 2).')', 200, '');
                    $extraData['file'] = $extraFile;
                    $action->add($actor, $target, $extraData);
                }
            } else {
                if ($files === []) {
                    $action->add($actor, $target, $baseData);
                } else {
                    foreach ($files as $idx => $file) {
                        $rowData = $baseData;
                        if ($idx > 0) {
                            $rowData['qualification_title'] = \Illuminate\Support\Str::limit($this->eduForm_qualificationTitle.' (Document '.($idx + 1).')', 200, '');
                        }
                        $rowData['file'] = $file;
                        $action->add($actor, $target, $rowData);
                    }
                }
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError('eduSave', $messages[0]);
            }
            return;
        }

        session()->flash('status', $this->eduEditId
            ? __('users.edu_add_success')
            : __('users.edu_add_success'));

        $this->closeEduModal();
    }

    public function verifyEducation(int $eduId, string $status, ManageUserEducation $action): void
    {
        Gate::authorize('users.manage');

        $edu = UserEducation::where('user_id', $this->userId)->findOrFail($eduId);

        try {
            $action->verify(Auth::user(), $edu, $status);
        } catch (ValidationException $e) {
            session()->flash('error', $e->errors()['status'][0] ?? 'Verification failed.');
            return;
        }

        session()->flash('status', $status === 'verified'
            ? __('users.edu_verify_success')
            : __('users.edu_reject_success'));
    }

    // -------------------------------------------------------------------------
    // Render
    // -------------------------------------------------------------------------

    public function render(): \Illuminate\Contracts\View\View
    {
        if (Auth::id() !== $this->userId) {
            Gate::authorize('view', User::findOrFail($this->userId));
        }

        $eagerLoads = [
            'roles',
            'documents.uploadedBy',
            'educations.uploadedBy',
            'educations.verifiedBy',
            'statusHistory.actor',
            'passwordHistories',
        ];

        if (Schema::hasTable('identity_verifications')) {
            $eagerLoads[] = 'identityVerifications';
        }
        if (Schema::hasTable('staff')) {
            $eagerLoads[] = 'staff';
        }
        if (Schema::hasTable('staff_licences')) {
            $eagerLoads[] = 'staff.licences.verifiedBy';
        }

        $user = User::with($eagerLoads)->findOrFail($this->userId);

        $viewer     = Auth::user();
        $canManage  = $viewer->hasPermission('users.manage');
        $canRecover = $viewer->hasPermission('users.recover');
        $canEdit    = $canManage && Gate::allows('update', $user);

        $auditLogs = Schema::hasTable('audit_logs')
            ? AuditLog::where('auditable_id', $user->id)
                      ->where('auditable_type', User::class)
                      ->orderByDesc('created_at')
                      ->limit(50)
                      ->get()
            : collect();

        $loginHistory = Schema::hasTable('audit_logs')
            ? AuditLog::where('user_id', $user->id)
                      ->whereIn('action', [
                          'auth.login.success',
                          'auth.login.failed',
                          'auth.logout',
                      ])
                      ->orderByDesc('created_at')
                      ->limit(20)
                      ->get()
            : collect();

        return view('livewire.users.show', compact(
            'user',
            'canManage',
            'canRecover',
            'canEdit',
            'auditLogs',
            'loginHistory',
        ))->layout('layouts.app', ['title' => $user->name]);
    }
}
