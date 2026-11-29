<?php

return [

    /*
     * Kotak Surat Demo: pengganti email untuk fitur lupa kata sandi.
     * KHUSUS DEMO LOKAL. Siapa pun yang membuka halamannya bisa memakai link reset.
     * Selalu mati di lingkungan production walau diisi true.
     */
    'mailbox' => (bool) env('DEMO_MAILBOX', false),

];
