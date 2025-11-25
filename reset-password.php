<?php
$conn = new mysqli("localhost", "root", "", "patanotes");
$token = $_GET['token'] ?? '';
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST['token'];
    $new_password = $_POST['password'];
    $hashed = password_hash($new_password, PASSWORD_DEFAULT);

    $check = $conn->prepare("SELECT email FROM password_resets WHERE token=? AND expires_at > NOW()");
    $check->bind_param("s", $token);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows === 0) {
        $message = "❌ Invalid or expired token.";
    } else {
        $email = $result->fetch_assoc()['email'];
        $update = $conn->prepare("UPDATE users SET password=? WHERE email=?");
        $update->bind_param("ss", $hashed, $email);
        $update->execute();

        $delete = $conn->prepare("DELETE FROM password_resets WHERE email=?");
        $delete->bind_param("s", $email);
        $delete->execute();

        $message = "✅ Password updated successfully!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Reset Password</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap">
    <link rel="stylesheet" href="style.css">
    <style>
        .message {
            opacity: 0;
            transition: opacity 0.6s ease-in-out;
            color: #e46033;
            font-weight: 600;
            margin-top: 1rem;
            text-align: center;
        }

        .message.show {
            opacity: 1;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="form-box Login">
            <h2>Reset Password</h2>
            <form method="POST" class="animation">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                <div class="input-box">
                    <input type="password" name="password" required>
                    <label>New Password</label>
                </div>
                <button class="btn" type="submit">Update Password</button>
            </form>

            <div class="message <?php echo !empty($message) ? 'show' : ''; ?>" id="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        </div>

        <div class="info-content Login">
            <h2 class="animation">Secure Reset</h2>
            <p class="animation">Enter a new password to regain access to your account.</p>
        </div>

        <div class="curved-shape"></div>
        <div class="curved-shape2"></div>
    </div>

    <script>
        const message = document.getElementById('message');
        if (message.classList.contains('show')) {
            document.querySelector('.container').classList.add('flash');
            setTimeout(() => {
                document.querySelector('.container').classList.remove('flash');
            }, 600);
        }
    </script>
</body>

</html>