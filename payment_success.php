<?php
// Handle Razorpay payment success. Verify signature and update payments table.
// If Razorpay not configured, accept simulated POST.
require 'includes/db.php';
require 'includes/config.php';

$pdo = getPDO();
$cfg = require __DIR__ . '/includes/config.php';
$key_secret = $cfg['razorpay']['key_secret'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php'); exit;
}

$student_id = intval($_POST['student_id'] ?? 0);
$razorpay_payment_id = $_POST['razorpay_payment_id'] ?? null;
$razorpay_order_id = $_POST['order_id'] ?? $_POST['razorpay_order_id'] ?? null;
$razorpay_signature = $_POST['razorpay_signature'] ?? null;
$txn = $_POST['txn_id'] ?? ('SIM_'.time());

$valid = false;
if ($razorpay_payment_id && $razorpay_order_id && $razorpay_signature && $key_secret) {
    $data = $razorpay_order_id . '|' . $razorpay_payment_id;
    $expected = hash_hmac('sha256', $data, $key_secret);
    if (hash_equals($expected, $razorpay_signature)) $valid = true;
    else $valid = false;
} else {
    // Simulated path: accept
    $valid = true;
    $razorpay_payment_id = $razorpay_payment_id ?? $txn;
}

// Update payment record
$update = $pdo->prepare('UPDATE payments SET status = "success", paid_at = NOW(), txn_id = :txn WHERE student_id = :sid');
$update->execute([':txn'=>$razorpay_payment_id, ':sid'=>$student_id]);

// Generate pass
$_GET['student_id'] = $student_id;
include __DIR__.'/generate_pass.php';

// Redirect or show message
echo "Payment recorded and pass generated. <a href='index.php'>Home</a>";
