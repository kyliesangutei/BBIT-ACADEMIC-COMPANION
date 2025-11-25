<?php
require 'db.php';
session_start();
header('Content-Type: application/json');

ini_set('display_errors', 1);
error_reporting(E_ALL);

$type = $_GET['type'] ?? '';
$reg_number = $_SESSION['reg_number'] ?? null;

if (!$reg_number) {
    echo json_encode(['error' => '❌ Session expired. Please log in again.']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT academic_year, semester FROM students WHERE reg_number = ?");
    $stmt->execute([$reg_number]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        echo json_encode(['error' => '❌ Student record not found.']);
        exit;
    }

    $studentYear = $student['academic_year'];
    $studentSemester = $student['semester'];
    error_log("📚 Fetching materials for reg: $reg_number, year: $studentYear, semester: $studentSemester");
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Student lookup error: ' . $e->getMessage()]);
    exit;
}

if ($type === 'materials') {
    $unit = $_GET['unit'] ?? '';
    $lecturer = $_GET['lecturer'] ?? '';
    $search = $_GET['search'] ?? '';
    $filetype = $_GET['filetype'] ?? '';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    $rating = $_GET['rating'] ?? '';

    error_log("🔍 Filters: unit=$unit, lecturer=$lecturer, filetype=$filetype, rating=$rating");

    $query = "
        SELECT m.id, m.unit_code, m.unit_name, m.lecturer, m.year, m.semester, m.file_path, 
               m.uploaded_at, m.downloads,
               (SELECT ROUND(AVG(r.rating),1) FROM ratings r WHERE r.material_id = m.id) AS avg_rating,
               (SELECT COUNT(*) FROM ratings r WHERE r.material_id = m.id) AS rating_count,
               (SELECT rating FROM ratings r WHERE r.material_id = m.id AND r.reg_number = ?) AS your_rating
        FROM materials m
        WHERE m.year = ?
          AND m.semester = ?
          AND (
                (m.posted_by_role IN ('admin','lecturer'))
                OR (m.posted_by_role = 'student' AND m.status = 'approved')
              )
    ";

    $params = [$reg_number, $studentYear, $studentSemester];

    if ($unit !== '') {
        $query .= " AND m.unit_code = ?";
        $params[] = $unit;
    }
    if ($lecturer !== '') {
        $query .= " AND m.lecturer = ?";
        $params[] = $lecturer;
    }
    if ($search !== '') {
        $query .= " AND (
            m.unit_code LIKE ? OR
            m.unit_name LIKE ? OR
            m.lecturer LIKE ? OR
            m.file_path LIKE ?
        )";
        $like = "%$search%";
        $params = array_merge($params, [$like, $like, $like, $like]);
    }
    if ($filetype !== '') {
        $query .= " AND m.file_path LIKE ?";
        $params[] = "%.{$filetype}";
    }
    if ($date_from !== '') {
        $query .= " AND m.uploaded_at >= ?";
        $params[] = $date_from;
    }
    if ($date_to !== '') {
        $query .= " AND m.uploaded_at <= ?";
        $params[] = $date_to;
    }
    if ($rating !== '') {
        $query .= " AND (
            SELECT ROUND(AVG(r.rating),1) FROM ratings r WHERE r.material_id = m.id
        ) >= ?";
        $params[] = $rating;
    }

    $query .= " ORDER BY m.uploaded_at DESC";

    try {
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(empty($materials)
            ? ['message' => 'No materials found for your current semester.']
            : $materials);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

if ($type === 'recommendations') {
    $query = "
        SELECT m.id, m.unit_code, m.unit_name, m.lecturer, m.year, m.semester, m.file_path, 
               m.uploaded_at, m.downloads,
               IFNULL(m.avg_rating, 0) AS avg_rating
        FROM materials m
        WHERE m.year = ? 
          AND m.semester = ? 
          AND (
                (m.posted_by_role IN ('admin','lecturer'))
                OR (m.posted_by_role = 'student' AND m.status = 'approved')
              )
        ORDER BY avg_rating DESC, downloads DESC
        LIMIT 10
    ";

    try {
        $stmt = $conn->prepare($query);
        $stmt->execute([$studentYear, $studentSemester]);
        $recommendations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($recommendations);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Recommendation error: ' . $e->getMessage()]);
        exit;
    }
}

if ($type === 'filters') {
    $year = $_GET['year'] ?? null;
    $semester = $_GET['semester'] ?? null;

    if (!$year || !$semester || !is_numeric($year) || !in_array((int) $semester, [1, 2])) {
        echo json_encode(['error' => '❌ Invalid year or semester']);
        exit;
    }

    error_log("🎯 Filter request for year=$year, semester=$semester");

    try {
        $stmt = $conn->prepare("
            SELECT DISTINCT unit_code 
            FROM materials 
            WHERE year = ? 
              AND semester = ? 
              AND (
                    (posted_by_role IN ('admin','lecturer'))
                    OR (posted_by_role = 'student' AND status = 'approved')
                  )
        ");
        $stmt->execute([$year, $semester]);
        $units = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $stmt = $conn->prepare("
            SELECT DISTINCT lecturer 
            FROM materials 
            WHERE year = ? 
              AND semester = ? 
              AND (
                    (posted_by_role IN ('admin','lecturer'))
                    OR (posted_by_role = 'student' AND status = 'approved')
                  )
        ");
        $stmt->execute([$year, $semester]);
        $lecturers = $stmt->fetchAll(PDO::FETCH_COLUMN);

        echo json_encode([
            'units' => $units,
            'lecturers' => $lecturers
        ]);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Filter error: ' . $e->getMessage()]);
        exit;
    }
}
