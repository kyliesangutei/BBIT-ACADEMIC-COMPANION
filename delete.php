<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$deleted = false;

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $conn = new mysqli("localhost", "root", "", "patanotes");

    $result = $conn->query("SELECT file_path FROM materials WHERE id = $id");
    if ($row = $result->fetch_assoc()) {
        $file_path = $row['file_path'];
        if (file_exists($file_path)) {
            unlink($file_path); 
        }
    }

    $conn->query("DELETE FROM materials WHERE id = $id");
    $conn->close();

    $deleted = true;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Delete Material</title>
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', 'Poppins', sans-serif;
            background-color: var(--light);
            color: #3334495e;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .message-box {
            background: var(--light);
            padding: 2rem 2.5rem;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            text-align: center;
            max-width: 420px;
            width: 100%;
            animation: fadeIn 0.6s ease;
        }

        .feedback {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 1rem;
            opacity: 0;
            transform: translateY(-10px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }

        .feedback.success {
            background-color: var(--light);
            color: #2e7d32;
            border: 1px solid #4f524fff;
        }

        .feedback.animated.show {
            opacity: 1;
            transform: translateY(0);
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: scale(0.95);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }
    </style>
</head>

<body>
    <div class="message-box">
        <?php if ($deleted): ?>
            <div class="feedback success animated" id="deleteMessage">
                🗑️ Material deleted successfully! Redirecting to dashboard...
            </div>
        <?php endif; ?>
    </div>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            const msg = document.getElementById('deleteMessage');
            if (msg) {
                msg.classList.add('show');
                setTimeout(() => {
                    window.location.href = 'admin-dashboard.php';
                }, 2000);
            }
        });
    </script>
</body>

</html>