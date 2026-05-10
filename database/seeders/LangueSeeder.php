<?php

namespace Database\Seeders;

use App\Models\Langue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LangueSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $langues = [
            'Arabe',
            'Francais',
            'Anglais',
            'Espagnol',
            'Allemand',
            'Italien',
            'Portugais',
            'Neerlandais',
            'Turc',
            'Chinois',
            'Japonais',
            'Coreen',
        ];

        foreach ($langues as $nom) {
            Langue::firstOrCreate(['nom' => $nom, 'slug' => Str::slug($nom)]);
        }

        for ($i = count($langues) + 1; $i <= 100; $i++) {
            $nom = 'Langue ' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);

            Langue::firstOrCreate([
                'nom' => $nom,
                'slug' => Str::slug($nom),
            ]);
        }
    }
}
