<?php
session_start();
require __DIR__ . '/../includes/db.php';
if (empty($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: login.php'); exit;
}
$pdo = getPDO();
// Stats
$total = $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$paid = $pdo->query("SELECT COUNT(DISTINCT student_id) FROM payments WHERE status='success'")->fetchColumn();
$passes = $pdo->query('SELECT COUNT(*) FROM passes')->fetchColumn();
$verified = $pdo->query("SELECT COUNT(*) FROM passes WHERE verified='1'")->fetchColumn();

// Recent students list
$stmt = $pdo->query('SELECT s.*, p.status AS pay_status, pa.pdf_path, pa.verified FROM students s LEFT JOIN (SELECT * FROM payments ORDER BY id DESC) p ON p.student_id = s.id LEFT JOIN (SELECT * FROM passes ORDER BY id DESC) pa ON pa.student_id = s.id ORDER BY s.registered_at DESC LIMIT 50');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html><head><meta charset="utf-8"><title>Admin Dashboard</title></head><body>
  <h2>Admin Dashboard</h2>
  <p>Welcome, <?=htmlspecialchars($_SESSION['admin_username'])?> | <a href="logout.php">Logout</a></p>
  <p><a href="manage_admins.php">Manage Admins</a></p>
  <div style="display:flex;gap:20px">
    <div><strong>Total:</strong> <?=$total?></div>
    <div><strong>Paid:</strong> <?=$paid?></div>
    <div><strong>Passes:</strong> <?=$passes?></div>
    <div><strong>Verified:</strong> <?=$verified?></div>
  </div>
  <h3>Recent Registrations</h3>
  <table border="1" cellpadding="6" cellspacing="0">
    <tr><th>ID</th><th>UID</th><th>Name</th><th>Email</th><th>Phone</th><th>Payment</th><th>Pass</th><th>Verified</th><th>Actions</th></tr>
    <?php foreach($rows as $r): ?>
      <tr>
        <td><?=htmlspecialchars($r['id'])?></td>
        <td><?=htmlspecialchars($r['unique_id'])?></td>
        <td><?=htmlspecialchars($r['name'])?></td>
        <td><?=htmlspecialchars($r['email'])?></td>
        <td><?=htmlspecialchars($r['phone'])?></td>
        <td><?=htmlspecialchars($r['pay_status'] ?? '—')?></td>
        <td><?= $r['pdf_path'] ? 'Yes' : 'No' ?></td>
        <td><?= $r['verified'] == '1' ? 'Yes' : 'No' ?></td>
        <td>
          <?php if(!$r['pdf_path'] && ($r['pay_status']=='success')): ?>
            <a href="../generate_pass.php?student_id=<?=urlencode($r['id'])?>" target="_blank">Generate Pass</a>
          <?php endif; ?>
          <?php if($r['pdf_path']): ?>
            <a href="../<?=htmlspecialchars($r['pdf_path'])?>" target="_blank">View Pass</a> |
            <a href="../send_pass.php?student_id=<?=urlencode($r['id'])?>">Resend</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</body></html>
