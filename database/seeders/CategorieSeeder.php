<?php

namespace Database\Seeders;

use App\Models\Categorie;
use Illuminate\Database\Seeder;

class CategorieSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $parents = Categorie::factory(10)->create([
            'parent_id' => null,
            'est_active' => true,
        ]);

        $parents->each(function (Categorie $categorie) {
            $categorie->update([
                'icone' => SeedImageGenerator::icon('icones/categories', $categorie->nom),
                'est_active' => true,
            ]);
        });

        Categorie::factory(90)->make()->each(function (Categorie $categorie, int $index) use ($parents) {
            $categorie->parent_id = $parents[$index % $parents->count()]->id;
            $categorie->icone = SeedImageGenerator::icon('icones/categories', $categorie->nom);
            $categorie->ordre = $index + 1;
            $categorie->est_active = fake()->boolean(95);
            $categorie->save();
        });
    }
}
