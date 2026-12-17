<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Audit Anchor Path
    |--------------------------------------------------------------------------
    |
    | Direktori penyimpanan jangkar eksternal (checkpoint) berisi hash blok
    | terakhir ledger audit. Disimpan di luar database agar penghapusan atau
    | penulisan ulang blok terakhir tetap dapat terdeteksi.
    |
    */

    'anchor_path' => env('AUDIT_ANCHOR_PATH', storage_path('app/private/audit-anchors')),

    /*
    |--------------------------------------------------------------------------
    | Verification Cache TTL (seconds)
    |--------------------------------------------------------------------------
    |
    | Halaman ringkasan (landing/dashboard) memakai cache verifikasi singkat.
    | Halaman ledger & tombol verifikasi selalu menghitung ulang secara langsung.
    |
    */

    'verify_cache_seconds' => (int) env('AUDIT_VERIFY_CACHE_SECONDS', 30),

];
