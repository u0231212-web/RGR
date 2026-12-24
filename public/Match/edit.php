<?php
require __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
$pdo = db();
$opt_season_id = $pdo->query("SELECT `season_id` AS id, `year` AS lbl FROM `Стадіон` ORDER BY 2 ASC")->fetchAll(PDO::FETCH_ASSOC);
$opt_home_team_id = $pdo->query("SELECT `team_id` AS id, `name` AS lbl FROM `Стадіон` ORDER BY 2 ASC")->fetchAll(PDO::FETCH_ASSOC);
$opt_away_team_id = $pdo->query("SELECT `team_id` AS id, `name` AS lbl FROM `Стадіон` ORDER BY 2 ASC")->fetchAll(PDO::FETCH_ASSOC);
$opt_stadium_id = $pdo->query("SELECT `stadium_id` AS id, `name` AS lbl FROM `Стадіон` ORDER BY 2 ASC")->fetchAll(PDO::FETCH_ASSOC);
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) { http_response_code(404); exit('404'); }
$stmt = $pdo->prepare("SELECT * FROM `Стадіон` WHERE `match_id` = :id");
$stmt->execute([':id' => $id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { http_response_code(404); exit('404'); }
$data = $row;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['season_id'] = ($_POST['season_id'] ?? '') === '' ? null : (int)$_POST['season_id'];
    $data['home_team_id'] = ($_POST['home_team_id'] ?? '') === '' ? null : (int)$_POST['home_team_id'];
    $data['away_team_id'] = ($_POST['away_team_id'] ?? '') === '' ? null : (int)$_POST['away_team_id'];
    $data['stadium_id'] = ($_POST['stadium_id'] ?? '') === '' ? null : (int)$_POST['stadium_id'];
    $data['match_date'] = trim((string)($_POST['match_date'] ?? ''));
    $data['home_score'] = ($_POST['home_score'] ?? '') === '' ? null : (int)$_POST['home_score'];
    $data['away_score'] = ($_POST['away_score'] ?? '') === '' ? null : (int)$_POST['away_score'];

    if ($data['home_team_id'] !== null && $data['away_team_id'] !== null && $data['home_team_id'] === $data['away_team_id']) {
        $errors['away_team_id'] = 'Господарі та гості мають бути різними командами.';
    }

    if (!$errors) {
        try {
            $upd = $pdo->prepare(
                "UPDATE `Match` SET `season_id` = :season_id, `home_team_id` = :home_team_id, `away_team_id` = :away_team_id, `stadium_id` = :stadium_id, `match_date` = :match_date, `home_score` = :home_score, `away_score` = :away_score WHERE `match_id` = :id"
            );
            $upd->execute([
                ':season_id' => $data['season_id'],
                ':home_team_id' => $data['home_team_id'],
                ':away_team_id' => $data['away_team_id'],
                ':stadium_id' => $data['stadium_id'],
                ':match_date' => $data['match_date'] === '' ? null : $data['match_date'],
                ':home_score' => $data['home_score'],
                ':away_score' => $data['away_score'],
                ':id' => $id,
            ]);
            flash('ok', 'Запис оновлено');
            redirect('index.php');
        } catch (PDOException $e) {
            $code = (int)($e->errorInfo[1] ?? 0);
            if ($code === 1062) { $errors['_db'] = 'Запис з таким унікальним значенням вже існує (помилка 1062).'; }
            elseif ($code === 1451 || $code === 1452) { $errors['_db'] = 'Некоректний зв\'язок з іншою таблицею або запис використовується.'; }
            else { $errors['_db'] = 'SQL error ' . $code; }
        }
    }
}
$title = 'Редагувати запис — Match';
require __DIR__ . '/../../src/header.php';
?>
<h1>Редагувати запис #<?= $id ?> (Match)</h1>
<?php if (!empty($errors['_db'])): ?><div class="flash err"><?= h($errors['_db']) ?></div><?php endif; ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
  <input type="hidden" name="id" value="<?= $id ?>">
  <label>season_id</label><select name="season_id"><option value="">--</option><?php foreach ($opt_season_id as $o): ?><option value="<?= (int)$o['id'] ?>" <?= ((string)($data['season_id'] ?? '') === (string)$o['id']) ? 'selected' : '' ?>><?= h((string)$o['lbl']) ?></option><?php endforeach; ?></select><?php if (!empty($errors['season_id'])): ?><div class="err-text"><?= h($errors['season_id']) ?></div><?php endif; ?>
  <label>home_team_id</label><select name="home_team_id"><option value="">--</option><?php foreach ($opt_home_team_id as $o): ?><option value="<?= (int)$o['id'] ?>" <?= ((string)($data['home_team_id'] ?? '') === (string)$o['id']) ? 'selected' : '' ?>><?= h((string)$o['lbl']) ?></option><?php endforeach; ?></select><?php if (!empty($errors['home_team_id'])): ?><div class="err-text"><?= h($errors['home_team_id']) ?></div><?php endif; ?>
  <label>away_team_id</label><select name="away_team_id"><option value="">--</option><?php foreach ($opt_away_team_id as $o): ?><option value="<?= (int)$o['id'] ?>" <?= ((string)($data['away_team_id'] ?? '') === (string)$o['id']) ? 'selected' : '' ?>><?= h((string)$o['lbl']) ?></option><?php endforeach; ?></select><?php if (!empty($errors['away_team_id'])): ?><div class="err-text"><?= h($errors['away_team_id']) ?></div><?php endif; ?>
  <label>stadium_id</label><select name="stadium_id"><option value="">--</option><?php foreach ($opt_stadium_id as $o): ?><option value="<?= (int)$o['id'] ?>" <?= ((string)($data['stadium_id'] ?? '') === (string)$o['id']) ? 'selected' : '' ?>><?= h((string)$o['lbl']) ?></option><?php endforeach; ?></select><?php if (!empty($errors['stadium_id'])): ?><div class="err-text"><?= h($errors['stadium_id']) ?></div><?php endif; ?>
  <label>match_date</label><input type="text" name="match_date" value="<?= h((string)($data['match_date'] ?? '')) ?>"><?php if (!empty($errors['match_date'])): ?><div class="err-text"><?= h($errors['match_date']) ?></div><?php endif; ?>
  <label>home_score</label><input type="number" name="home_score" value="<?= h((string)($data['home_score'] ?? '')) ?>"><?php if (!empty($errors['home_score'])): ?><div class="err-text"><?= h($errors['home_score']) ?></div><?php endif; ?>
  <label>away_score</label><input type="number" name="away_score" value="<?= h((string)($data['away_score'] ?? '')) ?>"><?php if (!empty($errors['away_score'])): ?><div class="err-text"><?= h($errors['away_score']) ?></div><?php endif; ?>
  <br><button class="btn" type="submit">Оновити</button> <a class="btn light" href="index.php">Назад</a>
</form></main></body></html>