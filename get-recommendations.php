<?php
header("Content-Type: application/json");
session_start();

$year = $_SESSION["year"] ?? null;
$semester = $_SESSION["semester"] ?? null;

if (!$year || !$semester) {
    echo json_encode([]);
    exit;
}

require "db.php";

try {
    $stmt = $conn->prepare("
        SELECT id, unit_code, title, avg_rating, rating_count
        FROM materials
        WHERE year = :year AND semester = :semester
        ORDER BY avg_rating DESC, downloads DESC
        LIMIT 5
    ");
    $stmt->execute([
        ":year" => $year,
        ":semester" => $semester
    ]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($data);
} catch (PDOException $e) {
    error_log("❌ Recommendation query failed: " . $e->getMessage());
    echo json_encode([]);
}
