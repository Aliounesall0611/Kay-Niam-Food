<?php

return [
    'enabled' => (bool) env('BACKUP_ENABLED', false),
    'pg_dump_path' => env('PG_DUMP_PATH', 'pg_dump'),
    'timeout' => (int) env('BACKUP_TIMEOUT', 300),
    'directory' => storage_path('app/backups'),
];
