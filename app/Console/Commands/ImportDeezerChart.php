<?php

namespace App\Console\Commands;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Song;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class ImportDeezerChart extends Command
{
    protected $signature = 'deezer:import-chart {--limit=100 : Number of chart tracks to import (max 100)} {--country=0 : Deezer chart ID (0 is the default chart)}';

    protected $description = 'Import real artists, albums, and tracks from a Deezer chart';

    public function handle(): int
    {
        $limit = max(1, min(100, (int) $this->option('limit')));
        $country = max(0, (int) $this->option('country'));

        try {
            $response = Http::acceptJson()->timeout(20)->retry(2, 500)
                ->get("https://api.deezer.com/chart/{$country}/tracks", ['limit' => $limit]);
        } catch (\Throwable $exception) {
            $this->error('Não foi possível acessar o Deezer. Verifique a conexão e tente novamente.');

            return self::FAILURE;
        }

        if (! $response->successful() || ! is_array($response->json('data'))) {
            $this->error('O Deezer retornou dados inválidos. Tente novamente mais tarde.');

            return self::FAILURE;
        }

        $imported = 0;

        foreach ($response->json('data') as $track) {
            if (empty($track['id']) || empty($track['title']) || empty($track['artist']['id']) || empty($track['album']['id'])) {
                continue;
            }

            $artistData = $track['artist'];
            $albumData = $track['album'];
            $artist = Artist::updateOrCreate(
                ['deezer_id' => $artistData['id']],
                ['name' => $artistData['name'], 'image_url' => $artistData['picture_xl'] ?? $artistData['picture_big'] ?? $artistData['picture'] ?? null],
            );
            $album = Album::updateOrCreate(
                ['deezer_id' => $albumData['id']],
                [
                    'artist_id' => $artist->id,
                    'title' => $albumData['title'],
                    'cover_url' => $albumData['cover_xl'] ?? $albumData['cover_big'] ?? $albumData['cover'] ?? null,
                    'release_date' => isset($albumData['release_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $albumData['release_date']) ? $albumData['release_date'] : null,
                ],
            );
            Song::updateOrCreate(
                ['deezer_id' => $track['id']],
                [
                    'artist_id' => $artist->id,
                    'album_id' => $album->id,
                    'title' => $track['title'],
                    'duration' => $track['duration'] ?? 0,
                    'preview_url' => $track['preview'] ?? null,
                    'cover_url' => $album->cover_url,
                ],
            );

            $imported++;
        }

        $this->info("{$imported} músicas importadas ou atualizadas, com seus artistas e álbuns.");

        return self::SUCCESS;
    }
}
