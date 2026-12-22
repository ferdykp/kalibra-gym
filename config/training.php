<?php

declare(strict_types=1);

// Sumber: docs/02-workout-logic.md §9. Tanpa env() supaya bisa dimuat rule engine di test murni.
return [
    'frequency' => ['allowed' => [2, 3], 'allowed_intermediate' => [2, 3, 4], 'allowed_advanced' => [2, 3, 4, 5, 6]],

    // EXP-01..04 (docs/02 §3.8): fase awal per tingkat pengalaman; Upper/Lower hanya untuk menengah dengan ≥ upper_lower_min_days hari.
    'experience' => [
        'start_phase' => ['none' => 1, 'novice' => 2, 'intermediate' => 3, 'advanced' => 3],
        'upper_lower_min_days' => 4,
        'ppl_min_days' => 3,
    ],

    'phase' => [
        'week_multipliers' => [2, 8, 12],
        // GEN-02: kesulitan maksimum per fase
        'max_difficulty' => [1 => 1, 2 => 2, 3 => 3, 4 => 3],
    ],

    'session' => ['count_threshold' => 0.5],

    'calibration' => ['max_attempts' => 4, 'attempt_reps' => 10],

    'progression' => [
        'reset_drop_pct' => 0.10,
        'fail_streak_reset' => 2,
        'max_consecutive_holds' => 1,
        'stall_reset' => 3,
        'post_reset_window' => 4,
        'post_reset_fails' => 2,
        'heavy_first_set_streak' => 2, // ADJ-03
        'top_streak_offer' => 2,       // PRG-13
        'bodyweight_step' => 1,
        'time_step' => 5,
    ],

    'gap' => ['small_days' => 10, 'large_days' => 21, 'large_drop_pct' => 0.20],

    'consistency' => ['min_ratio' => 0.6, 'cooldown_days' => 14],

    'duration' => [
        'base_seconds' => 480,
        'work_seconds_per_set' => 45,
        'warmup_set_seconds' => 60,
        'warmup_minutes' => 5, // STR-08: pemanasan cardio ringan di awal sesi
        'transition_seconds' => 60,
        // DUR-02: urutan pangkas per nomor slot
        'trim_remove_first' => 6,
        'trim_reduce_set' => 4,
        'trim_remove_second' => 5,
    ],

    // 3.5. Kunci `sets`: slot 1-3 = main, selain itu per nomor slot.
    'phase_params' => [
        1 => ['main_sets' => 2, 'other_sets' => [4 => 2, 5 => 2, 6 => 2], 'rep_range' => [10, 12], 'rest_main' => 90, 'rest_other' => 60, 'warmup_sets' => 0],
        2 => ['main_sets' => 3, 'other_sets' => [4 => 2, 5 => 2, 6 => 2], 'rep_range' => [8, 12], 'rest_main' => 90, 'rest_other' => 60, 'warmup_sets' => 1],
        3 => ['main_sets' => 3, 'other_sets' => [4 => 3, 5 => 2, 6 => 2], 'rep_range' => [8, 12], 'rest_main' => 120, 'rest_other' => 90, 'warmup_sets' => 1],
        4 => ['main_sets' => 3, 'other_sets' => [4 => 3, 5 => 2, 6 => 2], 'rep_range' => [8, 12], 'rest_main' => 120, 'rest_other' => 90, 'warmup_sets' => 1],
    ],

    'strength_rep_range' => [6, 10], // fase 3-4, slot 1-3
    'measure_ranges' => ['bodyweight_reps' => [10, 20], 'time' => [20, 45]],

    // 3.7: menit cardio per tujuan: [fase 1, fase 2+]
    'cardio_minutes' => [
        'fat_loss' => [10, 15], 'general' => [10, 15], 'endurance' => [10, 15],
        'recomposition' => [10, 10], 'muscle' => [0, 0], 'strength' => [0, 0],
    ],

    // 4.3
    'load_types' => [
        'machine_stack' => ['step' => 5, 'start' => 5, 'min' => 5],
        'dumbbell' => ['step' => 2, 'start' => 2, 'min' => 1],
        'barbell' => ['step' => 2.5, 'start' => 20, 'min' => 20],
        'cable' => ['step' => 2.5, 'start' => 5, 'min' => 2.5],
    ],
];
