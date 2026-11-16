<?php
session_start();
require_once 'db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            $stored = $user['password'] ?? '';
            $isHashed = $user && password_get_info($stored)['algo'] !== null;
            $ok = $user && ($isHashed ? password_verify($password, $stored) : hash_equals($stored, $password));

            if ($ok) {
                if (!$isHashed || password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                        ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                }
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];

                $r = strtolower($user['role']);
                if ($r === 'admin')                          { $_SESSION['role'] = 'admin';   $go = 'admin_dashboard.php'; }
                elseif ($r === 'teacher' || $r === 'staff')  { $_SESSION['role'] = 'teacher'; $go = 'staff_dashboard.php'; }
                else                                         { $_SESSION['role'] = 'student'; $go = 'student_dashboard.php'; }
                header("Location: $go");
                exit();
            }
            $error = 'Invalid username or password.';
        } catch (\PDOException $e) {
            $error = 'Database error. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - School Portal</title>
    <link rel="stylesheet" href="login.css?v=2">
</head>
<body class="auth-body">
<div class="auth-card">
  <img src="login.jpg" alt="School logo" class="logo">
  <h1>Login</h1>
  <?php if ($error): ?><div class="msg msg-err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <form action="login.php" method="POST">
    <div class="form-group"><label>Username</label>
      <input type="text" name="username" class="form-control" required></div>
    <div class="form-group"><label>Password</label>
      <input type="password" name="password" class="form-control" required></div>
    <button type="submit" class="btn btn-dark">Login</button>
  </form>
  <a href="register.php" class="btn" style="text-decoration:none">Register</a>
  <div class="demo"><strong>Demo accounts</strong>
    <ul><li>Admin: admin01 / 123</li><li>Staff: staff01 / 123</li><li>Student: student01 / 123</li></ul>
  </div>
</div>
</body>
</html>