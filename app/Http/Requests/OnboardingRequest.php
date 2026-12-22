<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class OnboardingRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'goal' => ['required', Rule::in(['fat_loss', 'muscle', 'strength', 'recomposition', 'general', 'endurance'])],
            'days' => ['required', 'integer', 'between:2,7'],
            'minutes' => ['required', Rule::in([30, 45, 60, 75, 90])],
            'training_days' => ['nullable', 'array', 'min:2', 'max:3'],
            'training_days.*' => ['integer', 'between:1,7', 'distinct'],
            'equipment' => ['required', 'array', 'min:1'],
            'equipment.*' => ['integer', 'exists:equipment,id'],
            'avoid' => ['nullable', 'array'],
            'avoid.*' => ['integer', 'exists:exercises,id'],
            'birth_year' => ['nullable', 'integer', 'between:1930,'.date('Y')],
            'height_cm' => ['nullable', 'integer', 'between:100,250'],
            'weight_kg' => ['nullable', 'numeric', 'between:25,300'],
        ];
    }
}
