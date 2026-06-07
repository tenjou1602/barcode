<?php

/**
 * Copy this file to config.php and fill in your Gmail SMTP credentials.
 */
return [
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_user' => 'your-email@gmail.com',
    'smtp_pass' => 'your-app-password',
    'from_email' => 'your-email@gmail.com',
    'from_name' => 'System Barcode',
    'otp_expiry_minutes' => 10,
    'max_verify_attempts' => 5,
];
