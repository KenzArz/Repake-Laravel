<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin RePake
    |--------------------------------------------------------------------------
    |
    | Akses admin ditentukan dari kolom role di tabel users. Seeder hanya
    | membutuhkan email admin; password hanya dipakai saat akun dibuat
    | pertama kali dan tidak pernah ditimpa saat seeder dijalankan ulang.
    |
    */

    'admin_email' => env('ADMIN_EMAIL'),

    'admin_password' => env('ADMIN_PASSWORD'),

];
