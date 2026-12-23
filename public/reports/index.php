<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
require_once __DIR__ . '/../../src/auth.php';

$pdo      = db();
$seasonId = (int)($_GET['season_id'] ?? 0);

$seasons = $pdo->query('SELECT `season_id`, `year` FROM `Season` ORDER BY `year` DESC')->fetchAll(PDO::FETCH_ASSOC);

$sql = '
SELECT
  t.`team_id`,
  t.`name` AS `team_name`,
  COUNT(m.`match_id`) AS `matches_played`,
  SUM(CASE
    WHEN m.`home_team_id` = t.`team_id` THEN COALESCE(m.`home_score`, 0)
    WHEN m.`away_team_id` = t.`team_id` THEN COALESCE(m.`away_score`, 0)
    ELSE 0
  END) AS `goals_for`,
  SUM(CASE
    WHEN m.`home_team_id` = t.`team_id` THEN COALESCE(m.`away_score`, 0)
    WHEN m.`away_team_id` = t.`team_id` THEN COALESCE(m.`home_score`, 0)
    ELSE 0
  END) AS `goals_against`,
  SUM(CASE
    WHEN m.`match_id` IS NULL THEN 0
    WHEN (m.`home_team_id` = t.`team_id` AND m.`home_score` > m.`away_score`)
      OR (m.`away_team_id` = t.`team_id` AND m.`away_score` > m.`home_score`) THEN 3
    WHEN m.`home_score` = m.`away_score` THEN 1
    ELSE 0
  END) AS `points`
FROM `Team` t
LEFT JOIN `Match` m
  ON (m.`home_team_id` = t.`team_id` OR m.`away_team_id` = t.`team_id`)
  ' . ($seasonId > 0 ? 'AND m.`season_id` = :season_id' : '') . '
GROUP BY t.`team_id`, t.`name`
ORDER BY `points` DESC, (`goals_for` - `goals_against`) DESC, `goals_for` DESC
';

$stmt = $pdo->prepare($sql);
if ($seasonId > 0) {
    $stmt->bindValue(':season_id', $seasonId, PDO::PARAM_INT);
}
$stmt->execute();
$standings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$title = 'Звіт: турнірна таблиця';
require_once __DIR__ . '/../../src/header.php';
?>
<h1>Турнірна таблиця та статистика</h1>

<form method="get" style="margin-bottom:16px; display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
  <label>Сезон:
    <select name="season_id">
      <option value="0">Усі сезони</option>
      <?php foreach ($seasons as $s): ?>
        <option value="<?= (int)$s['season_id'] ?>" <?= $seasonId === (int)$s['season_id'] ? 'selected' : '' ?>>
          <?= h((string)$s['year']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>
  <button class="btn" type="submit">Фільтрувати</button>
  <a class="btn light" href="export_csv.php?season_id=<?= $seasonId ?>">Експорт CSV</a>
  <button class="btn light" type="button" onclick="window.print()">Друк</button>
</form>

<table>
  <thead>
    <tr>
      <th>#</th>
      <th>Команда</th>
      <th>Матчів</th>
      <th>Забито</th>
      <th>Пропущено</th>
      <th>Різниця</th>
      <th>Очки</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($standings as $i => $row): ?>
    <?php $gf = (int)$row['goals_for']; $ga = (int)$row['goals_against']; ?>
    <tr>
      <td><?= $i + 1 ?></td>
      <td><?= h((string)$row['team_name']) ?></td>
      <td><?= (int)$row['matches_played'] ?></td>
      <td><?= $gf ?></td>
      <td><?= $ga ?></td>
      <td><?= $gf - $ga ?></td>
      <td><strong><?= (int)$row['points'] ?></strong></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php require_once __DIR__ . '/../../src/footer.php'; ?>