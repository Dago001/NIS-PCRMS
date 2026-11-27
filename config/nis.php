<?php

return [
    'organization' => [
        'name' => 'Nigeria Immigration Service',
        'unit' => 'Document Fraud Unit',
        'system_name' => 'NIS Passport Custody and Records Management System',
        'system_short' => 'NIS-PCRMS',
        'tracking_prefix' => env('NIS_TRACKING_PREFIX', 'DFU'),
    ],

    'ranks' => [
        'Superintendent Cadre' => [
            'Comptroller General of Immigration',
            'Deputy Comptroller General of Immigration',
            'Assistant Comptroller General of Immigration',
            'Comptroller of Immigration',
            'Deputy Comptroller of Immigration',
            'Assistant Comptroller of Immigration',
            'Chief Superintendent of Immigration',
            'Superintendent of Immigration',
            'Deputy Superintendent of Immigration',
            'Assistant Superintendent of Immigration I',
            'Assistant Superintendent of Immigration II',
        ],
        'Inspectorate Cadre' => [
            'Chief Inspector of Immigration',
            'Deputy Chief Inspector of Immigration',
            'Assistant Chief Inspector of Immigration',
            'Principal Inspector of Immigration',
            'Senior Inspector of Immigration',
            'Inspector of Immigration',
            'Assistant Inspector of Immigration',
        ],
        'Immigration Assistant Cadre' => [
            'Chief Immigration Assistant',
            'Senior Immigration Assistant',
            'Immigration Assistant I',
            'Immigration Assistant II',
            'Immigration Assistant III',
        ],
    ],

    'security' => [
        'max_login_attempts' => (int) env('NIS_MAX_LOGIN_ATTEMPTS', 5),
        'lockout_minutes' => (int) env('NIS_LOCKOUT_MINUTES', 15),
        'password_min_length' => (int) env('NIS_PASSWORD_MIN_LENGTH', 6),
        'password_expiry_days' => (int) env('NIS_PASSWORD_EXPIRY_DAYS', 90),
        'mfa_required_all_users' => true,
        'mfa_required_roles' => [
            'Super Admin',
            'System Administrator',
            'Unit Commander',
            'Records Officer',
            'Custody Officer',
            'Investigating Officer',
            'Release Officer',
            'Audit Officer',
        ],
        'enforce_mfa' => (bool) env('NIS_ENFORCE_MFA', true),
        'enforce_https' => (bool) env('NIS_ENFORCE_HTTPS', false),
        'enforce_separation_of_duties' => (bool) env('NIS_SEPARATION_OF_DUTIES', true),
        'session_timeout_minutes' => (int) env('SESSION_LIFETIME', 30),
    ],

    'documents' => [
        'max_upload_kb' => (int) env('NIS_MAX_UPLOAD_KB', 10240), // 10 MB
        'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png'],
        'allowed_mimes' => [
            'application/pdf',
            'image/jpeg',
            'image/png',
        ],
        'encrypt_at_rest' => (bool) env('NIS_ENCRYPT_DOCUMENTS', true),
        'clamav_enabled' => (bool) env('NIS_CLAMAV_ENABLED', false),
        'clamav_binary' => env('NIS_CLAMAV_BINARY', '/usr/bin/clamscan'),
    ],

    'workflows' => [
        'release_approval_levels' => (int) env('NIS_RELEASE_APPROVAL_LEVELS', 1),
        'temporary_issue_default_days' => (int) env('NIS_TEMP_ISSUE_DAYS', 14),
        'dashboard_cache_ttl' => (int) env('NIS_DASHBOARD_CACHE_TTL', 60),
    ],
];
