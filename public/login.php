<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';

start_auth_session();

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Введіть логін і пароль.';
    } else {
        $stmt = db()->prepare('SELECT id, username, password_hash, role FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, (string)$user['password_hash'])) {
            login_user($user);
            header('Location: /teams/');
            exit;
        }
        $error = 'Невірний логін або пароль.';
    }
}
?>
<!doctype html>
<html lang="uk">
<head>
  <meta charset="utf-8">
  <title>Вхід — Прем'єр-ліга</title>
</head>
<body>
  <h1>Вхід</h1>
  <?php if ($error !== ''): ?>
    <p style="color:#b91c1c;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
  <?php endif; ?>
  <form method="post">
    <?= csrf_input() ?>
    <label>Логін: <input type="text" name="username" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" required></label><br><br>
    <label>Пароль: <input type="password" name="password" required></label><br><br>
    <button type="submit">Увійти</button>
  </form>
  <p><a href="/register.php">Реєстрація</a> | <a href="/teams/">Назад до команд</a></p>
</body>
</html>