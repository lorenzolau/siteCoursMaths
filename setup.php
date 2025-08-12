<?php
// setup.php - see previous assistant content, unchanged for brevity (creates DB and .config.php)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dbhost = trim($_POST['dbhost']);
    $dbuser = trim($_POST['dbuser']);
    $dbpass = trim($_POST['dbpass']);
    $dbname = trim($_POST['dbname']);
    $admin_email = trim($_POST['admin_email']);
    $admin_pass = $_POST['admin_pass'];

    $smtp_host = trim($_POST['smtp_host']);
    $smtp_port = trim($_POST['smtp_port']);
    $smtp_user = trim($_POST['smtp_user']);
    $smtp_pass = trim($_POST['smtp_pass']);
    $smtp_secure = trim($_POST['smtp_secure']);

    try {
        $pdo = new PDO("mysql:host=$dbhost;charset=utf8mb4", $dbuser, $dbpass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);

        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        $pdo->exec("USE `$dbname`");

        $pdo->exec(\"\"\"
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(255) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                fullname VARCHAR(255) DEFAULT NULL,
                role ENUM('user','admin') NOT NULL DEFAULT 'user',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        \"\"\") ;

        $pdo->exec(\"\"\"
            CREATE TABLE IF NOT EXISTS appointments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NULL,
                student_name VARCHAR(255) NOT NULL,
                address VARCHAR(255) DEFAULT NULL,
                date DATE NOT NULL,
                time TIME NOT NULL,
                duration_minutes INT DEFAULT 60,
                notes TEXT,
                status ENUM('pending','confirmed','cancelled') DEFAULT 'confirmed',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        \"\"\") ;

        $pdo->exec(\"\"\"
            CREATE TABLE IF NOT EXISTS password_resets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(255) NOT NULL,
                token VARCHAR(255) NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        \"\"\") ;

        $conf = \"<?php\nreturn \" . var_export([
            'dbhost'=>$dbhost,
            'dbuser'=>$dbuser,
            'dbpass'=>$dbpass,
            'dbname'=>$dbname,
            'site_name'=>'Services à la personne - Cours de Maths',
            'site_email'=>$admin_email,
            'smtp'=>[
                'host'=>$smtp_host,
                'port'=>$smtp_port,
                'user'=>$smtp_user,
                'pass'=>$smtp_pass,
                'secure'=>$smtp_secure
            ]
        ], true) . \";\n\";
        file_put_contents(__DIR__ . '/.config.php', $conf);
        file_put_contents(__DIR__ . '/.config_created', \"ok\");

        $hash = password_hash($admin_pass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(\"INSERT IGNORE INTO users (email,password,role,fullname) VALUES (?, ?, 'admin', 'Administrateur')\");
        $stmt->execute([$admin_email, $hash]);

        echo \"<h2>Installation terminée</h2>\";
        echo \"<p>Supprime setup.php pour plus de sécurité.</p>\";
        echo \"<p><a href='index.php'>Aller au site</a></p>\";
        exit;
    } catch (PDOException $e) {
        echo \"Erreur: \" . htmlspecialchars($e->getMessage());
    }
}
?>
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><title>Setup</title></head>
<body>
<h2>Configuration initiale</h2>
<form method="post">
  <fieldset><legend>Base de données</legend>
    <label>Hôte MySQL: <input name="dbhost" value="localhost"></label><br>
    <label>Utilisateur MySQL: <input name="dbuser" value="root"></label><br>
    <label>Mot de passe MySQL: <input name="dbpass" type="password"></label><br>
    <label>Nom base: <input name="dbname" value="sap_math"></label><br>
  </fieldset>

  <fieldset><legend>Compte administrateur</legend>
    <label>Email admin: <input name="admin_email" required></label><br>
    <label>Mot de passe admin: <input name="admin_pass" type="password" required></label><br>
  </fieldset>

  <fieldset><legend>SMTP (recommandé)</legend>
    <small>Si tu laisses vide, la fonction mail() sera utilisée.</small><br>
    <label>SMTP host: <input name="smtp_host"></label><br>
    <label>Port: <input name="smtp_port"></label><br>
    <label>Utilisateur SMTP: <input name="smtp_user"></label><br>
    <label>Mot de passe SMTP: <input name="smtp_pass" type="password"></label><br>
    <label>Secure (tls/ssl): <input name="smtp_secure"></label><br>
  </fieldset>

  <button>Installer</button>
</form>
</body>
</html>
