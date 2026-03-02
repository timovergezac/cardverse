<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

function current_user(): ?array {
  return $_SESSION['user'] ?? null;
}

function require_login(): void {
  if (!current_user()) {
    header('Location: login.php');
    exit;
  }
}

function login_user(string $username, string $password): bool {
  $stmt = db()->prepare("SELECT id, username, password_hash FROM users WHERE username = ?");
  $stmt->execute([$username]);
  $u = $stmt->fetch();
  if (!$u) return false;
  if (!password_verify($password, $u['password_hash'])) return false;

  $_SESSION['user'] = ['id' => (int)$u['id'], 'username' => $u['username']];
  return true;
}

function register_user(string $username, string $password): string|bool {
  $username = trim($username);
  if (strlen($username) < 3) return "Username trop court (min 3).";
  if (strlen($password) < 6) return "Mot de passe trop court (min 6).";

  $hash = password_hash($password, PASSWORD_DEFAULT);

  try {
    $stmt = db()->prepare("INSERT INTO users(username, password_hash) VALUES (?, ?)");
    $stmt->execute([$username, $hash]);
    return true;
  } catch (PDOException $e) {
    if (str_contains($e->getMessage(), 'Duplicate')) return "Username déjà utilisé.";
    return "Erreur DB.";
  }
}

function logout_user(): void {
  $_SESSION = [];
  if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time()-42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
  }
  session_destroy();
}