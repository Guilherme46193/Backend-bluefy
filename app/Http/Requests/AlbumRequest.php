<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AlbumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes|required';

        return ['deezer_id' => 'nullable|integer|min:1', 'artist_id' => "$required|exists:artists,id", 'title' => "$required|string|max:200", 'cover_url' => 'nullable|url|max:2048', 'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120', 'release_date' => 'nullable|date'];
    }
}
