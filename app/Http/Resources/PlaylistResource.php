<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PlaylistResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'title' => $this->name, 'description' => $this->description, 'image_url' => $this->image_path ? Storage::disk('public')->url($this->image_path) : null, 'songs' => SongResource::collection($this->whenLoaded('songs')), 'songs_count' => $this->whenCounted('songs'), 'created_at' => $this->created_at, 'updated_at' => $this->updated_at];
    }
}
