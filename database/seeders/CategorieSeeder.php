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
            'icone' => '',
            'est_active' => true,
        ]);

        $parents->each->update(['est_active' => true]);

        Categorie::factory(90)->make([
            'icone' => '',
        ])->each(function (Categorie $categorie, int $index) use ($parents) {
            $categorie->parent_id = $parents[$index % $parents->count()]->id;
            $categorie->ordre = $index + 1;
            $categorie->est_active = fake()->boolean(95);
            $categorie->save();
        });
    }
}
