<?php
return [
  'db_host' => '127.0.0.1',
  'db_name' => 'farewell_db',
  'db_user' => 'root',
  'db_pass' => '',
  'payment' => [
    'amount' => 100.00
  ],
  'razorpay' => [
    'key_id' => '',        // put your Razorpay Key ID
    'key_secret' => ''     // put your Razorpay Key Secret
  ],
  'mail' => [
    'host' => 'smtp.example.com',
    'username' => 'your@example.com',
    'password' => 'password',
    'port' => 587,
    'from_email' => 'no-reply@example.com',
    'from_name' => 'Farewell Team'
  ],
  'twilio' => [
    'account_sid' => '',
    'auth_token' => '',
    'from_whatsapp' => 'whatsapp:+1415XXXXXXX' // Twilio sandbox or approved sender
  ]
];
