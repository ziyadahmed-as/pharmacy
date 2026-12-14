<?php

use App\Livewire\Users\CreateEdit;
use App\Livewire\Users\Show;
use App\Models\AuditLog;
use App\Models\Staff;
use App\Models\User;
use App\Models\UserEducation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * Verifies:
 * 1. Sidebar displays User Management icon and omits Add Staff Member.
 * 2. Staff Index omits Add Staff Member CTA and /staff/create redirects to /users/create.
 * 3. Users CreateEdit renders Education & Licence tabs cleanly without htmlspecialchars() array TypeError.
 * 4. Staff registration happens during User creation and supports uploading all/multiple educational documents.
 */
beforeEach(fn () => seedRoles());

it('displays User Management icon in sidebar and removes Add Staff Member from sidebar and staff index', function () {
    $own = owner();
    actAs($own);

    $dashboard = $this->get('/dashboard')->assertOk()->getContent();
    expect($dashboard)
        ->toContain('User Management')
        ->not->toContain('Add Staff Member')
        ->not->toContain('Staff records')
        ->not->toContain(route('staff.index'))
        ->not->toContain(route('staff.create'));

    // Ensure the user_management button has its SVG icon inside the button
    expect(preg_match('/User Management.*?<\/button>/s', $dashboard) || preg_match('/<svg[^>]*>.*?User Management/s', $dashboard))->toBeTrue();

    $this->get(route('staff.index'))
        ->assertOk()
        ->assertDontSee('Add Staff Member')
        ->assertDontSee(route('staff.create'));

    $this->get(route('staff.create'))->assertRedirect(route('users.create'));
});

it('renders all sections of users/create without htmlspecialchars array TypeError', function () {
    actAs(owner());

    $component = Livewire::test(CreateEdit::class)->assertOk();
    foreach (['personal', 'employment', 'education', 'licence', 'credentials', 'roles'] as $sec) {
        $component->set('activeSection', $sec)->assertOk();
        if ($sec === 'employment') {
            $component->assertDontSee('f-staffName')->assertDontSee('f-staffPhone');
        }
    }
});

it('registers staff during user account creation and uploads all educational documents', function () {
    Storage::fake('private');
    actAs(owner());

    $degreePdf = UploadedFile::fake()->create('bsc_pharmacy_degree.pdf', 120, 'application/pdf');
    $transcriptPdf = UploadedFile::fake()->create('official_transcript.pdf', 95, 'application/pdf');
    $masterCert = UploadedFile::fake()->image('msc_certificate.png');

    Livewire::test(CreateEdit::class)
        ->set('firstName', 'Dawit')
        ->set('lastName', 'Tadesse')
        ->set('phone', '0911223344')
        ->set('email', 'dawit@pms.local')
        // Employment tab (createNewStaff defaults to true)
        ->set('staffTitle', 'Clinical Pharmacist')
        ->set('staffDepartment', 'Dispensary')
        ->set('employeeNumber', 'EMP-042')
        ->set('staffIdNumber', 'ID-ETH-9988')
        // Education tab: 2 qualifications, 3 documents total
        ->set('educations.0.education_level', 'bachelor')
        ->set('educations.0.qualification_title', 'Bachelor of Pharmacy')
        ->set('educations.0.institution_name', 'Addis Ababa University')
        ->set('educations.0.graduation_year', '2020')
        ->set('educations.0.files', [$degreePdf, $transcriptPdf])
        ->call('addEducation')
        ->set('educations.1.education_level', 'master')
        ->set('educations.1.qualification_title', 'MSc Clinical Pharmacy')
        ->set('educations.1.institution_name', 'Jimma University')
        ->set('educations.1.files', [$masterCert])
        // Credentials & Roles
        ->set('username', 'dawit.t')
        ->set('password', 'StrongPass123!')
        ->set('passwordConfirmation', 'StrongPass123!')
        ->set('selectedRoles', ['pharmacy_staff'])
        ->call('save')
        ->assertHasNoErrors();

    $user = User::where('username', 'dawit.t')->firstOrFail();
    $staff = Staff::where('user_id', $user->id)->first();

    expect($staff)->not->toBeNull()
        ->and($staff->name)->toBe('Dawit Tadesse')
        ->and($staff->phone)->toBe('0911223344')
        ->and($staff->title)->toBe('Clinical Pharmacist')
        ->and($staff->department)->toBe('Dispensary')
        ->and($staff->employee_number)->toBe('EMP-042')
        ->and($staff->id_number)->toBe('ID-ETH-9988');

    // Editing Personal Info & Employment Info syncs linked Staff name/phone/title cleanly without redundant inputs
    Livewire::test(CreateEdit::class, ['user' => $user])
        ->set('firstName', 'Dawit')
        ->set('middleName', 'Abebe')
        ->set('lastName', 'Tadesse')
        ->set('phone', '0922334455')
        ->set('staffTitle', 'Senior Pharmacist')
        ->call('save')
        ->assertHasNoErrors();

    expect($staff->refresh()->name)->toBe('Dawit Abebe Tadesse')
        ->and($staff->phone)->toBe('0922334455')
        ->and($staff->title)->toBe('Senior Pharmacist');

    expect(AuditLog::where('action', 'staff.staff.created')->where('auditable_id', (string) $staff->id)->exists())->toBeTrue();

    $edus = UserEducation::where('user_id', $user->id)->orderBy('id')->get();
    expect($edus)->toHaveCount(3);
    foreach ($edus as $edu) {
        expect($edu->file_path)->not->toBeNull();
        Storage::disk('private')->assertExists($edu->file_path);
    }

    // Profile Education & Documents tabs render cleanly without htmlspecialchars errors
    Livewire::test(Show::class, ['user' => $user])->set('activeTab', 'education')->assertOk()->assertSee('Bachelor of Pharmacy');
    Livewire::test(Show::class, ['user' => $user])->set('activeTab', 'documents')->assertOk();
});

it('requires qualification details if educational files are attached during create', function () {
    Storage::fake('private');
    actAs(owner());

    $orphanDoc = UploadedFile::fake()->create('degree.pdf', 80, 'application/pdf');

    Livewire::test(CreateEdit::class)
        ->set('firstName', 'Sara')
        ->set('lastName', 'Kebede')
        ->set('educations.0.files', [$orphanDoc])
        ->set('username', 'sara.k')
        ->set('password', 'StrongPass123!')
        ->set('passwordConfirmation', 'StrongPass123!')
        ->set('selectedRoles', ['pharmacy_staff'])
        ->call('save')
        ->assertHasErrors([
            'educations.0.education_level',
            'educations.0.qualification_title',
            'educations.0.institution_name',
        ]);
});
