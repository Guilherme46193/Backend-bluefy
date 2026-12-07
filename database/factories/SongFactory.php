<?php

namespace Database\Factories;

use App\Models\Album;
use App\Models\Song;
use Illuminate\Database\Eloquent\Factories\Factory;

class SongFactory extends Factory
{
    protected $model = Song::class;

    public function definition(): array
    {
        return ['album_id' => Album::factory(), 'title' => fake()->sentence(3), 'duration' => fake()->numberBetween(90, 360), 'preview_url' => null];
    }
}
