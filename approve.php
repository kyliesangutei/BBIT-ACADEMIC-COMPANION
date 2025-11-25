<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

try {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        echo json_encode(['error' => 'Unauthorized']);
        exit();
    }

    $id = $_POST['id'] ?? null;
    if (!$id) {
        echo json_encode(['error' => 'Missing upload ID']);
        exit();
    }

    $sql = "UPDATE materials SET status = 'approved' WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Upload approved']);
    } else {
        echo json_encode(['error' => 'Upload not found or already approved']);
    }
} catch (PDOException $e) {
    error_log("Approve error: " . $e->getMessage());
    echo json_encode(['error' => 'Database error']);
}
