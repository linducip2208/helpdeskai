<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AgentUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo agent accounts must not be seeded outside local/testing environments.');
        }

        $agent = User::firstOrCreate(
            ['email' => 'agent@helpdesk.test'],
            [
                'name' => 'Agent',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        if (! $agent->hasRole('agent')) {
            $agent->assignRole('agent');
        }
    }
}
