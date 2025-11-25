<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$updated = false;
$conn = new mysqli("localhost", "root", "", "patanotes");

if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $unit_code = $_POST['unit_code'];
    $lecturer = $_POST['lecturer'];
    $year = $_POST['year'];

    $stmt = $conn->prepare("UPDATE materials SET unit_code=?, lecturer=?, year=? WHERE id=?");
    $stmt->bind_param("ssii", $unit_code, $lecturer, $year, $id);
    $stmt->execute();
    $stmt->close();

    $updated = true;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $result = $conn->query("SELECT * FROM materials WHERE id = $id");
    $row = $result->fetch_assoc();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Edit Material</title>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #34495e;
            var(--light);
            color: #333;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .edit-container {
            background: #3b3b3bff var(--light);
            var(--light);
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 500px;
        }

        h2 {
            text-align: center;
            margin-bottom: 1.5rem;
            color: #e46033;
        }

        .input-box {
            margin-bottom: 1rem;
        }

        .input-box input,
        .input-box select {
            width: 100%;
            padding: 0.6rem;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
        }

        .btn {
            background-color: #e46033;
            color: white;
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            width: 100%;
        }

        .btn:hover {
            background-color: #d35400;
        }

        .feedback {
            padding: 0.75rem 1rem;
            margin-bottom: 1rem;
            border-radius: 6px;
            font-weight: 500;
            font-size: 1rem;
            opacity: 0;
            transform: translateY(-10px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }

        .feedback.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .feedback.animated.show {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>

<body>
    <div class="edit-container">
        <h2>✏️ Edit Material</h2>

        <?php if ($updated): ?>
            <div class="feedback success animated" id="editMessage">
                ✅ Material updated successfully! Redirecting to dashboard...
            </div>
        <?php endif; ?>


        <form method="POST">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <div class="input-box">
                <input type="text" name="unit_code" value="<?= $row['unit_code'] ?>" required>
            </div>
            <div class="input-box">
                <input type="text" name="lecturer" value="<?= $row['lecturer'] ?>" required>
            </div>
            <div class="input-box">
                <select name="year" required>
                    <option value="1" <?= $row['year'] == 1 ? 'selected' : '' ?>>Year 1</option>
                    <option value="2" <?= $row['year'] == 2 ? 'selected' : '' ?>>Year 2</option>
                    <option value="3" <?= $row['year'] == 3 ? 'selected' : '' ?>>Year 3</option>
                    <option value="4" <?= $row['year'] == 4 ? 'selected' : '' ?>>Year 4</option>
                </select>
            </div>
            <button class="btn" type="submit" name="update">Update</button>
        </form>
    </div>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            const msg = document.getElementById('editMessage');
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