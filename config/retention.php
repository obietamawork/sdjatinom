<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Retention periods
    |--------------------------------------------------------------------------
    |
    | Keep these values null until the school has approved a written retention
    | policy. The retention command will only process terminal records and will
    | never delete anything unless its explicit execution guard is supplied.
    |
    */
    'ppdb_days' => env('RETENTION_PPDB_DAYS'),
    'complaint_days' => env('RETENTION_COMPLAINT_DAYS'),
    'ai_usage_days' => env('RETENTION_AI_USAGE_DAYS'),
];
