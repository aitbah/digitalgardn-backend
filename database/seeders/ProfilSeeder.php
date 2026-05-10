<?php

namespace Database\Seeders;

use App\Models\Profil;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProfilSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::all()->each(function (User $user) {
            $isFreelance = $user->role === 'freelance';

            Profil::create([
                'user_id' => $user->id,
                'titre' => $isFreelance ? fake()->randomElement([
                    'Developpeur full stack',
                    'Designer UI/UX',
                    'Consultant marketing digital',
                    'Redacteur web SEO',
                    'Monteur video',
                    'Specialiste data et automatisation',
                    'Assistant virtuel',
                ]) : fake()->randomElement([
                    'Client startup',
                    'Responsable marketing',
                    'Entrepreneur digital',
                    'Chef de projet',
                    'Createur de contenu',
                ]),
                'biographie' => fake()->paragraphs($isFreelance ? 3 : 2, true),
                'site_web' => fake()->boolean($isFreelance ? 65 : 35) ? fake()->url() : null,
            ]);
        });
    }
}
