$year = $_GET['year'] ?? '';
$sql = "SELECT * FROM calendar_events WHERE year = '$year' ORDER BY event_date ASC";