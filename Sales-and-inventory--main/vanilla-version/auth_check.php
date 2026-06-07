<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$publicPages = ['login.php', 'auth_api.php'];

if (in_array(basename($_SERVER['PHP_SELF']), $publicPages, true)) {
    return;
}

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
