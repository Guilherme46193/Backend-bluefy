<?php

namespace App\Http\Requests;

use App\Models\Song;
use Illuminate\Foundation\Http\FormRequest;

class AddPlaylistSongRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('deezer_id') && $this->filled('bluefy_id')) {
            $this->merge(['deezer_id' => $this->input('bluefy_id')]);
        }

        $songId = $this->input('song_id')
            ?? $this->input('songId')
            ?? $this->input('music_id')
            ?? $this->input('musicId');

        if (! $this->filled('song_id') && $songId !== null) {
            $this->merge(['song_id' => $songId]);
        }

        $track = $this->input('music', $this->input('song'));
        if (is_numeric($track) && ! $this->filled('song_id')) {
            $this->merge(['song_id' => $track]);
        }

        if (is_array($track)) {
            if (! $this->filled('song_id') && ! empty($track['id']) && Song::whereKey($track['id'])->exists()) {
                $this->merge(['song_id' => $track['id'] ?? null]);
            }

            $this->merge(array_filter([
                'deezer_id' => $this->input('deezer_id') ?? $track['deezer_id'] ?? (! $this->filled('song_id') ? ($track['id'] ?? null) : null),
                'title' => $this->input('title') ?? $track['title'] ?? null,
                'duration' => $this->input('duration') ?? $track['duration'] ?? null,
                'preview' => $this->input('preview') ?? $track['preview'] ?? $track['preview_url'] ?? null,
                'artist' => $this->input('artist') ?? $track['artist'] ?? null,
                'album' => $this->input('album') ?? $track['album'] ?? null,
            ], fn ($value) => $value !== null));
        }

        if (! $this->filled('song_id') && $this->filled('id') && Song::whereKey($this->input('id'))->exists()) {
            $this->merge(['song_id' => $this->input('id')]);
        } elseif (! $this->filled('deezer_id') && $this->filled('id')) {
            $this->merge(['deezer_id' => $this->input('id')]);
        }
    }

    public function rules(): array
    {
        return ['song_id' => 'nullable|exists:songs,id', 'deezer_id' => 'required_without:song_id|nullable|integer|min:1', 'title' => 'required_without:song_id|string|max:200', 'duration' => 'nullable|integer|min:0|max:86400', 'preview' => 'nullable|url|max:2048', 'artist.name' => 'nullable|string|max:150', 'artist.id' => 'nullable|integer|min:1', 'album.title' => 'nullable|string|max:200', 'album.id' => 'nullable|integer|min:1', 'album.cover' => 'nullable|url|max:2048'];
    }
}
