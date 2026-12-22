<?php

declare(strict_types=1);

if (! function_exists('workout_split')) {
    /** Split program aktif pengguna yang sedang login (full_body | upper_lower). */
    function workout_split(): string
    {
        return auth()->user()?->activeProgram->split ?? 'full_body';
    }
}

if (! function_exists('workout_name')) {
    /** Nama sesi yang bermakna untuk pengguna ("Full Body 1", "Upper"), menggantikan kode internal A/B. */
    function workout_name(string $type, ?string $split = null): string
    {
        return __('program.split_names.'.($split ?? workout_split()))[$type] ?? $type;
    }
}

if (! function_exists('workout_number')) {
    /** Label ringkas untuk lencana bulat: 1/2, U/L, atau PS/PL/LG. */
    function workout_number(string $type, ?string $split = null): string
    {
        return (match ($split ?? workout_split()) {
            'upper_lower' => ['A' => 'U', 'B' => 'L'],
            'ppl' => ['A' => 'PS', 'B' => 'PL', 'C' => 'LG'],
            default => ['A' => '1', 'B' => '2'],
        })[$type] ?? $type;
    }
}

if (! function_exists('workout_short')) {
    /** Label kotak jadwal: FB1/FB2 atau UP/LOW. */
    function workout_short(string $type, ?string $split = null): string
    {
        return __('program.split_short.'.($split ?? workout_split()))[$type] ?? $type;
    }
}

if (! function_exists('workout_focus')) {
    /** Fokus otot sesi, mis. "Legs · Chest · Back". */
    function workout_focus(string $type, ?string $split = null): string
    {
        return __('program.split_focus.'.($split ?? workout_split()))[$type] ?? '';
    }
}
