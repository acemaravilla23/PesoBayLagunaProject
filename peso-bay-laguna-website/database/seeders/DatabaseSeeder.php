<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Spes\Core\SpesBatch;
use App\Models\General\AdminInfo;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
         // First Admin
         $admin1 = User::factory()->create([
            'firstname' => 'Antonet',
            'lastname' => 'Amatorio',
            'email' => 'antonetamatorio@gmail.com',
            'password' => Hash::make('admin123'),
            'email_verified_at' => now(),
            'role' => 'Admin',
        ]);

        // First Admin Info
        AdminInfo::create([
            'user_id' => $admin1->user_id,
            'profile_picture' => null,
            'phone' => '09123456789',
            'bio' => 'Chief Administrator of PESO Bay Laguna. Dedicated to providing quality employment services to the community.',
            'department' => 'PESO Bay Laguna',
            'position' => 'Chief Administrator',
        ]);

        // Second Admin
        $admin2 = User::factory()->create([
            'firstname' => 'Sonny',
            'lastname' => 'Evangelista',
            'email' => 'sonnyevangelista@gmail.com',
            'password' => Hash::make('admin123'),
            'email_verified_at' => now(),
            'role' => 'Admin',
        ]);

        // Second Admin Info
        AdminInfo::create([
            'user_id' => $admin2->user_id,
            'profile_picture' => null,
            'phone' => '09187654321',
            'bio' => 'Senior Administrator with expertise in employment programs and scholar management.',
            'department' => 'PESO Bay Laguna',
            'position' => 'Senior Administrator',
        ]);
    }
}
