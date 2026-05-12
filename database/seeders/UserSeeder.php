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
        $users = collect();

        $users->push(User::create([
            'name' => 'yaaza',
            'username' => 'yaaza',
            'email' => env('OWNER_EMAIL', 'digitalgardn@gmail.com'),
            'role' => 'admin',
            'status' => 'actif',
            'password' => 'digitalgardn',
            'avatar' => SeedImageGenerator::avatar('yaaza'),
            'derniere_activite' => now(),
            'onboarding_termine' => true,
        ]));

        $users->push(User::create([
            'name' => 'freelance',
            'username' => 'freelance',
            'email' => 'freelance@gmail.com',
            'role' => 'freelance',
            'status' => 'actif',
            'password' => 'freelancefreelance',
            'avatar' => SeedImageGenerator::avatar('freelance'),
            'derniere_activite' => now()->subMinutes(10),
            'onboarding_termine' => true,
        ]));

        $users->push(User::create([
            'name' => 'client',
            'username' => 'client',
            'email' => 'client@gmail.com',
            'role' => 'client',
            'status' => 'actif',
            'password' => 'clientclient',
            'avatar' => SeedImageGenerator::avatar('client'),
            'derniere_activite' => now()->subMinutes(10),
            'onboarding_termine' => true,
        ]));

        for ($i = 0; $i < 100; $i++) {
            $users->push($this->createUser('freelance'));
        }

        for ($i = 0; $i < 100; $i++) {
            $users->push($this->createUser('client'));
        }

        $competences = Competence::whereNotNull('parent_id')->pluck('id');
        $langues = Langue::pluck('id');

        foreach ($users as $user) {
            if ($langues->isNotEmpty()) {
                $user->langues()->sync($langues->random(min($langues->count(), fake()->numberBetween(1, 4)))->all());
            }

            if ($user->role === 'freelance' && $competences->isNotEmpty()) {
                $user->competences()->sync($competences->random(min($competences->count(), fake()->numberBetween(4, 10)))->all());
            }
        }
    }

    private function createUser(string $role): User
    {
        $createdAt = Carbon::now()->subDays(fake()->numberBetween(1, 180));
        $username = fake()->unique()->userName();

        return User::create([
            'name' => fake()->name(),
            'username' => $username,
            'email' => "{$username}@example.com",
            'role' => $role,
            'status' => fake()->randomElement(['actif', 'actif', 'actif', 'actif', 'inactif']),
            'password' => 'yaazayaaza',
            'avatar' => SeedImageGenerator::avatar($username),
            'derniere_activite' => Carbon::now()->subHours(fake()->numberBetween(1, 240)),
            'onboarding_termine' => $role === 'freelance' ? true : fake()->boolean(90),
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }
}
