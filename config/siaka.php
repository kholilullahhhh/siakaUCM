<?php

return [
    'backup_path' => env('SIAKA_BACKUP_PATH'),
    'backup_retention' => (int) env('SIAKA_BACKUP_RETENTION', 7),
    'activity_log_retention_days' => (int) env('SIAKA_ACTIVITY_LOG_RETENTION_DAYS', 730),
];
