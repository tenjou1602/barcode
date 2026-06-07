<?php

session_start();
header('Content-Type: application/json');

try {
    require_once 'db.php';
    require_once 'mail_bridge.php';
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'send_otp') {
    $email = strtolower(trim($_POST['email'] ?? ''));

    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email address.']);
        exit;
    }

    $stmt = $conn->prepare('SELECT id, name FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (! $user) {
        echo json_encode(['status' => 'error', 'message' => 'Email not registered. Contact admin to add your account.']);
        exit;
    }

    $otp = (string) random_int(100000, 999999);
    $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    try {
        $stmt = $conn->prepare('UPDATE users SET otp_code = ?, otp_expiry = ? WHERE email = ?');
        $stmt->execute([$otp, $expiry, $email]);

        pos_send_otp_email($email, $otp, 10);

        echo json_encode([
            'status' => 'success',
            'message' => 'Login code sent to your Gmail. Check inbox and spam folder.',
        ]);
    } catch (Throwable $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'login') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $otp = preg_replace('/\D/', '', $_POST['otp'] ?? '');

    if ($email === '' || strlen($otp) !== 6) {
        echo json_encode(['status' => 'error', 'message' => 'Enter your email and 6-digit code.']);
        exit;
    }

    $stmt = $conn->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (! $user) {
        echo json_encode(['status' => 'error', 'message' => 'User not found.']);
        exit;
    }

    if (empty($user['otp_code']) || $user['otp_code'] !== $otp) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid login code.']);
        exit;
    }

    if (empty($user['otp_expiry']) || strtotime($user['otp_expiry']) < time()) {
        echo json_encode(['status' => 'error', 'message' => 'Login code expired. Request a new one.']);
        exit;
    }

    $clear = $conn->prepare('UPDATE users SET otp_code = NULL, otp_expiry = NULL WHERE id = ?');
    $clear->execute([$user['id']]);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    $log = $conn->prepare('INSERT INTO audit_logs (user_id, action_type, description, ip_address) VALUES (?, ?, ?, ?)');
    $log->execute([
        $user['id'],
        'LOGIN',
        'OTP login via Gmail',
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
    ]);

    echo json_encode(['status' => 'success', 'message' => 'Login successful', 'redirect' => 'index.php']);
    exit;
}

if ($action === 'qr_login') {
    $token = $_POST['token'] ?? '';
    $stmt = $conn->prepare('SELECT * FROM users WHERE qr_auth_token = ?');
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        echo json_encode(['status' => 'success', 'message' => 'Authenticated via QR', 'redirect' => 'index.php']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid QR Token']);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
