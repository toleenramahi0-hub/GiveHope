<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Admins can never self-register, so the first admin comes from this seeder.
 * Credentials come from ADMIN_EMAIL / ADMIN_PASSWORD in .env.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => env('ADMIN_EMAIL', 'admin@givehope.test')]);

        $admin->name = 'GiveHope Admin';
        $admin->role = UserRole::ADMIN;
        $admin->status = UserStatus::ACTIVE;
        $admin->email_verified_at ??= now();

        if (! $admin->exists) {
            $admin->password = env('ADMIN_PASSWORD', 'Admin@12345');
        }

        $admin->save();
    }
}
