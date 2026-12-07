<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ArtistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes|required';

        return ['deezer_id' => 'nullable|integer|min:1', 'name' => "$required|string|max:150", 'bio' => 'nullable|string|max:5000', 'image_url' => 'nullable|url|max:2048'];
    }
}
