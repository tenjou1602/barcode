<?php

/**
 * Connects Sales & Inventory to PHPMailer config in system_barcode root.
 */
define('SYSTEM_BARCODE_ROOT', dirname(__DIR__, 2));

require_once SYSTEM_BARCODE_ROOT . '/vendor/autoload.php';
require_once SYSTEM_BARCODE_ROOT . '/includes/config_helpers.php';
require_once SYSTEM_BARCODE_ROOT . '/includes/MailService.php';

/** @return array<string, mixed>|null */
function pos_mail_config(): ?array
{
    $config = load_config_array();

    return is_config_ready($config) ? $config : null;
}

function pos_send_otp_email(string $toEmail, string $otp, int $expiryMinutes = 10): void
{
    $config = pos_mail_config();

    if ($config === null) {
        throw new RuntimeException(
            'Gmail SMTP is not configured. Set up config.php in system_barcode or open /system_barcode/setup.php'
        );
    }

    MailService::sendLoginCode($config, $toEmail, $otp, $expiryMinutes);
}
