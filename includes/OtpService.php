<?php

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

class OtpService
{
    private const SESSION_KEY = 'pending_otp';

    /** @var array<string, mixed> */
    private array $config;

    /** @param array<string, mixed> $config */
    public function __construct(array $config)
    {
        $this->config = $config;

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function hasPendingOtp(): bool
    {
        return isset($_SESSION[self::SESSION_KEY]);
    }

    public function getPendingEmail(): ?string
    {
        return $_SESSION[self::SESSION_KEY]['email'] ?? null;
    }

    public function sendOtp(string $email): void
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Please enter a valid email address.');
        }

        $otp = (string) random_int(100000, 999999);
        $expiryMinutes = (int) ($this->config['otp_expiry_minutes'] ?? 10);

        $_SESSION[self::SESSION_KEY] = [
            'hash' => password_hash($otp, PASSWORD_DEFAULT),
            'email' => strtolower($email),
            'expires_at' => time() + ($expiryMinutes * 60),
            'attempts' => 0,
        ];

        $this->sendEmail($email, $otp, $expiryMinutes);
    }

    public function verifyOtp(string $otp): bool
    {
        $pending = $_SESSION[self::SESSION_KEY] ?? null;

        if (! is_array($pending)) {
            throw new RuntimeException('No OTP request found. Please request a new code.');
        }

        if (time() > (int) $pending['expires_at']) {
            unset($_SESSION[self::SESSION_KEY]);
            throw new RuntimeException('This OTP has expired. Please request a new code.');
        }

        $maxAttempts = (int) ($this->config['max_verify_attempts'] ?? 5);
        if ((int) $pending['attempts'] >= $maxAttempts) {
            unset($_SESSION[self::SESSION_KEY]);
            throw new RuntimeException('Too many failed attempts. Please request a new code.');
        }

        $otp = preg_replace('/\D/', '', $otp) ?? '';
        if (strlen($otp) !== 6) {
            $_SESSION[self::SESSION_KEY]['attempts'] = (int) $pending['attempts'] + 1;
            throw new RuntimeException('Please enter the 6-digit code from your email.');
        }

        if (! password_verify($otp, $pending['hash'])) {
            $_SESSION[self::SESSION_KEY]['attempts'] = (int) $pending['attempts'] + 1;
            throw new RuntimeException('Invalid OTP. Please try again.');
        }

        unset($_SESSION[self::SESSION_KEY]);

        return true;
    }

    public function clearPendingOtp(): void
    {
        unset($_SESSION[self::SESSION_KEY]);
    }

    private function sendEmail(string $toEmail, string $otp, int $expiryMinutes): void
    {
        require_once __DIR__ . '/config_helpers.php';

        $passwordError = app_password_validation_error((string) ($this->config['smtp_pass'] ?? ''));
        if ($passwordError !== null) {
            throw new RuntimeException($passwordError . ' I-update sa setup.php?edit=1');
        }

        $mail = new PHPMailer(true);

        try {
            configure_gmail_mailer($mail, $this->config);
            $mail->addAddress($toEmail);
            $mail->isHTML(true);
            $mail->Subject = 'Your login code';

            $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
            $mail->Body = <<<HTML
<p>Hello,</p>
<p>Use this code to log in to System Barcode:</p>
<p style="font-size:28px;font-weight:bold;letter-spacing:4px;">{$safeOtp}</p>
<p>This code expires in {$expiryMinutes} minutes. Do not share it with anyone.</p>
<p>If you did not try to log in, you can ignore this email.</p>
HTML;
            $mail->AltBody = "Your login code is {$otp}. It expires in {$expiryMinutes} minutes.";

            $mail->send();
        } catch (Exception $e) {
            unset($_SESSION[self::SESSION_KEY]);
            throw new RuntimeException('Could not send email: ' . format_smtp_error($mail->ErrorInfo), 0, $e);
        }
    }
}
