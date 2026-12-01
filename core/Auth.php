<?php

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/Session.php';

// Handles login state and role checks.
class Auth
{
    private UserModel $users;
    private Session $session;

    public function __construct(UserModel $users, Session $session)
    {
        $this->users = $users;
        $this->session = $session;
    }

    public function login(string $username, string $password): bool
    {
        $user = $this->users->findByUsername($username);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        $this->session->regenerate();
        $this->session->set('user', [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
        ]);
        $this->session->set('profile_id', null);
        $this->users->touchLastLogin((int) $user['id']);

        return true;
    }

    public function check(): bool
    {
        return $this->currentUser() !== null;
    }

    public function currentUser(): ?array
    {
        $user = $this->session->get('user');
        return is_array($user) ? $user : null;
    }

    public function id(): ?int
    {
        $user = $this->currentUser();
        return $user === null ? null : (int) $user['id'];
    }

    public function isAdmin(): bool
    {
        $user = $this->currentUser();
        return $user !== null && $user['role'] === 'admin';
    }

    public function isStudent(): bool
    {
        $user = $this->currentUser();
        return $user !== null && $user['role'] === 'student';
    }

    public function profileId(): ?int
    {
        $profileId = $this->session->get('profile_id');
        return $profileId === null ? null : (int) $profileId;
    }

    public function setProfileId(?int $profileId): void
    {
        $this->session->set('profile_id', $profileId);
    }

    public function logout(): void
    {
        $this->session->destroy();
    }
}
