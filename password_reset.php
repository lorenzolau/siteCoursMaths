<?php
require_once 'functions.php';
require_once 'db.php';

$email = $_GET['email'] ?? $_POST['email'] ?? '';
$token = $_GET['token'] ?? $_POST['token'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? '')) die('CSRF invalid');
    $email = $_POST['email'] ?? '';
    $token = $_POST['token'] ?? '';
    $newpass = $_POST['password'] ?? '';

    if (strlen($newpass) < 8) $error = "Mot de passe >= 8 caractères.";
    else {
        $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND expires_at > NOW() ORDER BY created_at DESC LIMIT 10");
        $stmt->execute([$email]);
        $rows = $stmt->fetchAll();
        $ok = false;
        foreach ($rows as $r) {
            if (password_verify($token, $r['token'])) { $ok = true; break; }
        }
        if ($ok) {
            $hash = password_hash($newpass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
            $stmt->execute([$hash, $email]);
            $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
            $stmt->execute([$email]);
            $success = "Mot de passe modifié. Tu peux te connecter.";
        } else {
            $error = "Token invalide ou expiré.";
        }
    }
}
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Réinitialiser le mot de passe</title>
<script src="https://cdn.tailwindcss.com"></script>
</head><body class="bg-gray-50">
  <main class="max-w-md mx-auto mt-12 bg-white p-6 rounded shadow">
    <h2 class="text-lg font-semibold">Réinitialisation du mot de passe</h2>
    <?php if (!empty($error)) echo "<p class='text-red-600'>".e($error)."</p>"; ?>
    <?php if (!empty($success)) echo "<p class='text-green-600'>".e($success)."</p>"; ?>
    <?php if (empty($success)): ?>
    <form method="post" class="mt-4">
      <input type="hidden" name="email" value="<?= e($email) ?>">
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <label class="block text-sm">Nouveau mot de passe</label>
      <input name="password" type="password" required class="w-full border p-2 rounded">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <button class="mt-3 bg-green-600 text-white px-4 py-2 rounded">Valider</button>
    </form>
    <?php endif; ?>
    <p class="mt-3"><a href="login.php" class="text-blue-600">Connexion</a></p>
  </main>
</body></html>
