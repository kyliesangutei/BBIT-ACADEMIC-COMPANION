<?php
require 'db.php';
header('Content-Type: application/json');

$q = $_GET['q'] ?? '';
if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $like = "%$q%";

    $stmt = $conn->prepare("
        SELECT DISTINCT unit_code AS suggestion FROM materials WHERE unit_code LIKE ?
        UNION
        SELECT DISTINCT unit_name FROM materials WHERE unit_name LIKE ?
        UNION
        SELECT DISTINCT lecturer FROM materials WHERE lecturer LIKE ?
        LIMIT 10
    ");
    $stmt->execute([$like, $like, $like]);
    $suggestions = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode($suggestions);
} catch (PDOException $e) {
    error_log("Suggestions error: " . $e->getMessage());
    echo json_encode([]);
}
