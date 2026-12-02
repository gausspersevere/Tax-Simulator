<?php

// Adds the M2.5 form_data column to an existing database.
// Usage: php database/upgrade_m2_5.php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

try {
    $db = Database::connection();
    $db->exec(
        "ALTER TABLE tin_applications
         ADD COLUMN IF NOT EXISTS form_data JSONB NOT NULL DEFAULT '{}'::jsonb"
    );
    echo "Upgrade complete: tin_applications.form_data is ready." . PHP_EOL;
    exit(0);
} catch (Throwable $exception) {
    fwrite(STDERR, "Upgrade failed: " . $exception->getMessage() . PHP_EOL);
    exit(1);
}
