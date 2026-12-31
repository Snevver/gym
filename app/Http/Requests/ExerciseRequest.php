<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExerciseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $exercise = $this->route('exercise');

        return [
            'name' => [
                $exercise ? 'sometimes' : 'required',
                'string',
                'max:255',
                // Matches the unique (user_id, name) index, so a duplicate is a clear error.
                Rule::unique('exercises')->where('user_id', $this->user()->id)->ignore($exercise),
            ],
            'current_weight' => [$exercise ? 'sometimes' : 'nullable', 'numeric', 'min:0', 'max:999999'],
            'per_hand' => ['sometimes', 'boolean'],
        ];
    }
}
