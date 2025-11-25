<?php
session_start();
header("Content-Type: application/json");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit();
}

$conn = new mysqli("localhost", "root", "", "patanotes");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit();
}

$title = trim($_POST['event'] ?? '');
$date = $_POST['date'] ?? '';

if (!$title || !$date) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Title and date are required"]);
    exit();
}

$stmt = $conn->prepare("INSERT INTO events (user_id, title, event_date) VALUES (?, ?, ?)");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Prepare failed: " . $conn->error]);
    exit();
}

$stmt->bind_param("iss", $_SESSION['user_id'], $title, $date);
$success = $stmt->execute();

if (!$success) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Execute failed: " . $stmt->error]);
    $stmt->close();
    $conn->close();
    exit();
}

$stmt->close();
$conn->close();

echo json_encode(["status" => "success", "message" => "Event added successfully"]);
?>