<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class CustomerUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo customer accounts must not be seeded outside local/testing environments.');
        }

        $customer = User::firstOrCreate(
            ['email' => 'customer@helpdesk.test'],
            [
                'name' => 'Customer',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        if (! $customer->hasRole('customer')) {
            $customer->assignRole('customer');
        }
    }
}
