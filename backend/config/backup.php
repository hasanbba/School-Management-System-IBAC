<?php

return [
    /*
     * Where automatic backups are written (a folder under storage/app, never public).
     */
    'directory' => storage_path('app/backups'),

    /*
     * Backups older than this many days are deleted after a successful run.
     * Only files created by `school:backup` (auto-backup-*.zip) are ever deleted.
     */
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),

    /*
     * Time of day (server time) the scheduler runs the backup.
     */
    'time' => env('BACKUP_TIME', '02:00'),

    /*
     * Full path to mysqldump when it is not on the PATH, for example
     * C:\xampp\mysql\bin\mysqldump.exe on a XAMPP server.
     */
    'mysqldump_path' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump'),
];
