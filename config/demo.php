<?php

return [

    /*
     * Kotak Surat Demo: pengganti email untuk fitur lupa kata sandi.
     * KHUSUS DEMO LOKAL. Siapa pun yang membuka halamannya bisa memakai link reset.
     * Hanya bekerja bila APP_ENV local atau testing, walau diisi true.
     */
    'mailbox' => (bool) env('DEMO_MAILBOX', false),

    /* Skala jumlah data demo (1 = penuh). Pengujian memakai nilai kecil. */
    'skala' => (float) env('DEMO_SKALA', 1),

];
