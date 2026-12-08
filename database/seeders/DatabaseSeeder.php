<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            AdminUserSeeder::class,
            ChildSeeder::class,
            WorldSeeder::class,
            ActivitySeeder::class,
            QuestionSeeder::class,
            AnswerOptionSeeder::class,
            ProgressSeeder::class,
            QuestionAttemptSeeder::class,
        ]);
    }
}
