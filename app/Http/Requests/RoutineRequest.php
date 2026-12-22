<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** CUS-01: nama + daftar exercise aktif dengan set/rep/istirahat dalam batas wajar. */
final class RoutineRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'exercises' => ['required', 'array', 'min:1', 'max:'.config('training.routines.max_exercises')],
            'exercises.*.exercise_id' => ['required', 'integer', Rule::exists('exercises', 'id')->where('is_active', true)],
            'exercises.*.sets' => ['required', 'integer', 'between:1,10'],
            'exercises.*.reps' => ['required', 'integer', 'between:1,100'],
            'exercises.*.rest_seconds' => ['required', 'integer', 'between:0,600'],
        ];
    }
}
