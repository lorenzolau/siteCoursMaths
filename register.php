<?php
require_once 'functions.php';
require_once 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? '')) die('CSRF invalid');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $fullname = trim($_POST['fullname'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = "Email invalide.";
    if (strlen($pass) < 8) $error = "Mot de passe >= 8 caractères.";

    if (empty($error)) {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email,password,fullname) VALUES (?, ?, ?)");
        try {
            $stmt->execute([$email, $hash, $fullname]);
            $id = $pdo->lastInsertId();
            $_SESSION['user_id'] = $id;
            $_SESSION['email'] = $email;
            $_SESSION['role'] = 'user';
            $_SESSION['fullname'] = $fullname;
            header('Location: dashboard.php'); exit;
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) $error = "Cet email existe déjà.";
            else $error = "Erreur: " . e($e->getMessage());
        }
    }
}
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Inscription</title>
<script src="https://cdn.tailwindcss.com"></script>
</head><body class="bg-gray-50">
  <main class="max-w-md mx-auto mt-12 bg-white p-6 rounded shadow">
    <h2 class="text-lg font-semibold">Inscription</h2>
    <?php if(!empty($error)): ?><p class="text-red-600"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="space-y-3 mt-4">
      <div><label class="text-sm">Nom complet</label><input name="fullname" class="w-full border p-2 rounded"></div>
      <div><label class="text-sm">Email</label><input name="email" type="email" required class="w-full border p-2 rounded"></div>
      <div><label class="text-sm">Mot de passe</label><input name="password" type="password" required class="w-full border p-2 rounded"></div>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <button class="bg-green-600 text-white px-4 py-2 rounded">S'inscrire</button>
    </form>
    <p class="mt-3 text-sm">Déjà inscrit ? <a href="login.php" class="text-blue-600">Connexion</a></p>
  </main>
</body></html>
