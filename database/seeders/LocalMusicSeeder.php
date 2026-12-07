<?php

namespace Database\Seeders;

use App\Models\Artist;
use App\Models\Song;
use Illuminate\Database\Seeder;

class LocalMusicSeeder extends Seeder
{
    public function run(): void
    {
        $tracks = [
            ['artist' => 'Matuê', 'title' => 'Anos Luz', 'file' => 'audio/anos-luz.mp3'],
            ['artist' => 'Drake', 'title' => 'Hotline Bling', 'file' => 'audio/hotline-bling.mp3'],
        ];

        foreach ($tracks as $track) {
            $artist = Artist::firstOrCreate(['name' => $track['artist']]);

            Song::updateOrCreate(
                ['artist_id' => $artist->id, 'title' => $track['title']],
                ['duration' => 0, 'audio_path' => $track['file']]
            );
        }
    }
}
