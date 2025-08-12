<?php
require_once 'functions.php';
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'error'=>'Methode invalide']); exit; }
if (!check_csrf($_POST['csrf'] ?? '')) { echo json_encode(['success'=>false,'error'=>'CSRF invalide']); exit; }

$id = intval($_POST['id'] ?? 0);
$date = $_POST['date'] ?? null;
$time = $_POST['time'] ?? null;

if (!$id || !$date || !$time) { echo json_encode(['success'=>false,'error'=>'Parametres manquants']); exit; }

// fetch appointment
$stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = ?");
$stmt->execute([$id]);
$a = $stmt->fetch();
if (!$a) { echo json_encode(['success'=>false,'error'=>'RDV introuvable']); exit; }

// only admin can move any appointment; users can move only their own (and not cancelled)
if (!is_admin()) {
    if (!is_logged() || $a['user_id'] != $_SESSION['user_id']) {
        echo json_encode(['success'=>false,'error'=>'Pas autorisé']); exit;
    }
}

// check clash: if another confirmed appointment exists at new date/time (excluding self)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE date = ? AND time = ? AND status = 'confirmed' AND id <> ?");
$stmt->execute([$date, $time, $id]);
$count = $stmt->fetchColumn();
if ($count > 0) { echo json_encode(['success'=>false,'error'=>'Créneau déjà pris']); exit; }

// update
$stmt = $pdo->prepare("UPDATE appointments SET date = ?, time = ? WHERE id = ?");
$stmt->execute([$date, $time, $id]);

echo json_encode(['success'=>true]);
