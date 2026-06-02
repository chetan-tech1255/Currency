<?php

// Configure the SMTP account that sends Contact Us replies.
// Recommended for Gmail:
// - host: smtp.gmail.com
// - port: 587
// - encryption: tls
// - username: your gmail address
// - password: Gmail App Password (not normal account password)

return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'tls',
    'username' => 'your-admin-email@gmail.com',
    'password' => 'your-app-password',
    'from_email' => 'your-admin-email@gmail.com',
    'from_name' => 'Numismatic Encyclopedia Support',
];
