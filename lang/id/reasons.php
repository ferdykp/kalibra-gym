<?php

declare(strict_types=1);

// 02 §8. Parameter: :exercise, :weight, :rep_min, :rep_max, :days
return [
    'weight_up' => ':exercise naik ke :weight kg karena semua set mencapai :rep_max repetisi.',
    'reps_up' => ':exercise: beban tetap :weight kg. Coba tambah 1 repetisi di set berikutnya.',
    'reps_up_bodyweight' => ':exercise: coba tambah sedikit repetisi di sesi berikutnya.',
    'below_range' => ':exercise: beberapa set di bawah :rep_min repetisi. Beban tetap dulu.',
    'reset' => ':exercise terasa berat 2 sesi berturut-turut. Beban diturunkan ke :weight kg supaya bisa naik lagi dengan rapi.',
    'phase1_hold' => ':exercise: target tercapai! Di minggu awal kita fokus teknik dulu, beban naik setelah semua set terasa ringan.',
    'gap_small' => 'Selamat datang lagi. Beban hari ini sedikit diturunkan supaya badan menyesuaikan.',
    'gap_large' => 'Senang kamu kembali! Kita mulai lebih ringan dulu hari ini, lalu naik lagi bertahap.',
    'effort_hold' => ':exercise: set terakhir terasa sangat berat. Target tetap dulu satu sesi.',
    'stall_reset' => ':exercise belum bergerak 3 sesi. Beban diturunkan ke :weight kg supaya bisa naik lagi.',
    'too_heavy' => ':exercise: set pertama sudah terasa sangat berat 2 kali. Beban diturunkan ke :weight kg.',
    'technique_hold' => ':exercise: kita rapikan teknik dulu. Lihat panduan sebelum sesi berikutnya.',
    'bodyweight_upgrade' => ':exercise sudah terasa ringan. Ada variasi yang lebih menantang.',
    'not_evaluated' => '',
    'summary_title' => [
        1 => 'Sesi selesai! Kamu sedang membangun dasar yang kuat.',
        2 => 'Sesi selesai! Konsistensimu yang bikin progres.',
        3 => 'Sesi selesai! Lihat sejauh apa kamu sudah melangkah.',
        4 => 'Sesi selesai! Lihat sejauh apa kamu sudah melangkah.',
    ],
    'doms_tip' => 'Pegal 1–3 hari setelah latihan itu normal, apalagi di minggu awal. Biasanya berkurang setelah beberapa sesi.',
];
