<?php
declare(strict_types=1);
require __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
require_once __DIR__ . '/../../src/auth.php';

$pdo     = db();
$q       = trim((string)($_GET['q'] ?? ''));
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$joinsSql = ' FROM `Стадіон` t '
    . 'LEFT JOIN `Стадіон` r1 ON t.`season_id` = r1.`season_id` '
    . 'LEFT JOIN `Стадіон` r2 ON t.`home_team_id` = r2.`team_id` '
    . 'LEFT JOIN `Стадіон` r3 ON t.`away_team_id` = r3.`team_id` '
    . 'LEFT JOIN `Стадіон` r4 ON t.`stadium_id` = r4.`stadium_id`';

$whereSql = '';
$params   = [];
if ($q !== '') {
    $like     = '%' . $q . '%';
    $whereSql = ' WHERE (r1.`year` LIKE :q1 OR r2.`name` LIKE :q2 OR r3.`name` LIKE :q3 OR r4.`name` LIKE :q4 OR CAST(t.`match_date` AS CHAR) LIKE :q5)';
    $params   = [
        ':q1' => $like,
        ':q2' => $like,
        ':q3' => $like,
        ':q4' => $like,
        ':q5' => $like,
    ];
}

$countStmt = $pdo->prepare('SELECT COUNT(*)' . $joinsSql . $whereSql);
$countStmt->execute($params);
$total  = (int)$countStmt->fetchColumn();
$pages  = max(1, (int)ceil($total / $perPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    'SELECT t.*, r1.`year` AS `fk_season_id`, r2.`name` AS `fk_home_team_id`, r3.`name` AS `fk_away_team_id`, r4.`name` AS `fk_stadium_id`'
    . $joinsSql
    . $whereSql
    . ' ORDER BY t.`match_id` DESC LIMIT :limit OFFSET :offset'
);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$canEdit = in_array((current_user()['role'] ?? ''), ['editor', 'admin'], true);
$title   = 'Match';
require __DIR__ . '/../../src/header.php';
?>
<h1>Match (<?= $total ?>)</h1>
<form method="get">
  <input type="text" name="q" value="<?= h($q) ?>" placeholder="Пошук за сезоном, командою, стадіоном або датою…">
  <button class="btn" type="submit">Знайти</button>
  <?php if ($q !== ''): ?><a class="btn light" href="index.php">Скинути</a><?php endif; ?>
  <?php if ($canEdit): ?><a class="btn" href="create.php">+ Додати</a><?php endif; ?>
</form>

<table>
  <thead>
    <tr>
      <th>match_id</th>
      <th>season_id</th>
      <th>home_team_id</th>
      <th>away_team_id</th>
      <th>stadium_id</th>
      <th>match_date</th>
      <th>home_score</th>
      <th>away_score</th>
      <th>Дії</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $row): ?>
    <tr>
      <td><?= (int)$row['match_id'] ?></td>
      <td><?= h((string)($row['fk_season_id'] ?? $row['season_id'] ?? '')) ?></td>
      <td><?= h((string)($row['fk_home_team_id'] ?? $row['home_team_id'] ?? '')) ?></td>
      <td><?= h((string)($row['fk_away_team_id'] ?? $row['away_team_id'] ?? '')) ?></td>
      <td><?= h((string)($row['fk_stadium_id'] ?? $row['stadium_id'] ?? '')) ?></td>
      <td><?= h((string)($row['match_date'] ?? '')) ?></td>
      <td><?= h((string)($row['home_score'] ?? '')) ?></td>
      <td><?= h((string)($row['away_score'] ?? '')) ?></td>
      <td>
        <?php if ($canEdit): ?>
          <a class="btn light" href="edit.php?id=<?= (int)$row['match_id'] ?>">Редагувати</a>
          <form class="inline" method="post" action="delete.php" onsubmit="return confirm('Видалити запис?');">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)$row['match_id'] ?>">
            <button class="btn danger" type="submit">Видалити</button>
          </form>
          <form class="inline" method="post" action="delete_cascade.php" onsubmit="return confirm('Видалити матч разом із усіма подіями в транзакції?');">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)$row['match_id'] ?>">
            <button class="btn danger" type="submit">Видалити з подіями (ТР)</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="9">Нічого не знайдено.</td></tr><?php endif; ?>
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