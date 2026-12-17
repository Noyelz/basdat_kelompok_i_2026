<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Akun Admin Awal dari .env
    |--------------------------------------------------------------------------
    |
    | Dipakai oleh AdminEnvSeeder agar akun admin otomatis dibuat (dengan hash
    | bcrypt) saat menjalankan migrate:fresh --seed. Kosongkan email/password
    | untuk melewati pembuatan otomatis.
    |
    */

    'name' => env('ADMIN_NAME', 'Admin Portal Zakat'),
    'email' => env('ADMIN_EMAIL'),
    'password' => env('ADMIN_PASSWORD'),

];
