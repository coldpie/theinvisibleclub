<?php

namespace Database\Factories;

use App\Enums\Medium;
use App\Models\Entry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Entry>
 */
class EntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->dateTimeBetween('2024-01-01', '2024-12-31'),
            'position' => fn () => Entry::nextPosition(),
            'medium' => Medium::Movie,
            'title' => mb_strtoupper(fake()->words(3, true)),
            'source' => 'web',
        ];
    }
}
