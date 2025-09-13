<?php
// Improved PDF pass design using FPDF if available, else text fallback
require 'includes/db.php';
require 'includes/functions.php';

$student_id = $student_id ?? ($_GET['student_id'] ?? null);
if (!$student_id) {
    echo 'No student specified.'; return;
}

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT s.*, p.* FROM students s JOIN payments p ON p.student_id = s.id WHERE s.id = :id ORDER BY p.id DESC LIMIT 1');
$stmt->execute([':id'=>$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$student) { echo 'Student not found'; exit; }

$uid = $student['unique_id'];
$pass_dir = __DIR__.'/passes';
$qrcode_dir = __DIR__.'/qrcodes';
if (!file_exists($pass_dir)) mkdir($pass_dir, 0755, true);
if (!file_exists($qrcode_dir)) mkdir($qrcode_dir, 0755, true);

// Generate QR
$qr_path = $qrcode_dir.'/qr_'.$uid.'.png';
generateQRCode($uid, $qr_path);

// Generate PDF with nicer layout if FPDF is present
$vendor = __DIR__.'/vendor/autoload.php';
$pdf_path = $pass_dir.'/pass_'.$uid.'.pdf';
if (file_exists($vendor)) {
    require $vendor;
}
if (class_exists('FPDF')) {
    $pdf = new FPDF('P','mm','A4');
    $pdf->AddPage();
    // Header with logo
    $logo = __DIR__ . '/assets/images/logo.png';
    if (file_exists($logo)) $pdf->Image($logo,10,8,30);
    $pdf->SetFont('Arial','B',18);
    $pdf->Cell(0,10,'College Farewell 2025',0,1,'C');
    $pdf->Ln(4);
    // Card
    $pdf->SetFont('Arial','',12);
    $pdf->Cell(40,8,'Name:',0,0);
    $pdf->SetFont('Arial','B',12); $pdf->Cell(0,8,$student['name'],0,1);
    $pdf->SetFont('Arial','',12);
    $pdf->Cell(40,8,'Unique ID:',0,0);
    $pdf->SetFont('Arial','B',12); $pdf->Cell(0,8,$uid,0,1);
    $pdf->Cell(40,8,'Department:',0,0);
    $pdf->SetFont('Arial','B',12); $pdf->Cell(0,8,$student['department'],0,1);
    $pdf->Cell(40,8,'Phone:',0,0);
    $pdf->SetFont('Arial','B',12); $pdf->Cell(0,8,$student['phone'],0,1);
    // QR on right
    $pdf->Image($qr_path,150,40,40,40);
    // Footer
    $pdf->SetY(-30);
    $pdf->SetFont('Arial','I',10);
    $pdf->Cell(0,10,'Please carry this pass to the event. Valid once.',0,1,'C');
    $pdf->Output('F', $pdf_path);
} else {
    // Fallback text file
    file_put_contents($pdf_path, "PASS for {$uid}\nName: {$student['name']}\nDepartment: {$student['department']}");
}

// Save record in passes table (avoid duplicates)
$ins = $pdo->prepare('SELECT id FROM passes WHERE student_id = :sid LIMIT 1');
$ins->execute([':sid'=>$student_id]);
if (!$ins->fetch()) {
    $i = $pdo->prepare('INSERT INTO passes (student_id, qr_code, pdf_path) VALUES (:sid, :qr, :pdf)');
    $i->execute([':sid'=>$student_id, ':qr'=>$qr_path, ':pdf'=>$pdf_path]);
}

// Attempt sending via email + WhatsApp
sendPass($student['email'], $pdf_path);
sendWhatsApp($student['phone'], $pdf_path);

echo 'Pass generated: '.htmlspecialchars($pdf_path);
