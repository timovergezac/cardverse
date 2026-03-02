<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

try {
  $pdo = db();
  echo "Connexion DB OK ✅";
} catch (Throwable $e) {
  echo "Connexion DB KO ❌<br>";
  echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}