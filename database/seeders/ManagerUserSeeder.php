<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class ManagerUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo manager accounts must not be seeded outside local/testing environments.');
        }

        $manager = User::firstOrCreate(
            ['email' => 'manager@helpdesk.test'],
            [
                'name' => 'Manager',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        if (! $manager->hasRole('manager')) {
            $manager->assignRole('manager');
        }
    }
}
