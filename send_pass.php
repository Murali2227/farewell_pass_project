<?php
require 'includes/db.php';
require 'includes/functions.php';

$student_id = intval($_GET['student_id'] ?? 0);
if (!$student_id) { echo 'Missing student_id'; exit; }

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT s.*, pa.pdf_path FROM students s JOIN passes pa ON pa.student_id = s.id WHERE s.id = :id ORDER BY pa.id DESC LIMIT 1');
$stmt->execute([':id'=>$student_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { echo 'No pass found.'; exit; }

sendPass($row['email'], $row['pdf_path']);
sendWhatsApp($row['phone'], $row['pdf_path']);
echo 'Attempted to send to '.$row['email'].' and WhatsApp '.$row['phone'];
