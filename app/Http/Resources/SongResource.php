<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class SongResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $audioUrl = null;

        if ($this->audio_path) {
            $audioUrl = str_starts_with($this->audio_path, 'audio/')
                ? route('api.songs.audio', ['song' => $this->id])
                : route('api.songs.audio', ['song' => $this->id]);
        }

        return [
            'id' => $this->id,
            'deezer_id' => $this->deezer_id,
            'title' => $this->title,
            'title_short' => $this->title,
            'duration' => $this->duration,
            'duration_formatted' => $this->duration_formatted,
            'preview' => $this->preview_url ?? $audioUrl,
            'audio_complete_available' => (bool) $this->audio_path,
            'audio_status' => $this->audio_path ? 'Áudio completo disponível' : null,
            'artist' => $this->whenLoaded('artist', fn () => [
                'id' => $this->artist?->id,
                'name' => $this->artist?->name,
                'deezer_id' => $this->artist?->deezer_id,
            ]),
            'album' => $this->whenLoaded('album', function () {
                $cover = $this->album?->cover_path
                    ? Storage::disk('public')->url($this->album->cover_path)
                    : ($this->album?->cover_url ?? $this->cover_url);

                return [
                    'id' => $this->album?->id,
                    'title' => $this->album?->title,
                    'cover' => $cover,
                    'cover_small' => $cover,
                    'cover_medium' => $cover,
                    'cover_big' => $cover,
                    'cover_xl' => $cover,
                ];
            }),
            'audio_url' => $audioUrl,
        ];
    }
}
