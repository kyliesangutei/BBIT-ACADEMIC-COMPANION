<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

try {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
        echo json_encode(['error' => 'Unauthorized']);
        exit();
    }

    $studentId = $_SESSION['user_id'];

    $sql = "
        SELECT 
            id,
            unit_code,
            unit_name,
            lecturer,
            year,
            semester,
            file_path,
            status,
            reason,        
            uploaded_at
        FROM materials
        WHERE posted_by = ?
        ORDER BY uploaded_at DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$studentId]);
    $uploads = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($uploads);
} catch (PDOException $e) {
    error_log("Student uploads error: " . $e->getMessage());
    echo json_encode(['error' => 'Database error']);
}
