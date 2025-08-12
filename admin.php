<?php
require_once 'functions.php';
require_once 'db.php';
require_admin();
$config = file_exists('.config.php') ? require '.config.php' : [];
$stmt = $pdo->query("SELECT a.*, u.email as user_email FROM appointments a LEFT JOIN users u ON a.user_id = u.id ORDER BY date, time");
$appointments = $stmt->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.js"></script>
</head>
<body class="bg-gray-50">
  <header class="max-w-6xl mx-auto p-6 flex justify-between">
    <div class="flex items-center gap-4"><img src="images/logo.jpg" class="h-14"><h1 class="text-lg font-semibold">Administration</h1></div>
    <div><a href="dashboard.php" class="text-blue-600">Mon espace</a> | <a href="logout.php" class="text-red-600">Déconnexion</a></div>
  </header>

  <main class="max-w-6xl mx-auto p-6 grid grid-cols-1 md:grid-cols-3 gap-6">
    <section class="md:col-span-2 bg-white p-4 rounded shadow">
      <div id="admin-calendar"></div>
    </section>

    <aside class="bg-white p-4 rounded shadow">
      <h2 class="font-semibold">Créer / Modifier</h2>
      <form method="post" action="admin_actions.php" class="space-y-3 mt-3">
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div><label class="text-sm">Nom élève</label><input name="student_name" class="w-full border p-2 rounded" required></div>
        <div><label class="text-sm">Adresse</label><input name="address" class="w-full border p-2 rounded"></div>
        <div class="grid grid-cols-2 gap-2">
          <div><label class="text-sm">Date</label><input name="date" type="date" class="w-full border p-2 rounded" required></div>
          <div><label class="text-sm">Heure</label><input name="time" type="time" class="w-full border p-2 rounded" required></div>
        </div>
        <div><label class="text-sm">Durée</label><input name="duration" type="number" value="60" class="w-full border p-2 rounded"></div>
        <div><label class="text-sm">Attribuer à (user id, optionnel)</label><input name="user_id" type="number" class="w-full border p-2 rounded"></div>
        <button class="bg-green-600 text-white px-3 py-2 rounded">Créer</button>
      </form>

      <h3 class="mt-6 font-medium">Tous les rendez-vous</h3>
      <div class="mt-3 space-y-2 max-h-96 overflow-auto">
        <?php foreach($appointments as $a): ?>
          <div class="p-2 border rounded">
            <div class="text-sm font-medium"><?= e($a['student_name']) ?> — <?= e($a['date']) ?> <?= e(substr($a['time'],0,5)) ?></div>
            <div class="text-xs text-gray-600"><?= e($a['address']) ?> — <?= e($a['user_email']) ?> — <?= e($a['status']) ?></div>
            <div class="mt-2 flex gap-2">
              <form method="post" action="admin_actions.php">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= e($a['id']) ?>">
                <button class="text-sm text-red-600" onclick="return confirm('Supprimer ?')">Supprimer</button>
              </form>
              <form method="post" action="admin_actions.php">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="toggle_cancel">
                <input type="hidden" name="id" value="<?= e($a['id']) ?>">
                <button class="text-sm"><?= $a['status'] === 'cancelled' ? 'Ré-activer' : 'Annuler' ?></button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </aside>
  </main>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var calendarEl = document.getElementById('admin-calendar');
  var calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'timeGridWeek',
    headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay' },
    events: 'appointments_feed.php',
    selectable: true,
    editable: true,
    select: function(info) {
      if (confirm('Créer un RDV à ' + info.startStr + '?')) {
        var date = info.startStr.split('T')[0];
        var time = info.startStr.split('T')[1].substr(0,5);
        var student = prompt('Nom de l\\'élève ?');
        if (student) {
          var f = document.createElement('form');
          f.method = 'post';
          f.action = 'admin_actions.php';
          var inputs = {
            action: 'create',
            csrf: '<?= e(csrf_token()) ?>',
            student_name: student,
            address: '',
            date: date,
            time: time,
            duration: 60
          };
          for (var k in inputs) {
            var i = document.createElement('input');
            i.type = 'hidden'; i.name = k; i.value = inputs[k];
            f.appendChild(i);
          }
          document.body.appendChild(f); f.submit();
        }
      }
    },
    eventDrop: function(info) {
      if (!confirm('Déplacer ce rendez-vous ?')) { info.revert(); return; }
      var id = info.event.id;
      var start = info.event.start;
      var date = start.toISOString().split('T')[0];
      var time = start.toTimeString().split(' ')[0].substr(0,5);
      var form = new FormData();
      form.append('id', id);
      form.append('date', date);
      form.append('time', time);
      form.append('csrf', '<?= e(csrf_token()) ?>');
      fetch('appointments_ajax.php', { method: 'POST', body: form })
        .then(r=>r.json()).then(js=>{
          if (!js.success) { alert(js.error || 'Erreur'); info.revert(); }
        }).catch(e=>{ alert('Erreur'); info.revert(); });
    }
  });
  calendar.render();
});
</script>
</body>
</html>
