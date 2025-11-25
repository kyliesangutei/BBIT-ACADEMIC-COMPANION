<?php
session_start();
$year = $_SESSION['year'] ?? null;
require 'db.php';
if (!isset($_SESSION['reg_number']) || stripos($_SESSION['reg_number'], 'BBIT/') !== 0) {
    header("Location: index.php");
    exit();
}

$year = $_SESSION['year'] ?? null;
$semester = $_SESSION['semester'] ?? null;

if (!$year || !$semester) {
    echo "<p style='color: red;'>Session data missing. Please log in again.</p>";
    exit();
}

if (isset($_GET['type']) && $_GET['type'] === 'rating' && isset($_GET['id'])) {
    header('Content-Type: application/json');
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

    $material_id = $_GET['id'];
    $reg_number = $_SESSION['reg_number'] ?? null;

    if (!$reg_number) {
        echo json_encode([
            'avg_rating' => 0,
            'rating_count' => 0,
            'your_rating' => null,
            'message' => '❌ Session missing'
        ]);
        exit;
    }

    try {
        $stmt = $conn->prepare("SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS rating_count FROM ratings WHERE material_id = ?");
        $stmt->execute([$material_id]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        $userStmt = $conn->prepare("SELECT rating FROM ratings WHERE material_id = ? AND reg_number = ?");
        $userStmt->execute([$material_id, $reg_number]);
        $userRating = $userStmt->fetchColumn();

        echo json_encode([
            'avg_rating' => $stats['avg_rating'] ?? 0,
            'rating_count' => $stats['rating_count'] ?? 0,
            'your_rating' => $userRating ?? null
        ]);
    } catch (PDOException $e) {
        error_log("Rating fetch error: " . $e->getMessage());
        echo json_encode([
            'avg_rating' => 0,
            'rating_count' => 0,
            'your_rating' => null,
            'message' => '❌ Error fetching rating'
        ]);
    }

    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap">
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --primary: #e46033;
            --dark: #2c3e50;
            --light: #f4f4f4;
            --accent: #d35400;
            --dark: #1e2a38;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(to right, #1e2a38, #2c3e50);
            color: var(--light);
        }

        .dashboard {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        .sidebar {
            width: 290px;
            background: var(--dark);
            color: white;
            padding: 2rem 1.5rem;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            height: 100vh;
            z-index: 10;
            border-right: 2px solid #444;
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

        .content {
            flex: 1;
            margin-left: 290px;
            padding: 2rem 3rem;
            background-color: #1e2a38;
            min-height: 100vh;
            overflow-x: auto;
            color: var(--light);
        }

        .section {
            display: none;
            background: var(--dark);
            padding: 2rem;
            border-radius: 8px;
            border: 1px solid #ddd;
            opacity: 0;
            transform: translateY(10px);
            animation: fadeIn 0.6s ease forwards;
        }

        .section.active {
            display: block;
        }

        h2 {
            margin-bottom: 1rem;
            color: var(--primary);
        }

        .input-box {
            margin-bottom: 1rem;
        }

        .input-box input {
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

        @keyframes fadeIn {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        select {
            background-color: #34495e;
            color: var(--light);
            border: 1px solid #888;
            border-radius: 6px;
            padding: 0.6rem;
            font-size: 1rem;
            transition: border 0.3s, box-shadow 0.3s;
        }

        select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 5px rgba(228, 96, 51, 0.6);
            outline: none;
        }

        select option {
            background-color: #2c3e50;
            color: var(--light);
        }

        #materialsList {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-top: 1rem;
        }

        .card {
            background-color: #263544;
            color: var(--light);
            border-left: 4px solid var(--primary);
            padding: 1rem;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
            margin-bottom: 1rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .card a {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
        }

        .card a:hover {
            text-decoration: underline;
        }

        .card span {
            display: inline-block;
            background-color: #2ecc71;
            color: white;
            font-size: 0.75rem;
            font-weight: bold;
            padding: 2px 6px;
            border-radius: 4px;
            margin-bottom: 0.5rem;
        }

        .new-badge {
            background-color: #e67e22;
            color: white;
            font-size: 0.75rem;
            font-weight: bold;
            padding: 2px 6px;
            border-radius: 4px;
            margin-bottom: 0.5rem;
            display: inline-block;
        }

        .rating-box {
            display: block;
            margin-top: 0.5rem;
            font-size: 0.95rem;
        }

        .rating-select {
            padding: 0.4rem;
            border-radius: 4px;
            border: 1px solid #ccc;
        }

        #materialsList {
            display: block;
            opacity: 1;
            visibility: visible;
        }

        .material-card h3 span {
            background: #ffecec;
            color: #d00;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.85rem;
        }

        .materials-header {
            position: relative;
            padding-top: 2rem;
            margin-bottom: 1rem;
        }

        #searchInput {
            position: absolute;
            top: 30px;
            right: 30px;
            padding: 0.4rem 0.6rem;
            border-radius: 6px;
            border: 1px solid #ccc;
            font-size: 1rem;
            width: 220px;
            color: #222;
            background-color: #fff;
        }

        @media (max-width: 600px) {
            .materials-header {
                flex-direction: column;
                align-items: flex-start;
            }

            #searchInput {
                margin-top: 0.5rem;
                width: 100%;
            }
        }

        mark {
            background-color: #ffeaa7;
            color: #222;
            padding: 0 2px;
            border-radius: 3px;
            font-weight: 500;
        }

        .filter-group {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: flex-end;
        }

        .filter-group label {
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
        }

        .filter-group select,
        .filter-group input[type="date"] {
            margin: 0.5rem 0.5rem 0.5rem 0;
            padding: 0.4rem;
            border-radius: 6px;
            border: 1px solid #ccc;
        }

        input[type="date"] {
            background-color: #f5f5f5;
            color: #333;
            border: 1px solid #ccc;
            border-radius: 6px;
            padding: 0.5rem;
            font-size: 0.9rem;
            min-width: 150px;
        }

        input[type="date"]:hover,
        input[type="date"]:focus {
            border-color: #007bff;
            outline: none;
            background-color: #eaf4ff;
        }

        .filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .filter-row input[type="text"],
        .filter-row select {
            flex: 1;
            min-width: 150px;
            padding: 0.5rem;
            border-radius: 4px;
            border: 1px solid #ccc;
            font-size: 0.95rem;
            background-color: #fff;
            color: #333;
        }

        datalist option {
            font-size: 0.95rem;
            padding: 0.3rem;
        }

        #filterUnit,
        #filterLecturer,
        #filterYear {
            color: #222;
            background-color: #fff;
        }

        .student-context {
            background: #1e2a38;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 16px;
            color: #fff;
        }

        #smartSuggestions {
            padding: 1rem;
            margin-bottom: 2rem;
            background-color: transparent;
            box-sizing: border-box;
        }

        .suggestion-group {
            margin-bottom: 1.5rem;
        }

        .suggestion-group strong {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #ccc;
        }

        .suggestion-card {
            padding: 0.75rem 1rem;
            margin-bottom: 0.75rem;
            border-left: 4px solid #4caf50;
            background-color: rgba(255, 255, 255, 0.03);
            border-radius: 4px;
            max-width: 600px;
            width: 100%;
            box-sizing: border-box;
            color: #ddd;
            transition: all 0.2s ease;
        }

        .suggestion-card.downloaded {
            border-left-color: #ff9800;
        }

        .suggestion-card label {
            font-size: 0.75rem;
            color: #aaa;
            font-weight: 400;
            margin-top: 0.5rem;
            display: block;
        }

        .suggestion-card a {
            display: inline-block;
            margin-top: 0.25rem;
            color: #66ccff;
            text-decoration: none;
        }

        .suggestion-card a:hover {
            text-decoration: underline;
        }

        .suggestion-card:hover {
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
            transform: translateY(-2px);
        }

        .calendar-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-top: 1rem;
        }

        .calendar-entry {
            background-color: #263544;
            color: #f4f4f4;
            border-left: 4px solid var(--primary);
            padding: 1rem;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .calendar-entry:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .calendar-entry a {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
        }

        .calendar-entry a:hover {
            text-decoration: underline;
        }

        .urgency {
            display: inline-block;
            margin-top: 0.5rem;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
        }

        .urgency.Today {
            background: #fff3cd;
            color: #856404;
        }

        .urgency.Tomorrow {
            background: #d4edda;
            color: #155724;
        }

        .urgency.Soon {
            background: #ffeeba;
            color: #856404;
        }

        .urgency.Upcoming {
            background: #e2e3e5;
            color: #6c757d;
        }


        .calendar-entry .btn {
            background: var(--primary);
            color: white;
            padding: 0.4rem 0.8rem;
            border: none;
            border-radius: 4px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin-top: 0.5rem;
        }

        .calendar-entry .btn:hover {
            background: var(--accent);
        }

        .material-card,
        .calendar-entry,
        .suggestion-card {
            background-color: #263544;
            color: #f4f4f4;
            border-left: 4px solid var(--primary);
            padding: 1rem;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
            margin-bottom: 1rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .material-card {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .material-card.cat {
            background-color: #000;
            color: #000;
            border-left: 4px solid #3498db;
        }

        .material-card.cat h3,
        .material-card.cat p,
        .material-card.cat a,
        .material-card.cat span {
            color: #000 !important;
        }


        .material-card:not(.cat) {
            background-color: #263544;
            color: #f4f4f4;
            border-left: 4px solid var(--primary);
        }

        .material-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .material-card.cat:hover {
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }


        .urgency.Past {
            background: #f8d7da;
            color: #721c24;
            text-decoration: line-through;
            font-weight: bold;
            padding: 2px 6px;
            border-radius: 4px;
            display: inline-block;
            margin-top: 0.5rem;
        }

        .event-card {
            margin-bottom: 1rem;
            padding: 1rem;
            border-radius: 8px;
            color: #fff;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .event-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
        }

        .event-card.cat {
            background: linear-gradient(135deg, #1e90ff, #4682b4);
        }

        .event-card.exam {
            background: linear-gradient(135deg, #dc3545, #a71d2a);
        }

        .event-card {
            opacity: 0;
            transform: translateY(10px);
            animation: fadeSlideUp 0.4s ease forwards;
        }

        @keyframes fadeSlideUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .filter-bar select,
        .filter-bar input[type="date"] {
            background-color: #1c1f2b;
            color: #fff;
            border: 1px solid #444;
            border-radius: 6px;
            padding: 0.4rem 0.6rem;
            font-size: 0.9rem;
        }

        .filter-bar select:focus,
        .filter-bar input[type="date"]:focus {
            outline: none;
            border-color: #ffa500;
            box-shadow: 0 0 4px #ffa500;
        }

        #clearFilters {
            background-color: #292d3e;
            color: #fff;
            border: 1px solid #555;
            border-radius: 6px;
            padding: 0.4rem 0.8rem;
            margin-left: 0.5rem;
            cursor: pointer;
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }

        #clearFilters:hover {
            background-color: #ffa500;
            color: #000;
            box-shadow: 0 0 6px #ffa500;
        }

        .event-card {
            margin-bottom: 1rem;
            padding: 1rem;
            border-radius: 8px;
            color: #fff;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .event-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
        }

        .event-card.cat {
            background: linear-gradient(135deg, #213344ff, #4682b4);
        }

        .event-card.exam {
            background: linear-gradient(135deg, #dc3545, #a71d2a);
        }

        .urgency {
            display: inline-block;
            margin: 0.5rem 0;
            padding: 0.3rem 0.6rem;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: bold;
        }

        .urgency.overdue {
            background-color: #ff4d4f;
            color: #fff;
        }

        .urgency.today {
            background-color: #ffa500;
            color: #fff;
        }

        .urgency.soon {
            background-color: #007bff;
            color: #fff;
        }

        .calendar-link {
            display: inline-block;
            margin-top: 0.5rem;
            color: #fff;
            font-weight: bold;
            text-decoration: none;
        }

        .calendar-link:hover {
            text-decoration: underline;
        }

        #clearEventFilters {
            background-color: #292d3e;
            color: #fff;
            border: 1px solid #555;
            border-radius: 6px;
            padding: 0.4rem 0.8rem;
            margin-left: 0.5rem;
            cursor: pointer;
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }

        #clearEventFilters:hover {
            background-color: #ffa500;
            color: #000;
            box-shadow: 0 0 6px #ffa500;
        }

        #filterUnit,
        #filterLecturer {
            pointer-events: auto !important;
            z-index: 9999;
        }

        .badge {
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 0.8em;
            margin-left: 8px;
            color: #fff;
        }

        .badge.pending {
            background-color: orange;
        }

        .badge.approved {
            background-color: green;
        }

        .badge.rejected {
            background-color: red;
        }

        #studentUploadForm input[type="text"],
        #studentUploadForm input[type="file"],
        #studentUploadForm select {
            padding: 0.7rem;
            border: 1px solid #0a009cff;
            border-radius: 6px;
            font-size: 0.95rem;
            background: #ffffff;
            color: #000000;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        #studentUploadForm button {
            background: #007bff;
            color: #00397aff;
        }
    </style>
</head>

<body>

    <div class="dashboard">
        <div class="sidebar">
            <h2>👨‍🎓 Welcome, <?php echo $_SESSION['reg_number']; ?></h2>
            <div class="student-context">
                <p><strong>Academic Year:</strong> <?php echo htmlspecialchars($year); ?></p>
                <p><strong>Semester:</strong> <?php echo htmlspecialchars($semester); ?></p>
            </div>
            <input type="hidden" id="studentYear" value="<?= htmlspecialchars($year) ?>">
            <input type="hidden" id="studentSemester" value="<?= htmlspecialchars($semester) ?>">

            <ul>
                <li onclick="showSection('materials')">📚 Study Materials</li>
                <li onclick="showSection('studentCalendar'); loadCalendarEvents();">📝 CATs & Exams</li>
                <li onclick="showSection('uploadSection')">📤 Upload Material</li>
                <li onclick="showSection('myUploads')">📂 My Uploads</li>
            </ul>

            <a href="logout.php" class="logout">Logout</a>
            <div class="footer">© 2025 BBIT Academic Companion</div>
        </div>

        <div class="content">
            <<div id="materials" class="section active animation" style="--D:0; --S:20">
                <h2 class="animation" style="--D:1; --S:21">📚 Study Materials</h2>
                <p class="animation" style="--D:2; --S:22">
                    Browse your semester notes, handouts, and reference materials here.
                </p>

                <!-- ✅ Search bar with smart suggestions -->
                <input type="text" id="searchInput" placeholder="🔍 Search materials..."
                    style="padding: 0.4rem 0.6rem; border-radius: 6px; border: 1px solid #ccc;"
                    onkeyup="getSuggestions(this.value)">
                <div id="smartSuggestions" style="margin-bottom: 2rem;"></div>

                <!-- ✅ Filters -->
                <div class="animation" style="--D:3; --S:23; margin-bottom: 1rem;">
                    <div class="filter-group">
                        <select id="filterFileType">
                            <option value="">All File Types</option>
                            <option value="pdf">PDF</option>
                            <option value="docx">DOCX</option>
                            <option value="ppt">PPT</option>
                        </select>

                        <div style="display: flex; flex-direction: column;">
                            <label for="filterDateFrom">📅 From Date</label>
                            <input type="date" id="filterDateFrom" style="padding: 0.5rem; border-radius: 4px;">
                        </div>

                        <div style="display: flex; flex-direction: column;">
                            <label for="filterDateTo">📅 To Date</label>
                            <input type="date" id="filterDateTo" style="padding: 0.5rem; border-radius: 4px;">
                        </div>

                        <select id="filterRating">
                            <option value="">Any Rating</option>
                            <option value="5">⭐ 5</option>
                            <option value="4">⭐ 4+</option>
                            <option value="3">⭐ 3+</option>
                            <option value="2">⭐ 2+</option>
                            <option value="1">⭐ 1+</option>
                        </select>
                    </div>
                </div>

                <div id="materialsList" class="animation" style="--D:4; --S:24;">
                    <?php $materials = $materials ?? []; ?>
                </div>

                <div id="recommendationsList" class="animation" style="--D:3.5; --S:23.5; margin-bottom: 2rem;">
                    <div>No recommendations yet.</div>
                </div>

                <?php foreach ($materials as $material): ?>
                    <div class="material-card"
                        style="margin-bottom: 1rem; padding: 1rem; border: 1px solid #ccc; border-radius: 6px;">
                        <h3>
                            <?php echo $material['unit_code']; ?> — <?php echo $material['unit_name']; ?>
                            <?php
                            $uploaded = strtotime($material['uploaded_at']);
                            $isRecent = (time() - $uploaded) / (60 * 60 * 24) <= 7;
                            ?>
                            <?php if ($isRecent): ?>
                                <span style="color: red; font-weight: bold;">🆕 NEW</span>
                            <?php endif; ?>
                        </h3>

                        <p>
                            Lecturer:
                            <span style="color:#007bff; cursor:pointer;"
                                onclick="getRecommendations('unit','<?php echo $material['unit_name']; ?>')">
                                <?php echo $material['lecturer']; ?>
                            </span>
                            | Year: <?php echo $material['year']; ?> |
                            Semester: <?php echo htmlspecialchars($semester); ?>
                        </p>


                        <a href="download.php?id=<?php echo $material['id']; ?>" class="download-btn">📥 Download</a>

                        <span class="rating-display">
                            <?php if (isset($material['avg_rating'])): ?>
                                ⭐ <?php echo $material['avg_rating']; ?> (<?php echo $material['rating_count']; ?>
                                votes)<br>
                                <?php if (isset($material['your_rating'])): ?>
                                    <em>You rated ⭐<?php echo $material['your_rating']; ?></em>
                                <?php endif; ?>
                            <?php else: ?>
                                ⭐ Not yet rated
                            <?php endif; ?>
                        </span>

                        <div class="rating-box" data-id="<?php echo $material['id']; ?>" style="margin-top: 0.5rem;">
                            <label for="ratingSelect">Rate this material:</label>
                            <select class="rating-select">
                                <option value="">⭐ Select</option>
                                <option value="1">⭐ 1</option>
                                <option value="2">⭐⭐ 2</option>
                                <option value="3">⭐⭐⭐ 3</option>
                                <option value="4">⭐⭐⭐⭐ 4</option>
                                <option value="5">⭐⭐⭐⭐⭐ 5</option>
                            </select>
                        </div>
                    </div>
                <?php endforeach; ?>
        </div>

        <div id="studentCalendar" class="section animation" style="--D:0; --S:20">
            <h2 class="animation" style="--D:1; --S:21">📆 CATs & Exams</h2>
            <p class="animation" style="--D:2; --S:22">View your upcoming CATs and exams here.</p>

            <div class="animation" style="--D:3; --S:23; margin-bottom: 1rem;">
                <div class="filter-group">
                    <select id="filterEventType">
                        <option value="">All Types</option>
                        <option value="CAT">📘 CAT</option>
                        <option value="Exam">📝 Exam</option>
                    </select>

                    <div style="display: flex; flex-direction: column;">
                        <label for="filterEventFrom">📅 From Date</label>
                        <input type="date" id="filterEventFrom" style="padding: 0.5rem; border-radius: 4px;">
                    </div>

                    <div style="display: flex; flex-direction: column;">
                        <label for="filterEventTo">📅 To Date</label>
                        <input type="date" id="filterEventTo" style="padding: 0.5rem; border-radius: 4px;">
                    </div>
                </div>
            </div>

            <div id="studentCalendarList" class="animation" style="--D:4; --S:24;"></div>
        </div>
        <div id="uploadSection" class="section">
            <h2>📤 Upload Material</h2>
            <form id="studentUploadForm" enctype="multipart/form-data">
                <input type="text" name="unit_code" placeholder="Unit Code" required>
                <input type="text" name="unit_name" placeholder="Unit Name" required>
                <input type="text" name="lecturer" placeholder="Lecturer" required>
                <input type="text" name="year" placeholder="Year" required>
                <select name="semester" required>
                    <option value="1">Semester 1</option>
                    <option value="2">Semester 2</option>
                </select>
                <input type="file" name="material" required>
                <button type="submit">Upload</button>
            </form>

            <div id="uploadMessage"></div>
        </div>
        <div id="myUploads" class="section" style="display:none;">
            <h2>📂 My Uploads</h2>
            <ul id="myUploadsList"></ul>
        </div>

    </div>
    </div>


    <script>
        // -------------------- Section Switching --------------------
        function showSection(id) {
            document.querySelectorAll('.section').forEach(sec => {
                sec.classList.remove('active');
                sec.style.display = 'none';
            });

            const target = document.getElementById(id);
            if (target) {
                target.style.display = 'block';
                setTimeout(() => target.classList.add('active'), 50);
            }
        }

        // -------------------- Utility --------------------
        function isRecent(dateStr) {
            const uploaded = new Date(dateStr);
            const now = new Date();
            return (now - uploaded) / (1000 * 60 * 60 * 24) <= 7;
        }

        // -------------------- Materials --------------------
        async function loadMaterials() {
            const list = document.getElementById("materialsList");
            list.innerHTML = `<p>⏳ Loading materials...</p>`;

            const unit = document.getElementById("filterUnit")?.value || "";
            const year = document.getElementById("studentYear")?.value || "";
            const semester = document.getElementById("studentSemester")?.value || "";
            const lecturer = document.getElementById("filterLecturer")?.value || "";
            const filetype = document.getElementById("filterFileType")?.value || "";
            const dateFrom = document.getElementById("filterDateFrom")?.value || "";
            const dateTo = document.getElementById("filterDateTo")?.value || "";
            const rating = document.getElementById("filterRating")?.value || "";
            const search = document.getElementById("searchInput")?.value || "";
            const offset = 0;

            const url = `student-materials.php?type=materials&unit=${unit}&year=${year}&semester=${semester}&lecturer=${lecturer}&search=${search}&filetype=${filetype}&date_from=${dateFrom}&date_to=${dateTo}&rating=${rating}&limit=10&offset=${offset}`;

            try {
                const res = await fetch(url, { cache: "no-store" });
                const materials = await res.json();

                list.innerHTML = "";

                if (!Array.isArray(materials) || materials.length === 0) {
                    list.innerHTML = `<p>No materials found for your current semester.</p>`;
                    return;
                }

                list.innerHTML = `<p>Total materials found: ${materials.length}</p>`;

                materials.forEach(mat => {
                    const isNew = isRecent(mat.uploaded_at) ? `<span class="new-badge">🆕 NEW</span><br>` : "";
                    const semesterLabel = `Semester ${mat.semester}`;

                    const card = document.createElement("div");
                    card.className = "material-card";

                    card.innerHTML = `
        ${isNew}
        <h3>${mat.unit_code} — ${mat.unit_name}</h3>
        <p>Lecturer: ${mat.lecturer} | Year: ${mat.year} | ${semesterLabel}</p>
        <a href="download.php?id=${mat.id}" target="_blank">📥 Download</a>
        <br><small>Downloads: ${mat.downloads}</small>
        <span class="rating-display">
          ${mat.avg_rating
                            ? `⭐ ${mat.avg_rating} (${mat.rating_count} votes)<br>` +
                            (mat.your_rating ? `<em>You rated ⭐${mat.your_rating}</em>` : ``)
                            : `⭐ Not yet rated`}
        </span>
        <div class="rating-box" data-id="${mat.id}" style="margin-top: 0.5rem;">
          <label>Rate this material:</label>
          <select class="rating-select">
            <option value="">⭐ Select</option>
            <option value="1">⭐ 1</option>
            <option value="2">⭐⭐ 2</option>
            <option value="3">⭐⭐⭐ 3</option>
            <option value="4">⭐⭐⭐⭐ 4</option>
            <option value="5">⭐⭐⭐⭐⭐ 5</option>
          </select>
        </div>
      `;
                    list.appendChild(card);
                });

                bindRatingListeners();
            } catch (err) {
                console.error("❌ Failed to load materials:", err);
                list.innerHTML = `<p style="color: red;">Failed to load materials. Please try again later.</p>`;
            }
        }

        // -------------------- Ratings --------------------
        function bindRatingListeners() {
            document.querySelectorAll('.rating-select').forEach(select => {
                select.addEventListener('change', async (e) => {
                    const rating = e.target.value;
                    const card = e.target.closest('.material-card');
                    const materialId = card?.querySelector('.rating-box')?.dataset.id;
                    const ratingSpan = card?.querySelector('.rating-display');

                    if (!rating || !materialId || !ratingSpan) return;

                    try {
                        const res = await fetch('submit-ratings.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ material_id: materialId, rating })
                        });

                        const result = await res.json();

                        if (result.success) {
                            ratingSpan.innerHTML = `
            ⭐ ${rating} (your latest rating)<br>
            <em>You rated ⭐${rating}</em>
          `;
                        }

                        const ratingRes = await fetch(`student-dashboard.php?type=rating&id=${materialId}`, {
                            cache: "no-store"
                        });
                        const ratingData = await ratingRes.json();

                        ratingSpan.innerHTML = `
          ⭐ ${ratingData.avg_rating} (${ratingData.rating_count} votes)<br>
          <em>You rated ⭐${ratingData.your_rating}</em>
        `;
                    } catch (err) {
                        console.error("❌ Rating submission failed:", err);
                    }
                });
            });
        }

        // -------------------- Calendar --------------------
        async function loadCalendar() {
            const list = document.getElementById("studentCalendarList");
            if (!list) return;
            list.innerHTML = `<p>⏳ Loading events...</p>`;

            const eventType = document.getElementById("filterEventType")?.value || "";
            const dateFrom = document.getElementById("filterEventFrom")?.value || "";
            const dateTo = document.getElementById("filterEventTo")?.value || "";
            const semester = document.getElementById("studentSemester")?.value || "";
            const year = document.getElementById("studentYear")?.value || "";

            const url = `student-exams.php?event_type=${eventType}&date_from=${dateFrom}&date_to=${dateTo}&semester=${semester}&year=${year}`;

            try {
                const res = await fetch(url, { cache: "no-store" });
                const events = await res.json();

                list.innerHTML = "";

                if (!Array.isArray(events) || events.length === 0) {
                    list.innerHTML = `<p>No events found for the selected filters.</p>`;
                    return;
                }

                const today = new Date();

                events.forEach(ev => {
                    const card = document.createElement("div");
                    card.className = "event-card";

                    const type = ev.event_type?.toLowerCase();
                    if (type === "cat") card.classList.add("cat");
                    if (type === "exam") card.classList.add("exam");

                    const eventDate = new Date(ev.event_date);
                    const diffDays = Math.ceil((eventDate - today) / (1000 * 60 * 60 * 24));

                    let urgencyBadge = "";
                    if (diffDays < 0) urgencyBadge = `<span class="urgency overdue">🔴 Overdue</span>`;
                    else if (diffDays === 0) urgencyBadge = `<span class="urgency today">🟠 Due Today</span>`;
                    else if (diffDays <= 3) {
                        urgencyBadge = `<span class="urgency soon">🔵 Due in ${diffDays} day${diffDays > 1 ? "s" : ""}</span>`;
                    }

                    // 📅 Google Calendar link with proper times
                    const startTime = new Date(ev.event_date + "T09:00:00");
                    const endTime = new Date(ev.event_date + "T10:00:00");
                    const isoStart = startTime.toISOString().replace(/-|:|\.\d{3}/g, "");
                    const isoEnd = endTime.toISOString().replace(/-|:|\.\d{3}/g, "");
                    const gcalUrl = `https://calendar.google.com/calendar/render?action=TEMPLATE&text=${encodeURIComponent(ev.event_type + " - " + ev.unit_code)}&dates=${isoStart}/${isoEnd}&details=${encodeURIComponent(ev.title)}&location=${encodeURIComponent("BBIT Academic Companion")}`;

                    card.innerHTML = `
        <div class="event-header">
          <span class="badge">${ev.event_type}</span>
          <h3>${ev.unit_code} — ${ev.title}</h3>
        </div>
        ${urgencyBadge}
        <p>Date: ${ev.event_date} | Lecturer: ${ev.posted_by}</p>
        <p>Year: ${ev.year} | Semester: ${ev.semester}</p>
        <a href="${gcalUrl}" target="_blank" class="calendar-link">➕ Add to Google Calendar</a>
      `;
                    list.appendChild(card);
                });
            } catch (err) {
                console.error("❌ Failed to load events:", err);
                list.innerHTML = `<p style="color:red;">Failed to load events. Please try again later.</p>`;
            }
        }

        // -------------------- Event Listeners --------------------
        document.addEventListener("DOMContentLoaded", loadCalendar);

        ["filterEventType", "filterEventFrom", "filterEventTo"].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.addEventListener("change", loadCalendar);
        });

        // -------------------- Clear Filters --------------------
        const clearBtn = document.getElementById("clearEventFilters");
        if (clearBtn) {
            clearBtn.addEventListener("click", () => {
                ["filterEventType", "filterEventFrom", "filterEventTo"].forEach(id => {
                    const el = document.getElementById(id);
                    if (el) el.value = "";
                });
                loadCalendar();
            });
        }
        document.getElementById("studentUploadForm").addEventListener("submit", async (e) => {
            e.preventDefault(); // prevent page reload

            const formData = new FormData(e.target);

            try {
                const res = await fetch("upload.php", {
                    method: "POST",
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    document.getElementById("uploadMessage").innerHTML = "✅ Upload submitted for moderation!";
                } else {
                    document.getElementById("uploadMessage").innerHTML = "❌ " + (data.error || "Upload failed.");
                }
            } catch (err) {
                console.error("Upload error:", err);
                document.getElementById("uploadMessage").innerHTML = "❌ Upload failed due to network error.";
            }
        });
        fetch("student-uploads.php")
            .then(res => res.json())
            .then(uploads => {
                document.getElementById("myUploadsList").innerHTML = uploads.map(u => {
                    const reasonHtml = (u.status === "rejected" && u.reason)
                        ? `<small class="reason">Reason: ${u.reason}</small>`
                        : "";

                    return `
        <li>
          ${u.unit_code} — ${u.file_path}
          <span class="badge ${u.status}">${u.status}</span>
          ${reasonHtml}
        </li>
      `;
                }).join("");
            });

        async function getSuggestions(query) {
            if (query.length < 2) {
                document.getElementById("smartSuggestions").innerHTML = "";
                return;
            }

            const res = await fetch(`suggestions.php?q=${encodeURIComponent(query)}`);
            const suggestions = await res.json();

            document.getElementById("smartSuggestions").innerHTML = suggestions.map(s =>
                `<div style="padding:0.4rem; cursor:pointer;" 
         onclick="selectSuggestion('${s}')">${s}</div>`
            ).join("");
        }

        function selectSuggestion(value) {
            document.getElementById("searchInput").value = value;
            document.getElementById("smartSuggestions").innerHTML = "";
            getRecommendations('lecturer', value);
        }

        async function getRecommendations(type, query) {
            const list = document.getElementById("recommendationsList");
            list.innerHTML = "<p>⏳ Loading recommendations...</p>";

            try {
                const res = await fetch(`recommendations.php?type=${type}&q=${encodeURIComponent(query)}`);
                const items = await res.json();

                if (!Array.isArray(items) || items.length === 0) {
                    list.innerHTML = "<div>No recommendations yet.</div>";
                    return;
                }

                list.innerHTML = items.map(item =>
                    `<div style="margin-bottom:0.5rem; padding:0.5rem; border:1px solid #ccc; border-radius:6px;">
       <strong>${item.unit_code} — ${item.unit_name}</strong><br>
       Lecturer: <span style="color:#007bff; cursor:pointer;" 
           onclick="getRecommendations('lecturer','${item.lecturer}')">${item.lecturer}</span> 
       | Year ${item.year} | Semester ${item.semester}<br>
       <a href="download.php?unit=${item.unit_code}" target="_blank">📥 Download</a>
     </div>`
                ).join("");

            } catch (err) {
                console.error("❌ Recommendations error:", err);
                list.innerHTML = "<p style='color:red;'>Failed to load recommendations.</p>";
            }
        }
    </script>

    <div id="toast"
        style="position: fixed; bottom: 20px; right: 20px; background: #333; color: #fff; padding: 10px 20px; border-radius: 6px; display: none; z-index: 9999;">
    </div>
    <script src="assets/js/dashboard.js" defer></script>
</body>

</html>