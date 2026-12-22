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

    if (strlen($username) < 3 || strlen($username) > 50) {
        $error = 'Логін має містити від 3 до 50 символів.';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль має містити щонайменше 6 символів.';
    } else {
        $check = db()->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $check->execute(['username' => $username]);

        if ($check->fetch()) {
            $error = 'Користувач із таким логіном уже існує.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = db()->prepare(
                'INSERT INTO users (username, password_hash, role) VALUES (:username, :hash, :role)'
            );
            $insert->execute([
                'username' => $username,
                'hash'     => $hash,
                'role'     => 'editor',
            ]);

            $id = (int)db()->lastInsertId();
            login_user([
                'id'       => $id,
                'username' => $username,
                'role'     => 'editor',
            ]);
            header('Location: /teams/');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="uk">
<head>
  <meta charset="utf-8">
  <title>Реєстрація — Прем'єр-ліга</title>
</head>
<body>
  <h1>Реєстрація</h1>
  <?php if ($error !== ''): ?>
    <p style="color:#b91c1c;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
  <?php endif; ?>
  <form method="post">
    <?= csrf_input() ?>
    <label>Логін: <input type="text" name="username" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" required></label><br><br>
    <label>Пароль: <input type="password" name="password" required></label><br><br>
    <button type="submit">Зареєструватися</button>
  </form>
  <p><a href="/login.php">Уже є акаунт? Увійти</a> | <a href="/teams/">Назад до команд</a></p>
</body>
</html>