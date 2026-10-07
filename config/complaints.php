<?php

return [
    'disk' => env('COMPLAINT_ATTACHMENT_DISK', 'local'),

    'attachments' => [
        'max_size_kb' => (int) env('UPLOAD_DOCUMENT_MAX_KB', 8192),
        'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
    ],
];
