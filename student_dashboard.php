<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') { 
    header("Location: login.php"); 
    exit(); 
}

$student_id = (int)$_SESSION['user_id'];
$username = $_SESSION['username'] ?? '';
$fullName = $username; $tier = 'Student'; $grades = [];

try {
    $s = $pdo->prepare("SELECT firstname, lastname, tier FROM users WHERE id = ?");
    $s->execute([$student_id]);
    if ($info = $s->fetch()) {
        $n = trim($info['firstname'].' '.$info['lastname']);
        if ($n !== '') $fullName = $n;
        $tier = $info['tier'] ?: 'Student';
    } else {
        session_destroy();
        header("Location: login.php");
        exit();
    }
    $g = $pdo->prepare("SELECT id, subject, grade FROM grades WHERE student_id = ? ORDER BY subject ASC");
    $g->execute([$student_id]);
    $grades = $g->fetchAll();
} catch (\PDOException $e) { $grades = []; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="student.css">
</head>
<body>
<div class="app-container">
  <aside class="sidebar">
    <h2>School Portal</h2><p>Student panel</p><hr>
    <nav class="sidebar-nav">My grades</nav>
    <div class="sidebar-footer"><p>Student</p><a href="logout.php">Logout</a></div>
  </aside>
  <main class="main-wrapper">
    <header class="top-header"><h1>Welcome, <?php echo htmlspecialchars($username); ?>!</h1></header>
    <div class="page-content">
      <div class="card profile-card">
        <div class="profile-avatar"><img src="student.png" alt="Student profile picture"></div>
        <div><h2><?php echo htmlspecialchars($fullName); ?></h2>
          <p>Student ID: #<?php echo $student_id; ?> | Tier: <?php echo htmlspecialchars($tier); ?></p></div>
      </div>

      <div class="section-title">My grades</div>
      <div class="card table-wrap" style="padding:0">
        <table class="data-table">
          <thead><tr><th>Record</th><th>Subject / course</th><th>Grade</th></tr></thead>
          <tbody>
          <?php if (!$grades): ?>
            <tr><td colspan="3" style="text-align:center">No grades recorded yet.</td></tr>
          <?php else: foreach ($grades as $r): ?>
            <tr><td>#<?php echo (int)$r['id']; ?></td>
                <td><?php echo htmlspecialchars($r['subject']); ?></td>
                <td><?php echo htmlspecialchars($r['grade']); ?></td></tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>
</body>
</html>