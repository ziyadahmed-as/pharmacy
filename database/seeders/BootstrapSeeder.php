<?php

namespace Database\Seeders;

use App\Enums\Role as RoleEnum;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates the initial Owner and Pharmacy Manager from .env values (defaulting to password 'password').
 * System Admin is intentionally omitted from seeders.
 * Safe to run again: existing usernames are left untouched.
 */
class BootstrapSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $accounts = [
            [RoleEnum::Owner, 'owner'],
            [RoleEnum::PharmacyManager, 'pm'],
        ];

        foreach ($accounts as [$role, $prefix]) {
            $username = config("pms.bootstrap.{$prefix}_username");
            if (User::where('username', $username)->exists()) {
                continue;
            }

            $password = config("pms.bootstrap.{$prefix}_password") ?: 'password';

            $user = User::create([
                'name' => config("pms.bootstrap.{$prefix}_name"),
                'username' => $username,
                'password' => $password,           // hashed by the model cast
                'is_active' => true,
                'account_status' => User::STATUS_ACTIVE,
                'must_change_password' => false,
            ]);
            $user->roles()->attach(Role::where('slug', $role->value)->value('id'));
        }
    }
}
