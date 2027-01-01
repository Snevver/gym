<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GoalWeightRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // null removes the goal
        return ['goal' => 'present|nullable|numeric|min:20|max:400'];
    }
}
