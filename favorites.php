<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function is_favorite(int $userId, string $cardId): bool {
  $stmt = db()->prepare("SELECT 1 FROM favorites WHERE user_id = ? AND card_id = ? LIMIT 1");
  $stmt->execute([$userId, $cardId]);
  return (bool)$stmt->fetchColumn();
}

function add_favorite(int $userId, string $cardId): void {
  $stmt = db()->prepare("INSERT IGNORE INTO favorites(user_id, card_id) VALUES (?, ?)");
  $stmt->execute([$userId, $cardId]);
}

function remove_favorite(int $userId, string $cardId): void {
  $stmt = db()->prepare("DELETE FROM favorites WHERE user_id = ? AND card_id = ?");
  $stmt->execute([$userId, $cardId]);
}

function favorite_ids(int $userId): array {
  $stmt = db()->prepare("SELECT card_id FROM favorites WHERE user_id = ? ORDER BY created_at DESC");
  $stmt->execute([$userId]);
  return array_map(fn($r) => $r['card_id'], $stmt->fetchAll());
}