<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('superadmin:create {name} {email}', function () {
    $email = strtolower(trim((string) $this->argument('email')));

    if (User::where('email', $email)->exists()) {
        $this->error('Ya existe un usuario con ese correo.');
        return self::FAILURE;
    }

    $password = (string) $this->secret('Contraseña de superadministrador');

    if (strlen($password) < 8) {
        $this->error('La contraseña debe tener al menos 8 caracteres.');
        return self::FAILURE;
    }

    User::create([
        'name' => trim((string) $this->argument('name')),
        'email' => $email,
        'password' => Hash::make($password),
        'company_id' => null,
        'role' => 'superadmin',
    ]);

    $this->info('Cuenta superadministradora creada correctamente.');
    return self::SUCCESS;
})->purpose('Crear la cuenta de superadministrador de ASISPRO');
