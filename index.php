<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');


require_once __DIR__ . '/auth.php'; // gestion connexion
require_once __DIR__ . '/favorites.php'; // gestion favoris


$lang = $_GET['lang'] ?? 'en'; // langue par défaut anglais
$base = "https://api.tcgdex.net/v2/" . rawurlencode($lang); // base de l'api
$itemsPerPageDefault = 24; // nb cartes par page par défaut

$user = current_user(); // utilisateur connecté ou null


// appeler l'api, récupérer du json
function fetchJson(string $url): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'User-Agent: CardVerseBrowser/1.0',
        ],
    ]);

    $body = curl_exec($ch);
    $err  = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    if ($body === false) {
        throw new RuntimeException("cURL error: {$err}");
    }

    $json = json_decode($body, true);
    if (!is_array($json)) {
        throw new RuntimeException("Réponse non JSON (HTTP {$code})");
    }

    if ($code >= 400) {
        $msg = $json['message'] ?? "HTTP {$code}";
        throw new RuntimeException("Erreur API: {$msg}");
    }

    return $json;
}

// raccourci pour échapper le html
function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES);
}

// construit l'url de l'image
function imgFromBase(?string $base, string $size = 'low'): ?string {
    if (!$base) return null;
    $size = ($size === 'high') ? 'high' : 'low';
    return rtrim($base, '/') . "/{$size}.png";
}

// construit query string pour l'api tcgdex
function buildTcgdexQuery(array $in): string {
    $params = [];

    // recherche par nom
    if (!empty($in['q'])) {
        $q = trim((string)$in['q']);
        if ($q !== '') $params['name'] = 'like:' . $q;
    }

    // filtre type
    if (!empty($in['type']) && $in['type'] !== 'all') {
        $params['types'] = 'eq:' . (string)$in['type'];
    }

    // filtre rareté
    if (!empty($in['rarity']) && $in['rarity'] !== 'all') {
        $params['rarity'] = 'eq:' . (string)$in['rarity'];
    }

    // tri
    $sort = $in['sort'] ?? 'name_asc';
    $params['sort:field'] = 'name';
    $params['sort:order'] = ($sort === 'name_desc') ? 'DESC' : 'ASC';

    // pagination
    $page = max(1, (int)($in['page'] ?? 1));
    $ipp  = max(6, min(60, (int)($in['ipp'] ?? 24)));

    $params['pagination:page'] = $page;
    $params['pagination:itemsPerPage'] = $ipp;

    return http_build_query($params);
}

// récupération paramètres get
$view = $_GET['view'] ?? 'list';
$page = max(1, (int)($_GET['page'] ?? 1));
$ipp  = max(6, min(60, (int)($_GET['ipp'] ?? $itemsPerPageDefault)));

$q      = trim((string)($_GET['q'] ?? ''));
$type   = (string)($_GET['type'] ?? 'all');
$rarity = (string)($_GET['rarity'] ?? 'all');
$sort   = (string)($_GET['sort'] ?? 'name_asc');

$favoritesOnly = !empty($_GET['favorites']); // mode favoris activé ?
$hideNoImage   = !empty($_GET['hideNoImage']); // cacher les cartes sans image ?

// liste types select
$typesList = [
    'all' => 'Tous',
    'Grass' => 'Plante',
    'Fire' => 'Feux',
    'Water' => 'Eau',
    'Lightning' => 'Electrik',
    'Psychic' => 'Psy',
    'Fighting' => 'Combat',
    'Darkness' => 'Tenebre',
    'Metal' => 'Acier',
    'Fairy' => 'Fée',
    'Dragon' => 'Dragon',
    'Colorless' => 'Normal',
];

// liste rareté select
$raritiesCommon = [
    'all' => 'Toutes',
    'Common' => 'Common',
    'Uncommon' => 'Uncommon',
    'Rare' => 'Rare',
    'Rare Holo' => 'Rare Holo',
    'Ultra Rare' => 'Ultra Rare',
    'Secret Rare' => 'Secret Rare',
    'Promo' => 'Promo',
];

try {
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CardVerse – TCGdex Browser</title>
  <link rel="stylesheet" href="CSS/style.css">
</head>
<body>

<header class="topbar">
  <div class="brand">
    <div class="logo">🃏</div>
    <div>
      <div class="title">CardVerse</div>
      <div class="subtitle">TCGdex Browser (PHP + MySQL)</div>
    </div>
  </div>

  <div class="lang">
    <!-- changer la langue -->
    <a class="<?= $lang==='fr' ? 'active' : '' ?>" href="?<?= h(http_build_query(array_merge($_GET, ['lang'=>'fr']))) ?>">FR</a>
    <a class="<?= $lang==='en' ? 'active' : '' ?>" href="?<?= h(http_build_query(array_merge($_GET, ['lang'=>'en']))) ?>">EN</a>

    <?php if ($user): ?>
      <!-- utilisateur connecté -->
      <span style="color:rgba(232,238,247,.8);margin:0 10px;">@<?= h($user['username']) ?></span>
      <a class="<?= $favoritesOnly ? 'active' : '' ?>" href="?<?= h(http_build_query(array_merge($_GET, ['view'=>'list','favorites'=>1,'page'=>1]))) ?>">★ Favoris</a>
      <a href="?<?= h(http_build_query(array_merge($_GET, ['view'=>'list','favorites'=>0,'page'=>1]))) ?>">Toutes</a>
      <a href="logout.php">Logout</a>
    <?php else: ?>
      <!-- utilisateur pas connecté -->
      <a href="login.php">Login</a>
      <a href="register.php">Register</a>
    <?php endif; ?>
  </div>
</header>

<main class="container">
<?php if ($view === 'card'): ?>
  <!-- détail d'une carte -->
  <?php
    $id = (string)($_GET['id'] ?? '');
    if ($id === '') throw new RuntimeException("ID manquant.");

    $detail = fetchJson($base . "/cards/" . rawurlencode($id)); // api pour une carte

    $name    = (string)($detail['name'] ?? $id);
    $imgHigh = imgFromBase($detail['image'] ?? null, 'high') ?? imgFromBase($detail['image'] ?? null, 'low');
    $rar     = (string)($detail['rarity'] ?? '—');
    $types   = $detail['types'] ?? [];
    $hp      = $detail['hp'] ?? null;
    $setName = $detail['set']['name'] ?? null;

    $isFav = false;
    if ($user) $isFav = is_favorite((int)$user['id'], $id); // check favori

    $returnParams = $_GET;
    $returnParams['view'] = 'list';
    unset($returnParams['id']);
  ?>

  <div class="backline">
    <a class="btn" href="?<?= h(http_build_query($returnParams)) ?>">← Retour</a>
  </div>

  <section class="card-detail">
    <div class="detail-image">
      <?php if ($imgHigh): ?>
        <img src="<?= h($imgHigh) ?>" alt="<?= h($name) ?>">
      <?php else: ?>
        <div class="placeholder">🃏 Image indisponible</div>
      <?php endif; ?>
    </div>

    <div class="detail-info">
      <h1><?= h($name) ?></h1>

      <div class="meta">
        <span class="chip">ID: <?= h($id) ?></span>
        <span class="chip">Rareté: <?= h($rar) ?></span>
        <?php if ($hp): ?><span class="chip">HP: <?= h((string)$hp) ?></span><?php endif; ?>
        <?php if ($setName): ?><span class="chip">Set: <?= h((string)$setName) ?></span><?php endif; ?>
      </div>

      <?php if ($user): ?>
        <!-- ajouter/retirer des favoris -->
        <form method="POST" action="toggle_fav.php" style="margin:10px 0;">
          <input type="hidden" name="card_id" value="<?= h($id) ?>">
          <input type="hidden" name="redirect" value="<?= h($_SERVER['REQUEST_URI']) ?>">
          <button class="btn primary" type="submit">
            <?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>
          </button>
        </form>
      <?php else: ?>
        <a class="btn" href="login.php">Connecte-toi pour ajouter en favoris</a>
      <?php endif; ?>

      <?php if (is_array($types) && count($types) > 0): ?>
        <h3>Types</h3>
        <div class="chips">
          <?php foreach ($types as $t): ?>
            <span class="chip"><?= h((string)$t) ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($detail['attacks']) && is_array($detail['attacks'])): ?>
        <h3>Attaques</h3>
        <div class="attacks">
          <?php foreach ($detail['attacks'] as $atk): ?>
            <div class="attack">
              <div class="attack-name"><?= h((string)($atk['name'] ?? '')) ?></div>
              <div class="attack-desc"><?= h((string)($atk['effect'] ?? '')) ?></div>
              <div class="attack-foot">
                <span>Damage: <?= h((string)($atk['damage'] ?? '—')) ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

<?php else: ?>
  <!-- mode liste de cartes -->
  <section class="panel">
    <!-- formulaire de filtres -->
    <form class="filters" method="GET" action="">
      <input type="hidden" name="view" value="list">
      <input type="hidden" name="lang" value="<?= h($lang) ?>">
      <input type="hidden" name="page" value="1">

      <?php if ($favoritesOnly): ?>
        <input type="hidden" name="favorites" value="1">
      <?php endif; ?>

      <div class="field grow">
        <label>Recherche</label>
        <input class="input" type="text" name="q" placeholder="Ex: pikachu" value="<?= h($q) ?>">
      </div>

      <div class="field">
        <label>Type</label>
        <select class="select" name="type">
          <?php foreach ($typesList as $k => $label): ?>
            <option value="<?= h($k) ?>" <?= $type===$k ? 'selected' : '' ?>><?= h($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label>Rareté</label>
        <select class="select" name="rarity">
          <?php foreach ($raritiesCommon as $k => $label): ?>
            <option value="<?= h($k) ?>" <?= $rarity===$k ? 'selected' : '' ?>><?= h($label) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="hint"></div>
      </div>

      <div class="field">
        <label>Tri</label>
        <select class="select" name="sort">
          <option value="name_asc"  <?= $sort==='name_asc' ? 'selected' : '' ?>>Nom (A → Z)</option>
          <option value="name_desc" <?= $sort==='name_desc' ? 'selected' : '' ?>>Nom (Z → A)</option>
        </select>
      </div>

      <div class="field">
        <label>Par page</label>
        <select class="select" name="ipp">
          <?php foreach ([12,24,36,48,60] as $n): ?>
            <option value="<?= $n ?>" <?= $ipp===$n ? 'selected' : '' ?>><?= $n ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label>Affichage</label>
        <label style="display:flex;gap:8px;align-items:center;font-size:13px;color:rgba(232,238,247,.85)">
          <input type="checkbox" name="hideNoImage" value="1" <?= $hideNoImage ? 'checked' : '' ?>>
          Masquer les cartes sans image
        </label>
      </div>

      <div class="field actions">
        <label>&nbsp;</label>
        <button class="btn primary" type="submit">Appliquer</button>
        <a class="btn" href="?view=list&lang=<?= h($lang) ?><?= $favoritesOnly ? '&favorites=1' : '' ?>">Reset</a>
      </div>
    </form>
  </section>

  <?php
    // paramètres de base pour les liens
    $baseParams = [
        'view' => 'list',
        'lang' => $lang,
        'q' => $q,
        'type' => $type,
        'rarity' => $rarity,
        'sort' => $sort,
        'ipp' => $ipp,
        'hideNoImage' => $hideNoImage ? 1 : 0,
    ];
    if ($favoritesOnly) $baseParams['favorites'] = 1;

    $cards = [];

    if ($favoritesOnly) {
        // mode favoris : récupère les ids depuis la bdd
        if (!$user) {
            $cards = [];
        } else {
            $ids = favorite_ids((int)$user['id']); // récupère les ids des favoris

            $start = ($page - 1) * $ipp;
            $slice = array_slice($ids, $start, $ipp); // pagination manuelle

            // pour chaque id, on appelle l'api (pas optimal mais bon)
            foreach ($slice as $fid) {
                try {
                    $cards[] = fetchJson($base . "/cards/" . rawurlencode($fid));
                } catch (Throwable $e) {
                    //ignore les erreurs pour pas casser la page
                }
            }
        }
    } else {
        // mode normal : construit la requête et on appelle l'api
        $query = buildTcgdexQuery([
            'q' => $q,
            'type' => $type,
            'rarity' => $rarity,
            'sort' => $sort,
            'page' => $page,
            'ipp' => $ipp,
        ]);

        $url = $base . "/cards?" . $query;
        $list = fetchJson($url);

        $cards = $list;
        if (isset($list['data']) && is_array($list['data'])) {
            $cards = $list['data']; // l'api renvoie parfois un champ "data"
        }
    }

    $prev = max(1, $page - 1);
    $next = $page + 1;
  ?>

  <section class="results-head">
    <div>
      <h2><?= $favoritesOnly ? "★ Mes favoris" : "Cartes" ?></h2>
      <div class="small">
        Page <?= (int)$page ?> — <?= (int)$ipp ?> cartes<?= $hideNoImage ? " (sans images masquées)" : "" ?>
      </div>
      <?php if ($favoritesOnly && !$user): ?>
        <div class="small" style="margin-top:6px;">Connecte-toi pour voir tes favoris.</div>
      <?php endif; ?>
    </div>

    <div class="pager">
      <a class="btn" href="?<?= h(http_build_query(array_merge($baseParams, ['page'=>$prev]))) ?>">← Précédent</a>
      <a class="btn" href="?<?= h(http_build_query(array_merge($baseParams, ['page'=>$next]))) ?>">Suivant →</a>
    </div>
  </section>

  <!-- affichage des cartes en grille -->
  <section class="grid">
    <?php if (!is_array($cards) || count($cards) === 0): ?>
      <div class="empty">
        <?= $favoritesOnly ? "Aucun favori pour l’instant." : "Aucune carte trouvée." ?>
      </div>
    <?php else: ?>
      <?php foreach ($cards as $c): ?>
        <?php
          if (!is_array($c)) continue;

          $id = (string)($c['id'] ?? '');
          $name = (string)($c['name'] ?? 'Sans nom');

          $img = imgFromBase($c['image'] ?? null, 'low') ?? imgFromBase($c['image'] ?? null, 'high');

          if ($hideNoImage && !$img) {
              continue; //saute les cartes sans image si l'option est activée
          }

          $rar = $c['rarity'] ?? null;
          $types = $c['types'] ?? [];
          $typeLabel = (is_array($types) && count($types) > 0) ? (string)$types[0] : null;
        ?>

        <!-- chaque carte est un lien vers sa page détail -->
        <a class="card" href="?<?= h(http_build_query(array_merge($baseParams, ['view'=>'card', 'id'=>$id]))) ?>">
          <div class="card-img">
            <?php if ($img): ?>
              <img src="<?= h($img) ?>" alt="<?= h($name) ?>">
            <?php else: ?>
              <div class="placeholder">🃏</div>
            <?php endif; ?>
          </div>

          <div class="card-body">
            <div class="card-title"><?= h($name) ?></div>

            <div class="card-meta">
              <?php if ($rar): ?>
                <span class="badge"><?= h((string)$rar) ?></span>
              <?php endif; ?>

              <?php if ($typeLabel): ?>
                <?php if ($rar): ?><span class="sep">•</span><?php endif; ?>
                <span class="muted"><?= h($typeLabel) ?></span>
              <?php endif; ?>
            </div>

            <div class="card-id"><?= h($id) ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

<?php endif; ?>
</main>

<footer class="footer">
  <div>Data: TCGdex (<?= h($lang) ?>) • Auth + Favoris (MySQL)</div>
</footer>

</body>
</html>
<?php
} catch (Throwable $e) {
    // erreur: affiche un message propre
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Erreur: " . $e->getMessage();
}
