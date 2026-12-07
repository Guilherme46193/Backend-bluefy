<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class AlbumResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'deezer_id' => $this->deezer_id, 'title' => $this->title, 'cover_url' => $this->cover_path ? Storage::disk('public')->url($this->cover_path) : $this->cover_url, 'artist' => new ArtistResource($this->whenLoaded('artist')), 'songs' => SongResource::collection($this->whenLoaded('songs')), 'created_at' => $this->created_at];
    }
}
