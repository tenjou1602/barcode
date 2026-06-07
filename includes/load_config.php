<?php

require_once __DIR__ . '/config_helpers.php';

$config = load_config_array();

if (! is_config_ready($config)) {
    if (PHP_SAPI !== 'cli') {
        header('Location: setup.php');
        exit;
    }

    fwrite(STDERR, "Email is not configured. Open setup.php in your browser or edit config.php.\n");
    exit(1);
}

return $config;
