<?php
require 'db.php';
header('Content-Type: application/json');

try {
    $sql = "
        SELECT id, unit_code, unit_name, lecturer, year, file_path, posted_by, uploaded_at
        FROM materials
        WHERE status = 'pending'
        ORDER BY uploaded_at DESC
    ";

    $stmt = $conn->query($sql);
    $pending = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($pending);
} catch (PDOException $e) {
    error_log("Pending uploads error: " . $e->getMessage());
    echo json_encode(['error' => 'Database error']);
}
