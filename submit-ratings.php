<?php
require 'db.php';
session_start();

header('Content-Type: application/json');
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['material_id'], $data['rating'])) {
    echo json_encode(['success' => false, 'message' => '❌ Missing material ID or rating']);
    exit;
}

$material_id = (int) $data['material_id'];
$rating = (int) $data['rating'];
$reg_number = $_SESSION['reg_number'] ?? null;

if (!$reg_number) {
    echo json_encode(['success' => false, 'message' => '❌ Session expired. Please log in again.']);
    exit;
}

try {
    $stmt = $conn->prepare("
        INSERT INTO ratings (material_id, reg_number, rating)
        VALUES (:material_id, :reg_number, :rating)
        ON DUPLICATE KEY UPDATE rating = VALUES(rating), rated_at = NOW()
    ");
    $stmt->execute([
        ':material_id' => $material_id,
        ':reg_number' => $reg_number,
        ':rating' => $rating
    ]);

    echo json_encode(['success' => true, 'message' => '✅ Rating saved']);
} catch (PDOException $e) {
    error_log("Rating error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => '❌ Error saving rating']);
}
?>