<?php
require 'db.php';

header('Content-Type: application/json');

try {
    $query = "
        SELECT reg_number, COUNT(*) AS total_downloads
        FROM downloads_log
        GROUP BY reg_number
        ORDER BY total_downloads DESC
        LIMIT 10
    ";

    $stmt = $conn->query($query);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($students);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>