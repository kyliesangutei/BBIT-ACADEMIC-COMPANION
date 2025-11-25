<?php
session_start();
error_log("Upload attempt by: " . ($_SESSION['reg_number'] ?? 'none') . ", role: " . ($_SESSION['role'] ?? 'none'));
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'lecturer', 'student'])) {
    echo json_encode(['error' => 'Unauthorized access.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $unit_code = $_POST['unit_code'] ?? '';
    $unit_name = $_POST['unit_name'] ?? '';
    $lecturer = $_POST['lecturer'] ?? '';
    $year = $_POST['year'] ?? '';
    $semester = $_POST['semester'] ?? '';
    $file = $_FILES['material'] ?? null;

    if (!in_array($semester, ['1', '2'])) {
        echo json_encode(['error' => '❌ Invalid semester.']);
        exit();
    }

    if (!$file || $file['error'] !== UPLOAD_ERR_OK || empty($file['name'])) {
        echo json_encode(['error' => '❌ No file uploaded or upload failed.']);
        exit();
    }

    $original_name = basename($file['name']);
    $target_dir = "uploads/";
    $target_path = $target_dir . time() . "_" . $original_name;

    $allowed_ext = ['pdf', 'docx', 'pptx', 'xlsx'];
    $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed_ext)) {
        echo json_encode(['error' => '❌ Invalid file type.']);
        exit();
    }

    if ($file['size'] > 20 * 1024 * 1024) {
        echo json_encode(['error' => '❌ File too large. Max 20MB allowed.']);
        exit();
    }

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        $conn = new mysqli("localhost", "root", "", "patanotes");
        if ($conn->connect_error) {
            echo json_encode(['error' => '❌ Database connection failed.']);
            exit();
        }

        $posted_by = $_SESSION['user_id'];
        $posted_by_role = $_SESSION['role'];

        // 👇 Decide status based on role
        $status = ($posted_by_role === 'student') ? 'pending' : 'approved';

        $stmt = $conn->prepare("
            INSERT INTO materials (unit_code, unit_name, lecturer, year, semester, file_path, posted_by, posted_by_role, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("ssssissss", $unit_code, $unit_name, $lecturer, $year, $semester, $target_path, $posted_by, $posted_by_role, $status);
        $stmt->execute();
        $stmt->close();
        $conn->close();

        file_put_contents("upload-debug.log", json_encode(['success' => true, 'path' => $target_path]));
        echo json_encode(['success' => '✅ Upload submitted. Status: ' . $status]);
        exit();
    } else {
        echo json_encode(['error' => '❌ Failed to move uploaded file.']);
        exit();
    }
}

echo json_encode(['error' => '❌ Invalid request method.']);
exit();
