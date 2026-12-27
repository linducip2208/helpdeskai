<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $requiresConfiguredAdmin = ! app()->environment(['local', 'testing']);
        $email = $requiresConfiguredAdmin
            ? config('helpdesk.bootstrap_admin.email')
            : 'admin@helpdesk.test';

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if ($requiresConfiguredAdmin && User::role('admin')->exists()) {
                return;
            }

            throw new RuntimeException(
                'Set HELPDESK_ADMIN_EMAIL to a valid email address before creating the first deployment admin.'
            );
        }

        $admin = User::where('email', $email)->first();

        if (! $admin) {
            $password = $requiresConfiguredAdmin
                ? config('helpdesk.bootstrap_admin.password')
                : 'password';

            if (! is_string($password) || ($requiresConfiguredAdmin && mb_strlen($password, 'UTF-8') < 16)) {
                throw new RuntimeException(
                    'Set HELPDESK_ADMIN_PASSWORD to a unique password of at least 16 characters before creating the first deployment admin.'
                );
            }

            $admin = User::create([
                'name' => $requiresConfiguredAdmin ? 'Administrator' : 'Admin',
                'email' => $email,
                'password' => Hash::make($password),
                'is_active' => true,
            ]);
            $admin->forceFill(['email_verified_at' => now()])->save();
        }

        if (! $admin->hasRole('admin')) {
            $admin->assignRole('admin');
        }
    }
}
