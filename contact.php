<?php
require_once 'functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
if (!check_csrf($_POST['csrf'] ?? '')) { die('CSRF invalid'); }

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$msg = trim($_POST['message'] ?? '');

if (!$name || !$email || !$msg) { die('Tous les champs sont requis.'); }

$config = require '.config.php';
$to = $config['site_email'] ?? 'contact@exemple.com';
$subject = "Contact site - $name";
$body = "Nom: $name\nEmail: $email\n\nMessage:\n$msg";

if (send_mail($to, $subject, $body, $email)) {
    echo "<p>Message envoyé. <a href='index.php'>Retour</a></p>";
} else {
    echo "<p>Erreur envoi du mail. Vérifie la config SMTP. <a href='index.php'>Retour</a></p>";
}
