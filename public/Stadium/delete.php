<?php
require __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('405'); }
csrf_check();
$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) { flash('err', 'Некоректний ID стадіону'); redirect('index.php'); }
try {
    $stmt = db()->prepare("DELETE FROM `Стадіон` WHERE `stadium_id` = :id");
    $stmt->execute([':id' => $id]);
    flash('ok', 'Запис видалено');
} catch (PDOException $e) {
    $code = (int)($e->errorInfo[1] ?? 0);
    if ($code === 1451) { flash('err', 'Некоректний зв\'язок з іншою таблицею або запис використовується.'); }
    else { flash('err', 'SQL error ' . $code); }
}
redirect('index.php');
