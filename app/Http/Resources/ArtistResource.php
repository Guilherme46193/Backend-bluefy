<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArtistResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'deezer_id' => $this->deezer_id, 'name' => $this->name, 'bio' => $this->bio, 'image_url' => $this->image_url, 'albums' => AlbumResource::collection($this->whenLoaded('albums'))];
    }
}
