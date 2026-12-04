<?php

return [
    // First admin account, created or updated by `php artisan db:seed`
    'name' => env('ADMIN_NAME', 'RAG Admin'),
    'email' => env('ADMIN_EMAIL'),
    'password' => env('ADMIN_PASSWORD'),

    // reCAPTCHA v3 secret for the lead endpoint. Empty = not checked.
    'recaptcha_secret' => env('RECAPTCHA_SECRET'),
    'recaptcha_min_score' => 0.4,
];
