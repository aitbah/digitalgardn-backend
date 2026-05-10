<?php

namespace Database\Seeders;

use App\Models\Categorie;
use App\Models\Competence;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $freelances = User::where('role', 'freelance')->where('status', 'actif')->get();
        $categories = Categorie::whereNotNull('parent_id')->where('est_active', true)->pluck('id');
        $competences = Competence::whereNotNull('parent_id')->where('est_active', true)->pluck('id');

        if ($freelances->isEmpty() || $categories->isEmpty() || $competences->isEmpty()) {
            return;
        }

        $aitbah = User::where('username', 'aitbah')->first();

        if ($aitbah) {
            for ($i = 0; $i < 100; $i++) {
                $this->createService($aitbah, $categories, $competences, $i, 'publie');
            }
        }

        for ($i = 0; $i < 100; $i++) {
            $freelance = $freelances[$i % $freelances->count()];
            $this->createService($freelance, $categories, $competences, $i + 100);
        }
    }

    private function createService(User $freelance, $categories, $competences, int $index, ?string $statut = null): void
    {
        $titre = fake()->unique()->sentence(fake()->numberBetween(3, 7));

        $service = Service::factory()->create([
            'user_id' => $freelance->id,
            'titre' => $titre,
            'slug' => Str::slug($titre . '-' . $freelance->username . '-' . $index),
            'description' => fake()->paragraphs(fake()->numberBetween(2, 4), true),
            'prix_base' => fake()->randomFloat(2, 100, 5000),
            'delai_livraison' => fake()->numberBetween(1, 30),
            'revisions' => fake()->numberBetween(0, 5),
            'statut' => $statut ?? fake()->randomElement([
                'publie',
                'publie',
                'publie',
                'publie',
                'en_pause',
                'en_attente_approbation',
                'brouillon',
                'rejete',
            ]),
            'ventes' => 0,
            'note_moyenne' => 0,
            'nombre_avis' => 0,
        ]);

        $service->categories()->sync($categories->random(min($categories->count(), fake()->numberBetween(1, 4)))->all());

        $freelanceCompetences = $freelance->competences()->pluck('competences.id');
        $serviceCompetences = $freelanceCompetences->isNotEmpty()
            ? $freelanceCompetences->random(min($freelanceCompetences->count(), fake()->numberBetween(2, 6)))->all()
            : $competences->random(min($competences->count(), fake()->numberBetween(2, 6)))->all();

        $service->competences()->sync($serviceCompetences);
    }
}
