<?php

// Creates the first admin, or updates an existing admin's password.
// Usage: php database/create_admin.php <username> <password>

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/BaseModel.php';
require_once __DIR__ . '/../models/UserModel.php';

$username = $argv[1] ?? '';
$password = $argv[2] ?? '';

if ($username === '' || $password === '') {
    fwrite(STDERR, "Usage: php database/create_admin.php <username> <password>\n");
    exit(1);
}

if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
    fwrite(STDERR, "Username must be 3-50 characters: letters, numbers, or underscore.\n");
    exit(1);
}

if (strlen($password) < 8 || strlen($password) > 72) {
    fwrite(STDERR, "Password must be 8-72 characters.\n");
    exit(1);
}

try {
    $users = new UserModel();
    $existing = $users->findByUsername($username);
    $hash = password_hash($password, PASSWORD_DEFAULT);

    if ($existing !== null) {
        if ($existing['role'] !== 'admin') {
            fwrite(STDERR, "That username belongs to a student account. Choose another username.\n");
            exit(1);
        }

        $users->updatePassword((int) $existing['id'], $hash);
        echo "Admin password updated for: " . $username . PHP_EOL;
        exit(0);
    }

    $users->create($username, $hash, 'admin');
    echo "Admin created: " . $username . PHP_EOL;
    exit(0);
} catch (PDOException $exception) {
    fwrite(STDERR, "Database error: " . $exception->getMessage() . PHP_EOL);
    exit(1);
}
