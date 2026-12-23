<?php
declare(strict_types=1);
require __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
require_once __DIR__ . '/../../src/auth.php';

$pdo     = db();
$q       = trim((string)($_GET['q'] ?? ''));
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$joinsSql = ' FROM `Match_event` t '
    . 'LEFT JOIN `Match` r1 ON t.`match_id` = r1.`match_id` '
    . 'LEFT JOIN `Team` ht ON ht.`team_id` = r1.`home_team_id` '
    . 'LEFT JOIN `Team` at ON at.`team_id` = r1.`away_team_id` '
    . 'LEFT JOIN `player` r2 ON t.`player_id` = r2.`player_id`';

$whereSql = '';
$params   = [];
if ($q !== '') {
    $like     = '%' . $q . '%';
    $whereSql = ' WHERE (t.`event_type` LIKE :q OR r2.`first_name` LIKE :q2 OR r2.`last_name` LIKE :q3 OR ht.`name` LIKE :q4 OR at.`name` LIKE :q5)';
    $params   = [
        ':q'  => $like,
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
    'SELECT t.*, '
    . 'CONCAT("#", r1.`match_id`, " ", COALESCE(ht.`name`, "?"), " vs ", COALESCE(at.`name`, "?")) AS `match_label`, '
    . 'TRIM(CONCAT(COALESCE(r2.`first_name`, ""), " ", COALESCE(r2.`last_name`, ""))) AS `player_label`'
    . $joinsSql
    . $whereSql
    . ' ORDER BY t.`event_id` DESC LIMIT :limit OFFSET :offset'
);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$canEdit = in_array((current_user()['role'] ?? ''), ['editor', 'admin'], true);
$title   = 'Match_event';
require __DIR__ . '/../../src/header.php';
?>
<h1>Match_event (<?= $total ?>)</h1>
<form method="get">
  <input type="text" name="q" value="<?= h($q) ?>" placeholder="Пошук за подією, гравцем або командою…">
  <button class="btn" type="submit">Знайти</button>
  <?php if ($q !== ''): ?><a class="btn light" href="index.php">Скинути</a><?php endif; ?>
  <?php if ($canEdit): ?><a class="btn" href="create.php">+ Додати</a><?php endif; ?>
</form>

<table>
  <thead>
    <tr>
      <th>event_id</th>
      <th>match_id</th>
      <th>player_id</th>
      <th>event_type</th>
      <th>minute</th>
      <th>Дії</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $row): ?>
    <?php $playerName = (string)($row['player_label'] ?? ''); ?>
    <tr>
      <td><?= (int)$row['event_id'] ?></td>
      <td><?= h((string)($row['match_label'] ?? $row['match_id'] ?? '')) ?></td>
      <td><?= h($playerName !== '' ? $playerName : (string)($row['player_id'] ?? '—')) ?></td>
      <td><?= h((string)($row['event_type'] ?? '')) ?></td>
      <td><?= h((string)($row['minute'] ?? '')) ?></td>
      <td>
        <?php if ($canEdit): ?>
          <a class="btn light" href="edit.php?id=<?= (int)$row['event_id'] ?>">Редагувати</a>
          <form class="inline" method="post" action="delete.php" onsubmit="return confirm('Видалити запис?');">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)$row['event_id'] ?>">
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