<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php'; // Ensure correct path to Composer autoload

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email'] ?? '');

$response = ['success' => false];

$conn = new mysqli("localhost", "root", "", "patanotes");
if ($conn->connect_error) {
    $response['error'] = "Database connection failed.";
    echo json_encode($response);
    exit;
}

$check = $conn->prepare("SELECT id FROM users WHERE email=?");
$check->bind_param("s", $email);
$check->execute();
$result = $check->get_result();

if ($result->num_rows === 0) {
    $response['error'] = "Email not found.";
} else {
    $token = bin2hex(random_bytes(32));
    $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

    $insert = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
    $insert->bind_param("sss", $email, $token, $expires);
    $insert->execute();

    $reset_link = "http://localhost/prototype/reset-password.php?token=$token";

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'dybalavicdee2@gmail.com';
        $mail->Password = 'dwks iufe uerb wzue';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('dybalavicdee2@gmail.com', 'Patanotes');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Request';
        $mail->Body = "Click the link below to reset your password:<br><a href='$reset_link'>$reset_link</a>";

        $mail->send();
        $response['success'] = true;
    } catch (Exception $e) {
        $response['error'] = "Email could not be sent.";
    }
}

$conn->close();
echo json_encode($response);
