<?php
require __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('405'); }
csrf_check();
$id = (int)($_POST['id'] ?? 0);
$simulateFail = !empty($_POST['simulate_fail']);
if ($id <= 0) { flash('err', 'Некоректний ID матчу'); redirect('index.php'); }
$pdo = db();
$pdo->beginTransaction();
try {
    $delEvents = $pdo->prepare("DELETE FROM `Match_event` WHERE `match_id` = :id");
    $delEvents->execute([':id' => $id]);
    $deletedEventsCount = $delEvents->rowCount();

    if ($simulateFail) {
        throw new RuntimeException('Помилка каскадного видалення матчу');
    }

    $delMatch = $pdo->prepare("DELETE FROM `Match` WHERE `match_id` = :id");
    $delMatch->execute([':id' => $id]);

    $pdo->commit();
    flash('ok', 'Транзакцію зафіксовано (commit): видалено подій: ' . $deletedEventsCount . ' \u0442\u0430 \u043c\u0430\u0442\u0447 #' . $id . '.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('err', 'Сталася помилка — зміни відкочено (rollBack): ' . $e->getMessage());
}
redirect('index.php');
