<?php

namespace Database\Seeders;

use App\Models\Competence;
use App\Models\Langue;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $me = User::create([
            'name' => 'yaaza',
            'username' => 'yaaza',
            'email' => env('OWNER_EMAIL', 'digitalgardn@gmail.com'),
            'role' => 'admin',
            'password' => 'digitalgardn',
            'onboarding_termine' => true,
        ]);
        $aitbah = User::create([
            'name' => 'aitbah',
            'username' => 'aitbah',
            'email' => 'aitbah@gmail.com',
            'role' => 'freelance',
            'password' => 'aitbahaitbah',
            'onboarding_termine' => true,
            'status' => 'actif',
        ]);
        // Creer 100 utilisateurs avec des dates d'inscription reparties sur les 6 derniers mois
        $users = collect();
        for ($i = 0; $i < 100; $i++) {
            $createdAt = Carbon::now()->subMonths(rand(0, 5))->subDays(rand(0, 29));
            $user = User::factory()->create([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            $users->push($user);
        }
        $users = $users->prepend($aitbah)->prepend($me);
        foreach ($users as $user) {
            $competencesIds = Competence::whereNotNull('parent_id')->inRandomOrder()->take(rand(2, 8))->pluck('id')->toArray();
            $user->competences()->attach($competencesIds);
            $languesIds = Langue::inRandomOrder()->take(rand(1, 4))->pluck('id')->toArray();
            $user->langues()->attach($languesIds);
        }
    }
}
