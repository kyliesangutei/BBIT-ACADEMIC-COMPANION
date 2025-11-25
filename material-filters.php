<?php
require 'db.php';
session_start();
header('Content-Type: application/json');
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

$reg_number = $_SESSION['reg_number'] ?? null;

if (!$reg_number) {
    echo json_encode(['error' => '❌ Session expired. Please log in again.']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT year, semester FROM students WHERE reg_number = ?");
    $stmt->execute([$reg_number]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        echo json_encode(['error' => '❌ Student record not found.']);
        exit;
    }

    $year = $student['year'];
    $semester = $student['semester'];

    $stmt = $conn->prepare("
        SELECT DISTINCT unit_name
        FROM materials
        WHERE year = ? AND semester = ? AND posted_by_role IN ('admin', 'lecturer')
        ORDER BY unit_name ASC
    ");
    $stmt->execute([$year, $semester]);
    $units = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = $conn->prepare("
        SELECT DISTINCT lecturer
        FROM materials
        WHERE year = ? AND semester = ? AND posted_by_role IN ('admin', 'lecturer')
        ORDER BY lecturer ASC
    ");
    $stmt->execute([$year, $semester]);
    $lecturers = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode([
        'units' => $units,
        'lecturers' => $lecturers
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => '❌ Database error: ' . $e->getMessage()]);
}
