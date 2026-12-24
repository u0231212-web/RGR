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
    $whereSql       = ' WHERE t.`name` LIKE :q';
    $params[':q']   = '%' . $q . '%';
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM `Стадіон` t" . $whereSql);
$countStmt->execute($params);
$total  = (int)$countStmt->fetchColumn();
$pages  = max(1, (int)ceil($total / $perPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT t.* FROM `Стадіон` t"
    . $whereSql
    . " ORDER BY t.`stadium_id` DESC LIMIT :limit OFFSET :offset"
);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$canEdit = in_array((current_user()['role'] ?? ''), ['editor', 'admin'], true);
$title   = 'Stadium';
require __DIR__ . '/../../src/header.php';
?>
<h1>Stadium (<?= $total ?>)</h1>
<form method="get">
  <input type="text" name="q" value="<?= h($q) ?>" placeholder="Пошук...">
  <button class="btn" type="submit">Знайти</button>
  <?php if ($q !== ''): ?><a class="btn light" href="index.php">Скинути</a><?php endif; ?>
  <?php if ($canEdit): ?><a class="btn" href="create.php">+ Додати</a><?php endif; ?>
</form>

<table>
  <thead>
    <tr>
      <th>stadium_id</th>
      <th>name</th>
      <th>capacity</th>
      <th>Дії</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $row): ?>
    <tr>
      <td><?= (int)$row['stadium_id'] ?></td>
      <td><?= h((string)($row['name'] ?? '')) ?></td>
      <td><?= h((string)($row['capacity'] ?? '')) ?></td>
      <td>
        <?php if ($canEdit): ?>
          <a class="btn light" href="edit.php?id=<?= (int)$row['stadium_id'] ?>">Редагувати</a>
          <form class="inline" method="post" action="delete.php" onsubmit="return confirm('Видалити запис?');">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)$row['stadium_id'] ?>">
            <button class="btn danger" type="submit">Видалити</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="4">Нічого не знайдено.</td></tr><?php endif; ?>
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