<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Token Cron Eksternal
    |--------------------------------------------------------------------------
    |
    | Hosting murah tanpa SSH kadang tidak menyediakan Cron Jobs di cPanel.
    | Isi token acak panjang (40+ karakter) lalu panggil endpoint berikut
    | secara berkala dari layanan cron eksternal:
    |
    |   GET /cron/sla-remind/{token}
    |
    | Bila token kosong, endpoint dinonaktifkan (selalu 404).
    |
    */

    'token' => env('SCHEDULER_TOKEN', ''),

];
