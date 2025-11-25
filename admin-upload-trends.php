<?php
require 'db.php';

header('Content-Type: application/json');

try {
    $query = "
        SELECT year, COUNT(*) AS total_uploads
        FROM materials
        GROUP BY year
        ORDER BY year ASC
    ";

    $stmt = $conn->query($query);
    $trends = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($trends);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>