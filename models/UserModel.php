<?php

require_once __DIR__ . '/../core/BaseModel.php';

// Database access for the users table.
class UserModel extends BaseModel
{
    public function tableName(): string
    {
        return 'users';
    }

    public function findByUsername(string $username): ?array
    {
        $sql = 'SELECT * FROM "users" WHERE username = ? LIMIT 1';
        return $this->fetchOne($sql, [$username]);
    }

    public function create(string $username, string $passwordHash, string $role): int
    {
        return $this->insert([
            'username' => $username,
            'password_hash' => $passwordHash,
            'role' => $role,
        ]);
    }

    public function updatePassword(int $id, string $passwordHash): bool
    {
        return $this->update($id, [
            'password_hash' => $passwordHash,
        ]);
    }

    public function touchLastLogin(int $id): bool
    {
        $sql = 'UPDATE "users" SET last_login_at = NOW() WHERE id = ?';
        return $this->execute($sql, [$id]) > 0;
    }
}
