<?php
require 'db.php';

$type = $_GET['type'] ?? '';
$term = $_GET['term'] ?? '';

if (!$type || !$term) {
    echo json_encode([]);
    exit();
}

$conn = new PDO("mysql:host=localhost;dbname=patanotes", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if ($type === 'unit') {
    $stmt = $conn->prepare("SELECT DISTINCT unit_name FROM materials WHERE unit_name LIKE ? ORDER BY unit_name ASC LIMIT 10");
} elseif ($type === 'lecturer') {
    $stmt = $conn->prepare("SELECT DISTINCT lecturer FROM materials WHERE lecturer LIKE ? ORDER BY lecturer ASC LIMIT 10");
} else {
    echo json_encode([]);
    exit();
}

$stmt->execute(["%$term%"]);
$results = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode($results);
