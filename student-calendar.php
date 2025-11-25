<?php
require 'db.php';
session_start();
header('Content-Type: application/json');

$type = $_GET['type'] ?? '';
$reg_number = $_SESSION['reg_number'] ?? null;

if (!$reg_number) {
    echo json_encode(['error' => 'Session expired']);
    exit;
}

if ($type === 'events') {
    $unit = $_GET['unit'] ?? '';
    $stmt = $conn->prepare("SELECT year FROM students WHERE reg_number = ?");
    $stmt->execute([$reg_number]);
    $studentYear = $stmt->fetchColumn();

    $query = "
    SELECT unit_code, title, event_type, event_date
    FROM calendar_events
    WHERE year = ?
    ";

    $params = [$studentYear];

    if ($unit !== '') {
        $query .= " AND unit_code = ?";
        $params[] = $unit;
    }

    $query .= " ORDER BY event_date ASC";

    try {
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($events);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Calendar error: ' . $e->getMessage()]);
        exit;
    }
}
?>