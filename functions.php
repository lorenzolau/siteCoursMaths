<?php
session_start();
ini_set('session.cookie_httponly', 1);
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', 1);
}

function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function is_logged() { return !empty($_SESSION['user_id']); }
function is_admin() { return isset($_SESSION['role']) && $_SESSION['role'] === 'admin'; }
function require_login() { if (!is_logged()) { header('Location: login.php'); exit; } }
function require_admin() { if (!is_admin()) { header('HTTP/1.1 403 Forbidden'); echo 'Accès refusé'; exit; } }

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf_token'];
}
function check_csrf($t) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $t ?? '');
}

function send_mail($to, $subject, $body, $from=null) {
    $config = require __DIR__ . '/.config.php';
    if (file_exists(__DIR__ . '/vendor/autoload.php')) {
        require __DIR__ . '/vendor/autoload.php';
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $smtp = $config['smtp'] ?? [];
            if (!empty($smtp['host'])) {
                $mail->isSMTP();
                $mail->Host = $smtp['host'];
                $mail->Port = !empty($smtp['port']) ? $smtp['port'] : 587;
                if (!empty($smtp['user'])) {
                    $mail->SMTPAuth = true;
                    $mail->Username = $smtp['user'];
                    $mail->Password = $smtp['pass'];
                }
                if (!empty($smtp['secure'])) $mail->SMTPSecure = $smtp['secure'];
            }
            $mail->setFrom($from ?: ($config['site_email'] ?? 'no-reply@example.com'));
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("PHPMailer error: " . $mail->ErrorInfo);
            return false;
        }
    } else {
        $headers = 'From: ' . ($from ?? ($config['site_email'] ?? 'no-reply@example.com')) . "\r\n" .
                   'Reply-To: ' . ($from ?? ($config['site_email'] ?? 'no-reply@example.com')) . "\r\n" .
                   'X-Mailer: PHP/' . phpversion();
        return mail($to, $subject, $body, $headers);
    }
}

function create_password_reset($pdo, $email) {
    $token = bin2hex(random_bytes(30));
    $expires = (new DateTime('+2 hours'))->format('Y-m-d H:i:s');
    $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$email, password_hash($token, PASSWORD_DEFAULT), $expires]);
    return ['token_plain'=>$token, 'expires'=>$expires];
}

function verify_password_reset_token($pdo, $email, $token_plain) {
    $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$email]);
    $rows = $stmt->fetchAll();
    $now = new DateTime();
    foreach ($rows as $r) {
        if (new DateTime($r['expires_at']) < $now) continue;
        if (password_verify($token_plain, $r['token'])) return true;
    }
    return false;
}

function cleanup_password_resets($pdo) {
    $stmt = $pdo->prepare("DELETE FROM password_resets WHERE expires_at < NOW()");
    $stmt->execute();
}
