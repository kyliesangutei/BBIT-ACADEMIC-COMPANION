<?php
session_start();
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $conn = new mysqli("localhost", "root", "", "patanotes");
    if ($conn->connect_error) {
        $message = "Database connection failed.";
    } else {
        $identifier = $_POST['identifier'];
        $password = $_POST['password'];

        $sql = "SELECT * FROM users WHERE reg_number=? OR email=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if (stripos($user['reg_number'], 'BBIT/') !== 0) {
                $message = "Access denied. Only BBIT students are allowed.";
            } elseif (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['reg_number'] = $user['reg_number'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                $reg = $user['reg_number'];
                $parts = explode('/', $reg);
                $joinYearSuffix = end($parts);
                $joinYear = intval($joinYearSuffix);
                $fullJoinYear = $joinYear < 50 ? 2000 + $joinYear : 1900 + $joinYear;
                $currentYear = intval(date("Y"));
                $academicYear = $currentYear - $fullJoinYear + 1;
                $academicYear = max(1, min($academicYear, 4));
                $_SESSION['year'] = $academicYear;

                $currentMonth = intval(date("n")); // 1–12
                $semester = ($currentMonth >= 1 && $currentMonth <= 6) ? 1 : 2;
                $_SESSION['semester'] = $semester;

                if ($user['role'] === 'admin') {
                    header("Location: admin-dashboard.php");
                } else {
                    header("Location: student-dashboard.php");
                }
                exit();
            } else {
                $message = "Incorrect password.";
            }
        } else {
            $message = "User not found.";
        }

        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Login | Patanotes</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="container">
        <div class="curved-shape"></div>
        <div class="curved-shape2"></div>

        <div class="form-box Login">
            <h2 class="animation" style="--D:0; --S:21">Login</h2>
            <form action="login.php" method="POST">
                <div class="input-box animation" style="--D:1; --S:22">
                    <input type="text" name="identifier" required>
                    <label>Reg. Number or Email</label>
                    <box-icon type='solid' name='user' color="gray"></box-icon>
                </div>

                <div class="input-box animation" style="--D:2; --S:23">
                    <input type="password" name="password" required>
                    <label>Password</label>
                    <box-icon name='lock-alt' type='solid' color="gray"></box-icon>
                </div>

                <?php if ($_SERVER["REQUEST_METHOD"] === "POST" && !empty($message)): ?>
                    <div class="animation" style="--D:2.4; --S:23.4">
                        <p style="color: #e46033; font-weight: bold; text-align: center;"><?php echo $message; ?></p>
                    </div>
                <?php endif; ?>

                <div class="regi-link animation" style="--D:2.5; --S:23.5">
                    <p><a href="forgot-password.php" class="ForgotPasswordLink">Forgot Password?</a></p>
                </div>

                <div class="input-box animation" style="--D:3; --S:24">
                    <button class="btn" type="submit">Login</button>
                </div>

                <div class="regi-link animation" style="--D:4; --S:25">
                    <p>Don't have an account? <br> <a href="index.php" class="SignUpLink">Sign Up</a></p>
                </div>
            </form>
        </div>

        <div class="info-content Login">
            <h2 class="animation" style="--D:0; --S:20">WELCOME TO BBIT ACADEMIC COMPANION</h2>
            <p class="animation" style="--D:1; --S:21">Access smarter. Learn better. Grow together.</p>
        </div>
    </div>

    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
</body>

</html>