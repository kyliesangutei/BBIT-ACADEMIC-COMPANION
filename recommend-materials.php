<?php
require 'db.php';

header('Content-Type: application/json');

$unit = isset($_GET['unit']) ? trim($_GET['unit']) : '';
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 5;

if (!$conn) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed."]);
    exit;
}
$sql = "SELECT id, unit_code, unit_name, lecturer, year, downloads,
               IFNULL(avg_rating, 0) AS avg_rating
        FROM materials
        WHERE (? = '' OR unit_code LIKE ?)
        ORDER BY avg_rating DESC, downloads DESC
        LIMIT ?";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(["error" => "Query preparation failed."]);
    exit;
}

$unitLike = "%$unit%";
$stmt->bind_param("ssi", $unit, $unitLike, $limit);
$stmt->execute();

$result = $stmt->get_result();
$materials = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode($materials);
?>