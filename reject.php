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
    $reason = $_POST['reason'] ?? null;

    if (!$id) {
        echo json_encode(['error' => 'Missing upload ID']);
        exit();
    }
    if (!$reason) {
        echo json_encode(['error' => 'Missing rejection reason']);
        exit();
    }

    $sql = "UPDATE materials SET status = 'rejected', reason = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$reason, $id]);


    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Upload rejected',
            'reason' => $reason,
            'id' => $id
        ]);
    } else {
        echo json_encode(['error' => 'Upload not found or already rejected']);
    }
} catch (PDOException $e) {
    error_log("Reject error: " . $e->getMessage());
    echo json_encode(['error' => 'Database error']);
}
