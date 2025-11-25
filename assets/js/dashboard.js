let searchQuery = "";
let offset = 0;

document.addEventListener("DOMContentLoaded", () => {
    console.log("Dashboard JS loaded");

    bindFilterTriggers();
    bindSearchInput();
    bindAutocomplete("filterLecturer", "lecturer");
    bindAutocomplete("filterUnit", "unit");
    loadMaterials();
    loadRecommendations();
    loadCalendarEvents();

    const calendarForm = document.getElementById("calendarForm");

    if (calendarForm) {
        calendarForm.addEventListener("submit", async (e) => {
            e.preventDefault();
            const data = new FormData(calendarForm);

            try {
                const res = await fetch("admin-calendar-upload.php", { method: "POST", body: data });
                const result = await res.text();
                console.log("✅ Server response:", result);

                showSection("calendar");
                showToast("✅ Event uploaded successfully", "success");

                setTimeout(() => calendarForm.reset(), 1500);
            } catch (err) {
                console.error("❌ Submission failed:", err);
                showToast("❌ Failed to post event", "error");
            }
        });
    }
});

// -------------------- Recommendations --------------------
function loadRecommendations() {
    const container = document.getElementById("recommendationsList");
    if (!container) return;

    fetch("get-recommendations.php")
        .then(res => res.json())
        .then(data => {
            container.innerHTML = "";
            if (data.length === 0) {
                container.innerHTML = `<p>No recommendations yet.</p>`;
                return;
            }

            data.forEach(item => {
                const card = document.createElement("div");
                card.className = "suggestion-card";
                card.innerHTML = `
                  <strong>${item.unit_code}</strong> — ${item.unit_name}<br>
                  ⭐ ${item.avg_rating ?? "Not yet rated"}<br>
                  <a href="download.php?id=${item.id}" class="btn">📥 Download</a>
                `;
                container.appendChild(card);
            });
        })
        .catch(err => {
            console.error("❌ Failed to load recommendations:", err);
            showToast("⚠️ Could not load recommendations", "error");
        });
}

// -------------------- Materials Rendering --------------------
function renderMaterials(materials) {
    const container = document.getElementById("materialsContainer");
    container.innerHTML = "";
    const studentSemester = document.getElementById("studentSemester")?.value;
    const studentSemesterLabel = studentSemester === "1" ? "Semester 1" : "Semester 2";

    if (!materials || materials.length === 0) {
        container.innerHTML = "<p>No materials found for your current semester.</p>";
        return;
    }

    materials.forEach(material => {
        const ratingText = material.avg_rating
            ? `⭐ ${material.avg_rating} (${material.rating_count} ratings)`
            : "⭐ Not yet rated";

        const downloadCount = material.downloads ?? 0;
        const materialSemesterLabel = material.semester === "1" ? "Semester 1" : "Semester 2";

        const card = document.createElement("div");
        card.className = "material-card";
        card.innerHTML = `
          <h4>${material.unit_code} — ${material.unit_name.toUpperCase()}</h4>
          <p>Lecturer: ${material.lecturer} | Year: ${material.year} | Material: ${materialSemesterLabel} | You’re in: ${studentSemesterLabel}</p>
          <a href="${material.file_path}" target="_blank" class="download-link">📥 Download</a>
          <p>Downloads: ${downloadCount} ${ratingText}</p>
          <label>Rate this material:</label>
          <div class="rating-stars" data-id="${material.id}" data-your-rating="${material.your_rating ?? 0}">
            ${[1, 2, 3, 4, 5].map(i => `
              <span class="star" data-value="${i}">${i <= (material.your_rating ?? 0) ? "★" : "☆"}</span>
            `).join("")}
          </div>
        `;
        container.appendChild(card);
    });

    bindRatingListeners();
}


// -------------------- Search & Filters --------------------
function bindSearchInput() {
    const input = document.getElementById("searchInput");
    if (!input) return;

    input.addEventListener("input", () => {
        searchQuery = input.value.trim();
        offset = 0;
        loadMaterials();
    });
}

function bindFilterTriggers() {
    ["filterUnit", "filterLecturer", "filterFileType", "filterDateFrom", "filterDateTo", "filterRating"].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener("change", () => loadMaterials());
        }
    });
}

// -------------------- Autocomplete --------------------
function bindAutocomplete(inputId, type) {
    const input = document.getElementById(inputId);
    if (!input) return;

    input.addEventListener("input", async () => {
        const term = input.value.trim();
        if (term.length < 2) return;

        try {
            const res = await fetch(`autocomplete.php?type=${type}&term=${encodeURIComponent(term)}`);
            const suggestions = await res.json();

            const datalistId = inputId + "List";
            let datalist = document.getElementById(datalistId);

            if (!datalist) {
                datalist = document.createElement("datalist");
                datalist.id = datalistId;
                document.body.appendChild(datalist);
                input.setAttribute("list", datalistId);
            }

            datalist.innerHTML = "";
            suggestions.forEach(s => {
                const opt = document.createElement("option");
                opt.value = s;
                datalist.appendChild(opt);
            });
        } catch (err) {
            console.error("❌ Autocomplete failed:", err);
            showToast("❌ Autocomplete failed", "error");
        }
    });
}

// -------------------- Helpers --------------------
function highlightMatch(text, query) {
    if (!text || typeof text !== "string") return String(text || "");
    if (!query) return text;
    const regex = new RegExp(`(${query})`, 'gi');
    return text.replace(regex, '<mark>$1</mark>');
}

// ✅ Toast system
function showToast(message, type = "success") {
    let container = document.getElementById("toast-container");
    if (!container) {
        container = document.createElement("div");
        container.id = "toast-container";
        document.body.appendChild(container);
    }

    const toast = document.createElement("div");
    toast.className = `toast ${type}`;
    toast.textContent = message;

    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = "0";
        toast.style.transform = "translateY(-10px)";
        setTimeout(() => toast.remove(), 400);
    }, 3000);
}

function showSection(id) {
    const sections = document.querySelectorAll('.section');
    sections.forEach(sec => {
        sec.classList.remove('active');
        sec.style.display = 'none';
    });

    const target = document.getElementById(id);
    if (!target) {
        console.warn(`❌ Section with ID '${id}' not found.`);
        return;
    }

    target.style.display = 'block';
    setTimeout(() => target.classList.add('active'), 50);
}

// -------------------- Calendar --------------------
function generateGoogleCalendarLink(ev) {
    const title = encodeURIComponent(`${ev.unit_name} (${ev.unit_code})`);
    const date = new Date(ev.event_date);
    const start = date.toISOString().replace(/-|:|\.\d{3}/g, '').slice(0, 15);
    const end = new Date(date.getTime() + 60 * 60 * 1000).toISOString().replace(/-|:|\.\d{3}/g, '').slice(0, 15);
    const details = encodeURIComponent(`Academic event: ${ev.event_type}`);
    const location = encodeURIComponent("Your campus");

    return `https://www.google.com/calendar/render?action=TEMPLATE&text=${title}&dates=${start}/${end}&details=${details}&location=${location}&sf=true&output=xml`;
}

// -------------------- Unified Calendar Loader --------------------
async function loadCalendar() {
    console.log("✅ Calendar loader triggered");

    const list = document.getElementById("studentCalendarList");
    if (!list) return;

    list.innerHTML = `<div class="event-card"><p>⏳ Loading events...</p></div>`;

    // Collect filters if they exist
    const eventType = document.getElementById("filterEventType")?.value || "";
    const dateFrom = document.getElementById("filterEventFrom")?.value || "";
    const dateTo = document.getElementById("filterEventTo")?.value || "";
    const unit = document.getElementById("filterUnit")?.value?.trim() || "";

    // Build URL depending on filters
    let url = "";
    if (eventType || dateFrom || dateTo) {
        url = `student-exams.php?event_type=${eventType}&date_from=${dateFrom}&date_to=${dateTo}`;
    } else {
        url = "get-events.php?unit=" + encodeURIComponent(unit);
    }

    try {
        const res = await fetch(url, { credentials: "include", cache: "no-store" });
        const events = await res.json();

        list.innerHTML = "";

        if (!Array.isArray(events) || events.length === 0) {
            const card = document.createElement("div");
            card.className = "event-card empty";
            card.innerHTML = `<p>No upcoming CATs, exams, or deadlines found.</p>`;
            list.appendChild(card);
            return;
        }

        const now = new Date();

        events.forEach((ev, i) => {
            const date = new Date(ev.event_date);
            const daysLeft = Math.ceil((date - now) / (1000 * 60 * 60 * 24));

            let urgency = "";
            if (daysLeft < 0) urgency = "🔴 Overdue";
            else if (daysLeft === 0) urgency = "🟠 Today";
            else if (daysLeft === 1) urgency = "⏳ Tomorrow";
            else if (daysLeft <= 7) urgency = "📅 This Week";
            else urgency = `${daysLeft} days left`;

            const badge = ev.event_type === "CAT" ? "📘 CAT"
                : ev.event_type === "Exam" ? "📝 Exam"
                    : "📌 Deadline";

            const card = document.createElement("div");
            card.className = "event-card animation";
            card.style.setProperty("--D", i + 3);
            card.style.setProperty("--S", 23 + i);

            card.innerHTML = `
                <div class="event-header">
                  <span class="badge">${badge}</span>
                  <h3>${ev.unit_code} — ${ev.title}</h3>
                </div>
                <span class="urgency ${daysLeft <= 3 ? 'soon' : ''}">
                  ${urgency}
                </span>
                <p>Date: ${ev.event_date} | Lecturer: ${ev.posted_by || "N/A"}</p>
                <p>Year: ${ev.year || "N/A"} | Semester: ${ev.semester || "N/A"}</p>
                <a href="${generateGoogleCalendarLink(ev)}" target="_blank" class="calendar-link">
                  ➕ Add to Google Calendar
                </a>
            `;

            list.appendChild(card);
        });

    } catch (err) {
        console.error("❌ Failed to load events:", err);
        const card = document.createElement("div");
        card.className = "event-card error";
        card.innerHTML = `<p style="color:red;">❌ Failed to load events. Please try again later.</p>`;
        list.innerHTML = "";
        list.appendChild(card);
        showToast("❌ Failed to load events", "error");
    }
}
// -------------------- Dashboard Insights --------------------
async function loadTopUnits() {
    const list = document.getElementById("topUnitsList");
    if (!list) return;
    list.innerHTML = `<div class="event-card"><p>⏳ Loading top units...</p></div>`;
    try {
        const res = await fetch("stats-top-units.php", { cache: "no-store" });
        const { units = [] } = await res.json();
        list.innerHTML = "";
        if (!units.length) {
            list.innerHTML = `<div class="event-card empty"><p>No unit stats yet.</p></div>`;
            return;
        }
        units.forEach(u => {
            const card = document.createElement("div");
            card.className = "event-card";
            card.innerHTML = `
        <h3>📚 ${u.unit_code}</h3>
        <p>Downloads: ${u.downloads}</p>
      `;
            list.appendChild(card);
        });
    } catch (err) {
        console.error("❌ Failed to load top units:", err);
        list.innerHTML = `<div class="event-card error"><p>❌ Failed to load stats</p></div>`;
    }
}

async function loadActiveStudents() {
    const list = document.getElementById("activeStudentsList");
    if (!list) return;
    list.innerHTML = `<div class="event-card"><p>⏳ Loading active students...</p></div>`;
    try {
        const res = await fetch("stats-active-students.php", { cache: "no-store" });
        const { students = [] } = await res.json();
        list.innerHTML = "";
        if (!students.length) {
            list.innerHTML = `<div class="event-card empty"><p>No student activity yet.</p></div>`;
            return;
        }
        students.forEach(s => {
            const card = document.createElement("div");
            card.className = "event-card";
            card.innerHTML = `
        <h3>👥 ${s.name}</h3>
        <p>Uploads: ${s.uploads} | Downloads: ${s.downloads}</p>
      `;
            list.appendChild(card);
        });
    } catch (err) {
        console.error("❌ Failed to load active students:", err);
        list.innerHTML = `<div class="event-card error"><p>❌ Failed to load stats</p></div>`;
    }
}

async function loadUploadTrends() {
    const list = document.getElementById("uploadTrendsList");
    if (!list) return;
    list.innerHTML = `<div class="event-card"><p>⏳ Loading upload trends...</p></div>`;
    try {
        const res = await fetch("stats-upload-trends.php", { cache: "no-store" });
        const { trends = [] } = await res.json();
        list.innerHTML = "";
        if (!trends.length) {
            list.innerHTML = `<div class="event-card empty"><p>No upload trends yet.</p></div>`;
            return;
        }
        trends.forEach(t => {
            const card = document.createElement("div");
            card.className = "event-card";
            card.innerHTML = `
        <h3>📈 ${t.date}</h3>
        <p>Uploads: ${t.count}</p>
      `;
            list.appendChild(card);
        });
    } catch (err) {
        console.error("❌ Failed to load upload trends:", err);
        list.innerHTML = `<div class="event-card error"><p>❌ Failed to load stats</p></div>`;
    }
}
