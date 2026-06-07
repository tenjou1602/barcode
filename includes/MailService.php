<?php

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

class MailService
{
    /** @param array<string, mixed> $config */
    public static function sendLoginCode(array $config, string $toEmail, string $otp, int $expiryMinutes = 10): void
    {
        require_once __DIR__ . '/config_helpers.php';

        $passwordError = app_password_validation_error((string) ($config['smtp_pass'] ?? ''));
        if ($passwordError !== null) {
            throw new RuntimeException($passwordError);
        }

        $mail = new PHPMailer(true);

        try {
            configure_gmail_mailer($mail, $config);
            $mail->addAddress($toEmail);
            $mail->isHTML(true);
            $mail->Subject = 'JJ Judejush Stores - Login Code';

            $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
            $mail->Body = <<<HTML
<p>Hello,</p>
<p>Your login code for JJ Judejush Stores POS:</p>
<p style="font-size:28px;font-weight:bold;letter-spacing:4px;">{$safeOtp}</p>
<p>This code expires in {$expiryMinutes} minutes.</p>
<p>If you did not request this, ignore this email.</p>
HTML;
            $mail->AltBody = "Your login code is {$otp}. Expires in {$expiryMinutes} minutes.";

            $mail->send();
        } catch (Exception $e) {
            throw new RuntimeException('Could not send email: ' . format_smtp_error($mail->ErrorInfo), 0, $e);
        }
    }
}
