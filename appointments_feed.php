<?php
require_once 'functions.php';
require_once 'db.php';
header('Content-Type: application/json');

$own = isset($_GET['own']) && $_GET['own'] == '1';
$list = isset($_GET['list']) && $_GET['list'] == '1';

if ($own) {
    if (!is_logged()) { echo json_encode([]); exit; }
    $stmt = $pdo->prepare("SELECT id, student_name, date, time, duration_minutes, status, address FROM appointments WHERE user_id = ? AND status <> 'cancelled'");
    $stmt->execute([$_SESSION['user_id']]);
    $rows = $stmt->fetchAll();
} else {
    $stmt = $pdo->query("SELECT id, student_name, date, time, duration_minutes, status, address FROM appointments WHERE status = 'confirmed'");
    $rows = $stmt->fetchAll();
}

$events = [];
foreach ($rows as $r) {
    $start = $r['date'] . 'T' . substr($r['time'],0,8);
    $title = $r['student_name'] . ' (' . substr($r['time'],0,5) . ')';
    $events[] = [
        'id' => $r['id'],
        'title' => $title,
        'start' => $start,
        'allDay' => false,
        'extendedProps' => [
            'duration' => $r['duration_minutes'],
            'status' => $r['status'],
            'address' => $r['address']
        ]
    ];
}

if ($list) {
    echo json_encode($rows);
} else {
    echo json_encode($events);
}
