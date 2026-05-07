<?php

namespace Database\Seeders;

use App\Models\Langue;
use Illuminate\Database\Seeder;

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
            Langue::firstOrCreate(['nom' => $nom]);
        }
    }
}
