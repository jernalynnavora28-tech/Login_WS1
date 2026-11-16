<?php
session_start();
require_once 'db.php';
$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first = trim($_POST['first_name'] ?? '');
    $last  = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $user  = trim($_POST['username'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($first === '' || $last === '' || $email === '' || $user === '' || $pass === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        try {
            $chk = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $chk->execute([$user, $email]);
            if ($chk->fetch()) {
                $error = 'Username or email is already in use.';
            } else {
                $pdo->prepare("INSERT INTO users (firstname, lastname, email, username, password, role, tier) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$first, $last, $email, $user, password_hash($pass, PASSWORD_DEFAULT), 'student', 'Student']);
                $success = true;
            }
        } catch (\PDOException $e) {
            $error = 'Could not create the account. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - School Portal</title>
    <link rel="stylesheet" href="register.css">
</head>
<body class="auth-body">
<div class="auth-card">
  <img src="login.jpg" alt="School logo" class="logo">
  <h1>Register account</h1>
  <?php if ($error): ?><div class="msg msg-err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <?php if ($success): ?><div class="msg">Account created. You can now <a href="login.php">log in</a>.</div><?php endif; ?>
  <form action="register.php" method="POST">
    <div class="form-group"><label>First name</label><input type="text" name="first_name" class="form-control" required></div>
    <div class="form-group"><label>Last name</label><input type="text" name="last_name" class="form-control" required></div>
    <div class="form-group"><label>Email address</label><input type="email" name="email" class="form-control" required></div>
    <div class="form-group"><label>Username</label><input type="text" name="username" class="form-control" required></div>
    <div class="form-group"><label>Password (6+ characters)</label><input type="password" name="password" class="form-control" required></div>
    <button type="submit" class="btn btn-dark">Register</button>
  </form>
  <p style="margin-top:15px">Already have an account? <a href="login.php">Login here</a></p>
</div>
</body>
</html>