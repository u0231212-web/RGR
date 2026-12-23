<?php
require __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) { http_response_code(404); exit('404'); }
$stmt = $pdo->prepare("SELECT * FROM `Stadium` WHERE `stadium_id` = :id");
$stmt->execute([':id' => $id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { http_response_code(404); exit('404'); }
$data = $row;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['name'] = trim((string)($_POST['name'] ?? ''));
    $rawCapacity = trim((string)($_POST['capacity'] ?? ''));

    if ($data['name'] === '') {
        $errors['name'] = 'Вкажіть назву стадіону.';
    } elseif (mb_strlen($data['name']) > 100) {
        $errors['name'] = 'Назва не може перевищувати 100 символів.';
    }

    if ($rawCapacity === '') {
        $data['capacity'] = null;
    } elseif (!ctype_digit($rawCapacity) || (int)$rawCapacity <= 0) {
        $errors['capacity'] = 'Місткість має бути додатним цілим числом.';
        $data['capacity'] = $rawCapacity;
    } else {
        $data['capacity'] = (int)$rawCapacity;
    }

    if (!$errors) {
        try {
            $upd = $pdo->prepare("UPDATE `Stadium` SET `name` = :name, `capacity` = :capacity WHERE `stadium_id` = :id");
            $upd->execute([
                ':name' => $data['name'],
                ':capacity' => $data['capacity'],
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
$title = 'Редагувати запис — Stadium';
require __DIR__ . '/../../src/header.php';
?>
<h1>Редагувати запис #<?= $id ?> (Stadium)</h1>
<?php if (!empty($errors['_db'])): ?><div class="flash err"><?= h($errors['_db']) ?></div><?php endif; ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
  <input type="hidden" name="id" value="<?= $id ?>">
  <label>name</label><input type="text" name="name" value="<?= h((string)($data['name'] ?? '')) ?>"><?php if (!empty($errors['name'])): ?><div class="err-text"><?= h($errors['name']) ?></div><?php endif; ?>
  <label>capacity</label><input type="number" name="capacity" value="<?= h((string)($data['capacity'] ?? '')) ?>"><?php if (!empty($errors['capacity'])): ?><div class="err-text"><?= h($errors['capacity']) ?></div><?php endif; ?>
  <br><button class="btn" type="submit">Оновити</button> <a class="btn light" href="index.php">Назад</a>
</form></main></body></html>