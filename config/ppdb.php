<?php

return [
    'disk' => env('PPDB_DOCUMENT_DISK', 'local'),

    'documents' => [
        'max_size_kb' => (int) env('UPLOAD_DOCUMENT_MAX_KB', 8192),
        'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
    ],

    'consent_version' => '2026-01',

    // Unsubmitted drafts (and their private documents) are pruned after this many hours.
    'draft_ttl_hours' => (int) env('PPDB_DRAFT_TTL_HOURS', 48),
];
