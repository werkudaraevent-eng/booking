<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LeadUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'Lead User',
            'email' => 'lead@example.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_LEAD,
        ]);
    }
}
