<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Admin allowlist
    |--------------------------------------------------------------------------
    |
    | Comma-separated email addresses that may access the Filament admin panel
    | in non-local environments. Configure MINDSPRINT_ADMIN_EMAILS in .env.
    |
    */
    'admin_emails' => array_values(array_filter(array_map(
        static fn (string $email): string => mb_strtolower(trim($email)),
        explode(',', (string) env('MINDSPRINT_ADMIN_EMAILS', '')),
    ))),
];
