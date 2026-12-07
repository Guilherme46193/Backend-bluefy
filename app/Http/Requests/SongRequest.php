<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SongRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes|required';

        return ['deezer_id' => 'nullable|integer|min:1', 'artist_id' => 'nullable|exists:artists,id', 'album_id' => 'nullable|exists:albums,id', 'title' => "$required|string|max:200", 'duration' => "$required|integer|min:0|max:86400", 'preview_url' => 'nullable|url|max:2048', 'audio' => 'nullable|file|mimes:mp3,mpeg|max:20480', 'cover_url' => 'nullable|url|max:2048'];
    }
}
