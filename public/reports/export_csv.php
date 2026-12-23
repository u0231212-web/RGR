<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/auth.php';

$seasonId = (int)($_GET['season_id'] ?? 0);
$pdo      = db();

$sql = '
SELECT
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

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="premier_league_standings.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['Команда', 'Матчів', 'Забито', 'Пропущено', 'Очки'], ';');

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, [
        $row['team_name'],
        (int)$row['matches_played'],
        (int)$row['goals_for'],
        (int)$row['goals_against'],
        (int)$row['points'],
    ], ';');
}
fclose($out);