<?php

namespace Database\Seeders;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $demo = User::factory()->create(['name' => 'Bluefy Demo', 'email' => 'demo@bluefy.local', 'password' => 'password']);
        $demo->forceFill(['is_admin' => true])->save();
        User::factory(9)->create();
        $artists = Artist::factory(8)->create();
        $artists->each(function (Artist $artist) {
            $albums = Album::factory(2)->create(['artist_id' => $artist->id]);
            $albums->each(fn (Album $album) => Song::factory(5)->create(['artist_id' => $artist->id, 'album_id' => $album->id]));
        });
        $playlists = Playlist::factory(3)->create(['user_id' => $demo->id]);
        $songs = Song::query()->limit(12)->get();
        $playlists->each(fn (Playlist $playlist) => $playlist->songs()->sync($songs->random(4)->pluck('id')->all()));

        $this->call(LocalMusicSeeder::class);
    }
}
