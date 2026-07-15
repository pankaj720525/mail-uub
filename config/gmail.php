<?php

return [
    'client_id' => env('GOOGLE_CLIENT_ID'),
    'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
    'project_id' => env('GOOGLE_PROJECT_ID'),
    
    'sync_enabled' => env('GMAIL_SYNC_ENABLED', env('EMAIL_SYNC_ENABLED', true)),
    'allowed_file_types' => array_filter(array_map(
        'trim',
        explode(',', env('GMAIL_ALLOWED_FILE_TYPES', env('EMAIL_ALLOWED_FILE_TYPES', 'pdf')))
    )),
    'storage_disk' => env('GMAIL_STORAGE_DISK', env('EMAIL_STORAGE_DISK', 'local')),
    'auto_move_processed' => env('AUTO_MOVE_PROCESSED', env('EMAIL_AUTO_MOVE_PROCESSED', true)),
];
