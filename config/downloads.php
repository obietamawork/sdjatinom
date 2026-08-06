<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Downloads Disk
    |--------------------------------------------------------------------------
    |
    | The filesystem disk used to store download files.
    | Must be a private disk outside public_html.
    |
    */

    'disk' => env('DOWNLOAD_DISK', 'downloads'),

    /*
    |--------------------------------------------------------------------------
    | Maximum File Size
    |--------------------------------------------------------------------------
    |
    | Maximum allowed file size in kilobytes.
    | Default: 10240 KB (10 MB).
    |
    */

    'max_kb' => env('DOWNLOAD_MAX_KB', 10240),

    /*
    |--------------------------------------------------------------------------
    | Allowed Extensions
    |--------------------------------------------------------------------------
    |
    | Only these file extensions are accepted for upload.
    |
    */

    'allowed_extensions' => [
        'pdf',
        'docx',
        'xlsx',
        'pptx',
        'csv',
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed MIME Types
    |--------------------------------------------------------------------------
    |
    | Only these MIME types are accepted, verified by file content.
    |
    */

    'allowed_mimes' => [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/csv',
        'text/plain',
        'application/csv',
    ],

];
