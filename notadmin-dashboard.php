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
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #1e2a38;
            color: #f4f4f4;
        }

        .content {
            margin-left: 290px;
            padding: 2rem 3rem;
            background-color: #1e2a38;
            min-height: 100vh;
            color: #f4f4f4;
            overflow-x: auto;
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
            padding: 2rem 3rem;
            background: var(--dark);
            min-height: 100vh;
            margin-left: 260px;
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


        body {
            background: linear-gradient(to right, #1e2a38, #2c3e50);
            color: #f4f4f4;
        }

        select {
            background-color: #34495e;
            color: #f4f4f4;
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
            color: #f4f4f4;
        }

        #materialsList {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-top: 1rem;
        }

        .card {
            background-color: #263544;
            color: #f4f4f4;
            border-left: 4px solid var(--primary);
            padding: 1rem;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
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

        .card {
            background-color: #263544;
            color: #f4f4f4;
            border-left: 4px solid #e67e22;
            padding: 1rem;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
            margin-bottom: 1rem;
        }

        .card a {
            color: #e67e22;
            font-weight: 600;
            text-decoration: none;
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
            display: block !important;
            opacity: 1 !important;
            visibility: visible !important;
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
            /* optional spacing */
            margin-bottom: 1rem;
        }

        #searchInput {
            position: absolute;
            top: 30px;
            right: 30px;
            padding: 0.4rem 0.6rem;
            border-radius: 6px;
            border: 1px solid #ccc;
            font-size: 0.95rem;
            width: 220px;
            color: #222;
            background-color: #fff;
            font-size: 1rem;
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

        .filter-group select,
        .filter-group input[type="date"] {
            margin: 0.5rem 0.5rem 0.5rem 0;
            padding: 0.4rem;
            border-radius: 6px;
            border: 1px solid #ccc;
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
        }

        .suggestion-card.downloaded {
            border-left-color: #ff9800;
            background-color: rgba(255, 255, 255, 0.03);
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
            transition: all 0.2s ease;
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

        .urgency.Past {
            background: #f8d7da;
            color: #721c24;
            text-decoration: line-through;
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
            </ul>
            <a href="logout.php" class="logout">Logout</a>
            <div class="footer">© 2025 BBIT Academic Companion</div>
        </div>
        <div class="content">
            <div id="materials" class="section active animation" style="--D:0; --S:20">
                <h2 class="animation" style="--D:1; --S:21">📚 Study Materials</h2>
                <p class="animation" style="--D:2; --S:22">
                    Browse your semester notes, handouts, and reference materials here.
                </p>
                <input type="text" id="searchInput" placeholder="🔍 Search materials..."
                    style="padding: 0.4rem 0.6rem; border-radius: 6px; border: 1px solid #ccc;">

                <div class="animation" style="--D:3; --S:23; margin-bottom: 1rem;">
                    <div style="display: flex; flex-wrap: wrap; gap: 1rem;">
                        <select id="filterUnit" style="flex: 1; min-width: 150px; padding: 0.5rem; border-radius: 4px;">
                        </select>

                        <input type="text" id="filterLecturer" placeholder="Lecturer..." list="filterLecturerList"
                            style="flex: 1; min-width: 150px; padding: 0.5rem; border-radius: 4px;">
                        <datalist id="filterLecturerList"></datalist>
                    </div>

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
                <div id="smartSuggestions" style="margin-bottom: 2rem;"></div>
                <div id="recommendationsList" class="animation" style="--D:3.5; --S:23.5; margin-bottom: 2rem;"></div>


                <?php foreach ($materials as $material): ?>
                        <div class="material-card"
                            style="margin-bottom: 1rem; padding: 1rem; border: 1px solid #ccc; border-radius: 6px;">

                            <h3>
                                <?php echo $material['unit_code']; ?> — Study Material
                                <?php
                                $uploaded = strtotime($material['uploaded_at']);
                                $isRecent = (time() - $uploaded) / (60 * 60 * 24) <= 7;
                                ?>
                                <?php if ($isRecent): ?>
                                        <span style="color: red; font-weight: bold;">🆕 NEW</span>
                                <?php endif; ?>
                            </h3>

                            <p>Lecturer: <?php echo $material['lecturer']; ?> | Year: <?php echo $material['year']; ?> |
                                Semester: <?php echo htmlspecialchars($semester); ?></p>
                            <a href="download.php?id=<?php echo $material['id']; ?>" class="download-btn">📥 Download</a>
                            <span class="rating-display">
                                <?php if (isset($material['avg_rating']) && $material['avg_rating'] !== null): ?>
                                        ⭐ <?php echo $material['avg_rating']; ?> (<?php echo $material['rating_count']; ?>
                                        votes)<br>
                                        <?php if (isset($material['your_rating']) && $material['your_rating'] !== null): ?>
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
        </div>
        <div id="studentCalendar" class="section animation" style="--D:0; --S:20">
            <h2 class="animation" style="--D:1; --S:21">📆 CATs & Exams</h2>
            <p class="animation" style="--D:2; --S:22">View your upcoming CATs and exams here.</p>
            <div id="studentCalendarList" class="calendar-list animation" style="--D:3; --S:23;"></div>
        </div>
    </div>

    <script>
        function showSection(id) {
            document.querySelectorAll('.section').forEach(sec => sec.classList.remove('active'));
            document.getElementById(id).classList.add('active');
        }

        function isRecent(dateStr) {
            const uploaded = new Date(dateStr);
            const now = new Date();
            const diff = (now - uploaded) / (1000 * 60 * 60 * 24);
            return diff <= 7;
        }

        async function loadFilterOptions() {
            const res = await fetch("material-filters.php");
            const { units, lecturers } = await res.json();

            console.log("📦 Units loaded:", units);
            console.log("👨‍🏫 Lecturers loaded:", lecturers);

            const unitSelect = document.getElementById("filterUnit");
            const lecturerSelect = document.getElementById("filterLecturer");

            unitSelect.innerHTML = `<option value="">All Units</option>`;
            lecturerSelect.innerHTML = `<option value="">All Lecturers</option>`;

            if (Array.isArray(units) && units.length > 0) {
                units.forEach(unit => unitSelect.innerHTML += `<option value="${unit}">${unit}</option>`);
                unitSelect.disabled = false;
            } else {
                unitSelect.innerHTML = `<option value="">No units found</option>`;
                unitSelect.disabled = true;
            }

            if (Array.isArray(lecturers) && lecturers.length > 0) {
                lecturers.forEach(name => lecturerSelect.innerHTML += `<option value="${name}">${name}</option>`);
                lecturerSelect.disabled = false;
            } else {
                lecturerSelect.innerHTML = `<option value="">No lecturers found</option>`;
                lecturerSelect.disabled = true;
            }
        }

        function bindRatingListeners() {
            document.querySelectorAll('.rating-select').forEach(select => {
                select.addEventListener('change', async (e) => {
                    const rating = e.target.value;
                    const card = e.target.closest('.material-card');
                    const materialId = card.querySelector('.rating-box').dataset.id;

                    if (!rating || !materialId) return;

                    const res = await fetch('submit-rating.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ material_id: materialId, rating })
                    });

                    const result = await res.json();
                    alert(result.message);

                    const ratingRes = await fetch('student-dashboard.php?type=rating&id=' + materialId);
                    const ratingData = await ratingRes.json();

                    const ratingSpan = card.querySelector('.rating-display');
                    ratingSpan.innerHTML = `
        ⭐ ${ratingData.avg_rating} (${ratingData.rating_count} votes)<br>
        <em>You rated ⭐${ratingData.your_rating}</em>
      `;
                });
            });
        }

        async function loadMaterials() {
            const list = document.getElementById("materialsList");
            list.innerHTML = `<p>⏳ Loading materials...</p>`;

            const unit = document.getElementById("filterUnit").value;
            const year = document.getElementById("studentYear")?.value || "";
            const semester = document.getElementById("studentSemester")?.value || "";
            const lecturer = document.getElementById("filterLecturer").value;
            const filetype = document.getElementById("filterFileType")?.value || "";
            const dateFrom = document.getElementById("filterDateFrom")?.value || "";
            const dateTo = document.getElementById("filterDateTo")?.value || "";
            const rating = document.getElementById("filterRating")?.value || "";
            const search = document.getElementById("searchInput")?.value || "";
            const offset = 0; // or use pagination logic

            const url = `student-materials.php?type=materials&unit=${unit}&year=${year}&semester=${semester}&lecturer=${lecturer}&search=${search}&filetype=${filetype}&date_from=${dateFrom}&date_to=${dateTo}&rating=${rating}&limit=10&offset=${offset}`;

            try {
                const res = await fetch(url);
                const materials = await res.json();

                list.innerHTML = "";

                if (Array.isArray(materials) && materials.length > 0) {
                    list.innerHTML = `<p>Total materials found: ${materials.length}</p>`;
                    materials.forEach(mat => {
                        const isNew = isRecent(mat.uploaded_at) ? `<span class="new-badge">🆕 NEW</span><br>` : "";
                        const semesterLabel = `Semester ${mat.semester}`;

                        const card = document.createElement("div");
                        card.className = "material-card";
                        card.style = "margin-bottom: 1rem; padding: 1rem; border: 1px solid #ccc; border-radius: 6px;";

                        card.innerHTML = `
          ${isNew}
          <h3>${mat.unit_code} — Study Material</h3>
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
                } else {
                    list.innerHTML = `<p>❌ No materials found for your current semester.</p>`;
                }
            } catch (err) {
                console.error("❌ Error loading materials:", err);
                list.innerHTML = `<p>❌ Failed to load materials. Please try again.</p>`;
            }
        }

        document.getElementById("searchInput").addEventListener("input", async (e) => {
            const query = e.target.value.trim();
            if (!query) return;

            const res = await fetch("student-dashboard.php?type=search&q=" + encodeURIComponent(query));
            const results = await res.json();

            const container = document.getElementById("searchResults");
            container.innerHTML = "";

            results.forEach(item => {
                const card = document.createElement("div");
                card.className = "card";
                card.innerHTML = `
      <strong>${item.unit_code}</strong><br>
      <em>${item.lecturer} • ${item.year}</em><br>
      <a href="download.php?id=${item.id}" target="_blank">Download</a>
    `;
                container.appendChild(card);
            });
        });
        document.addEventListener("DOMContentLoaded", () => {
            loadFilterOptions();
            loadMaterials(); // 
            bindFilterTriggers();
            fetch("get-events.php")
                .then(res => {
                    if (!res.ok) throw new Error("Server error");
                    return res.json();
                })
                .then(events => renderStudentCalendar(events))
                .catch(err => {
                    console.error("❌ Failed to load events:", err);
                    const container = document.getElementById("studentCalendarDisplay");
                    if (container) {
                        container.innerHTML = `<p class="no-events">❌ Failed to load events. Please try again later.</p>`;
                    }
                });

        });

        ["filterUnit", "filterLecturer"].forEach(id => {
            document.getElementById(id).addEventListener("change", loadMaterials);
        });
        function renderStudentCalendar(events) {
            const container = document.getElementById("studentCalendarList");
            if (!container) return;
            container.innerHTML = "";

            if (events.length === 0) {
                container.innerHTML = `<p class="no-events">No CATs or Exams scheduled for your semester yet.</p>`;
                return; // ⛔
            }

            const today = new Date();
            events.forEach(ev => {
                const eventDate = new Date(ev.event_date);
                const diff = Math.floor((eventDate - today) / (1000 * 60 * 60 * 24));
                const urgency = diff < 0 ? "Past" :
                    diff === 0 ? "Today" :
                        diff === 1 ? "Tomorrow" :
                            diff <= 3 ? "Soon" : "Upcoming";

                const entry = document.createElement("div");
                entry.className = "calendar-entry";

                entry.innerHTML = `
      <div class="event-block">
        <strong>${ev.unit_code}</strong> – ${ev.title} (${ev.event_type})<br>
        📅 ${ev.event_date}
        <span class="urgency ${urgency}">${urgency}</span>
      </div>
    `;

                container.appendChild(entry);
            });
        }

    </script>

    <div id="toast"
        style="position: fixed; bottom: 20px; right: 20px; background: #333; color: #fff; padding: 10px 20px; border-radius: 6px; display: none; z-index: 9999;">
    </div>
    <script src="assets/js/dashboard.js" defer></script>
</body>

</html>