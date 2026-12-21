<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            'Equipe',
            'Structure'
        ];

        foreach ($roles as $nom) {
            Role::firstOrCreate([
                'nom' => $nom,
            ]);
        }
    }
}
