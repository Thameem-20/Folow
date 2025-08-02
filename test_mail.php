<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once 'inc/mailer.php';

$to = 'narmadha.rathgamage@compasslog.com';
$subject = 'Folow Test Email';
$body = '<h2>This is a test email from Folow</h2><p>If you received this, your mail setup works!</p>';

if (send_reminder_email($to, $subject, $body)) {
    echo '<div style="margin:2rem auto;max-width:400px;padding:2rem;border-radius:1rem;background:#f6f6f6;font-family:sans-serif;text-align:center;">✅ Test email sent successfully to <b>' . htmlspecialchars($to) . '</b>.</div>';
} else {
    echo '<div style="margin:2rem auto;max-width:400px;padding:2rem;border-radius:1rem;background:#fff0f0;font-family:sans-serif;text-align:center;">❌ Failed to send test email. Check SMTP settings and try again.</div>';
} 