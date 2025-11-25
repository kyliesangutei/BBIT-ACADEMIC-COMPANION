<?php
require 'db.php';
session_start();

$id = $_GET['id'] ?? '';
$source = $_GET['source'] ?? 'dashboard';
$reg = $_SESSION['reg_number'] ?? 'guest';

if (!is_numeric($id)) {
    die("Invalid request.");
}

$stmt = $conn->prepare("SELECT file_path FROM materials WHERE id = ?");
$stmt->execute([$id]);
$material = $stmt->fetch(PDO::FETCH_ASSOC);

if ($material) {
    $update = $conn->prepare("UPDATE materials SET downloads = downloads + 1 WHERE id = ?");
    $update->execute([$id]);

    $log = $conn->prepare("INSERT INTO downloads_log (material_id, reg_number, source) VALUES (?, ?, ?)");
    $log->execute([$id, $reg, $source]);

    header("Location: " . $material['file_path']);
    exit;
} else {
    die("File not found.");
}
?>