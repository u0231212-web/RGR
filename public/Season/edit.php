<?php
require __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) { http_response_code(404); exit('404'); }
$stmt = $pdo->prepare("SELECT * FROM `Season` WHERE `season_id` = :id");
$stmt->execute([':id' => $id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { http_response_code(404); exit('404'); }
$data = $row;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['year'] = trim((string)($_POST['year'] ?? ''));

    if ($data['year'] === '') {
        $errors['year'] = 'Вкажіть сезон (наприклад, 2026/2027).';
    } elseif (mb_strlen($data['year']) > 20) {
        $errors['year'] = 'Значення не може перевищувати 20 символів.';
    }

    if (!$errors) {
        try {
            $upd = $pdo->prepare("UPDATE `Season` SET `year` = :year WHERE `season_id` = :id");
            $upd->execute([
                ':year' => $data['year'],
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
$title = 'Редагувати запис — Season';
require __DIR__ . '/../../src/header.php';
?>
<h1>Редагувати запис #<?= $id ?> (Season)</h1>
<?php if (!empty($errors['_db'])): ?><div class="flash err"><?= h($errors['_db']) ?></div><?php endif; ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
  <input type="hidden" name="id" value="<?= $id ?>">
  <label>year</label><input type="text" name="year" value="<?= h((string)($data['year'] ?? '')) ?>"><?php if (!empty($errors['year'])): ?><div class="err-text"><?= h($errors['year']) ?></div><?php endif; ?>
  <br><button class="btn" type="submit">Оновити</button> <a class="btn light" href="index.php">Назад</a>
</form></main></body></html>
