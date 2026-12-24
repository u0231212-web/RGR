<?php
declare(strict_types=1);
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/helpers.php';
require_once __DIR__ . '/../../src/auth.php';

$perPage = 10;
$page    = max(1, (int)($_GET['page'] ?? 1));
$q       = trim((string)($_GET['q'] ?? ''));

$whereSql = '';
$params   = [];
if ($q !== '') {
    $like     = '%' . $q . '%';
    $whereSql = ' WHERE t.name LIKE :q OR t.city LIKE :q2 OR s.name LIKE :q3';
    $params   = [':q' => $like, ':q2' => $like, ':q3' => $like];
}

$stmt = db()->prepare(
    'SELECT COUNT(*)
       FROM Team t
       LEFT JOIN `Стадіон` s ON s.stadium_id = t.stadium_id'
    . $whereSql
);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);

$stmt = db()->prepare(
    'SELECT t.team_id, t.name, t.city, t.stadium_id, s.name AS stadium_name
       FROM Team t
       LEFT JOIN `Стадіон` s ON s.stadium_id = t.stadium_id'
    . $whereSql
    . ' ORDER BY t.team_id ASC
      LIMIT :limit OFFSET :offset'
);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
$stmt->execute();
$teams = $stmt->fetchAll();

$title = 'Команди';
require __DIR__ . '/../../src/header.php';
?>
<h1>Команди (<?= $total ?>)</h1>

<form method="get">
  <input name="q" value="<?= h($q) ?>" placeholder="Пошук за назвою, містом або стадіоном…" style="width:300px">
  <button class="btn" type="submit">Знайти</button>
  <?php if ($q !== ''): ?><a class="btn light" href="index.php">Скинути</a><?php endif; ?>
  <?php $canEdit = in_array((current_user()['role'] ?? ''), ['editor', 'admin'], true); ?>
  <?php if ($canEdit): ?>
    <a class="btn light" href="create.php">+ Додати команду</a>
  <?php endif; ?>
</form>

<table>
  <tr><th>ID</th><th>Назва</th><th>Місто</th><th>Стадіон</th><th>Дії</th></tr>
  <?php foreach ($teams as $t): ?>
  <tr>
    <td><?= (int)$t['team_id'] ?></td>
    <td><?= h((string)$t['name']) ?></td>
    <td><?= h((string)$t['city']) ?></td>
    <td><?= h((string)($t['stadium_name'] ?? '—')) ?></td>
    <td>
      <?php if ($canEdit): ?>
        <a class="btn light" href="edit.php?id=<?= (int)$t['team_id'] ?>">Редагувати</a>
        <form class="inline" method="post" action="delete.php"
              onsubmit="return confirm('Видалити команду разом з повʼязаними записами?')">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="id" value="<?= (int)$t['team_id'] ?>">
          <button class="btn danger" type="submit">Видалити</button>
        </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$teams): ?><tr><td colspan="5">Нічого не знайдено.</td></tr><?php endif; ?>
</table>

<p class="pager">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <?php if ($i === $page): ?><strong>[<?= $i ?>]</strong>
    <?php else: ?><a href="?page=<?= $i ?>&q=<?= urlencode($q) ?>"><?= $i ?></a><?php endif; ?>
  <?php endfor; ?>
</p>
<?php require __DIR__ . '/../../src/footer.php'; ?>