<?php

declare(strict_types=1);

// Sumber: docs/02-workout-logic.md §9. Tanpa env() supaya bisa dimuat rule engine di test murni.
return [
    'frequency' => ['allowed' => [2, 3], 'allowed_intermediate' => [2, 3, 4], 'allowed_advanced' => [2, 3, 4, 5, 6]],

    // DEL-01..03 (docs/02 §3.9): deload terjadwal; null = tidak ada deload untuk level itu.
    'deload' => [
        'every_weeks' => ['none' => null, 'novice' => null, 'intermediate' => 6, 'advanced' => 5],
        // CYC-01: pemula yang sudah lulus 12 minggu juga mendapat deload berkala
        'graduated_every_weeks' => 6,
        'weight_factor' => 0.9,
        'set_reduction' => 1,
    ],

    // NUT-01..03 (docs/02 §3.10): panduan nutrisi kasar dari profil.
    'nutrition' => [
        'protein_g_per_kg' => ['fat_loss' => 2.0, 'muscle' => 1.8, 'strength' => 1.8, 'recomposition' => 2.0, 'general' => 1.6, 'endurance' => 1.6],
        'calorie_adjust' => ['fat_loss' => -0.20, 'muscle' => 0.10, 'strength' => 0.05, 'recomposition' => -0.10, 'general' => 0.0, 'endurance' => 0.0],
        'activity_factor' => [2 => 1.375, 3 => 1.45, 4 => 1.55, 5 => 1.6, 6 => 1.65],
        'water_ml_per_kg' => 35,
    ],

    // VAR-01: tawarkan variasi gerakan aksesori (slot ≥ min_slot) setelah sekian kali dilakukan.
    'variety' => ['after_exposures' => 8, 'min_slot' => 5],

    // PRG-10 (docs/02 §3.11): estimasi 1RM (Epley) hanya dari set kerja dengan repetisi ≤ batas ini.
    'progress' => ['e1rm_max_reps' => 10],

    // FOC-01..03 (docs/02 §3.14): area fokus → kode otot sumber (free-exercise-db); gerakan yang otot utamanya cocok mendapat set ekstra.
    'focus' => [
        'regions' => [
            'chest' => ['chest'], 'back' => ['lats', 'middle back', 'lower back', 'traps'], 'shoulders' => ['shoulders'],
            'arms' => ['biceps', 'triceps', 'forearms'], 'abs' => ['abdominals'], 'glutes' => ['glutes'],
            'legs' => ['quadriceps', 'hamstrings', 'calves', 'adductors', 'abductors'],
        ],
        'max_regions' => 3,
        'extra_sets' => 1,
        'max_sets' => 5,
    ],

    // CUS-01 (docs/02 §3.12): batas rutinitas buatan pengguna.
    'routines' => ['max_per_user' => 20, 'max_exercises' => 15, 'default_sets' => 3, 'default_reps' => 10, 'default_rest' => 90],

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
