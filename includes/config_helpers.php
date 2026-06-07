<?php

use PHPMailer\PHPMailer\PHPMailer;

function config_file_path(): string
{
    return dirname(__DIR__) . '/config.php';
}

function normalize_smtp_password(string $password): string
{
    return str_replace(' ', '', trim($password));
}

function app_password_validation_error(string $password): ?string
{
    $normalized = normalize_smtp_password($password);

    if ($normalized === '' || is_placeholder_value($normalized)) {
        return 'Kailangan ang Gmail App Password.';
    }

    if (strlen($normalized) !== 16) {
        return 'Ang Gmail App Password ay dapat 16 characters (halimbawa: abcd efgh ijkl mnop). Hindi ito ang normal na password na ginagamit mo sa pag-login sa Gmail.';
    }

    return null;
}

function format_smtp_error(string $errorInfo): string
{
    if (stripos($errorInfo, 'Could not authenticate') !== false) {
        return 'Hindi makapag-login sa Gmail. Gamitin ang 16-character App Password (hindi ang normal na Gmail password). '
            . 'Kailangan naka-on ang 2-Step Verification, tapos gumawa ng bagong App Password sa '
            . 'https://myaccount.google.com/apppasswords at i-save ulit sa setup.php?edit=1';
    }

    return $errorInfo;
}

/** @return array<string, mixed>|null */
function load_config_array(): ?array
{
    $path = config_file_path();

    if (! is_file($path)) {
        return null;
    }

    $config = require $path;

    return is_array($config) ? $config : null;
}

function is_placeholder_value(string $value): bool
{
    $value = strtolower(trim($value));

    if ($value === '') {
        return true;
    }

    $markers = ['your-email', 'your-app-password', 'your-name', 'recipient@example.com', 'example.com'];

    foreach ($markers as $marker) {
        if (str_contains($value, $marker)) {
            return true;
        }
    }

    return false;
}

function is_config_ready(?array $config = null): bool
{
    $config ??= load_config_array();

    if ($config === null) {
        return false;
    }

    $required = ['smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'from_email', 'from_name'];

    foreach ($required as $key) {
        if (! isset($config[$key]) || is_placeholder_value((string) $config[$key])) {
            return false;
        }
    }

    return app_password_validation_error((string) $config['smtp_pass']) === null;
}

/** @param array<string, mixed> $config */
function configure_gmail_mailer(PHPMailer $mail, array $config): void
{
    $mail->isSMTP();
    $mail->Host = (string) ($config['smtp_host'] ?? 'smtp.gmail.com');
    $mail->SMTPAuth = true;
    $mail->Username = (string) $config['smtp_user'];
    $mail->Password = normalize_smtp_password((string) $config['smtp_pass']);
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int) ($config['smtp_port'] ?? 587);
    $mail->CharSet = PHPMailer::CHARSET_UTF8;

    $mail->setFrom((string) $config['from_email'], (string) $config['from_name']);
}

/** @param array<string, mixed> $input */
function save_config_file(array $input): bool
{
    $email = trim((string) ($input['smtp_user'] ?? ''));
    $pass = normalize_smtp_password((string) ($input['smtp_pass'] ?? ''));
    $fromName = trim((string) ($input['from_name'] ?? 'System Barcode'));

    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    if (app_password_validation_error($pass) !== null) {
        return false;
    }

    $expiry = max(1, (int) ($input['otp_expiry_minutes'] ?? 10));
    $attempts = max(1, (int) ($input['max_verify_attempts'] ?? 5));

    $content = "<?php\n\nreturn [\n";
    $content .= "    'smtp_host' => 'smtp.gmail.com',\n";
    $content .= "    'smtp_port' => 587,\n";
    $content .= "    'smtp_user' => " . var_export($email, true) . ",\n";
    $content .= "    'smtp_pass' => " . var_export($pass, true) . ",\n";
    $content .= "    'from_email' => " . var_export($email, true) . ",\n";
    $content .= "    'from_name' => " . var_export($fromName, true) . ",\n";
    $content .= "    'otp_expiry_minutes' => {$expiry},\n";
    $content .= "    'max_verify_attempts' => {$attempts},\n";
    $content .= "];\n";

    return file_put_contents(config_file_path(), $content) !== false;
}

/** @param array<string, mixed> $config */
function test_smtp_connection(array $config): ?string
{
    require_once dirname(__DIR__) . '/vendor/autoload.php';

    $mail = new PHPMailer(true);
    $connected = false;

    try {
        configure_gmail_mailer($mail, $config);
        $mail->SMTPDebug = 0;
        $mail->Timeout = 15;
        $connected = $mail->smtpConnect();

        return $connected ? null : format_smtp_error($mail->ErrorInfo);
    } catch (Throwable $e) {
        return format_smtp_error($mail->ErrorInfo ?: $e->getMessage());
    } finally {
        if ($connected) {
            $mail->smtpClose();
        }
    }
}
