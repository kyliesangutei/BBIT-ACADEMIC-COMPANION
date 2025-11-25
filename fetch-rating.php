<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

$reg_number = $_SESSION['reg_number'] ?? null;
$material_id = $_GET['id'] ?? null;

if (!$reg_number || !$material_id) {
    echo json_encode([
        'avg_rating' => 0,
        'rating_count' => 0,
        'your_rating' => null,
        'message' => '❌ Missing session or material ID'
    ]);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS rating_count FROM ratings WHERE material_id = ?");
    $stmt->execute([$material_id]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    $userStmt = $conn->prepare("SELECT rating FROM ratings WHERE material_id = ? AND reg_number = ?");
    $userStmt->execute([$material_id, $reg_number]);
    $userRating = $userStmt->fetchColumn();

    echo json_encode([
        'avg_rating' => $stats['avg_rating'] ?? 0,
        'rating_count' => $stats['rating_count'] ?? 0,
        'your_rating' => $userRating ?? null
    ]);
} catch (PDOException $e) {
    error_log("Rating fetch error: " . $e->getMessage());
    echo json_encode([
        'avg_rating' => 0,
        'rating_count' => 0,
        'your_rating' => null,
        'message' => '❌ Error: ' . $e->getMessage()
    ]);
}
