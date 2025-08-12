<?php
require_once 'functions.php';
require_once 'db.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: dashboard.php'); exit; }
if (!check_csrf($_POST['csrf'] ?? '')) die('CSRF invalid');

$action = $_POST['action'] ?? '';
$id = intval($_POST['id'] ?? 0);

if ($action === 'cancel' && $id) {
    if (is_admin()) {
        $stmt = $pdo->prepare("UPDATE appointments SET status='cancelled' WHERE id = ?");
        $stmt->execute([$id]);
    } else {
        $stmt = $pdo->prepare("UPDATE appointments SET status='cancelled' WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $_SESSION['user_id']]);
    }
}
header('Location: dashboard.php'); exit;
