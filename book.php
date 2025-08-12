<?php
require_once 'functions.php';
require_once 'db.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? '')) die('CSRF invalid');
    $student_name = trim($_POST['student_name']);
    $address = trim($_POST['address']);
    $date = $_POST['date'];
    $time = $_POST['time'];
    $duration = intval($_POST['duration'] ?? 60);

    if (!$student_name || !$date || !$time) { $error = "Champs manquants."; }
    else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE date = ? AND time = ? AND status = 'confirmed'");
        $stmt->execute([$date, $time]);
        $count = $stmt->fetchColumn();
        if ($count > 0) { $error = "Ce créneau est déjà pris."; }
        else {
            $stmt = $pdo->prepare("INSERT INTO appointments (user_id, student_name, address, date, time, duration_minutes, status) VALUES (?, ?, ?, ?, ?, ?, 'confirmed')");
            $stmt->execute([$_SESSION['user_id'], $student_name, $address, $date, $time, $duration]);
            header('Location: dashboard.php'); exit;
        }
    }
}
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Réserver</title>
<script src="https://cdn.tailwindcss.com"></script>
</head><body class="bg-gray-50">
  <main class="max-w-md mx-auto mt-12 bg-white p-6 rounded shadow">
    <h2 class="text-lg font-semibold">Réserver un rendez-vous</h2>
    <?php if (!empty($error)) echo "<p class='text-red-600'>".e($error)."</p>"; ?>
    <form method="post" class="space-y-3 mt-4">
      <div><label class="text-sm">Nom de l'élève</label><input name="student_name" required class="w-full border p-2 rounded"></div>
      <div><label class="text-sm">Adresse (ou Distanciel)</label><input name="address" class="w-full border p-2 rounded"></div>
      <div class="grid grid-cols-2 gap-2">
        <div><label class="text-sm">Date</label><input name="date" type="date" required class="w-full border p-2 rounded"></div>
        <div><label class="text-sm">Heure</label><input name="time" type="time" required class="w-full border p-2 rounded"></div>
      </div>
      <div><label class="text-sm">Durée (min)</label><input name="duration" type="number" value="60" class="w-full border p-2 rounded"></div>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <button class="bg-blue-600 text-white px-4 py-2 rounded">Réserver</button>
    </form>
    <p class="mt-3"><a href="dashboard.php" class="text-blue-600">Retour</a></p>
  </main>
</body></html>
