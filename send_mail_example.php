<?php

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/includes/OtpService.php';

$config = require __DIR__ . '/includes/load_config.php';

$recipient = $argv[1] ?? null;

if (! $recipient || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php send_mail_example.php recipient@example.com\n");
    exit(1);
}

try {
    $otpService = new OtpService($config);
    $otpService->sendOtp($recipient);
    echo "OTP email sent to {$recipient}. Check the inbox and verify the code in index.php.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
