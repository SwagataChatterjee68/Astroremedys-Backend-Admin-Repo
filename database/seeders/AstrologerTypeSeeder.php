<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AstrologerTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            'Vedic Astrology',
            'Nadi Astrology',
            'Kundli Matching',
            'Numerology',
            'Tarot Reading',
            'Vastu Consultation',
            'Lal Kitab Astrology',
            'Prashna Kundali',
            'Mobile Number Numerology',
            'Reiki Healing',
            'Wristwatch Analysis',
            'Signature Analysis',
            'Palmistry',
            'Psychic Reading',
        ];

        foreach ($types as $type) {
            \App\Models\AstrologerType::create(['name' => $type]);
        }
    }
}
