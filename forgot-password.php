<?php
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Forgot Password</title>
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
            <h2>Forgot Password</h2>

            <form id="resetForm" class="animation">
                <div class="input-box">
                    <input type="email" name="email" id="email" required>
                    <label for="email">Enter your email</label>
                </div>

                <button type="submit" class="btn">Send Reset Link</button>
            </form>

            <div class="message" id="message">✅ Check your email to reset your password.</div>
        </div>

        <div class="info-content Login">
            <h2 class="animation">Reset Access</h2>
            <p class="animation">We’ll send a secure link to your email so you can choose a new password.</p>
        </div>

        <div class="curved-shape"></div>
        <div class="curved-shape2"></div>
    </div>

    <script>
        document.getElementById('resetForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const email = document.getElementById('email').value;
            const message = document.getElementById('message');
            message.classList.remove('show');

            fetch('send-password-reset.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        message.classList.add('show');
                        document.querySelector('.container').classList.add('flash');
                        setTimeout(() => {
                            document.querySelector('.container').classList.remove('flash');
                        }, 600);
                    } else {
                        message.textContent = data.error || 'Email not found or error occurred.';
                        message.classList.add('show');
                    }
                })
                .catch(() => {
                    message.textContent = 'Server error. Please try again later.';
                    message.classList.add('show');
                });
        });
    </script>

</body>

</html>