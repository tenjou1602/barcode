<?php

define('POS_BASE', 'Sales-and-inventory--main/vanilla-version');
define('POS_LOGIN', POS_BASE . '/login.php');
define('POS_HOME', POS_BASE . '/index.php');
define('POS_LOGOUT', POS_BASE . '/logout.php');

function pos_redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function pos_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function pos_is_logged_in(): bool
{
    pos_start_session();

    return ! empty($_SESSION['user_id']);
}
