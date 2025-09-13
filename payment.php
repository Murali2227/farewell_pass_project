<?php
// Razorpay integration: create order server-side and render checkout
require 'includes/db.php';
require 'includes/config.php';

$student_id = intval($_GET['student_id'] ?? 0);
if (!$student_id) { echo 'Invalid student.'; exit; }

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT s.*, p.amount, p.txn_id FROM students s JOIN payments p ON p.student_id = s.id WHERE s.id = :id ORDER BY p.id DESC LIMIT 1');
$stmt->execute([':id'=>$student_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { echo 'Record not found.'; exit; }

$cfg = require __DIR__ . '/includes/config.php';
$key_id = $cfg['razorpay']['key_id'] ?? '';
$key_secret = $cfg['razorpay']['key_secret'] ?? '';
$amount = intval($row['amount'] * 100); // in paise

// Create order via Razorpay Orders API
$order_id = null;
if ($key_id && $key_secret) {
    $post = json_encode(['amount'=>$amount, 'currency'=>'INR', 'receipt'=>$row['txn_id'], 'payment_capture'=>1]);
    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_USERPWD, $key_id . ':' . $key_secret);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code == 200 || $code == 201) {
        $j = json_decode($resp, true);
        $order_id = $j['id'] ?? null;
    }
}

// If order creation failed, fallback to simulated flow
if (!$order_id) {
    // fallback: use txn as order id
    $order_id = 'ORDER_'.$row['txn_id'];
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Payment</title></head>
<body>
  <h2>Pay Registration Fee</h2>
  <p>Name: <?=htmlspecialchars($row['name'])?></p>
  <p>Amount: ₹<?=number_format($row['amount'],2)?></p>

  <?php if ($key_id): ?>
    <!-- Razorpay Checkout -->
    <form id="rzp-form" action="payment_success.php" method="POST">
      <input type="hidden" name="student_id" value="<?=htmlspecialchars($student_id)?>">
      <input type="hidden" name="order_id" value="<?=htmlspecialchars($order_id)?>">
      <script src="https://checkout.razorpay.com/v1/checkout.js"
              data-key="<?=htmlspecialchars($key_id)?>"
              data-amount="<?=htmlspecialchars($amount)?>"
              data-currency="INR"
              data-order_id="<?=htmlspecialchars($order_id)?>"
              data-buttontext="Pay with Razorpay"
              data-name="Farewell Event"
              data-description="Registration Fee"
              data-prefill.name="<?=htmlspecialchars($row['name'])?>"
              data-prefill.email="<?=htmlspecialchars($row['email'])?>"
              data-prefill.contact="<?=htmlspecialchars($row['phone'])?>">
      </script>
      <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
      <input type="hidden" name="razorpay_signature" id="razorpay_signature">
    </form>
    <script>
      // On success, checkout will auto-post; keep fallback for older browsers
    </script>
  <?php else: ?>
    <!-- Simulated payment -->
    <form action="payment_success.php" method="post">
      <input type="hidden" name="student_id" value="<?=htmlspecialchars($student_id)?>">
      <input type="hidden" name="txn_id" value="<?=htmlspecialchars($row['txn_id'])?>">
      <button type="submit">Simulate Payment Success</button>
    </form>
  <?php endif; ?>
</body>
</html>
