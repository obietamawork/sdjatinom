<?php

return [
    'disk' => env('PPDB_DOCUMENT_DISK', 'local'),

    'documents' => [
        'max_size_kb' => (int) env('UPLOAD_DOCUMENT_MAX_KB', 8192),
        'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
    ],

    'consent_version' => '2026-01',
];
