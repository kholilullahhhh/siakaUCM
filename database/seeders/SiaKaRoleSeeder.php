<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Role;
use Illuminate\Database\Seeder;

class SiaKaRoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['slug' => 'admin-akademik', 'name' => 'Admin Akademik'],
            ['slug' => 'pimpinan', 'name' => 'Pimpinan'],
            ['slug' => 'admin-fakultas', 'name' => 'Admin Fakultas'],
            ['slug' => 'admin-prodi', 'name' => 'Admin Program Studi'],
            ['slug' => 'dosen', 'name' => 'Dosen'],
            ['slug' => 'mahasiswa', 'name' => 'Mahasiswa'],
            ['slug' => 'admin-keuangan', 'name' => 'Admin Keuangan'],
        ];

        $dashboard = Menu::where('slug', 'dashboard')->first();

        foreach ($roles as $roleData) {
            $role = Role::updateOrCreate(
                ['slug' => $roleData['slug']],
                ['name' => $roleData['name']]
            );

            if ($dashboard) {
                $role->menus()->syncWithoutDetaching([
                    $dashboard->id => [
                        'can_create' => false,
                        'can_read' => true,
                        'can_update' => false,
                        'can_delete' => false,
                    ],
                ]);
            }
        }
    }
}
