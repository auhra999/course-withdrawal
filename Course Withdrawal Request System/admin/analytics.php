<?php
session_start();
require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

// --- 1. Configuration Data (Dropdowns) ---

$departmentOptions = [
    "College of Engineering" => ["Civil Engineering", "Mechanical Engineering", "Electrical Engineering", "Computer Engineering"],
    "College of Agriculture" => ["Agricultural Economics", "Agronomy", "Animal Science"],
    "College of Law" => ["Law Department"],
    "College of Liberal Arts" => ["Political Science", "Communication", "History"],
    "College of Nursing" => ["Nursing Department"],
    "College of Asian and Islamic Studies" => ["Islamic Studies", "Asian Studies"],
    "College of Computing Studies" => ["Computer Science", "Information Technology", "Associate in Computer Technology"],
    "College of Forestry and Environmental Studies" => ["Forestry", "Environmental Management"],
    "College of Criminal Justice Education" => ["Criminology", "Forensic Studies"],
    "College of Home Economics" => ["Nutrition", "Family Resource Management"],
    "College of Medicine" => ["General Medicine", "Surgery", "Pediatrics"],
    "College of Public Administration and Development Studies" => ["Public Administration", "Development Studies"],
    "College of Sports Science and Physical Education" => ["Sports Science", "Physical Education"],
    "College of Science and Mathematics" => ["Biology", "Chemistry", "Mathematics", "Physics"],
    "College of Social Work and Community Development" => ["Social Work", "Community Development"],
    "College of Teacher Education" => ["Elementary Education", "Secondary Education", "Special Education"],
    "College of Business and Accountancy" => ["Accountancy","Business Administration","Marketing Management","Financial Management","Economics"],
    "College of Arts and Humanities" => ["Communication","English Language Studies","Visual Arts","Psychology","Philosophy"],
    "College of Nursing and Health Sciences" => ["Nursing","Pharmacy","Medical Technology","Public Health"]
];

// Fetch available Semesters from ENROLLMENTS (Correct Source)
$mysqli = $mysqli ?? ($conn ?? null);
$semesters = [];
// MANDATORY FIX: Include core semester terms as fallbacks
$default_semesters = ['1st Semester', '2nd Semester', 'Summer'];

if ($mysqli) {
    // Selecting from enrollments to ensure we see semesters students are actually in
    $res = $mysqli->query("SELECT DISTINCT TRIM(semester) as s FROM enrollments WHERE semester IS NOT NULL AND semester != ''");
    while ($row = $res->fetch_assoc()) {
        $semesters[] = $row['s'];
    }
}
// Combine fetched semesters with default terms to ensure major semesters are always available
$semesters = array_unique(array_merge($default_semesters, $semesters));


$currentPage = 'Analytics';
// --- LINKING HEADER ---
if (file_exists('admin_header.php')) {
    include 'admin_header.php';
} else {
    // Fallback if header is missing
    echo "<!DOCTYPE html><html><head><title>Analytics</title></head><body>";
}
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<style>
    :root {
        --primary-blue: #004aad;
        --accent-red: #cc0000;
        --background-light: #f5f7fa;
        --text-dark: #333;
        --text-muted: #6c757d;
    }

    /* NOTE: We assume admin_header.php provides the basic body/html structure and consistent font loading. */
    
    .analytics-page {
        padding: 30px;
        background: var(--background-light);
        min-height: auto; 
        max-width: 1400px;
        margin: 0 auto;
        /* NEW: Added border-radius to the main content container for a softer look */
        border-radius: 16px; 
    }
    .header {
        margin-bottom: 30px;
        border-bottom: 3px solid var(--primary-blue);
        padding-bottom: 15px;
    }
    .header h1 {
        color: var(--primary-blue);
        font-size: 2.5em;
        font-weight: 700;
    }

    /* KPI Cards */
    .kpi-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 30px;
        margin-bottom: 40px;
    }
    .kpi-card {
        background: white;
        padding: 30px;
        /* UPDATED: Consistent border radius for cards */
        border-radius: 12px; 
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        position: relative;
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border-left: 6px solid var(--accent-red);
    }
    .kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
    }
    .kpi-card-title {
        font-size: 1em;
        color: var(--text-muted);
        margin-bottom: 8px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .kpi-card-value {
        font-size: 3em;
        font-weight: 800;
        color: var(--text-dark);
    }
    
    /* KPI Colors */
    .kpi-card:nth-child(1) { border-left-color: var(--accent-red); } 
    .kpi-card:nth-child(2) { border-left-color: #004aad; } 
    .kpi-card:nth-child(3) { border-left-color: #17a2b8; } 
    .kpi-card:nth-child(4) { border-left-color: #ffc107; } 
    .highlight-red { color: var(--accent-red) !important; }
    .highlight-yellow { color: #ffc107 !important; }
    .highlight-green { color: #28a745 !important; }

    /* Filters */
    .filters-container {
        background: white;
        padding: 25px;
        /* UPDATED: Consistent border radius for filter container */
        border-radius: 12px; 
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        margin-bottom: 40px;
        display: flex;
        flex-wrap: wrap;
        gap: 20px 30px;
        align-items: flex-end; 
    }
    .filter-group label {
        color: var(--primary-blue);
        font-weight: 700;
        font-size: 0.9em;
        margin-bottom: 5px;
        display: block;
    }
    .filter-group select {
        padding: 10px 15px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 1em;
        min-width: 180px;
        background-color: #ffffff;
        transition: border-color 0.3s;
    }
    .filter-group select:focus {
        border-color: var(--primary-blue);
        box-shadow: 0 0 0 3px rgba(0, 74, 173, 0.1);
        outline: none;
    }

    /* Grids */
    .analytics-grid-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); 
        gap: 30px;
        margin-bottom: 30px; 
    }
    .chart-card, .data-card {
        background: white;
        padding: 25px;
        /* UPDATED: Consistent border radius for charts and data cards */
        border-radius: 12px; 
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        overflow: hidden; 
    }
    .card-title {
        font-size: 1.4em;
        color: var(--primary-blue);
        margin-bottom: 25px;
        font-weight: 600;
        border-bottom: 2px solid #f0f0f0;
        border-radius: 5px;
        padding-bottom: 10px;
    }
    .chart-container {
        height: 400px;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    /* Tables */
    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 5px;
        font-size: 0.95em;
    }
    .data-table th, .data-table td {
        padding: 14px 15px;
        text-align: left;
        border-bottom: 1px solid #eee;

    }
    .data-table th {
        background-color: var(--primary-blue);
        color: white;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.85em;
    }
    .data-table tbody tr:nth-child(even) { background-color: #fcfcfc; }
    .data-table tbody tr:hover { background-color: #fff8f8; }

    /* Lists */
    .distribution-list { list-style: none; padding: 0; }
    .distribution-list li {
        display: flex;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px dashed #ddd;
        color: var(--text-dark);
    }
    .distribution-list li:last-child { border-bottom: none; }
    .distribution-count { font-weight: 700; color: var(--primary-blue); }
    .distribution-title { font-weight: 600; }

    @media (max-width: 768px) {
        .analytics-page { padding: 15px; }
        .filters-container { flex-direction: column; align-items: stretch; }
        .analytics-grid-row { grid-template-columns: 1fr; gap: 20px; }
        .kpi-cards { grid-template-columns: 1fr; }
        .header h1 { font-size: 1.8em; }
        .chart-container { height: 300px; }
    }
</style>

<div class="analytics-page">
    <div class="header">
        <h1>Academic Performance & Enrollment Overview</h1>
    </div>

    <div class="kpi-cards">
        <div class="kpi-card">
            <div class="kpi-card-title">Total Enrolled Students</div>
            <div class="kpi-card-value highlight-red" id="totalStudents">0</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-card-title">Total Courses</div>
            <div class="kpi-card-value" id="totalCourses">0</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-card-title">Total Enrollment Capacity</div>
            <div class="kpi-card-value" id="totalSlots">0</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-card-title">Pending Withdrawal Requests</div>
            <div class="kpi-card-value highlight-yellow" id="pendingRequests">0</div>
        </div>
    </div>

    <div class="filters-container">
        <div class="filter-group">
            <label for="semester-filter">Filter by Semester</label>
            <select id="semester-filter">
                <option value="all">All Semesters</option>
                <?php foreach ($semesters as $semester): ?>
                    <option value="<?= htmlspecialchars($semester) ?>"><?= htmlspecialchars($semester) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label for="college-filter">Filter by College</label>
            <select id="college-filter">
                <option value="all">All Colleges</option>
                <?php foreach (array_keys($departmentOptions) as $college): ?>
                    <option value="<?= htmlspecialchars($college) ?>"><?= htmlspecialchars($college) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label for="department-filter">Filter by Department</label>
            <select id="department-filter">
                <option value="all">All Departments</option>
            </select>
        </div>
    </div>

    <div class="analytics-grid-row">
        <div class="chart-card" style="grid-column: span 2 / auto;">
            <h2 class="card-title">Students Enrolled by College</h2>
            <div class="chart-container">
                <canvas id="collegeEnrollmentChart"></canvas>
            </div>
        </div>
        <div class="chart-card">
            <h2 class="card-title">Top Departments by Enrollment</h2>
            <div class="chart-container">
                <canvas id="departmentEnrollmentChart"></canvas>
            </div>
        </div>
    </div>

    <div class="analytics-grid-row">
        
        <div class="data-card" style="grid-column: span 2 / auto;">
            <h2 class="card-title">Course, Section, and Enrollment Detail (Top 12)</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Subject/Course</th>
                        <th>Section</th>
                        <th>College</th>
                        <th>Department</th>
                        <th>Enrollment</th>
                    </tr>
                </thead>
                <tbody id="courseSectionsTableBody">
                    </tbody>
            </table>
        </div>

        <div class="data-card">
            <h2 class="card-title">Withdrawal Request Breakdown</h2>
            <ul class="distribution-list" id="withdrawalReasonsList">
                <li style="background-color: var(--background-light); padding: 15px; border-radius: 8px; border: 1px solid #ddd;">
                    <span class="distribution-title">Total Requests</span>
                    <span class="distribution-count" id="totalRequestsSummary">0</span>
                </li>
                <li>
                    <span class="distribution-title">Approval Rate</span>
                    <span class="distribution-count highlight-green" id="approvedRateSummary">0%</span>
                </li>
                <li style="font-weight: 600;">
                    <span class="distribution-title">Pending Requests</span>
                    <span class="distribution-count highlight-yellow" id="pendingRequestsSummary">0</span>
                </li>
                </ul>
        </div>
    </div>

</div>

<script>
    const collegeDeptMap = <?= json_encode($departmentOptions) ?>;
    let collegeChartInstance = null;
    let departmentChartInstance = null;

    // --- 1. Update Functions ---

    function updateKPIs(data) {
        document.getElementById('totalStudents').textContent = parseInt(data.total_students).toLocaleString();
        document.getElementById('totalCourses').textContent = parseInt(data.total_courses).toLocaleString();
        document.getElementById('totalSlots').textContent = parseInt(data.total_enrollment_slots).toLocaleString();
        document.getElementById('pendingRequests').textContent = parseInt(data.pending_requests).toLocaleString();
        
        document.getElementById('totalRequestsSummary').textContent = parseInt(data.total_withdrawal_requests).toLocaleString();
        document.getElementById('approvedRateSummary').textContent = data.approved_rate + '%';
        document.getElementById('pendingRequestsSummary').textContent = parseInt(data.pending_requests).toLocaleString();
    }

    function updateCourseTable(rows) {
        const tbody = document.getElementById('courseSectionsTableBody');
        tbody.innerHTML = '';
        
        if (rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">No data found for current filters.</td></tr>';
            return;
        }

        rows.forEach(row => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${row.course_name}</td>
                <td>${row.section}</td>
                <td>${row.college}</td>
                <td>${row.department}</td>
                <td style="font-weight: 700; color: var(--accent-red);">${parseInt(row.enrollment).toLocaleString()}</td>
            `;
            tbody.appendChild(tr);
        });
    }

    function updateReasonsList(reasons) {
        const list = document.getElementById('withdrawalReasonsList');
        // Remove old dynamic reasons, but keep the summary KPIs at the top
        list.querySelectorAll('.reason-item').forEach(item => item.remove());

        // Find the index after the fixed summary elements (Total, Rate, Pending)
        const insertionIndex = 3; 
        
        for (const [reason, count] of Object.entries(reasons)) {
            const li = document.createElement('li');
            li.className = 'reason-item';
            li.innerHTML = `
                <span>${reason}</span>
                <span class="distribution-count highlight-red">${parseInt(count).toLocaleString()}</span>
            `;
            // Insert after the summary section
            list.insertBefore(li, list.children[insertionIndex] ? list.children[insertionIndex] : null);
        }
    }

    // --- 2. Chart Rendering ---

    function renderCharts(data) {
        const collegeCtx = document.getElementById('collegeEnrollmentChart').getContext('2d');
        if (collegeChartInstance) collegeChartInstance.destroy();

        collegeChartInstance = new Chart(collegeCtx, {
            type: 'bar',
            data: {
                labels: Object.keys(data.colleges),
                datasets: [{
                    // REMOVED: label: 'Enrolled Students',
                    data: Object.values(data.colleges),

                    // MULTI-COLOR BARS
                    backgroundColor: [
                        '#004aad', // Blue
                        '#cc0000', // Red
                        '#28a745', // Green
                        '#ffc107', // Yellow
                        '#17a2b8', // Teal
                        '#6f42c1', // Purple
                    ],
                    borderColor: [
                        '#003380',
                        '#990000',
                        '#1e7e34',
                        '#d39e00',
                        '#117a8b',
                        '#59359a',
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',

                // HIDE THE LEGEND (removes “Enrolled Students” above the chart)
                plugins: {
                    legend: { display: false }
                }
            }
        });
        
        const deptCtx = document.getElementById('departmentEnrollmentChart').getContext('2d');
        if (departmentChartInstance) departmentChartInstance.destroy();

        departmentChartInstance = new Chart(deptCtx, {
            type: 'doughnut',
            data: {
                labels: Object.keys(data.departments),
                datasets: [{
                    data: Object.values(data.departments),
                    backgroundColor: ['#004aad', '#cc0000', '#28a745', '#ffc107', '#17a2b8', '#6f42c1'],
                    hoverOffset: 4
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    // --- 3. Main AJAX Fetch ---

    async function fetchData() {
        const semester = document.getElementById('semester-filter').value;
        const college = document.getElementById('college-filter').value;
        const department = document.getElementById('department-filter').value;

        const formData = new FormData();
        formData.append('semester', semester);
        formData.append('college', college);
        formData.append('department', department);

        try {
            const response = await fetch('fetch_analytics.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.error) { console.error('Server Error:', data.error); return; }

            updateKPIs(data);
            updateCourseTable(data.course_sections);
            updateReasonsList(data.reasons);
            renderCharts(data);

        } catch (error) {
            console.error('Fetch error:', error);
        }
    }

    // --- 4. College -> Department Logic (FIXED FILTER LOGIC) ---

    function handleCollegeChange() {
        const selectedCollege = document.getElementById('college-filter').value;
        const deptSelect = document.getElementById('department-filter');

        deptSelect.innerHTML = '<option value="all">All Departments</option>';
        let deptsToShow = [];

        if (selectedCollege === 'all') {
            // Collect all unique departments from all colleges
            Object.values(collegeDeptMap).forEach(arr => { deptsToShow = deptsToShow.concat(arr); });
            deptsToShow = [...new Set(deptsToShow)];
        } else if (collegeDeptMap[selectedCollege]) {
            deptsToShow = collegeDeptMap[selectedCollege];
        }

        deptsToShow.sort();
        deptsToShow.forEach(dept => {
            const opt = document.createElement('option');
            opt.value = dept;
            opt.textContent = dept;
            deptSelect.appendChild(opt);
        });

        // FIX: The filter value for Department must be reset to 'all' here 
        // to correctly filter the data fetch, as its options have just changed.
        deptSelect.value = 'all'; 

        fetchData();
    }

    // --- 5. Listeners ---

    document.addEventListener('DOMContentLoaded', () => {
        // Initial setup and fetch
        handleCollegeChange(); 
        
        // Listeners for simple changes (Semester, Department)
        document.getElementById('semester-filter').addEventListener('change', fetchData);
        // We MUST re-add the department listener here because handleCollegeChange resets its value
        document.getElementById('department-filter').addEventListener('change', fetchData);
        
        // Listener for complex change (College)
        document.getElementById('college-filter').addEventListener('change', handleCollegeChange);
    });
</script>

<?php 
// --- LINKING FOOTER (SAFE INCLUDE) ---
// This checks if the file exists before including it to prevent crashes
if (file_exists('admin_footer.php')) {
    include 'admin_footer.php';
} else {
    // If the file is missing, we close the tags manually so the page still loads
    echo "</body></html>";
}
?>