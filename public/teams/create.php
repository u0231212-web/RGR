<?php
declare(strict_types=1);
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/helpers.php';
require_once __DIR__ . '/../../src/auth.php';
require_role(['editor', 'admin']);

$nextTeamId = (int)db()->query('SELECT COALESCE(MAX(team_id), 0) + 1 FROM Team')->fetchColumn();

$data = [
    'team_id'    => (string)$nextTeamId,
    'name'       => '',
    'city'       => '',
    'stadium_id' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $data = [
        'team_id'    => trim((string)($_POST['team_id'] ?? '')),
        'name'       => trim((string)($_POST['name'] ?? '')),
        'city'       => trim((string)($_POST['city'] ?? '')),
        'stadium_id' => trim((string)($_POST['stadium_id'] ?? '')),
    ];

    if ($data['team_id'] === '' || filter_var($data['team_id'], FILTER_VALIDATE_INT) === false || (int)$data['team_id'] <= 0) {
        $errors['team_id'] = 'Вкажіть коректний числовий ID команди.';
    }
    if ($data['name'] === '') {
        $errors['name'] = 'Введіть назву команди.';
    } elseif (mb_strlen($data['name']) > 100) {
        $errors['name'] = 'Назва не може перевищувати 100 символів.';
    }
    if ($data['city'] === '') {
        $errors['city'] = 'Введіть місто.';
    } elseif (mb_strlen($data['city']) > 100) {
        $errors['city'] = 'Назва міста не може перевищувати 100 символів.';
    }
    if ($data['stadium_id'] !== '' && (filter_var($data['stadium_id'], FILTER_VALIDATE_INT) === false || (int)$data['stadium_id'] <= 0)) {
        $errors['stadium_id'] = 'Оберіть коректний Stadium.';
    }

    if (!$errors) {
        try {
            $teamId = (int)$data['team_id'];
            $stmt = db()->prepare(
                'INSERT INTO Team (team_id, name, city, stadium_id)
                 VALUES (:team_id, :name, :city, :stadium_id)'
            );
            $stmt->execute([
                ':team_id'    => $teamId,
                ':name'       => $data['name'],
                ':city'       => $data['city'],
                ':stadium_id' => $data['stadium_id'] !== '' ? (int)$data['stadium_id'] : null,
            ]);
            flash('ok', 'Команду додано (ID ' . $teamId . ').');
            redirect('index.php');
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                $errors['team_id'] = 'Команда з таким ID вже існує.';
            } elseif (($e->errorInfo[1] ?? null) === 1452) {
                $errors['stadium_id'] = 'Обраний Stadium не існує.';
            } else {
                throw $e;
            }
        }
    }
}

$stadiums = db()->query('SELECT stadium_id, name FROM `Стадіон` ORDER BY name ASC')->fetchAll();
$isEdit   = false;
$title    = 'Нова команда';
require __DIR__ . '/../../src/header.php';
echo '<h1>Нова команда</h1>';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../src/footer.php';