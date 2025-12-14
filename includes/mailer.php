<?php
// Mailer wrapper using PHPMailer (installed via Composer)
// Falls back to PHP mail() if PHPMailer is unavailable
// Usage: sendMail($to, $subject, $htmlBody, $altBody = '')

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendMail($to, $subject, $htmlBody, $altBody = '') {
    // Ensure mail config constants are defined
    if (!defined('MAIL_FROM_ADDRESS') || empty(MAIL_FROM_ADDRESS)) {
        return false;
    }

    // Check if PHPMailer is available (Composer install)
    $hasPHPMailer = class_exists('PHPMailer\\PHPMailer\\PHPMailer');

    if ($hasPHPMailer && defined('SMTP_ENABLED') && SMTP_ENABLED) {
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = SMTP_SECURE ?: PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;

            // Enable debug output if MAIL_DEBUG is set
            if (defined('MAIL_DEBUG') && MAIL_DEBUG) {
                $mail->SMTPDebug = 2;
                $mail->Debugoutput = function($str, $level) {
                    error_log('PHPMailer-debug [' . $level . ']: ' . $str);
                };
            }

            $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);

            // Handle comma-separated recipients
            $recipients = array_map('trim', explode(',', $to));
            foreach ($recipients as $r) {
                if (!empty($r)) {
                    $mail->addAddress($r);
                }
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            if (!empty($altBody)) {
                $mail->AltBody = $altBody;
            }

            return $mail->send();
        } catch (\PHPMailer\PHPMailer\Exception $e) {
            error_log('PHPMailer error: ' . $e->getMessage());
            return false;
        }
    }

    // Fallback to PHP mail() function
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
    $headers .= 'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM_ADDRESS . '>' . "\r\n";

    return mail($to, $subject, $htmlBody, $headers);
}
