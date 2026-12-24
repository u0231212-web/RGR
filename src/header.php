<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

/** @var string $title */
if (!function_exists('h')) {
    function h(?string $val): string
    {
        return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('take_flash')) {
    function take_flash(): array
    {
        start_auth_session();
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($messages) ? $messages : [];
    }
}

$title = $title ?? 'Розділ';
$authUser = current_user();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?> — Premier League CRUD</title>
  <style>
    body{font-family:Calibri,"Segoe UI",Arial,sans-serif;margin:0;color:#1a1a1a;background:#fff}
    header{background:#002D5D;color:#fff;padding:14px 24px;display:flex;gap:18px;align-items:center;flex-wrap:wrap}
    header a{color:#fff;text-decoration:none;font-weight:700}
    header a:hover{text-decoration:underline}
    .auth-box{margin-left:auto;display:flex;gap:10px;align-items:center;font-size:14px}
    .auth-box .btn{padding:5px 10px;font-size:13px}
    main{max-width:980px;margin:24px auto;padding:0 20px}
    h1{color:#002D5D;border-left:5px solid #A59FCE;padding-left:12px;font-size:24px}
    table{width:100%;border-collapse:collapse;margin:14px 0}
    th,td{border:1px solid #D1D2D4;padding:8px 10px;text-align:left}
    th{background:#002D5D;color:#fff}
    tr:nth-child(even) td{background:#F4F5FA}
    .btn{display:inline-block;background:#004F8F;color:#fff;border:0;border-radius:6px;padding:7px 14px;
         text-decoration:none;cursor:pointer;font-size:15px}
    .btn.danger{background:#B3261E}.btn.light{background:#F4F5FA;color:#002D5D;border:1px solid #D1D2D4}
    label{display:block;margin:12px 0 4px;font-weight:700;color:#002D5D}
    input,select{padding:8px;width:100%;max-width:420px;border:1px solid #939597;border-radius:6px;font-size:15px}
    .flash{padding:10px 14px;border-radius:6px;margin:12px 0}
    .flash.ok{background:#DDEFE3;color:#1E7A44}.flash.err{background:#FBE3E1;color:#8C1D18}
    .err-text{color:#B3261E;font-size:14px}
    form.inline{display:inline}
    .pager a{margin-right:8px}
    @media print{
      header,.auth-box,.btn,form{display:none!important}
      main{max-width:100%;margin:0;padding:0}
    }
  </style>
</head>
<body>
<header>
  <a href="/teams/">Команди</a>
  <a href="/stadium/">Стадіони</a>
  <a href="/season/">Сезони</a>
  <a href="/player/">Гравці</a>
  <a href="/match/">Матчі</a>
  <a href="/match_event/">Події матчу</a>
  <a href="/reports/">Звіти</a>
  <div class="auth-box">
    <?php if ($authUser): ?>
      <span><?= h($authUser['username']) ?> (<?= h($authUser['role']) ?>)</span>
      <form class="inline" method="post" action="/logout.php">
        <?= csrf_input() ?>
        <button class="btn light" type="submit">Вийти</button>
      </form>
    <?php else: ?>
      <a href="/login.php">Увійти</a>
      <a href="/register.php">Реєстрація</a>
    <?php endif; ?>
  </div>
</header>
<main>
<?php foreach (take_flash() as $f): ?>
  <div class="flash <?= ($f['type'] ?? '') === 'ok' ? 'ok' : 'err' ?>"><?= h($f['text'] ?? '') ?></div>
<?php endforeach; ?>