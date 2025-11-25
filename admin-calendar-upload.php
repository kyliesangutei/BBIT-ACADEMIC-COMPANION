<?php
require "db.php";
session_start();

file_put_contents("debug.txt", print_r($_POST, true));

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Content-Type: text/plain");
    echo "❌ Invalid request method.";
    exit;
}

$unit = trim($_POST["unit_code"] ?? "");
$title = trim($_POST["title"] ?? "");
$type = $_POST["event_type"] ?? "";
$date = $_POST["event_date"] ?? "";
$year = $_POST["year"] ?? "";
$semester = $_POST["semester"] ?? "";
$posted_by = $_SESSION["admin_id"] ?? "admin";
$role = "admin";

if (!$unit || !$title || !$type || !$date || !$year || !$semester) {
    header("Content-Type: text/plain");
    echo "❌ Missing required fields.";
    exit;
}

$conn = new mysqli("localhost", "root", "", "patanotes");
if ($conn->connect_error) {
    header("Content-Type: text/plain");
    echo "❌ Database connection failed: " . $conn->connect_error;
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO calendar_events 
    (unit_code, title, event_type, event_date, year, posted_by, posted_by_role, semester) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");

if (!$stmt) {
    header("Content-Type: text/plain");
    echo "❌ SQL error: " . $conn->error;
    exit;
}

$stmt->bind_param("ssssisss", $unit, $title, $type, $date, $year, $posted_by, $role, $semester);
$stmt->execute();

header("Content-Type: text/plain");
if ($stmt->affected_rows > 0) {
    echo "✅ Event posted successfully";
} else {
    echo "❌ Failed to post event.";
}

$stmt->close();
$conn->close();
?>Z