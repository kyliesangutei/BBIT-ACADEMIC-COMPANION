<?php
session_start();

$login_message = "";
$register_message = "";
if (isset($_SESSION['login_message'])) {
    $login_message = $_SESSION['login_message'];
    unset($_SESSION['login_message']);
}

if (isset($_SESSION['register_message'])) {
    $register_message = $_SESSION['register_message'];
    unset($_SESSION['register_message']);
}
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['identifier'], $_POST['password'])) {
    $conn = new mysqli("localhost", "root", "", "patanotes");
    if ($conn->connect_error) {
        $login_message = "Database connection failed.";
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

            if ($user['role'] === 'student' && stripos($user['reg_number'], 'BBIT/') !== 0) {
                $_SESSION['login_message'] = "Access denied. Only BBIT students are allowed.";
                header("Location: index.php");
                exit();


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

                $currentMonth = intval(date("n"));
                $semester = ($currentMonth >= 9 || $currentMonth <= 2) ? 1 : 2;
                $_SESSION['semester'] = $semester;
                $checkStudent = $conn->prepare("SELECT * FROM students WHERE reg_number = ?");
                $checkStudent->bind_param("s", $user['reg_number']);
                $checkStudent->execute();
                $studentResult = $checkStudent->get_result();

                if ($studentResult->num_rows === 0) {
                    $insertStudent = $conn->prepare("INSERT INTO students (reg_number, year, academic_year, semester) VALUES (?, ?, ?, ?)");
                    $insertStudent->bind_param("siii", $user['reg_number'], $fullJoinYear, $academicYear, $semester);
                    $insertStudent->execute();
                } else {
                    $updateSql = "UPDATE students SET academic_year = ?, semester = ? WHERE reg_number = ?";
                    $updateStmt = $conn->prepare($updateSql);
                    $updateStmt->bind_param("iis", $academicYear, $semester, $user['reg_number']);
                    $updateStmt->execute();
                }
                $updateSql = "UPDATE students SET academic_year = ?, semester = ? WHERE reg_number = ?";
                $updateStmt = $conn->prepare($updateSql);
                $updateStmt->bind_param("iis", $academicYear, $semester, $user['reg_number']);
                $updateStmt->execute();


                if ($user['role'] === 'admin') {
                    header("Location: admin-dashboard.php");
                } else {
                    header("Location: student-dashboard.php");
                }
                exit();
            } else {
                $_SESSION['login_message'] = "Incorrect password.";
                header("Location: index.php");
                exit();

            }
        } else {
            $login_message = "User not found.";
        }

        $conn->close();
    }
}

if (isset($_SESSION['register_message'])) {
    $register_message = $_SESSION['register_message'];
    unset($_SESSION['register_message']);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login & Signup Form</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="container <?php if (!empty($register_message))
        echo 'active'; ?>">
        <div class="curved-shape"></div>
        <div class="curved-shape2"></div>

        <div class="form-box Login">
            <h2 class="animation" style="--D:0; --S:21">Login</h2>
            <form action="index.php" method="POST">
                <div class="input-box animation" style="--D:1; --S:22">
                    <input type="text" name="identifier" required placeholder=" ">
                    <label>Reg. Number or Email</label>
                    <box-icon type='solid' name='user' color="gray"></box-icon>
                </div>

                <div class="input-box animation" style="--D:2; --S:23">
                    <input type="password" name="password" required placeholder=" ">
                    <label>Password</label>
                    <box-icon name='lock-alt' type='solid' color="gray"></box-icon>
                </div>

                <?php if (!empty($login_message)): ?>
                    <div id="loginMessage" class="animation" style="--D:2.4; --S:23.4">
                        <p style="color: #e46033; font-weight: bold; text-align: center;"><?php echo $login_message; ?></p>
                    </div>
                <?php endif; ?>

                <div class="regi-link animation" style="--D:2.5; --S:23.5">
                    <p><a href="forgot-password.php" class="ForgotPasswordLink">Forgot Password?</a></p>
                </div>

                <div class="input-box animation" style="--D:3; --S:24">
                    <button class="btn" type="submit">Login</button>
                </div>

                <div class="regi-link animation" style="--D:4; --S:25">
                    <p>Don't have an account? <br> <a href="#" class="SignUpLink">Sign Up</a></p>
                </div>
            </form>

        </div>

        <div class="info-content Login">
            <h2 class="animation" style="--D:0; --S:20">WELCOME TO BBIT ACADEMIC<br>COMPANION</h2>
            <p class="animation" style="--D:1; --S:21">Access smarter. Learn better. Grow together.</p>
        </div>

        <div class="form-box Register">
            <h2 class="animation" style="--li:17; --S:0">Register</h2>
            <form action="register.php" method="POST">
                <div class="input-box animation" style="--li:18; --S:1">
                    <input type="text" name="reg_number" required>
                    <label>Reg. Number</label>
                    <box-icon type='solid' name='user' color="gray"></box-icon>
                    <small style="color: gray;">e.g. BBIT/MG/2155/09/22</small>
                </div>

                <div class="input-box animation" style="--li:19; --S:2">
                    <input type="email" name="email" required>
                    <label>Email</label>
                    <box-icon name='envelope' type='solid' color="gray"></box-icon>
                </div>

                <div class="input-box animation" style="--li:19; --S:3">
                    <input type="password" name="password" required>
                    <label>Password</label>
                    <box-icon name='lock-alt' type='solid' color="gray"></box-icon>
                </div>

                <div class="input-box animation" style="--li:20; --S:4">
                    <button class="btn" type="submit" id="registerBtn">Register</button>
                </div>

                <?php if (!empty($register_message)): ?>
                    <div id="registerMessage" class="regi-link animation" style="--li:21.5; --S:5.5">
                        <p
                            style="color: <?php echo $register_message === 'Registration successful!' ? 'green' : '#e46033'; ?>; font-weight: bold;">
                            <?php echo $register_message; ?>
                        </p>
                    </div>
                <?php endif; ?>

                <div class="regi-link animation" style="--li:22; --S:6">
                    <p>Already have an account? <br> <a href="#" class="SignInLink">Sign In</a></p>
                </div>
            </form>
        </div>

        <div class="info-content Register">
            <h2 class="animation" style="--li:17; --S:0">READY TO LEVEL UP?</h2>
            <p class="animation" style="--li:18; --S:1">Bbit Academic Companion is your study buddy. Sign up and start
                mastering your subjects today!</p>
        </div>
    </div>

    <script src="index.js"></script>
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    <script src="./script.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            document.querySelector('.SignUpLink')?.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector('.container')?.classList.add('active');
            });

            document.querySelector('.SignInLink')?.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector('.container')?.classList.remove('active');
            });

            <?php if ($register_message === "Registration successful!"): ?>
                setTimeout(() => {
                    document.querySelector(".container")?.classList.remove("active");
                    document.querySelector('.form-box.Register form')?.reset();
                }, 1500);
            <?php endif; ?>

            const registerMsg = document.getElementById("registerMessage");
            const registerForm = document.querySelector('.form-box.Register form');
            if (registerMsg) {
                const text = registerMsg.textContent.trim();
                const registerErrors = [
                    "Only BBIT students are allowed to register.",
                    "Password must be at least 6 characters.",
                    "User already exists!"
                ];
                if (registerErrors.includes(text)) {
                    setTimeout(() => {
                        registerMsg.style.transition = "opacity 0.5s ease";
                        registerMsg.style.opacity = "0";
                        registerForm?.reset();
                        setTimeout(() => {
                            registerMsg.style.display = "none";
                            registerMsg.style.opacity = "1";
                        }, 600);
                    }, 2000);
                }
            }

            const loginMsg = document.getElementById("loginMessage");
            const loginForm = document.querySelector('.form-box.Login form');
            if (loginMsg) {
                const text = loginMsg.textContent.trim();
                const loginErrors = [
                    "Access denied. Only BBIT students are allowed.",
                    "Incorrect password.",
                    "User not found.",
                    "Database connection failed."
                ];
                if (loginErrors.includes(text)) {
                    setTimeout(() => {
                        loginMsg.style.transition = "opacity 0.5s ease";
                        loginMsg.style.opacity = "0";
                        loginForm?.reset();
                        setTimeout(() => {
                            loginMsg.style.display = "none";
                            loginMsg.style.opacity = "1";
                        }, 600);
                    }, 2000);
                }
            }
        });
    </script>

</body>

</html>