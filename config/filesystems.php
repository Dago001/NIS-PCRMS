<?php

return [

    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => false,
            'throw' => true,
            'report' => true,
        ],

        /*
        |----------------------------------------------------------------------
        | Private Document Vault (Outside Public Web Root)
        |----------------------------------------------------------------------
        | Stores encrypted passport biodata scans, photographs, police reports,
        | embassy correspondence, investigation evidence, and release receipts.
        | Direct web access is prohibited; all retrieval passes through
        | authorised DocumentSecurityService streaming endpoints.
        */
        'private_documents' => [
            'driver' => 'local',
            'root' => env('NIS_DOCUMENT_STORAGE_PATH', storage_path('app/private/vault')),
            'visibility' => 'private',
            'serve' => false,
            'throw' => true,
            'report' => true,
        ],

        'backups' => [
            'driver' => 'local',
            'root' => env('NIS_BACKUP_STORAGE_PATH', storage_path('app/private/backups')),
            'visibility' => 'private',
            'serve' => false,
            'throw' => true,
            'report' => true,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
