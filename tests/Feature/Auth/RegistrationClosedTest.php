<?php

declare(strict_types=1);

test('daftar ditolak saat registrasi ditutup', function () {
    config(['app.registration_open' => false]);

    $this->get('/register')->assertForbidden();
    $this->post('/register', [
        'name' => 'Tes', 'email' => 'tes@example.com',
        'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertForbidden();
    $this->assertDatabaseCount('users', 0);
});
