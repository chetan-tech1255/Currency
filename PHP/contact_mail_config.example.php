<?php
/**
 * Example SMTP configuration for sending site emails (password resets, contact replies).
 *
 * 1) Gmail (recommended for small projects / local testing):
 *    - Enable 2-Step Verification on the Google account.
 *    - Create an "App password" for Mail and copy the 16-character password (no spaces).
 *    - Fill 'username' with the full Gmail address and 'password' with the App Password.
 *
 * 2) Mailtrap (recommended for development/testing):
 *    - Sign up at https://mailtrap.io and create an inbox.
 *    - Copy the SMTP host/port/username/password from Mailtrap and paste below.
 *
 * After editing this file, copy it to contact_mail_config.php (same folder) or set
 * the matching environment variables: CONTACT_SMTP_HOST, CONTACT_SMTP_PORT,
 * CONTACT_SMTP_ENCRYPTION, CONTACT_SMTP_USERNAME, CONTACT_SMTP_PASSWORD,
 * CONTACT_FROM_EMAIL, CONTACT_FROM_NAME
 */

return [
    // Example: Gmail SMTP
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'tls',
    'username' => 'your-admin-email@gmail.com', // replace
    'password' => 'your-16-char-app-password', // replace (no spaces)
    'from_email' => 'your-admin-email@gmail.com', // replace
    'from_name' => 'Numismatic Encyclopedia Support',
];

// If you prefer Mailtrap for dev/testing, replace with values like:
// return [
//   'host' => 'smtp.mailtrap.io',
//   'port' => 2525,
//   'encryption' => 'tls',
//   'username' => 'MAILTRAP_USER',
//   'password' => 'MAILTRAP_PASS',
//   'from_email' => 'dev@example.com',
//   'from_name' => 'Numismatic Dev',
// ];
