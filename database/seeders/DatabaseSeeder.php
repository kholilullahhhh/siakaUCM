<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleAndMenuSeeder::class,
            UserSeeder::class,
            SettingSeeder::class,
            ExtraMenuSeeder::class,
            SiaKaRoleSeeder::class,
            AcademicMasterSeeder::class,
            AcademicPhase3Seeder::class,
            AcademicPhase4Seeder::class,
            AcademicPhase5Seeder::class,
            AcademicPhase6Seeder::class,
            AcademicPhase7Seeder::class,
            LandingPageSeeder::class,
            LandingContentSeeder::class,
        ]);
    }
}
