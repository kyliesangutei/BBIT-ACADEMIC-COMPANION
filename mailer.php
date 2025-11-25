<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . "/vendor/autoload.php";

$mail = new PHPMailer(true);

$mail->isSMTP();
$mail->SMTPAuth = true;

$mail->Host = "smtp.gmail.com";
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port = 587;

$mail->Username = "dybalavicdee2@gmail.com";
$mail->Password = "dwks iufe uerb wzue";

$mail->setFrom("dybalavicdee2@gmail.com", "BBIT Companion");
$mail->isHTML(true);

return $mail;
