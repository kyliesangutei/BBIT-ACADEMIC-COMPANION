<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: index.php");
  exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['material'])) {
  $unit_code = $_POST['unit_code'];
  $lecturer = $_POST['lecturer'];
  $year = $_POST['year'];
  $file = $_FILES['material'];

  $allowed_extensions = ['pdf', 'docx', 'pptx', 'xlsx'];
  $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
  if (!in_array($ext, $allowed_extensions)) {
    header("Location: admin-dashboard.php?error=invalid_type");
    exit();

  }

  if ($file['size'] > 10 * 1024 * 1024) {
    echo "<script>alert('❌ File too large. Max 10MB allowed.');</script>";
    exit();
  }

  $target_dir = "uploads/";
  if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
  }

  $filename = time() . "_" . basename($file["name"]);
  $target_file = $target_dir . $filename;

  if (move_uploaded_file($file["tmp_name"], $target_file)) {
    $conn = new mysqli("localhost", "root", "", "patanotes");
    if ($conn->connect_error) {
      die("Database connection failed: " . $conn->connect_error);
    }

    $stmt = $conn->prepare("INSERT INTO materials (unit_code, lecturer, year, file_path) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssis", $unit_code, $lecturer, $year, $target_file);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    header("Location: admin-dashboard.php?upload=success");
    exit();
  } else {
    header("Location: admin-dashboard.php?error=invalid_type");
    exit();

  }
}
$conn = new mysqli("localhost", "root", "", "patanotes");

$totalQuery = $conn->query("SELECT COUNT(*) AS total FROM materials");
$total = $totalQuery->fetch_assoc()['total'];

$unitQuery = $conn->query("SELECT unit_code, COUNT(*) AS count FROM materials GROUP BY unit_code");
$unitStats = [];
while ($row = $unitQuery->fetch_assoc()) {
  $unitStats[] = "{$row['unit_code']}: {$row['count']}";
}

$yearQuery = $conn->query("SELECT year, COUNT(*) AS count FROM materials GROUP BY year");
$yearStats = [];
while ($row = $yearQuery->fetch_assoc()) {
  $yearStats[] = "Year {$row['year']}: {$row['count']}";
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap">
  <style>
    :root {
      --primary: #e46033;
      --dark: #2c3e50;
      --light: #f4f4f4;
      --accent: #d35400;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Poppins', sans-serif;
      background: var(--light);
      color: #333;
    }

    .dashboard {
      display: flex;
      width: 100%;
      min-height: 100vh;
    }

    .sidebar {
      width: 260px;
      background: var(--dark);
      color: white;
      padding: 2rem 1.5rem;
      position: fixed;
      top: 0;
      left: 0;
      bottom: 0;
      height: 100vh;
    }

    .sidebar h2 {
      font-size: 1.5rem;
      margin-bottom: 2rem;
    }

    .sidebar ul {
      list-style: none;
      padding-left: 0;
    }

    .sidebar li {
      margin: 1rem 0;
      cursor: pointer;
      padding: 0.5rem;
      border-radius: 6px;
      transition: background 0.3s;
    }

    .sidebar li:hover {
      background: var(--accent);
    }

    .logout {
      margin-top: 2rem;
      display: block;
      color: white;
      text-decoration: underline;
      font-size: 0.9rem;
    }

    .content {
      margin-left: 260px;
      flex: 1;
      padding: 2rem 3rem;
      background: var(--dark);
      min-height: 100vh;
      border-left: 1px solid #ddd;
    }

    .section {
      display: none;
      background: var(--dark);
      padding: 2rem;
      border-radius: 8px;
      border: 1px solid #ddd;
    }

    .section.active {
      display: block;
    }

    h2 {
      margin-bottom: 1rem;
      color: var(--primary);
      font-size: 2rem;
    }

    .form-wrapper {
      max-width: 600px;
      margin: 0 auto;
    }

    .input-box {
      margin-bottom: 1rem;
    }

    .input-box input,
    .input-box select {
      width: 100%;
      padding: 0.6rem;
      border: 1px solid #bbb;
      border-radius: 4px;
      font-size: 1rem;
      background: #fff;
      color: #333;
    }

    .btn {
      background: var(--primary);
      color: white;
      padding: 0.6rem 1.2rem;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-weight: 600;
    }

    .btn:hover {
      background: var(--accent);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 1rem;
      color: white;
    }

    th,
    td {
      border: 1px solid #ccc;
      padding: 0.5rem;
      text-align: left;
    }

    th {
      background: #34495e;
    }

    .footer {
      text-align: center;
      font-size: 0.9rem;
      color: #aaa;
      margin-top: 2rem;
    }

    .fixed-toast {
      position: fixed;
      top: 1rem;
      right: 1rem;
      z-index: 9999;
      min-width: 250px;
      max-width: 400px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .feedback {
      font-weight: bold;
      font-size: 1rem;
      border-radius: 6px;
      padding: 1rem;
      opacity: 1;
      transition: opacity 0.5s ease;
    }

    .feedback.success {
      background-color: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }

    .feedback.error {
      background-color: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }

    .hidden {
      display: none;
    }

    .stats-panel {
      background-color: #f0f4f8;
      padding: 1rem;
      border-radius: 8px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
      margin-bottom: 2rem;
      font-size: 0.95rem;
      color: #333;
    }

    .stats-panel h3 {
      margin-bottom: 0.75rem;
      color: #2e7d32;
    }

    .user-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 1rem;
    }

    .user-table th,
    .user-table td {
      padding: 0.75rem;
      border: 1px solid #ccc;
      text-align: left;
    }

    .user-table th {
      background-color: #301111ff;
    }

    .filter-form {
      margin-bottom: 1rem;
    }

    #roleFilter {
      padding: 0.5rem;
      border-radius: 6px;
      border: 1px solid #ccc;
      background-color: #fff;
      font-size: 1rem;
      color: #000;
    }

    label[for="roleFilter"] {
      color: #e46033;
      font-weight: bold;
    }

    .calendar-label {
      display: block;
      margin-bottom: 1rem;
      font-weight: bold;
      color: #e46033;
      font-size: 1rem;
    }

    .calendar-entry {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #f9f9f9;
      border-left: 4px solid #007bff;
      padding: 0.5rem 1rem;
      border-radius: 6px;
      font-size: 0.95rem;
      transition: background 0.3s ease;
      margin-bottom: 0.5rem;
    }

    .calendar-entry:hover {
      background: #eef6ff;
    }

    .calendar-entry .title {
      font-weight: 600;
      color: #333;
    }

    .calendar-entry .date {
      font-style: italic;
      color: #555;
    }

    .calendar-month {
      margin-top: 2rem;
      font-size: 1.1rem;
      font-weight: bold;
      color: #333;
      border-bottom: 1px solid #ccc;
      padding-bottom: 0.3rem;
    }

    .calendar-month-list {
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
      margin-top: 0.5rem;
    }

    #topUnitsList,
    #topStudentsList,
    #uploadTrendsList {
      list-style: none;
      padding: 0;
      margin-top: 1rem;
    }

    #topUnitsList li {
      background: linear-gradient(to right, #f0f4ff, #e6ecff);
      border-left: 4px solid #4b6cb7;
    }

    #topStudentsList li {
      background: linear-gradient(to right, #fff0f0, #ffe6e6);
      border-left: 4px solid #c0392b;
    }

    #uploadTrendsList li {
      background: linear-gradient(to right, #f0fff4, #e6ffee);
      border-left: 4px solid #27ae60;
    }

    #topUnitsList li,
    #topStudentsList li,
    #uploadTrendsList li {
      padding: 10px 15px;
      margin-bottom: 8px;
      font-size: 1rem;
      font-weight: 500;
      color: #2c3e50;
      border-radius: 6px;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
      transition: transform 0.2s ease;
    }

    #topUnitsList li:hover,
    #topStudentsList li:hover,
    #uploadTrendsList li:hover {
      transform: scale(1.02);
    }

    .calendar-entry {
      padding: 0.75rem;
      margin-bottom: 0.5rem;
      border: 1px solid #ddd;
      border-radius: 6px;
      background-color: #f9f9f9;
    }

    .event-block {
      line-height: 1.6;
      position: relative;
    }

    .urgency {
      display: inline-block;
      margin-left: 0.5rem;
      padding: 2px 8px;
      border-radius: 4px;
      font-size: 0.85rem;
      font-weight: bold;
      color: #fff;
    }

    .urgency.Today {
      background-color: #28a745;
    }

    .urgency.Tomorrow {
      background-color: #ffc107;
      color: #000;
    }

    .urgency.Soon {
      background-color: #17a2b8;
    }

    .feedback {
      transition: opacity 0.6s ease;
    }

    .feedback.hidden {
      opacity: 0;
    }

    .section {
      margin-bottom: 2rem;
    }

    .calendar-events {
      margin-top: 1rem;
      padding: 0.5rem;
    }

    .calendar-entry {
      padding: 0.75rem;
      margin-bottom: 0.5rem;
      border: 1px solid #ddd;
      border-radius: 6px;
      background-color: #f9f9f9;
    }

    .event-block {
      line-height: 1.6;
    }

    .urgency {
      display: inline-block;
      margin-left: 0.5rem;
      padding: 2px 8px;
      border-radius: 4px;
      font-size: 0.85rem;
      font-weight: bold;
      color: #fff;
    }

    .urgency.Today {
      background-color: #28a745;
    }

    .urgency.Tomorrow {
      background-color: #ffc107;
      color: #000;
    }

    .urgency.Soon {
      background-color: #17a2b8;
    }

    .urgency.Upcoming {
      background-color: #6c757d;
    }

    .urgency.Past {
      background-color: #dc3545;
    }

    .calendar-sync {
      display: inline-block;
      margin-top: 0.5rem;
      padding: 4px 10px;
      background-color: #4285f4;
      color: #fff;
      border-radius: 4px;
      text-decoration: none;
      font-size: 0.85rem;
    }

    .calendar-sync:hover {
      background-color: #3367d6;
    }

    .section {
      display: none;
    }

    .section.active {
      display: block;
    }

    .calendar-list {
      margin-top: 1rem;
      padding: 0.5rem;
    }

    .calendar-entry {
      padding: 0.75rem;
      margin-bottom: 0.5rem;
      border: 1px solid #ddd;
      border-radius: 6px;
      background-color: #f9f9f9;
    }

    .input-box label {
      font-size: 1rem;
      font-weight: 600;
      color: #ffffffff;
      display: block;
      margin-bottom: 0.25rem;
    }

    #moderationSection.section {
      margin: 2rem 0;
      padding: 1.5rem;
      background: #1e2a38;
      border: 1px solid #444;
      border-radius: 10px;
      max-width: 800px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
      color: #f1f1f1;
    }

    #moderationSection h2 {
      margin-bottom: 1rem;
      font-size: 1.4rem;
      color: #00aaff;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      border-bottom: 2px solid #00aaff;
      padding-bottom: 0.5rem;
    }

    #pendingList {
      list-style: none;
      padding: 0;
      margin: 0;
      display: flex;
      flex-direction: column;
      gap: 0.8rem;
    }

    #pendingList li {
      background: #2c2f33;
      border: 1px solid #555;
      border-radius: 6px;
      padding: 0.8rem 1rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      transition: box-shadow 0.3s ease, transform 0.2s ease;
    }

    #pendingList li:hover {
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
      transform: translateY(-2px);
    }

    #pendingList .file-info {
      font-size: 0.95rem;
      color: #f1f1f1;
    }

    #pendingList .actions a {
      display: inline-block;
      margin-left: 0.5rem;
      padding: 0.4rem 0.8rem;
      border-radius: 4px;
      text-decoration: none;
      font-size: 0.85rem;
      font-weight: 500;
      transition: background 0.3s ease;
    }

    #pendingList .actions .approve {
      background: #28a745;
      color: #fff;
    }

    #pendingList .actions .approve:hover {
      background: #218838;
    }

    #pendingList .actions .reject {
      background: #dc3545;
      color: #fff;
    }

    #pendingList .actions .reject:hover {
      background: #a71d2a;
    }
  </style>

</head>

<body>

  <?php if (isset($_GET['error']) && $_GET['error'] === 'invalid_type'): ?>
    <script>
      alert('❌ Invalid file type. Only PDF, DOCX, PPTX, XLSX allowed.');
      if (window.history.replaceState) {
        const cleanUrl = window.location.origin + window.location.pathname;
        window.history.replaceState({}, document.title, cleanUrl);
      }
    </script>
  <?php endif; ?>

  <?php if (isset($_GET['error']) && $_GET['error'] === 'file_too_large'): ?>
    <script>
      alert('❌ File too large. Max 10MB allowed.');
      if (window.history.replaceState) {
        const cleanUrl = window.location.origin + window.location.pathname;
        window.history.replaceState({}, document.title, cleanUrl);
      }
    </script>
  <?php endif; ?>

  <div class="dashboard">
    <div class="sidebar">
      <h2>🛠️ Admin Panel</h2>
      <p>Welcome, <strong><?php echo $_SESSION['reg_number']; ?></strong></p>
      <ul>
        <li onclick="showSection('upload')">📤 Upload Materials</li>
        <li onclick="showSection('manage')">📁 Manage Materials</li>
        <li onclick="showSection('users')">👥 Manage Users</li>
        <li onclick="showSection('calendarSection')">📆 Calendar</li>
        <li onclick="showSection('topUnits')">📚 Top Downloaded Units</li>
        <li onclick="showSection('topStudents')">👥 Most Active Students</li>
        <li onclick="showSection('uploadTrends')">📈 Upload Trends</li>
        <li onclick="showSection('moderationSection')">🛡️ Moderation</li>
      </ul>
      <a href="logout.php" class="logout">Logout</a>
      <div class="footer">© 2025 BBIT Academic Companion</div>
    </div>

    <div class="content">
      <div id="adminDashboard">
        <div id="upload" class="section active">
          <h2>📤 Upload Materials</h2>
          <div class="form-wrapper">

            <div id="uploadMessage" class="feedback success hidden" style="opacity: 1; transition: opacity 0.5s ease;">
              ✅ Material uploaded successfully!
            </div>
            <div id="errorMessage" class="feedback error hidden" style="opacity: 1; transition: opacity 0.5s ease;">
              ❌ Upload failed. Please check your file and inputs.
            </div>

            <form id="uploadForm" action="upload.php" method="POST" enctype="multipart/form-data">
              <div class="input-box">
                <input type="text" name="unit_code" placeholder="Unit Code" required>
              </div>
              <div class="input-box">
                <input type="text" name="unit_name" placeholder="Unit Name (e.g. Database Systems)" required>
              </div>
              <div class="input-box">
                <input type="text" name="lecturer" placeholder="Lecturer Name" required>
              </div>
              <div class="input-box">
                <select name="year" required>
                  <option value="">Select Year</option>
                  <option value="1">Year 1</option>
                  <option value="2">Year 2</option>
                  <option value="3">Year 3</option>
                  <option value="4">Year 4</option>
                </select>
              </div>

              <div class="input-box">
                <select name="semester" required>
                  <option value="">Select Semester</option>
                  <option value="1">Semester 1</option>
                  <option value="2">Semester 2</option>
                </select>
              </div>

              <div class="input-box">
                <input type="file" name="material" accept=".pdf,.doc,.pptx,.xlsx" required>
              </div>
              <button class="btn" type="submit">Upload</button>

              <hr style="margin: 2rem 0; border: none; border-top: 1px solid #ccc;">
              <div class="stats-panel">
                <h3>📊 Upload Stats</h3>
                <p><strong>Total Files:</strong> <?= $total ?></p>
                <p><strong>Files per Unit:</strong><br><?= implode('<br>', $unitStats) ?></p>
                <p><strong>Files per Year:</strong><br><?= implode('<br>', $yearStats) ?></p>
              </div>
            </form>
          </div>
        </div>

        <div id="manage" class="section">
          <h2>📁 Manage Materials</h2>
          <?php
          $conn = new mysqli("localhost", "root", "", "patanotes");
          $result = $conn->query("SELECT * FROM materials ORDER BY id DESC");

          echo "<table>
          <tr>
            <th>Unit Code</th>
            <th>Lecturer</th>
            <th>Year</th>
            <th>File</th>
            <th>Actions</th>
          </tr>";

          while ($row = $result->fetch_assoc()) {
            echo "<tr>
              <td>{$row['unit_code']}</td>
              <td>{$row['lecturer']}</td>
              <td>{$row['year']}</td>
              <td><a href='{$row['file_path']}' target='_blank' style='color:#e46033;'>Download</a></td>
              <td>
                <a href='edit.php?id={$row['id']}' style='margin-right:10px;'>✏️ Edit</a>
                <a href='delete.php?id={$row['id']}' onclick='return confirm(\"Are you sure you want to delete this file?\")'>🗑️ Delete</a>
              </td>
            </tr>";
          }

          echo "</table>";
          $conn->close();
          ?>
        </div>

        <div id="users" class="section">
          <h2>👥 Manage Users</h2>
          <div class="form-wrapper">
            <form method="GET" class="filter-form">
              <label for="roleFilter">Filter by Role:</label>
              <select name="role" id="roleFilter" onchange="this.form.submit()">
                <option value="">All</option>
                <option value="student" <?= ($_GET['role'] ?? '') === 'student' ? 'selected' : '' ?>>Student</option>
                <option value="admin" <?= ($_GET['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="lecturer" <?= ($_GET['role'] ?? '') === 'lecturer' ? 'selected' : '' ?>>Lecturer</option>
              </select>
            </form>

            <?php
            $conn = new mysqli("localhost", "root", "", "patanotes");
            $roleFilter = $_GET['role'] ?? '';
            $sql = "SELECT id, reg_number, email, role FROM users";
            if ($roleFilter) {
              $sql .= " WHERE role = '" . $conn->real_escape_string($roleFilter) . "'";
            }
            $sql .= " ORDER BY id DESC";
            $result = $conn->query($sql);

            echo "<table class='user-table'><tr><th>Reg Number</th><th>Email</th><th>Role</th><th>Actions</th></tr>";
            while ($row = $result->fetch_assoc()) {
              echo "<tr>
                <td>{$row['reg_number']}</td>
                <td>{$row['email']}</td>
                <td>{$row['role']}</td>
                <td>
                  <form method='POST' action='user-action.php' style='display:inline-block'>
                    <input type='hidden' name='user_id' value='{$row['id']}'>
                    <button name='action' value='promote'>Promote</button>
                    <button name='action' value='suspend'>Suspend</button>
                    <button name='action' value='delete' onclick=\"return confirm('Are you sure?')\">Delete</button>
                  </form>
                </td>
              </tr>";
            }
            echo "</table>";
            $conn->close();
            ?>
          </div>
        </div>

        <div id="calendar" class="section">
          <h2>📆 Calendar Integration</h2>
          <p class="calendar-description">
            Add CATs, exams, and sync reminders with Google Calendar.
          </p>
          <div id="calendarDisplay" class="calendar-list"></div>
        </div>

        <div id="calendarSection" class="section animation active">
          <h2>📆 Calendar Integration</h2>

          <div class="form-wrapper">
            <form id="calendarForm" autocomplete="off">
              <div class="input-box">
                <label for="unitCode">Unit Code</label>
                <input type="text" id="unitCode" name="unit_code" placeholder="e.g. BBIT 316" required>
              </div>

              <div class="input-box">
                <label for="eventTitle">Event Title</label>
                <input type="text" id="eventTitle" name="title" placeholder="e.g. CAT 1" required>
              </div>

              <div class="input-box">
                <label for="eventType">Type</label>
                <select id="eventType" name="event_type" required>
                  <option value="">Select Type</option>
                  <option value="CAT">CAT</option>
                  <option value="Exam">Exam</option>
                </select>
              </div>

              <div class="input-box">
                <label for="eventDate">Date</label>
                <input type="date" id="eventDate" name="event_date" required>
              </div>

              <div class="input-box">
                <label for="targetYear">Target Year</label>
                <select id="targetYear" name="year" required>
                  <option value="">Select Year</option>
                  <option value="1">Year 1</option>
                  <option value="2">Year 2</option>
                  <option value="3">Year 3</option>
                  <option value="4">Year 4</option>
                </select>
              </div>

              <div class="input-box">
                <label for="targetSemester">Target Semester</label>
                <select id="targetSemester" name="semester" required>
                  <option value="">Select Semester</option>
                  <option value="1">Semester 1</option>
                  <option value="2">Semester 2</option>
                </select>
              </div>

              <button class="btn" type="submit">📤 Post Event</button>
            </form>

            <div id="calendarPreview" class="calendar-preview hidden">
              <h4>🗓️ Event Date Preview</h4>
              <p id="calendarDateDisplay">Select a date to preview</p>
            </div>

            <div id="calendarUploadFeedback" class="feedback hidden"></div>

            <div id="calendarDisplay" class="calendar-events"></div>
          </div>
        </div>
        <div id="editModal" class="modal hidden">
          <div class="modal-content">
            <h3>Edit Event</h3>
            <form id="editForm">
              <input type="hidden" name="id" id="editId" />

              <label for="editUnit">Unit Code</label>
              <input type="text" name="unit_code" id="editUnit" required />

              <label for="editTitle">Title</label>
              <input type="text" name="title" id="editTitle" required />

              <label for="editType">Type</label>
              <select name="event_type" id="editType" required>
                <option value="CAT">CAT</option>
                <option value="Exam">Exam</option>
                <option value="Deadline">Deadline</option>
              </select>

              <label for="editDate">Date</label>
              <input type="date" name="event_date" id="editDate" required />

              <button type="submit" class="btn">💾 Save Changes</button>
              <button type="button" class="btn cancel-btn" onclick="closeEditModal()">❌ Cancel</button>
            </form>
          </div>
        </div>
      </div>
      <div id="topUnits" class="section animation">
        <h2>📚 Top Downloaded Units</h2>
        <ul id="topUnitsList"></ul>
      </div>

      <div id="topStudents" class="section animation">
        <h2>👥 Most Active Students</h2>
        <ul id="topStudentsList"></ul>
      </div>

      <div id="uploadTrends" class="section animation">
        <h2>📈 Upload Trends by Semester</h2>
        <ul id="uploadTrendsList"></ul>
      </div>
      <div id="moderationSection" class="section">
        <h2>🛡️ Pending Uploads</h2>
        <ul id="pendingList">
          <li>
            <span class="file-info">INTE 313 — Lecture 1.pdf (Uploaded by 10)</span>
            <span class="actions">
              <a href="#" class="approve">✅ Approve</a>
              <a href="#" class="reject" onclick="openRejectModal('INTE 313 — Lecture 1.pdf')">❌ Reject</a>
            </span>
          </li>
        </ul>
      </div>

      <div id="rejectModal" class="modal">
        <div class="modal-content">
          <h3>Reject Upload</h3>
          <p id="fileName"></p>
          <textarea id="rejectReason" placeholder="Enter reason..." rows="4"></textarea>
          <div class="modal-actions">
            <button onclick="submitReject()">Confirm Reject</button>
            <button onclick="closeModal()">Cancel</button>
          </div>
        </div>
      </div>



      <script>
        function showSection(id) {
          console.log("🔍 Trying to show:", id);
          document.querySelectorAll('.section').forEach(sec => {
            sec.classList.remove('active');
            sec.style.display = 'none';
          });

          const target = document.getElementById(id);
          if (target) {
            target.style.display = 'block';
            setTimeout(() => {
              target.classList.add('active');
            }, 50);
          }
        }

        document.addEventListener("DOMContentLoaded", () => {
          function renderCalendar(events) {
            const calendar = document.getElementById("calendarDisplay");
            if (!calendar) return;
            calendar.innerHTML = "";

            events.forEach(ev => {
              const entry = document.createElement("div");
              entry.className = "calendar-entry";

              entry.innerHTML = `
      <div class="event-block">
        <span class="title"><strong>${ev.unit_code}</strong> – ${ev.title} (${ev.event_type})</span><br>
        📅 ${ev.event_date}
        <span class="urgency ${ev.urgency}">${ev.urgency}</span>

        <div class="calendar-actions" style="margin-top: 0.5rem;">
          <button class="edit-btn" data-id="${ev.id}">✏️ Edit</button>
          <button class="delete-btn" data-id="${ev.id}">🗑️ Delete</button>
        </div>
      </div>
    `;

              calendar.appendChild(entry);
            });
          }

          console.log("✅ Script loaded");

          const uploadForm = document.getElementById("uploadForm");
          const fileInput = uploadForm?.querySelector("input[name='material']");
          const uploadMessage = document.getElementById("uploadMessage");
          const errorMessage = document.getElementById("errorMessage");

          if (uploadForm) {
            uploadForm.addEventListener("submit", (e) => {
              e.preventDefault();

              const allowed = ['pdf', 'docx', 'pptx', 'xlsx'];
              const file = fileInput.files[0];

              if (!file) {
                showSection("upload");
                showError("❌ Please select a file.");
                return;
              }

              const ext = file.name.split('.').pop().toLowerCase();
              if (!allowed.includes(ext)) {
                showSection("upload");
                showError("❌ Invalid file type. Only PDF, DOCX, PPTX, XLSX allowed.");
                return;
              }

              const formData = new FormData(uploadForm);

              fetch("upload.php", {
                method: "POST",
                body: formData
              })
                .then(res => res.json())
                .then(data => {
                  showSection("upload");
                  if (data.success) {
                    showSuccess(data.success);
                    uploadForm.reset();
                  } else if (data.error) {
                    showError(data.error);
                  } else {
                    showError("❌ Upload failed. Please try again.");
                  }
                })
                .catch(() => {
                  showSection("upload");
                  showError("❌ Server error. Please try again.");
                });

              function showSuccess(msg) {
                uploadMessage.textContent = msg;
                uploadMessage.classList.remove("hidden");
                uploadMessage.style.opacity = "1";

                setTimeout(() => {
                  uploadMessage.style.opacity = "0";
                  setTimeout(() => {
                    uploadMessage.classList.add("hidden");
                    uploadMessage.style.opacity = "1";
                  }, 600);
                }, 2000);
              }

              function showError(msg) {
                errorMessage.textContent = msg;
                errorMessage.classList.remove("hidden");
                errorMessage.style.opacity = "1";

                setTimeout(() => {
                  errorMessage.style.opacity = "0";
                  setTimeout(() => {
                    errorMessage.classList.add("hidden");
                    errorMessage.style.opacity = "1";
                  }, 600);
                }, 2000);
              }
            });
          }
          const calendarForm = document.getElementById("calendarForm");
          const feedback = document.getElementById("calendarUploadFeedback");
          const calendarDateInput = document.getElementById("eventDate");
          const calendarDateDisplay = document.getElementById("calendarDateDisplay");
          const calendarPreview = document.getElementById("calendarPreview");

          if (calendarDateInput && calendarDateDisplay && calendarPreview) {
            calendarDateInput.addEventListener("change", (e) => {
              const selectedDate = new Date(e.target.value);
              const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
              calendarDateDisplay.textContent = selectedDate.toLocaleDateString(undefined, options);
              calendarPreview.classList.remove("hidden");
            });
          }
          if (calendarForm) {
            calendarForm.addEventListener("submit", async (e) => {
              e.preventDefault();

              const data = new FormData(calendarForm);

              try {
                const res = await fetch("admin-calendar-upload.php", {
                  method: "POST",
                  body: data
                });

                const result = await res.text();
                console.log("✅ Server response:", result);

                showSection("calendarSection");

                if (feedback) {
                  feedback.textContent = result;
                  feedback.classList.remove("hidden");
                  feedback.style.display = "block";
                  feedback.style.backgroundColor = "#d4edda";
                  feedback.style.color = "#155724";
                  feedback.style.border = "1px solid #c3e6cb";
                  feedback.style.padding = "1rem";
                  feedback.style.marginTop = "1rem";
                  feedback.style.borderRadius = "6px";

                  setTimeout(() => {
                    feedback.classList.add("hidden");
                  }, 3000);
                }

                calendarForm.reset();
                calendarDateDisplay.textContent = "Select a date to preview";
                calendarPreview.classList.add("hidden");

              } catch (err) {
                console.error("❌ Submission failed:", err);
                if (feedback) {
                  feedback.textContent = result;
                  feedback.classList.remove("hidden");
                  feedback.style.opacity = "1";
                  feedback.style.transition = "opacity 0.6s ease";
                  feedback.style.display = "block";
                  feedback.style.backgroundColor = result.includes("✅") ? "#d4edda" : "#f8d7da";
                  feedback.style.color = result.includes("✅") ? "#155724" : "#721c24";
                  feedback.style.border = result.includes("✅") ? "1px solid #c3e6cb" : "1px solid #f5c6cb";
                  feedback.style.padding = "1rem";
                  feedback.style.marginTop = "1rem";
                  feedback.style.borderRadius = "6px";

                  setTimeout(() => {
                    feedback.style.opacity = "0";
                    setTimeout(() => {
                      feedback.classList.add("hidden");
                      feedback.style.opacity = "1";
                    }, 600);
                  }, 3000);
                }

              }
            });
          }

          fetch("get-events.php")
            .then(res => res.json())
            .then(events => {
              const calendar = document.getElementById("calendarDisplay");
              if (!calendar) return;
              calendar.innerHTML = "";

              events.forEach(ev => {
                const entry = document.createElement("div");
                entry.className = "calendar-entry";

                entry.innerHTML = `
        <div class="event-block">
          <span class="title"><strong>${ev.unit_code}</strong> – ${ev.title} (${ev.event_type})</span><br>
          📅 ${ev.event_date}
          <span class="urgency ${ev.urgency}">${ev.urgency}</span>

          <div class="calendar-actions" style="margin-top: 0.5rem;">
            <button class="edit-btn" data-id="${ev.id}">✏️ Edit</button>
            <button class="delete-btn" data-id="${ev.id}">🗑️ Delete</button>
          </div>
        </div>
      `;

                calendar.appendChild(entry);
              });

              document.querySelectorAll(".delete-btn").forEach(btn => {
                btn.addEventListener("click", async () => {
                  const id = btn.dataset.id;
                  if (!confirm("Are you sure you want to delete this event?")) return;

                  const res = await fetch("admin-calendar-delete.php?id=" + id, { method: "POST" });
                  const result = await res.text();
                  alert(result);
                  location.reload();
                });
              });

              document.querySelectorAll(".edit-btn").forEach(btn => {
                btn.addEventListener("click", () => {
                  const id = btn.dataset.id;
                  alert("Edit logic for event ID " + id + " coming soon!");
                });
              });
            })
            .catch(err => {
              console.error("❌ Failed to load events:", err);
            });

          Promise.all([
            fetch("admin-top-units.php").then(res => res.json()),
            fetch("admin-top-students.php").then(res => res.json()),
            fetch("admin-upload-trends.php").then(res => res.json())
          ]).then(([topUnits, topStudents, uploadTrends]) => {
            document.getElementById("topUnitsList").innerHTML = topUnits.map(u => `<li><strong>${u.unit_code}</strong> — ${u.total_downloads} downloads</li>`).join('');
            document.getElementById("topStudentsList").innerHTML = topStudents.map(s => `<li><strong>${s.reg_number}</strong> — ${s.total_downloads} downloads</li>`).join('');
            document.getElementById("uploadTrendsList").innerHTML = uploadTrends.map(t => `<li><strong>Year ${t.year}</strong> — ${t.total_uploads} uploads</li>`).join('');
          });
        });
        fetch("admin-pending.php")
          .then(res => res.json())
          .then(pending => {
            document.getElementById("pendingList").innerHTML = pending.map(p =>
              `<li>
        ${p.unit_code} — ${p.file_path} (Uploaded by ${p.posted_by})
        <button onclick="approve(${p.id})">Approve</button>
        <button onclick="reject(${p.id})">Reject</button>
      </li>`
            ).join("");
          });

        // Load pending uploads
        fetch("admin-pending.php")
          .then(res => res.json())
          .then(pending => {
            document.getElementById("pendingList").innerHTML = pending.map(p =>
              `<li id="upload-${p.id}">
        ${p.unit_code} — ${p.file_path} (Uploaded by ${p.posted_by})
        <button onclick="approve(${p.id})">Approve</button>
        <button onclick="reject(${p.id})">Reject</button>
      </li>`
            ).join("");
          })
          .catch(err => {
            console.error("❌ Failed to load pending uploads:", err);
          });

        // Approve action
        async function approve(id) {
          try {
            const res = await fetch("approve.php", {
              method: "POST",
              headers: { "Content-Type": "application/x-www-form-urlencoded" },
              body: new URLSearchParams({ id })
            });
            const data = await res.json();

            if (data.success) {
              document.getElementById(`upload-${id}`).remove();
              alert("✅ Upload approved!");
            } else {
              alert("❌ Failed to approve: " + (data.error || "Unknown error"));
            }
          } catch (err) {
            console.error("Approve error:", err);
            alert("❌ Network error while approving.");
          }
        }
        async function reject(id) {
          try {
            const reason = prompt("Please enter a reason for rejection:");
            if (!reason || reason.trim() === "") {
              alert("❌ Please provide a reason.");
              return;
            }

            const res = await fetch("reject.php", {
              method: "POST",
              headers: { "Content-Type": "application/x-www-form-urlencoded" },
              body: new URLSearchParams({ id, reason })
            });

            const data = await res.json();

            if (data.success) {
              document.getElementById(`upload-${id}`).remove();
              alert(`❌ Upload rejected!\nID: ${id}\nReason: ${reason}`);
            } else {
              alert("❌ Failed to reject: " + (data.error || "Unknown error"));
            }
          } catch (err) {
            console.error("Reject error:", err);
            alert("❌ Network error while rejecting.");
          }
        }

        async function getRecommendations(type, query) {
          const res = await fetch(`recommendations.php?type=${type}&q=${encodeURIComponent(query)}`);
          const items = await res.json();

          document.getElementById("recommendationsList").innerHTML = items.map(item =>
            `<li>${item.unit_code} – ${item.unit_name} (${item.lecturer}) [Year ${item.year}, Semester ${item.semester}]</li>`
          ).join("");
        }
        function openRejectModal(fileName) {
          document.getElementById("fileName").textContent = fileName;
          document.getElementById("rejectModal").style.display = "flex";
        }

        function closeModal() {
          document.getElementById("rejectModal").style.display = "none";
        }

        function submitReject() {
          const reason = document.getElementById("rejectReason").value;
          const fileName = document.getElementById("fileName").textContent;

          if (reason.trim() === "") {
            alert("Please provide a reason.");
            return;
          }

          fetch("moderation.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: `action=reject&file=${encodeURIComponent(fileName)}&reason=${encodeURIComponent(reason)}`
          })
            .then(res => res.json())
            .then(data => {
              if (data.success) {
                alert(`❌ Upload rejected!\nFile: ${fileName}\nReason: ${reason}`);
                closeModal();
              } else {
                alert("Failed to reject file.");
              }
            })
            .catch(err => {
              console.error("Reject error:", err);
              alert("Error rejecting file.");
            });
        }
      </script>
</body>

</html>