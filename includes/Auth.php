<?php

class Auth
{
    private const SESSION_KEY = 'auth_user';

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function isLoggedIn(): bool
    {
        self::startSession();

        return isset($_SESSION[self::SESSION_KEY]['email']);
    }

    public static function getUserEmail(): ?string
    {
        self::startSession();

        return $_SESSION[self::SESSION_KEY]['email'] ?? null;
    }

    public static function login(string $email): void
    {
        self::startSession();

        $_SESSION[self::SESSION_KEY] = [
            'email' => strtolower(trim($email)),
            'logged_in_at' => time(),
        ];
    }

    public static function logout(): void
    {
        self::startSession();
        unset($_SESSION[self::SESSION_KEY]);
    }

    public static function requireLogin(): void
    {
        if (! self::isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
    }
}
