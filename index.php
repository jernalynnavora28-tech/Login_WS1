<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - School Portal</title>
    <link rel="stylesheet" href="index.css?v=2">
</head>
<body class="auth-body">
<div class="auth-card">
  <img src="login.jpg" alt="School logo" class="logo">
  <h1>Welcome!</h1>
  <p style="margin-bottom:15px">Login or register?</p>
  <div class="button-group">
    <a href="login.php" class="btn btn-dark" style="text-decoration:none">Login</a>
    <a href="register.php" class="btn" style="text-decoration:none">Register new account</a>
  </div>
</div>
</body>
</html>