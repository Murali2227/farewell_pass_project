<?php
session_start();
require __DIR__ . '/../includes/db.php';
if (empty($_SESSION['admin_logged'])) { header('Location: login.php'); exit; }
$pdo = getPDO();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username && $password) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO admins (username, password) VALUES (:u, :p)');
        try {
            $stmt->execute([':u'=>$username, ':p'=>$hash]);
            $msg = 'Admin created';
        } catch (Exception $e) { $msg = 'Error: '.$e->getMessage(); }
    } else $msg = 'Enter username & password';
}
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare('DELETE FROM admins WHERE id = :id')->execute([':id'=>$id]);
    $msg = 'Deleted';
}
$admins = $pdo->query('SELECT id, username FROM admins')->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html><head><meta charset="utf-8"><title>Manage Admins</title></head><body>
  <h2>Manage Admins</h2>
  <?php if($msg) echo '<p>'.htmlspecialchars($msg).'</p>'; ?>
  <form method="post">
    <h3>Create Admin</h3>
    <input name="username" placeholder="username"><br>
    <input name="password" placeholder="password"><br>
    <button name="create">Create</button>
  </form>
  <h3>Existing Admins</h3>
  <ul>
    <?php foreach($admins as $a): ?>
      <li><?=htmlspecialchars($a['username'])?> - <a href="?delete=<?=urlencode($a['id'])?>">Delete</a></li>
    <?php endforeach; ?>
  </ul>
  <p><a href="dashboard.php">Back</a></p>
</body></html>
