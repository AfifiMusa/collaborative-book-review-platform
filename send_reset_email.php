
<?php

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/vendor/autoload.php';

function sendResetEmail(
    string $recipientEmail,
    string $resetLink
): void {

    $config = require 'C:/xampp/buku_mail_config.php';

    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;

    $mail->Username = $config['email'];
    $mail->Password = $config['app_password'];

    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom(
        $config['email'],
        'Buku Repository'
    );

    $mail->addAddress($recipientEmail);

    $mail->isHTML(true);
    $mail->Subject = 'Reset Your Buku Repository Password';

    $safeLink = htmlspecialchars(
        $resetLink,
        ENT_QUOTES,
        'UTF-8'
    );

    $mail->Body = "
        <h2>Buku Repository</h2>
        <p>You requested a password reset.</p>
        <p>
            <a href=\"{$safeLink}\">
                Reset Your Password
            </a>
        </p>
        <p>This link expires in 30 minutes.</p>
        <p>If you did not request this, ignore the email.</p>
    ";

    $mail->AltBody =
        "Reset your password using this link:\n"
        . $resetLink
        . "\n\nThe link expires in 30 minutes.";

    $mail->send();
}
