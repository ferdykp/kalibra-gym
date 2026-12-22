<?php

declare(strict_types=1);

if (! function_exists('workout_name')) {
    /** Nama sesi yang bermakna untuk pengguna ("Full Body 1"), menggantikan kode internal A/B. */
    function workout_name(string $type): string
    {
        return __('program.session_names')[$type] ?? $type;
    }
}

if (! function_exists('workout_number')) {
    function workout_number(string $type): string
    {
        return $type === 'B' ? '2' : '1';
    }
}

if (! function_exists('workout_focus')) {
    /** Fokus otot sesi, mis. "Kaki · Dada · Punggung". */
    function workout_focus(string $type): string
    {
        return __('program.session_focus')[$type] ?? '';
    }
}
