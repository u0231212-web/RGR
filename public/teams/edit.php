<?php
declare(strict_types=1);
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/helpers.php';
require_once __DIR__ . '/../../src/auth.php';
require_role(['editor', 'admin']);

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT team_id, name, city, stadium_id FROM Team WHERE team_id = ?');
$stmt->execute([$id]);
$team = $stmt->fetch();

if (!$team) {
    http_response_code(404);
    exit('Команду не знайдено.');
}

$data = [
    'team_id'    => (string)$team['team_id'],
    'name'       => (string)($team['name'] ?? ''),
    'city'       => (string)($team['city'] ?? ''),
    'stadium_id' => $team['stadium_id'] !== null ? (string)$team['stadium_id'] : '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $data = [
        'team_id'    => (string)$team['team_id'],
        'name'       => trim((string)($_POST['name'] ?? '')),
        'city'       => trim((string)($_POST['city'] ?? '')),
        'stadium_id' => trim((string)($_POST['stadium_id'] ?? '')),
    ];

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
            $stmt = db()->prepare(
                'UPDATE Team
                    SET name = :name,
                        city = :city,
                        stadium_id = :stadium_id
                  WHERE team_id = :id'
            );
            $stmt->execute([
                ':name'       => $data['name'],
                ':city'       => $data['city'],
                ':stadium_id' => $data['stadium_id'] !== '' ? (int)$data['stadium_id'] : null,
                ':id'         => $id,
            ]);
            flash('ok', 'Зміни збережено.');
            redirect('index.php');
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1452) {
                $errors['stadium_id'] = 'Обраний Stadium не існує.';
            } else {
                throw $e;
            }
        }
    }
}

$stadiums = db()->query('SELECT stadium_id, name FROM `Stadium` ORDER BY name ASC')->fetchAll();
$isEdit   = true;
$title    = 'Редагування команди';
require __DIR__ . '/../../src/header.php';
echo '<h1>Редагування: ' . h((string)($team['name'] ?? '')) . '</h1>';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../src/footer.php';