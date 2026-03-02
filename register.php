<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = $_POST['username'] ?? '';
  $p = $_POST['password'] ?? '';
  $res = register_user($u, $p);
  if ($res === true) {
    login_user($u, $p);
    header('Location: index.php');
    exit;
  }
  $error = is_string($res) ? $res : "Erreur.";
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Register</title>
<link rel="stylesheet" href="CSS/login.css"></head>
<body>
<div class="auth-wrapper">
  <div class="auth-card">

    <h1>Créer un compte</h1>

    <?php if ($error): ?>
      <div class="auth-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="field">
        <label>Username</label>
        <input class="input" name="username" required>
      </div>

      <div class="field">
        <label>Mot de passe</label>
        <input class="input" type="password" name="password" required>
      </div>

      <button class="btn primary" type="submit">Créer le compte</button>
    </form>

    <div class="auth-links">
      <a href="login.php">J’ai déjà un compte</a>
      <a href="index.php">← Retour</a>
    </div>

  </div>
</div>
</body></html>