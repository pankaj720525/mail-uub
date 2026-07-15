<?php

return [
    'sync_enabled' => env('EMAIL_SYNC_ENABLED', true),
    'allowed_file_types' => array_filter(array_map('trim', explode(',', env('EMAIL_ALLOWED_FILE_TYPES', 'pdf')))),
    'storage_disk' => env('EMAIL_STORAGE_DISK', 'local'),
    'attachment_path' => env('EMAIL_ATTACHMENT_PATH', 'email-attachments'),
    'auto_move_processed' => env('EMAIL_AUTO_MOVE_PROCESSED', true),
    'providers' => [
        'gmail',
        'microsoft',
        'yahoo',
        'imap',
    ],
    'providers_config' => [
        'gmail' => [
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET'),
            'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
        ],
        'microsoft' => [
            'client_id' => env('MICROSOFT_CLIENT_ID'),
            'client_secret' => env('MICROSOFT_CLIENT_SECRET'),
            'redirect_uri' => env('MICROSOFT_REDIRECT_URI'),
            'tenant' => env('MICROSOFT_TENANT', 'common'),
        ],
        'yahoo' => [
            'client_id' => env('YAHOO_CLIENT_ID'),
            'client_secret' => env('YAHOO_CLIENT_SECRET'),
            'redirect_uri' => env('YAHOO_REDIRECT_URI'),
            'scope' => env('YAHOO_SCOPE', 'openid email profile'),
            'imap_host' => env('YAHOO_IMAP_HOST', 'imap.mail.yahoo.com'),
            'imap_port' => env('YAHOO_IMAP_PORT', 993),
        ],
    ],
];
