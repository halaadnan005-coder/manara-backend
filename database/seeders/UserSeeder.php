<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'parent@manara.test'],
            [
                'name' => 'Test Parent',
                'password' => Hash::make('Parent12345'),
                'role' => 'parent',
            ]
        );
    }
}
