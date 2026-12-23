<?php
require __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
$pdo = db();
$opt_match_id = $pdo->query("SELECT m.`match_id` AS id, CONCAT("#", m.`match_id`, " — ", ht.`name`, " vs ", at.`name`) AS lbl FROM `Match` m LEFT JOIN `Team` ht ON ht.`team_id` = m.`home_team_id` LEFT JOIN `Team` at ON at.`team_id` = m.`away_team_id` ORDER BY m.`match_id` DESC")->fetchAll(PDO::FETCH_ASSOC);
$opt_player_id = $pdo->query("SELECT `player_id` AS id, CONCAT(`first_name`, " ", `last_name`) AS lbl FROM `player` ORDER BY `last_name` ASC, `first_name` ASC")->fetchAll(PDO::FETCH_ASSOC);
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) { http_response_code(404); exit('404'); }
$stmt = $pdo->prepare("SELECT * FROM `Match_event` WHERE `event_id` = :id");
$stmt->execute([':id' => $id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { http_response_code(404); exit('404'); }
$data = $row;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['match_id'] = ($_POST['match_id'] ?? '') === '' ? null : (int)$_POST['match_id'];
    $data['player_id'] = ($_POST['player_id'] ?? '') === '' ? null : (int)$_POST['player_id'];
    $data['event_type'] = trim((string)($_POST['event_type'] ?? ''));
    $data['minute'] = ($_POST['minute'] ?? '') === '' ? null : (int)$_POST['minute'];
    
    if (!$errors) {
        try {
            $params = $data;
            $params['id'] = $id;
            $upd = $pdo->prepare("UPDATE `Match_event` SET `match_id` = :match_id, `player_id` = :player_id, `event_type` = :event_type, `minute` = :minute WHERE `event_id` = :id");
            $upd->execute($params);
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
$title = 'Редагувати запис ? Match_event';
require __DIR__ . '/../../src/header.php';
?>
<h1>Редагувати запис #<?= $id ?> (Match_event)</h1>
<?php if (!empty($errors['_db'])): ?><div class="flash err"><?= h($errors['_db']) ?></div><?php endif; ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
  <input type="hidden" name="id" value="<?= $id ?>">
  <label>match_id</label><select name="match_id"><option value="">--</option><?php foreach ($opt_match_id as $o): ?><option value="<?= (int)$o['id'] ?>" <?= ((string)($data['match_id'] ?? '') === (string)$o['id']) ? 'selected' : '' ?>><?= h((string)$o['lbl']) ?></option><?php endforeach; ?></select><?php if (!empty($errors['match_id'])): ?><div class="err-text"><?= h($errors['match_id']) ?></div><?php endif; ?>
  <label>player_id</label><select name="player_id"><option value="">--</option><?php foreach ($opt_player_id as $o): ?><option value="<?= (int)$o['id'] ?>" <?= ((string)($data['player_id'] ?? '') === (string)$o['id']) ? 'selected' : '' ?>><?= h((string)$o['lbl']) ?></option><?php endforeach; ?></select><?php if (!empty($errors['player_id'])): ?><div class="err-text"><?= h($errors['player_id']) ?></div><?php endif; ?>
  <label>event_type</label><input type="text" name="event_type" value="<?= h((string)($data['event_type'] ?? '')) ?>"><?php if (!empty($errors['event_type'])): ?><div class="err-text"><?= h($errors['event_type']) ?></div><?php endif; ?>
  <label>minute</label><input type="number" name="minute" value="<?= h((string)($data['minute'] ?? '')) ?>"><?php if (!empty($errors['minute'])): ?><div class="err-text"><?= h($errors['minute']) ?></div><?php endif; ?>
  <br><button class="btn" type="submit">Оновити</button> <a class="btn light" href="index.php">Назад</a>
</form></main></body></html>
