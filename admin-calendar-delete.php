<?php
require "db.php";
session_start();

$id = $_GET["id"] ?? "";
if (!$id || !is_numeric($id)) {
    echo "❌ Invalid event ID.";
    exit;
}

$stmt = $conn->prepare("DELETE FROM calendar_events WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo "✅ Event deleted.";
} else {
    echo "❌ Failed to delete event.";
}
?>