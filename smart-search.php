<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

$reg_number = $_SESSION['reg_number'] ?? null;
$query = trim($_GET['q'] ?? '');
$mode = $_GET['mode'] ?? 'full'; 

if (!$reg_number || !$query) {
    echo json_encode([]);
    exit;
}

try {
    if ($mode === 'suggest') {
        $sql = "
            SELECT DISTINCT unit_code, lecturer
            FROM materials
            WHERE unit_code LIKE ? OR lecturer LIKE ?
            ORDER BY unit_code ASC
            LIMIT 10
        ";
        $like = "%$query%";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$like, $like]);
        $suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode($suggestions);
        exit;
    }

    $sql = "
        SELECT id, unit_code, lecturer, year, file_path, uploaded_at
        FROM materials
        WHERE posted_by_role = 'admin'
          AND (
              unit_code LIKE ? OR
              lecturer LIKE ? OR
              year LIKE ? OR
              file_path LIKE ?
          )
        ORDER BY uploaded_at DESC
        LIMIT 20
    ";

    $like = "%$query%";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$like, $like, $like, $like]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $recommendations = [
        'same_lecturer' => [],
        'same_unit_diff_lecturer' => []
    ];

    if (!empty($results)) {
        $first = $results[0];
        $unitCode = $first['unit_code'];
        $lecturer = $first['lecturer'];

        $stmtLect = $conn->prepare("
            SELECT unit_code, unit_name, lecturer
            FROM materials
            WHERE lecturer = ?
              AND unit_code != ?
            LIMIT 5
        ");
        $stmtLect->execute([$lecturer, $unitCode]);
        $recommendations['same_lecturer'] = $stmtLect->fetchAll(PDO::FETCH_ASSOC);

        $stmtUnit = $conn->prepare("
            SELECT unit_code, unit_name, lecturer
            FROM materials
            WHERE unit_code = ?
              AND lecturer != ?
            LIMIT 5
        ");
        $stmtUnit->execute([$unitCode, $lecturer]);
        $recommendations['same_unit_diff_lecturer'] = $stmtUnit->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode([
        'results' => $results,
        'recommendations' => $recommendations
    ]);

} catch (PDOException $e) {
    error_log("Smart search error: " . $e->getMessage());
    echo json_encode(['error' => 'Database error']);
}
