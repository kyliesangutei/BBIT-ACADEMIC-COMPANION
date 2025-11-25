<?php
ob_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require "db.php";

if (!isset($_SESSION['reg_number'])) {
    $_SESSION['reg_number'] = 'P123456';
    $_SESSION['year'] = 3;
    $_SESSION['semester'] = 2;
    error_log("⚠️ Simulated login for testing.");
}

if (!isset($_SESSION["reg_number"])) {
    http_response_code(403);
    header("Content-Type: application/json");
    echo json_encode(["error" => "Not authenticated"]);
    exit;
}

$unit = $_GET["unit"] ?? "";
$year = $_SESSION["year"] ?? null;
$semester = $_SESSION["semester"] ?? null;

if (!$year || !is_numeric($year) || !$semester || !in_array($semester, [1, 2])) {
    http_response_code(400);
    header("Content-Type: application/json");
    echo json_encode(["error" => "Missing or invalid session year or semester"]);
    exit;
}

try {
    $sql = "
        SELECT id, unit_code, title, event_type, event_date 
        FROM calendar_events 
        WHERE year = :year AND semester = :semester 
        AND (:unit = '' OR unit_code = :unit_code)
        ORDER BY event_date ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':year' => $year,
        ':semester' => $semester,
        ':unit' => $unit,
        ':unit_code' => $unit
    ]);

    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header("Content-Type: application/json");
    echo json_encode($events);
    exit;

} catch (PDOException $e) {
    error_log("❌ PDO error: " . $e->getMessage());
    http_response_code(500);
    header("Content-Type: application/json");
    echo json_encode(["error" => "Database query failed"]);
    exit;
}
