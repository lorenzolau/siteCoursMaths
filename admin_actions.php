<?php
require_once 'functions.php';
require_once 'db.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: admin.php'); exit; }
if (!check_csrf($_POST['csrf'] ?? '')) die('CSRF invalid');

$action = $_POST['action'] ?? '';

if ($action === 'create') {
    $student_name = trim($_POST['student_name']);
    $address = trim($_POST['address']);
    $date = $_POST['date'];
    $time = $_POST['time'];
    $duration = intval($_POST['duration'] ?? 60);
    $user_id = !empty($_POST['user_id']) ? intval($_POST['user_id']) : null;
    $stmt = $pdo->prepare("INSERT INTO appointments (user_id, student_name, address, date, time, duration_minutes, status) VALUES (?, ?, ?, ?, ?, ?, 'confirmed')");
    $stmt->execute([$user_id, $student_name, $address, $date, $time, $duration]);
} elseif ($action === 'delete') {
    $id = intval($_POST['id']);
    $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
    $stmt->execute([$id]);
} elseif ($action === 'toggle_cancel') {
    $id = intval($_POST['id']);
    $stmt = $pdo->prepare("SELECT status FROM appointments WHERE id = ?");
    $stmt->execute([$id]);
    $s = $stmt->fetchColumn();
    $new = ($s === 'cancelled') ? 'confirmed' : 'cancelled';
    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->execute([$new, $id]);
} elseif ($action === 'update') {
    $id = intval($_POST['id']);
    $student_name = trim($_POST['student_name']);
    $address = trim($_POST['address']);
    $date = $_POST['date'];
    $time = $_POST['time'];
    $duration = intval($_POST['duration'] ?? 60);
    $status = $_POST['status'] ?? 'confirmed';
    $stmt = $pdo->prepare("UPDATE appointments SET student_name=?, address=?, date=?, time=?, duration_minutes=?, status=? WHERE id=?");
    $stmt->execute([$student_name, $address, $date, $time, $duration, $status, $id]);
}

header('Location: admin.php');
exit;
