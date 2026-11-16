<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header("Location: login.php"); exit(); }

$message = ''; $error = '';
$tiers = ['admin' => 'Admin', 'teacher' => 'Staff', 'student' => 'Student'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $target = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $self   = (int)$_SESSION['user_id'];

    if ($target) {
        try {
            if ($action === 'update_role') {
                $role = strtolower(trim($_POST['role'] ?? ''));
                if ($target === $self) {
                    $error = "You can't change your own role.";
                } elseif (!isset($tiers[$role])) {
                    $error = "Invalid role selected.";
                } else {
                    $pdo->prepare("UPDATE users SET role = ?, tier = ? WHERE id = ?")->execute([$role, $tiers[$role], $target]);
                    $message = "Role updated for user #$target.";
                }
            } elseif ($action === 'reset_password') {
                $pw = $_POST['new_password'] ?? '';
                if (strlen($pw) < 6) {
                    $error = "New password must be at least 6 characters.";
                } else {
                    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($pw, PASSWORD_DEFAULT), $target]);
                    $message = "Password reset for user #$target.";
                }
            } elseif ($action === 'delete_user') {
                if ($target === $self) {
                    $error = "You can't delete your own account.";
                } else {
                    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$target]);
                    $message = "User #$target deleted.";
                }
            }
        } catch (\PDOException $e) { $error = "Database error. Action not completed."; }
    }
}

try {
    $accounts = $pdo->query("SELECT id, firstname, lastname, username, role FROM users ORDER BY id ASC")->fetchAll();
} catch (\PDOException $e) { $accounts = []; $error = "Could not load the user list."; }

function norm_role($r) { $r = strtolower($r); return $r === 'staff' ? 'teacher' : ($r === 'admin' || $r === 'teacher' ? $r : 'student'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="app-container">
  <aside class="sidebar">
    <h2>School Portal</h2><p>Admin panel</p><hr>
    <nav class="sidebar-nav">Accounts management</nav>
    <div class="sidebar-footer"><p>Administrator</p><a href="logout.php">Logout</a></div>
  </aside>
  <main class="main-wrapper">
    <header class="top-header"><h1>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1></header>
    <div class="page-content">
      <div class="card profile-card">
        <div class="profile-avatar"><img src="admin.jpg" alt="Admin profile picture"></div>
        <div><h2>System Admin</h2><p>Access level: Admin</p></div>
      </div>

      <?php if ($message): ?><div class="msg"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
      <?php if ($error): ?><div class="msg msg-err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

      <div class="section-title">Registered accounts</div>
      <div class="card table-wrap" style="padding:0">
        <table class="data-table">
          <thead><tr><th>ID</th><th>Name</th><th>Username</th><th>Role</th><th>Reset password</th><th>Remove</th></tr></thead>
          <tbody>
          <?php if (!$accounts): ?>
            <tr><td colspan="6" style="text-align:center">No users found.</td></tr>
          <?php else: foreach ($accounts as $a): $cur = norm_role($a['role']); $isSelf = (int)$a['id'] === (int)$_SESSION['user_id']; ?>
            <tr>
              <td><?php echo (int)$a['id']; ?></td>
              <td><?php echo htmlspecialchars($a['firstname'].' '.$a['lastname']); ?></td>
              <td><?php echo htmlspecialchars($a['username']); ?></td>
              <td>
                <form action="admin_dashboard.php" method="POST" class="inline-form">
                  <input type="hidden" name="action" value="update_role">
                  <input type="hidden" name="user_id" value="<?php echo (int)$a['id']; ?>">
                  <select name="role" class="select-sm" <?php if ($isSelf) echo 'disabled'; ?>>
                    <option value="admin"   <?php if ($cur==='admin')   echo 'selected'; ?>>Admin</option>
                    <option value="teacher" <?php if ($cur==='teacher') echo 'selected'; ?>>Staff/Teacher</option>
                    <option value="student" <?php if ($cur==='student') echo 'selected'; ?>>Student</option>
                  </select>
                  <button type="submit" class="btn" <?php if ($isSelf) echo 'disabled'; ?>>Save</button>
                </form>
              </td>
              <td>
                <form action="admin_dashboard.php" method="POST" class="inline-form">
                  <input type="hidden" name="action" value="reset_password">
                  <input type="hidden" name="user_id" value="<?php echo (int)$a['id']; ?>">
                  <input type="password" name="new_password" placeholder="New password" class="input-sm" required>
                  <button type="submit" class="btn">Change</button>
                </form>
              </td>
              <td>
                <?php if (!$isSelf): ?>
                <form action="admin_dashboard.php" method="POST" class="inline-form" onsubmit="return confirm('Delete this user and their grades?');">
                  <input type="hidden" name="action" value="delete_user">
                  <input type="hidden" name="user_id" value="<?php echo (int)$a['id']; ?>">
                  <button type="submit" class="btn">Delete</button>
                </form>
                <?php else: ?>-<?php endif; ?>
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