<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

$type = $_GET['type'] ?? '';

if ($type === 'add') {
    $materialId = $_POST['material_id'] ?? null;
    $comment = $_POST['comment'] ?? null;
    $reg_number = $_SESSION['reg_number'] ?? null;

    if (!$materialId || !$comment || !$reg_number) {
        echo json_encode(['error' => 'Missing data']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO comments (material_id, reg_number, comment) VALUES (?, ?, ?)");
    $stmt->execute([$materialId, $reg_number, $comment]);

    echo json_encode(['success' => true, 'message' => 'Comment added']);
    exit;
}

if ($type === 'list') {
    $materialId = $_GET['material_id'] ?? null;
    if (!$materialId) {
        echo json_encode(['error' => 'Missing material ID']);
        exit;
    }

    $stmt = $conn->prepare("SELECT reg_number, comment, created_at FROM comments WHERE material_id = ? ORDER BY created_at DESC");
    $stmt->execute([$materialId]);
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($comments);
    exit;
}
