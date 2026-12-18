<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Categorie;

class CategorieSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'nom' => 'Jeux traditionnels',
                'description' => 'Jeux issus des traditions et pratiques culturelles.',
            ],
            [
                'nom' => 'Jeux intellectuels',
                'description' => 'Jeux faisant appel à la réflexion et à la stratégie.',
            ],
            [
                'nom' => 'Jeux sportifs',
                'description' => 'Jeux basés sur les capacités physiques et sportives.',
            ],
            [
                'nom' => 'Jeux culturels',
                'description' => 'Jeux mettant en valeur les cultures et les patrimoines.',
            ],
            [
                'nom' => 'Jeux artistiques',
                'description' => 'Jeux liés à l’expression artistique et à la créativité.',
            ],
        ];

        foreach ($categories as $categorie) {
            Categorie::firstOrCreate(
                [
                    'nom' => $categorie['nom'],
                    'is_global' => true,
                ],
                [
                    'user_id' => null,
                    'description' => $categorie['description'],
                    'image' => null,
                    'active' => true,
                    'deleted' => false,
                    'inserted_by' => null,
                    'updated_by' => null,
                ]
            );
        }
    }
}
