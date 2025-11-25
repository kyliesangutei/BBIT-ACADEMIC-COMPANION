<?php
require 'db.php';

header('Content-Type: application/json');

try {
    $query = "
        SELECT m.unit_code, COUNT(*) AS total_downloads
        FROM downloads_log l
        JOIN materials m ON l.material_id = m.id
        GROUP BY m.unit_code
        ORDER BY total_downloads DESC
        LIMIT 10
    ";

    $stmt = $conn->query($query);
    $units = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($units);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>