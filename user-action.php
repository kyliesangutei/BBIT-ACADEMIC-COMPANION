<?php
session_start();
header("Content-Type: application/json");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Unauthorized access"]);
    exit();
}

$conn = new mysqli("localhost", "root", "", "patanotes");

$user_id = intval($_POST['user_id'] ?? 0);
$action = $_POST['action'] ?? '';

if (!$user_id || !in_array($action, ['promote', 'suspend', 'delete'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit();
}

if ($action === 'delete' && $user_id === $_SESSION['user_id']) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "You cannot delete your own account"]);
    exit();
}

$success = false;
$message = "";

switch ($action) {
    case 'promote':
        $stmt = $conn->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $success = $stmt->execute();
        $stmt->close();
        $message = "User promoted to admin";
        break;

    case 'suspend':
        $stmt = $conn->prepare("UPDATE users SET role = 'suspended' WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $success = $stmt->execute();
        $stmt->close();
        $message = "User suspended";
        break;

    case 'delete':
        $admin_id = $_SESSION['user_id'];
        $log = $conn->prepare("INSERT INTO user_logs (admin_id, target_user_id, action, timestamp) VALUES (?, ?, ?, NOW())");
        $log->bind_param("iis", $admin_id, $user_id, $action);
        $log->execute();
        $log->close();

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $success = $stmt->execute();
        $stmt->close();
        $message = "User deleted";
        break;

}

if ($success) {
    $admin_id = $_SESSION['user_id'];
    $log = $conn->prepare("INSERT INTO user_logs (admin_id, target_user_id, action, timestamp) VALUES (?, ?, ?, NOW())");
    $log->bind_param("iis", $admin_id, $user_id, $action);
    $log->execute();
    $log->close();
}

$conn->close();

if ($success) {
    echo json_encode(["status" => "success", "message" => $message]);
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Action failed"]);
}
?>