<?php

require_once __DIR__ . '/includes/config_helpers.php';

$forceEdit = isset($_GET['edit']);
$allowPage = ! is_config_ready() || $forceEdit;

if (is_config_ready() && ! $forceEdit) {
    header('Location: Sales-and-inventory--main/vanilla-version/login.php');
    exit;
}

$error = '';
$values = [
    'smtp_user' => '',
    'smtp_pass' => '',
    'from_name' => 'System Barcode',
];

$existing = load_config_array();
if (is_array($existing)) {
    $values['smtp_user'] = is_placeholder_value((string) ($existing['smtp_user'] ?? ''))
        ? ''
        : (string) $existing['smtp_user'];
    $values['from_name'] = (string) ($existing['from_name'] ?? 'System Barcode');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['smtp_user'] = trim($_POST['smtp_user'] ?? '');
    $values['smtp_pass'] = trim($_POST['smtp_pass'] ?? '');
    $values['from_name'] = trim($_POST['from_name'] ?? 'System Barcode');

    if (! filter_var($values['smtp_user'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Maglagay ng valid na Gmail address.';
    } elseif (($passwordError = app_password_validation_error($values['smtp_pass'])) !== null) {
        $error = $passwordError;
    } elseif (! save_config_file($values)) {
        $error = 'Hindi ma-save ang config.php. Check kung may write permission ang folder.';
    } else {
        $savedConfig = load_config_array();
        $testError = is_array($savedConfig) ? test_smtp_connection($savedConfig) : 'Invalid config.';

        if ($testError !== null) {
            $error = $testError;
        } else {
            header('Location: Sales-and-inventory--main/vanilla-version/login.php');
            exit;
        }
    }
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gmail Setup</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f7f7f7; }
        .container { max-width: 520px; margin: auto; background: #fff; padding: 28px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        h1 { margin-top: 0; font-size: 1.4rem; }
        p, li { color: #555; line-height: 1.5; }
        .warn { background: #fff8e1; border: 1px solid #ffca28; padding: 12px; border-radius: 4px; margin: 12px 0; color: #6d4c00; }
        label { display: block; margin-top: 16px; font-weight: 600; }
        input { width: 100%; padding: 10px; margin-top: 6px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { margin-top: 20px; padding: 10px 16px; width: 100%; background: #1976d2; color: #fff; border: 0; border-radius: 4px; cursor: pointer; }
        .error { margin-top: 16px; padding: 12px; background: #ffebee; color: #c62828; border-radius: 4px; }
        ol { padding-left: 20px; }
        a { color: #1976d2; }
        .hint { font-size: .9rem; color: #666; margin-top: 4px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Gmail setup (OTP email)</h1>

        <?php if ($forceEdit): ?>
            <p>I-update ang Gmail App Password kung may SMTP authentication error.</p>
        <?php else: ?>
            <p>Hindi pa tama ang email config. Kailangan ng <strong>App Password</strong>, hindi ang normal na Gmail password.</p>
        <?php endif; ?>

        <div class="warn">
            <strong>Important:</strong> Huwag ilagay ang password na ginagamit mo sa pag-login sa Gmail.
            Kailangan ang <strong>16-character App Password</strong> mula sa Google (may spaces o wala, pareho lang).
        </div>

        <ol>
            <li>I-on ang <a href="https://myaccount.google.com/signinoptions/two-step-verification" target="_blank" rel="noopener">2-Step Verification</a>.</li>
            <li>Gumawa ng password sa <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">App Passwords</a> (App: Mail, Device: Other).</li>
            <li>Kopyahin ang 16 characters at ilagay sa form.</li>
        </ol>

        <?php if ($error !== ''): ?>
            <div class="error"><?php echo h($error); ?></div>
        <?php endif; ?>

        <form method="post">
            <label for="smtp_user">Gmail address</label>
            <input type="email" id="smtp_user" name="smtp_user" required value="<?php echo h($values['smtp_user']); ?>" placeholder="you@gmail.com" autocomplete="email">

            <label for="smtp_pass">Gmail App Password (16 characters)</label>
            <input type="password" id="smtp_pass" name="smtp_pass" required autocomplete="new-password" placeholder="abcd efgh ijkl mnop">
            <p class="hint">Halimbawa ng format: 16 letters/numbers, hindi ang login password mo.</p>

            <label for="from_name">Sender name (optional)</label>
            <input type="text" id="from_name" name="from_name" value="<?php echo h($values['from_name']); ?>">

            <button type="submit">Save at i-test ang SMTP connection</button>
        </form>

        <?php if ($forceEdit): ?>
            <p style="margin-top:16px;"><a href="Sales-and-inventory--main/vanilla-version/login.php">Bumalik sa login</a></p>
        <?php endif; ?>
    </div>
</body>
</html>
