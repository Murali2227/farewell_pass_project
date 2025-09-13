<?php
require 'includes/db.php';
require 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$department = trim($_POST['department'] ?? '');
$year = trim($_POST['year'] ?? '');

if (!$name || !$email || !$phone) {
    echo "Please fill required fields.";
    exit;
}

try {
    $pdo = getPDO();
    $stmt = $pdo->prepare("INSERT INTO students (unique_id, name, email, phone, department, year) VALUES (:uid, :name, :email, :phone, :dept, :year)");
    $uid = generateUniqueId();
    $stmt->execute([
        ':uid'=>$uid,
        ':name'=>$name,
        ':email'=>$email,
        ':phone'=>$phone,
        ':dept'=>$department,
        ':year'=>$year
    ]);
    $student_id = $pdo->lastInsertId();

    // Create a pending payment record (amount from config)
    $cfg = require __DIR__ . '/includes/config.php';
    $amount = $cfg['payment']['amount'] ?? 100.00;

    $stmt = $pdo->prepare("INSERT INTO payments (student_id, txn_id, amount, status) VALUES (:sid, :txn, :amt, 'pending')");
    $txn = 'CLIENT_'.time().'_'.bin2hex(random_bytes(3));
    $stmt->execute([':sid'=>$student_id, ':txn'=>$txn, ':amt'=>$amount]);

    // Redirect to payment page
    header('Location: payment.php?student_id='.$student_id);
    exit;
} catch (Exception $e) {
    echo 'Error: '.$e->getMessage();
    exit;
}
