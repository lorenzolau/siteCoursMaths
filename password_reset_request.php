<?php
require_once 'functions.php';
require_once 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? '')) die('CSRF invalid');
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = "Email invalide.";
    else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user) {
            cleanup_password_resets($pdo);
            $token_plain = bin2hex(random_bytes(32));
            $token_hashed = password_hash($token_plain, PASSWORD_DEFAULT);
            $expires = (new DateTime('+2 hours'))->format('Y-m-d H:i:s');
            $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$email, $token_hashed, $expires]);
            $reset_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . "://{$_SERVER['HTTP_HOST']}" . dirname($_SERVER['REQUEST_URI']) . "/password_reset.php?email=" . urlencode($email) . "&token=" . urlencode($token_plain);
            $body = "Bonjour,\n\nCliquez sur le lien suivant pour réinitialiser votre mot de passe (valide 2 heures):\n\n$reset_link\n\nSi vous n'avez pas demandé, ignorez ce message.";
            if (send_mail($email, 'Réinitialisation de mot de passe', $body)) {
                $success = "Un email a été envoyé si le compte existe (vérifie ta boîte).";
            } else {
                $error = "Erreur envoi mail.";
            }
        } else {
            $success = "Un email a été envoyé si le compte existe (vérifie ta boîte).";
        }
    }
}
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Réinitialisation</title>
<script src="https://cdn.tailwindcss.com"></script>
</head><body class="bg-gray-50">
  <main class="max-w-md mx-auto mt-12 bg-white p-6 rounded shadow">
    <h2 class="text-lg font-semibold">Mot de passe oublié</h2>
    <?php if(!empty($error)) echo "<p class='text-red-600'>".e($error)."</p>"; ?>
    <?php if(!empty($success)) echo "<p class='text-green-600'>".e($success)."</p>"; ?>
    <form method="post" class="mt-4">
      <label class="block text-sm">Ton email</label>
      <input name="email" type="email" required class="w-full border p-2 rounded">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <button class="mt-3 bg-blue-600 text-white px-4 py-2 rounded">Envoyer le lien</button>
    </form>
    <p class="mt-3"><a href="login.php" class="text-blue-600">Retour</a></p>
  </main>
</body></html>
