<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/favorites.php';

require_login();
$user = current_user();

$cardId = (string)($_POST['card_id'] ?? '');
$redirect = (string)($_POST['redirect'] ?? '/index.php');

if ($cardId !== '') {
  if (is_favorite((int)$user['id'], $cardId)) {
    remove_favorite((int)$user['id'], $cardId);
  } else {
    add_favorite((int)$user['id'], $cardId);
  }
}

header('Location: ' . $redirect);
exit;