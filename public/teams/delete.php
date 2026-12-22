<?php
declare(strict_types=1);
require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/helpers.php';
require_once __DIR__ . '/../../src/auth.php';
require_role(['editor', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод не дозволений.');
}
csrf_check();

$id  = (int)($_POST['id'] ?? $_POST['team_id'] ?? 0);
$pdo = db();

if ($id <= 0) {
    flash('err', 'Некоректний ID команди.');
    redirect('index.php');
}

try {
    $pdo->beginTransaction();

    $pdo->prepare(
        'DELETE FROM Match_event
          WHERE match_id IN (SELECT match_id FROM `Match` WHERE home_team_id = ? OR away_team_id = ?)'
    )->execute([$id, $id]);
    $pdo->prepare('DELETE FROM `Match` WHERE home_team_id = ? OR away_team_id = ?')->execute([$id, $id]);
    $pdo->prepare('DELETE FROM player WHERE team_id = ?')->execute([$id]);

    $del = $pdo->prepare('DELETE FROM Team WHERE team_id = ?');
    $del->execute([$id]);

    $pdo->commit();

    flash($del->rowCount() ? 'ok' : 'err',
          $del->rowCount() ? 'Команду та повʼязані з нею записи видалено.' : 'Команду не знайдено.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('err', 'Не вдалося видалити команду: ' . $e->getMessage());
}

redirect('index.php');