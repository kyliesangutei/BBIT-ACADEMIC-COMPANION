<?php
session_start();
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $conn = new mysqli("localhost", "root", "", "patanotes");
    if ($conn->connect_error) {
        $message = "Database connection failed.";
    } else {
        $reg_number = trim($_POST['reg_number']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        if (stripos($reg_number, 'BBIT/') !== 0) {
            $message = "Only BBIT students are allowed to register.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Invalid email format.";
        } elseif (strlen($password) < 6) {
            $message = "Password must be at least 6 characters.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $check = $conn->prepare("SELECT id FROM users WHERE reg_number=? OR email=?");
            $check->bind_param("ss", $reg_number, $email);
            $check->execute();
            $result = $check->get_result();

            if ($result->num_rows > 0) {
                $message = "User already exists!";
            } else {
                $insert = $conn->prepare("INSERT INTO users (reg_number, email, password, role) VALUES (?, ?, ?, 'student')");
                $insert->bind_param("sss", $reg_number, $email, $hashed_password);
                if ($insert->execute()) {
                    $message = "Registration successful!";
                } else {
                    $message = "Error during registration.";
                }
            }

            $conn->close();
        }
    }

    $_SESSION['register_message'] = $message;
    header("Location: index.php");
    exit();
}
