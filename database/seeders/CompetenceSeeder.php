<?php

namespace Database\Seeders;

use App\Models\Competence;
use Illuminate\Database\Seeder;

class CompetenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $parents = Competence::factory(10)->create([
            'parent_id' => null,
            'icone' => '',
            'est_active' => true,
        ]);

        $parents->each->update(['est_active' => true]);

        Competence::factory(90)->make([
            'icone' => '',
        ])->each(function (Competence $competence, int $index) use ($parents) {
            $competence->parent_id = $parents[$index % $parents->count()]->id;
            $competence->ordre = $index + 1;
            $competence->est_active = fake()->boolean(95);
            $competence->save();
        });
    }
}
