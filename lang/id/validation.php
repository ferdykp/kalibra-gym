<?php

declare(strict_types=1);

return [
    'accepted' => ':attribute harus disetujui.',
    'array' => ':attribute harus berupa daftar.',
    'between' => [
        'array' => ':attribute harus berisi :min sampai :max item.',
        'numeric' => ':attribute harus antara :min dan :max.',
        'string' => ':attribute harus antara :min dan :max karakter.',
    ],
    'boolean' => ':attribute harus benar atau salah.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Password salah.',
    'email' => ':attribute harus berupa email yang valid.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'in' => ':attribute yang dipilih tidak valid.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'lowercase' => ':attribute harus huruf kecil.',
    'max' => [
        'array' => ':attribute maksimal :max item.',
        'numeric' => ':attribute maksimal :max.',
        'string' => ':attribute maksimal :max karakter.',
    ],
    'min' => [
        'array' => ':attribute minimal :min item.',
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
    ],
    'numeric' => ':attribute harus berupa angka.',
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah dipakai.',
    'uuid' => ':attribute harus berupa UUID yang valid.',
    'password' => ['letters' => ':attribute harus mengandung huruf.', 'mixed' => ':attribute harus mengandung huruf besar dan kecil.', 'numbers' => ':attribute harus mengandung angka.', 'symbols' => ':attribute harus mengandung simbol.'],
    'attributes' => [
        'name' => 'nama', 'email' => 'email', 'password' => 'password', 'goal' => 'tujuan', 'days' => 'hari per minggu', 'minutes' => 'durasi',
        'equipment' => 'equipment', 'birth_year' => 'tahun lahir', 'height_cm' => 'tinggi', 'weight_kg' => 'berat', 'timezone' => 'zona waktu',
    ],
];
