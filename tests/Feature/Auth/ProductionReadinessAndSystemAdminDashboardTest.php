<?php

use App\Livewire\Auth\Login;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('redirects System Admin away from /dashboard to /users on login and direct visit', function () {
    seedRoles();
    config(['pms.two_factor_enabled' => false]);
    $admin = sa(['password' => 'ValidPassword123!', 'must_change_password' => false]);

    Livewire::test(Login::class)
        ->set('username', $admin->username)
        ->set('password', 'ValidPassword123!')
        ->call('login')
        ->assertRedirect(route('users.index'));

    $this->actingAs($admin)
        ->withSession(['acting_role' => 'system_admin'])
        ->get(route('dashboard'))
        ->assertRedirect(route('users.index'));
});

it('removes System Admin dashboard widgets from /dashboard for business roles', function () {
    seedRoles();
    $own = owner();
    actAs($own);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Configure System Parameters')
        ->assertDontSee('Failed Logins Today')
        ->assertDontSee(__('dashboard.card.system.title'));
});

it('DatabaseSeeder does not seed hardcoded demo password accounts from UserSeeder', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::where('username', 'admin')->exists())->toBeFalse()
        ->and(User::where('username', 'owner_user')->exists())->toBeFalse()
        ->and(User::where('username', 'manager_user')->exists())->toBeFalse()
        ->and(User::where('username', 'staff_user')->exists())->toBeFalse()
        // BootstrapSeeder still creates the initial env-configured bootstrap users with forced password change
        ->and(User::where('username', 'owner')->first()?->must_change_password)->toBeTrue();
});

it('UserSeeder refuses to run in production environment', function () {
    seedRoles();
    app()->detectEnvironment(fn () => 'production');

    (new UserSeeder)->run();

    expect(User::where('username', 'admin')->exists())->toBeFalse()
        ->and(User::where('username', 'staff_user')->exists())->toBeFalse();
});
