<?php
function generateUniqueId() {
    $prefix = 'FWD'.date('Y');
    $rand = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
    return $prefix.'-'.$rand;
}

function generateQRCode($text, $outPath) {
    if (file_exists(__DIR__.'/../vendor/autoload.php')) {
        require __DIR__.'/../vendor/autoload.php';
        if (class_exists('Endroid\\QrCode\\QrCode')) {
            $qr = new Endroid\\QrCode\\QrCode($text);
            $qr->setSize(250);
            $qr->writeFile($outPath);
            return true;
        }
    }
    $url = 'https://chart.googleapis.com/chart?cht=qr&chs=250x250&chl='.urlencode($text);
    @copy($url, $outPath);
    return file_exists($outPath);
}

function sendPass($toEmail, $pdfPath) {
    $cfg = require __DIR__ . '/config.php';
    $mailCfg = $cfg['mail'] ?? null;
    $vendor = __DIR__.'/../vendor/autoload.php';
    if ($mailCfg && file_exists($vendor)) {
        require $vendor;
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $mailCfg['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $mailCfg['username'];
            $mail->Password = $mailCfg['password'];
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $mailCfg['port'];

            $mail->setFrom($mailCfg['from_email'], $mailCfg['from_name']);
            $mail->addAddress($toEmail);
            $mail->Subject = 'Your Farewell Pass';
            $mail->Body = 'Please find attached your farewell event pass.';
            $mail->addAttachment($pdfPath);
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log('Mail error: '.$e->getMessage());
            return false;
        }
    } else {
        error_log("sendPass: would send {$pdfPath} to {$toEmail}");
        return false;
    }
}

function sendWhatsApp($toPhone, $pdfPath) {
    $cfg = require __DIR__ . '/config.php';
    $tw = $cfg['twilio'] ?? null;
    if (!$tw || !$tw['account_sid'] || !$tw['auth_token']) {
        error_log('Twilio not configured; skipping WhatsApp send');
        return false;
    }
    // Send via Twilio API - requires valid credentials and approved WhatsApp sender
    $sid = $tw['account_sid'];
    $token = $tw['auth_token'];
    $from = $tw['from_whatsapp'];
    $to = 'whatsapp:'.preg_replace('/\D+/', '', $toPhone);
    $url = 'https://api.twilio.com/2010-04-01/Accounts/'.$sid.'/Messages.json';
    $data = http_build_query([
        'From' => $from,
        'To' => $to,
        'Body' => 'Your Farewell Pass. Please check the attachment or link.',
        'MediaUrl' => '' // Twilio requires a publicly accessible URL for media; leave blank for now
    ]);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_USERPWD, $sid.':'.$token);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    error_log('Twilio resp code: '.$code.' resp: '.$resp);
    return $code >= 200 && $code < 300;
}
