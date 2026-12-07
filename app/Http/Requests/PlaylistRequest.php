<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PlaylistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes|required';

        return ['name' => "$required|string|max:100", 'description' => 'nullable|string|max:1000', 'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120'];
    }
}
