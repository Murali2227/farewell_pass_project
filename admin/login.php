<?php
session_start();
require __DIR__ . '/../includes/db.php';

// If already logged in, redirect
if (!empty($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true) {
    header('Location: dashboard.php'); exit;
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username && $password) {
        $pdo = getPDO();
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = :u LIMIT 1');
        $stmt->execute([':u'=>$username]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_logged'] = true;
            $_SESSION['admin_username'] = $admin['username'];
            header('Location: dashboard.php'); exit;
        } else {
            $msg = 'Invalid credentials';
        }
    } else {
        $msg = 'Enter username and password';
    }
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Admin Login</title></head><body>
  <h2>Admin Login</h2>
  <?php if($msg) echo '<p style="color:red">'.htmlspecialchars($msg).'</p>'; ?>
  <form method="post">
    <label>Username</label><br><input name="username"><br>
    <label>Password</label><br><input type="password" name="password"><br><br>
    <button type="submit">Login</button>
  </form>
</body></html>
