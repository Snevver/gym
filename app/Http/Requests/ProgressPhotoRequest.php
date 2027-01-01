<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProgressPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // The phone's own date, which can be a day ahead of the server's
            'date' => 'required|date_format:Y-m-d|before_or_equal:tomorrow',
            // The page shrinks photos to a small JPEG first (resources/js/Composables/usePhoto.js)
            'photo' => 'required|image|mimes:jpg|max:2048',
        ];
    }
}
