
<?php
use PHPMailer\PHPMailer\PHPMailer;

require __DIR__ . '/vendor/autoload.php';

$config = require 'C:/xampp/buku_mail_config.php';

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $config['email'];
    $mail->Password = $config['app_password'];

    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom($config['email'], 'Buku Repository');

    // Change this to an email address you control.
    $mail->addAddress('afifafifi308@gmail.com');

    $mail->Subject = 'Buku Repository SMTP Test';
    $mail->Body = 'This is a test email from Buku Repository.';

    $mail->send();

    echo 'Test email sent successfully.';
} catch (Throwable $e) {
    error_log('Buku SMTP test: ' . $e->getMessage());
    echo 'Email sending failed. Check the PHP error log.';
}
