<?php
declare(strict_types=1);
require __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
require_once __DIR__ . '/../../src/auth.php';

$pdo     = db();
$q       = trim((string)($_GET['q'] ?? ''));
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$whereSql = '';
$params   = [];
if ($q !== '') {
    $like     = '%' . $q . '%';
    $whereSql = ' WHERE (t.`first_name` LIKE :q OR t.`last_name` LIKE :q2 OR t.`position` LIKE :q3 OR r1.`name` LIKE :q4)';
    $params   = [':q' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like];
}

$countStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM `player` t LEFT JOIN `Team` r1 ON t.`team_id` = r1.`team_id`' . $whereSql
);
$countStmt->execute($params);
$total  = (int)$countStmt->fetchColumn();
$pages  = max(1, (int)ceil($total / $perPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    'SELECT t.*, r1.`name` AS `fk_team_id` '
    . 'FROM `player` t LEFT JOIN `Team` r1 ON t.`team_id` = r1.`team_id`'
    . $whereSql
    . ' ORDER BY t.`player_id` DESC LIMIT :limit OFFSET :offset'
);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$canEdit = in_array((current_user()['role'] ?? ''), ['editor', 'admin'], true);
$title   = 'player';
require __DIR__ . '/../../src/header.php';
?>
<h1>player (<?= $total ?>)</h1>
<form method="get">
  <input type="text" name="q" value="<?= h($q) ?>" placeholder="Пошук за ім'ям, позицією або командою…">
  <button class="btn" type="submit">Знайти</button>
  <?php if ($q !== ''): ?><a class="btn light" href="index.php">Скинути</a><?php endif; ?>
  <?php if ($canEdit): ?><a class="btn" href="create.php">+ Додати</a><?php endif; ?>
</form>

<table>
  <thead>
    <tr>
      <th>player_id</th>
      <th>first_name</th>
      <th>last_name</th>
      <th>position</th>
      <th>team_id</th>
      <th>Дії</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $row): ?>
    <tr>
      <td><?= (int)$row['player_id'] ?></td>
      <td><?= h((string)($row['first_name'] ?? '')) ?></td>
      <td><?= h((string)($row['last_name'] ?? '')) ?></td>
      <td><?= h((string)($row['position'] ?? '')) ?></td>
      <td><?= h((string)($row['fk_team_id'] ?? $row['team_id'] ?? '—')) ?></td>
      <td>
        <?php if ($canEdit): ?>
          <a class="btn light" href="edit.php?id=<?= (int)$row['player_id'] ?>">Редагувати</a>
          <form class="inline" method="post" action="delete.php" onsubmit="return confirm('Видалити запис?');">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)$row['player_id'] ?>">
            <button class="btn danger" type="submit">Видалити</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6">Нічого не знайдено.</td></tr><?php endif; ?>
  </tbody>
</table>

<?php if ($pages > 1): ?>
  <p class="pager">
    <?php for ($p = 1; $p <= $pages; $p++): ?>
      <?php if ($p === $page): ?><strong>[<?= $p ?>]</strong>
      <?php else: ?><a href="?q=<?= urlencode($q) ?>&page=<?= $p ?>">[<?= $p ?>]</a><?php endif; ?>
    <?php endfor; ?>
  </p>
<?php endif; ?>
<?php require __DIR__ . '/../../src/footer.php'; ?>