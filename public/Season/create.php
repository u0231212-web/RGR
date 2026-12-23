<?php
require __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
$pdo = db();
$data = ['year' => ''];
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
            $pdo->beginTransaction();
            $nextId = (int)$pdo->query(
                'SELECT COALESCE(MAX(season_id), 0) + 1 FROM `Season` FOR UPDATE'
            )->fetchColumn();

            $stmt = $pdo->prepare(
                'INSERT INTO `Season` (`season_id`, `year`) VALUES (:season_id, :year)'
            );
            $stmt->execute([
                ':season_id' => $nextId,
                ':year' => $data['year'],
            ]);
            $pdo->commit();

            flash('ok', 'Запис додано');
            redirect('index.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $code = (int)($e->errorInfo[1] ?? 0);
            if ($code === 1062) {
                $errors['_db'] = 'Запис з таким унікальним значенням вже існує (помилка 1062).';
            } elseif ($code === 1451 || $code === 1452) {
                $errors['_db'] = 'Некоректний зв\'язок з іншою таблицею або запис використовується.';
            } else {
                $errors['_db'] = 'SQL error ' . $code;
            }
        }
    }
}

$title = 'Додати запис — Season';
require __DIR__ . '/../../src/header.php';
?>
<h1>Додати запис (Season)</h1>
<?php if (!empty($errors['_db'])): ?><div class="flash err"><?= h($errors['_db']) ?></div><?php endif; ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
  <label>year</label><input type="text" name="year" value="<?= h((string)($data['year'] ?? '')) ?>"><?php if (!empty($errors['year'])): ?><div class="err-text"><?= h($errors['year']) ?></div><?php endif; ?>
  <br><button class="btn" type="submit">Зберегти</button> <a class="btn light" href="index.php">Назад</a>
</form></main></body></html>
