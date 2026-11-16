<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') { header("Location: login.php"); exit(); }

$message = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save_grade';
    try {
        if ($action === 'delete_grade') {
            $gid = filter_var($_POST['grade_id'] ?? null, FILTER_VALIDATE_INT);
            if ($gid) {
                $pdo->prepare("DELETE FROM grades WHERE id = ?")->execute([$gid]);
                $message = "Grade record removed.";
            }
        } else {
            $sid     = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);
            $subject = trim($_POST['subject'] ?? '');
            $grade   = trim($_POST['grade'] ?? '');
            if (!$sid || $subject === '' || $grade === '') {
                $error = "Please fill in Subject and Grade.";
            } else {
                $c = $pdo->prepare("SELECT id FROM users WHERE id = ? AND LOWER(role) IN ('student','user')");
                $c->execute([$sid]);
                if (!$c->fetch()) {
                    $error = "That account is not a student.";
                } else {
                    $e = $pdo->prepare("SELECT id FROM grades WHERE student_id = ? AND LOWER(subject) = LOWER(?)");
                    $e->execute([$sid, $subject]);
                    $row = $e->fetch();
                    if ($row) {
                        $pdo->prepare("UPDATE grades SET grade = ? WHERE id = ?")->execute([$grade, $row['id']]);
                        $message = "Grade updated for student #$sid ($subject).";
                    } else {
                        $pdo->prepare("INSERT INTO grades (student_id, subject, grade) VALUES (?,?,?)")->execute([$sid, $subject, $grade]);
                        $message = "Grade assigned to student #$sid ($subject).";
                    }
                }
            }
        }
    } catch (\PDOException $e) { $error = "Database error. Grade not saved."; }
}

$students = []; $gradesBy = [];
try {
    $students = $pdo->query("SELECT id, firstname, lastname, username FROM users WHERE LOWER(role) IN ('student','user') ORDER BY id ASC")->fetchAll();
    foreach ($pdo->query("SELECT id, student_id, subject, grade FROM grades ORDER BY subject ASC") as $g) { $gradesBy[$g['student_id']][] = $g; }
} catch (\PDOException $e) { $error = "Could not load the student directory."; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard</title>
    <link rel="stylesheet" href="staff.css">
</head>
<body>
<div class="app-container">
  <aside class="sidebar">
    <h2>School Portal</h2><p>Staff panel</p><hr>
    <nav class="sidebar-nav">Student directory</nav>
    <div class="sidebar-footer"><p>Staff</p><a href="logout.php">Logout</a></div>
  </aside>
  <main class="main-wrapper">
    <header class="top-header"><h1>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1></header>
    <div class="page-content">
      <div class="card profile-card">
        <div class="profile-avatar"><img src="staff.png" alt="Staff profile picture"></div>
        <div><h2><?php echo htmlspecialchars($_SESSION['username']); ?></h2><p>Access level: Staff</p></div>
      </div>

      <?php if ($message): ?><div class="msg"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
      <?php if ($error): ?><div class="msg msg-err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

      <div class="section-title">Student directory</div>
      <div class="card table-wrap" style="padding:0">
        <table class="data-table">
          <thead><tr><th>ID</th><th>Name</th><th>Username</th><th>Current grades</th><th>Assign / update grade</th></tr></thead>
          <tbody>
          <?php if (!$students): ?>
            <tr><td colspan="5" style="text-align:center">No student accounts found.</td></tr>
          <?php else: foreach ($students as $s): ?>
            <tr>
              <td><?php echo (int)$s['id']; ?></td>
              <td><?php echo htmlspecialchars($s['firstname'].' '.$s['lastname']); ?></td>
              <td><?php echo htmlspecialchars($s['username']); ?></td>
              <td>
                <?php if (empty($gradesBy[$s['id']])): ?>None
                <?php else: foreach ($gradesBy[$s['id']] as $g): ?>
                  <div class="grade-line">
                    <span><?php echo htmlspecialchars($g['subject'].': '.$g['grade']); ?></span>
                    <form action="staff_dashboard.php" method="POST" onsubmit="return confirm('Remove this grade?');">
                      <input type="hidden" name="action" value="delete_grade">
                      <input type="hidden" name="grade_id" value="<?php echo (int)$g['id']; ?>">
                      <button type="submit" title="Remove">x</button>
                    </form>
                  </div>
                <?php endforeach; endif; ?>
              </td>
              <td>
                <form action="staff_dashboard.php" method="POST" class="inline-form">
                  <input type="hidden" name="action" value="save_grade">
                  <input type="hidden" name="student_id" value="<?php echo (int)$s['id']; ?>">
                  <input type="text" name="subject" placeholder="Subject" class="input-sm" style="width:110px" maxlength="100" required>
                  <input type="text" name="grade" placeholder="Grade" class="input-sm" style="width:70px" maxlength="50" required>
                  <button type="submit" class="btn">Save</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>
</body>
</html>