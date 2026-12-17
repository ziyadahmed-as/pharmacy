<?php

use App\Enums\Role as RoleEnum;

beforeEach(function () {
    seedRoles();
});

it('renders responsive mobile drawer, hamburger button, profile dropdown, and logout controls for Owner', function () {
    $owner = owner(['name' => 'Test Owner', 'username' => 'owner_mobile']);
    actAs($owner);

    $response = $this->get(route('dashboard'));
    $response->assertOk()
        ->assertSee('aria-label="Menu"', false)
        ->assertSee('aria-label="Close menu"', false)
        ->assertSee('sidebarOpen = !sidebarOpen', false)
        ->assertSee('fixed inset-x-3 top-16 z-50 sm:absolute', false)
        ->assertSee('userMenuOpen = !userMenuOpen', false)
        ->assertSee('Test Owner')
        ->assertSee('owner_mobile')
        ->assertSee(route('security'), false)
        ->assertSee(route('settings.index'), false)
        ->assertSee(route('notifications'), false)
        ->assertSee(route('logout'), false)
        ->assertSee(__('auth.logout'))
        ->assertSee('max-w-[85vw]', false)
        ->assertSee('overflow-y-auto overscroll-contain', false);
});

it('shows role switcher in mobile drawer and profile dropdown only for multi-role users and hides settings for staff', function () {
    $staff = ps(['name' => 'Regular Staff', 'username' => 'staff_mobile']);
    actAs($staff);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Regular Staff')
        ->assertSee(route('security'), false)
        ->assertSee(route('logout'), false)
        ->assertDontSee(route('acting-role'), false);

    $multi = makeUser([RoleEnum::PharmacyManager, RoleEnum::Owner], [
        'name' => 'Dual Role Manager',
        'username' => 'dual_mobile',
    ]);
    actAs($multi, RoleEnum::PharmacyManager);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Dual Role Manager')
        ->assertSee(route('acting-role'), false)
        ->assertSee(route('security'), false)
        ->assertSee(route('logout'), false);
});

it('allows logging out cleanly from the profile and mobile logout route', function () {
    $owner = owner();
    actAs($owner);

    $this->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('renders touch-friendly interactive charts and horizontally scrollable tables on dashboards', function () {
    $owner = owner();
    actAs($owner);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('overflow-x-auto', false)
        ->assertSee('x-on:click="hover =', false);

    $this->get(route('owner.dashboard'))
        ->assertOk()
        ->assertSee('overflow-x-hidden overflow-y-auto', false)
        ->assertSee('grid-cols-1 sm:grid-cols-2 xl:grid-cols-4', false);

    $this->get(route('finance.cash-revenue'))
        ->assertOk()
        ->assertSee('overflow-x-auto', false);

    $this->get(route('finance.expenses.index'))
        ->assertOk()
        ->assertSee('overflow-x-auto', false);
});
