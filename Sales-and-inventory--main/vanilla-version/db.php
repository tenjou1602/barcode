<?php

function pos_db_connect(): PDO
{
    static $conn = null;

    if ($conn instanceof PDO) {
        return $conn;
    }

    $host = 'localhost';
    $db_name = 'pos_db';
    $username = 'root';
    $password = '';

    try {
        $conn = new PDO(
            'mysql:host=' . $host . ';dbname=' . $db_name . ';charset=utf8mb4',
            $username,
            $password
        );
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        return $conn;
    } catch (PDOException $e) {
        throw new RuntimeException(
            'Database pos_db not found. Open phpMyAdmin and import vanilla-version/database.sql'
        );
    }
}

$conn = pos_db_connect();
