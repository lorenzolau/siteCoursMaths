<?php
require_once 'functions.php';
require_once 'db.php';
require_login();
$config = file_exists('.config.php') ? require '.config.php' : [];
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Mon calendrier</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.js"></script>
</head>
<body class="bg-gray-50">
  <header class="max-w-5xl mx-auto p-6 flex justify-between items-center">
    <div class="flex items-center gap-4">
      <img src="images/logo.jpg" alt="logo" class="h-14">
      <div>
        <h1 class="text-xl font-semibold"><?= e($config['site_name'] ?? '') ?></h1>
        <p class="text-sm text-gray-600">Bienvenue <?= e($_SESSION['fullname'] ?? $_SESSION['email']) ?></p>
      </div>
    </div>
    <div>
      <a href="logout.php" class="text-sm text-red-600 mr-3">Déconnexion</a>
      <?php if(is_admin()): ?><a href="admin.php" class="text-sm text-blue-600">Administration</a><?php endif; ?>
    </div>
  </header>

  <main class="max-w-5xl mx-auto p-6 grid grid-cols-1 md:grid-cols-3 gap-6">
    <section class="md:col-span-2 bg-white p-4 rounded shadow">
      <div id="calendar"></div>
    </section>

    <aside class="bg-white p-4 rounded shadow">
      <h2 class="font-semibold">Actions</h2>
      <p class="mt-3"><a href="book.php" class="bg-blue-600 text-white px-3 py-2 rounded">Réserver un créneau</a></p>
      <h3 class="mt-6 font-medium">Mes rendez-vous</h3>
      <div id="my-appointments" class="mt-3"></div>
    </aside>
  </main>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var calendarEl = document.getElementById('calendar');
  var calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay' },
    events: 'appointments_feed.php?own=1',
    editable: true,
    eventDrop: function(info) {
      if (!confirm('Déplacer ce rendez-vous ?')) { info.revert(); return; }
      // send AJAX to update appointment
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
    },
    eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
  });
  calendar.render();

  fetch('appointments_feed.php?own=1&list=1')
    .then(r=>r.json())
    .then(data=>{
      const container = document.getElementById('my-appointments');
      if (!data.length) { container.innerHTML = '<p>Aucun rendez-vous.</p>'; return; }
      let html = '<ul class="space-y-2">';
      data.forEach(a=>{
        html += `<li class="p-2 border rounded">
                   <div class="text-sm font-medium">${a.student_name}</div>
                   <div class="text-xs text-gray-600">${a.date} ${a.time.substring(0,5)} (${a.duration_minutes} min)</div>
                   <div class="mt-2"><form method="post" action="appointment_actions.php">
                     <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                     <input type="hidden" name="action" value="cancel">
                     <input type="hidden" name="id" value="${a.id}">
                     <button class="text-sm text-red-600">Annuler</button>
                   </form></div>
                 </li>`;
      });
      html += '</ul>';
      container.innerHTML = html;
    });
});
</script>
</body>
</html>
