<?php
header('Content-Type: application/json');
require_once 'db_connect.php';
session_start();

$semester = $_SESSION['semester'] ?? null;
$year = $_SESSION['year'] ?? null;

$eventType = $_GET['event_type'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

$conditions = [];
$params = [];

if ($eventType) {
    $conditions[] = "event_type = ?";
    $params[] = $eventType;
}
if ($dateFrom) {
    $conditions[] = "event_date >= ?";
    $params[] = $dateFrom;
}
if ($dateTo) {
    $conditions[] = "event_date <= ?";
    $params[] = $dateTo;
}

if ($semester !== null) {
    $conditions[] = "semester = ?";
    $params[] = $semester;
}
if ($year !== null) {
    $conditions[] = "year = ?";
    $params[] = $year;
}

$sql = "SELECT id, unit_code, title, event_type, event_date, year, posted_by, posted_by_role, semester 
        FROM calendar_events";

if ($conditions) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY event_date ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($events);
} catch (Exception $e) {
    echo json_encode(["error" => true, "message" => $e->getMessage()]);
}
exit;
