<?php
require_once __DIR__ . '/../config.php';

if (is_admin()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Enter both your username and your password.';
    } else {
        // Small fixed delay blunts password guessing.
        usleep(400000);

        $stmt = db()->prepare('SELECT user_id, username, password FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        $ok = false;
        if ($user) {
            $stored = $user['password'];
            if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$')) {
                $ok = password_verify($password, $stored);
            } else {
                // Seeded plain-text default: verify once, then upgrade to a bcrypt hash.
                $ok = hash_equals($stored, $password);
                if ($ok) {
                    $up = db()->prepare('UPDATE users SET password = ? WHERE user_id = ?');
                    $up->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
                }
            }
        }

        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $user['user_id'];
            $_SESSION['admin_name'] = $user['username'];
            flash('Welcome back, ' . $user['username'] . '.');
            header('Location: dashboard.php');
            exit;
        }
        $error = 'That username and password do not match. Check them and try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Log in · Admin · Bus Portal</title>
<link rel="stylesheet" href="../assets/css/app.css">
<script>
(function () {
  var t = null;
  try { t = localStorage.getItem("busportal-theme"); } catch (e) {}
  if (!t) t = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
  document.documentElement.setAttribute("data-theme", t);
})();
</script>
</head>
<body>

<main class="wrap" style="padding-top:9vh; padding-bottom:40px; max-width:420px;">
  <div class="text-center mb-2">
    <span class="brand-mark" style="width:44px;height:44px;font-size:20px;border-radius:12px;display:inline-grid;">B</span>
    <h1 class="page-title" style="margin-top:12px;">Operator log in</h1>
    <p class="page-sub">This area is for the bus operator only.</p>
  </div>

  <form class="card pad" method="post" action="index.php" novalidate>
    <?= csrf_field() ?>
    <?php if ($error): ?>
      <p style="color:var(--danger); font-weight:700; margin-top:0;"><?= e($error) ?></p>
    <?php endif; ?>
    <div class="field">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" required autocomplete="username" autofocus>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required autocomplete="current-password">
    </div>
    <button class="btn btn-primary btn-block" type="submit">Log in</button>
  </form>

  <p class="text-center mt-2"><a class="muted small" href="../index.php" style="text-decoration:none;">Back to the passenger portal</a></p>
</main>

<script src="../assets/js/app.js"></script>
</body>
</html>
