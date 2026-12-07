<?php

namespace Database\Factories;

use App\Models\Album;
use App\Models\Artist;
use Illuminate\Database\Eloquent\Factories\Factory;

class AlbumFactory extends Factory
{
    protected $model = Album::class;

    public function definition(): array
    {
        return ['artist_id' => Artist::factory(), 'title' => fake()->words(2, true), 'cover_url' => null, 'release_date' => fake()->optional()->date()];
    }
}
