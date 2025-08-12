<?php
require_once 'functions.php';
require_once 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? '')) die('CSRF invalid');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT id,email,password,role,fullname FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($pass, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['fullname'] = $user['fullname'];
        header('Location: dashboard.php'); exit;
    } else {
        $error = "Email ou mot de passe incorrect.";
    }
}
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Connexion</title>
<script src="https://cdn.tailwindcss.com"></script>
</head><body class="bg-gray-50">
  <main class="max-w-md mx-auto mt-12 bg-white p-6 rounded shadow">
    <h2 class="text-lg font-semibold">Connexion</h2>
    <?php if (!empty($error)) echo '<p class="text-red-600">'.e($error).'</p>'; ?>
    <form method="post" class="space-y-3 mt-4">
      <div><label class="text-sm">Email</label><input name="email" type="email" required class="w-full border p-2 rounded"></div>
      <div><label class="text-sm">Mot de passe</label><input name="password" type="password" required class="w-full border p-2 rounded"></div>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <button class="bg-blue-600 text-white px-4 py-2 rounded">Se connecter</button>
    </form>
    <p class="mt-3 text-sm"><a href="password_reset_request.php" class="text-blue-600">Mot de passe oublié ?</a></p>
    <p class="mt-2 text-sm">Pas encore inscrit ? <a href="register.php" class="text-green-600">S'inscrire</a></p>
  </main>
</body></html>
