<?php
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: text/plain; charset=UTF-8');

$stripe = env_string('STRIPE_SECRET_KEY', '');
$chapa = env_string('CHAPA_SECRET_KEY', '');
$smtpHost = env_string('SMTP_HOST', '');
$smtpUser = env_string('SMTP_USER', '');
$smtpFrom = env_string('SMTP_FROM', '');
$smtpPort = env_int('SMTP_PORT', 587);
$smtpSecure = env_string('SMTP_SECURE', 'tls');

echo "APP_BASE_URL: " . APP_BASE_URL . PHP_EOL;
echo "Stripe key detected: " . (trim($stripe) !== '' ? 'YES' : 'NO') . PHP_EOL;
echo "Chapa key detected: " . (trim($chapa) !== '' ? 'YES' : 'NO') . PHP_EOL;
echo "SMTP configured: " . ((trim($smtpHost) !== '' && trim($smtpUser) !== '' && trim($smtpFrom) !== '') ? 'YES' : 'NO') . PHP_EOL;
echo "SMTP host: " . ($smtpHost !== '' ? $smtpHost : '-') . PHP_EOL;
echo "SMTP port: " . $smtpPort . PHP_EOL;
echo "SMTP secure: " . ($smtpSecure !== '' ? $smtpSecure : '-') . PHP_EOL;

