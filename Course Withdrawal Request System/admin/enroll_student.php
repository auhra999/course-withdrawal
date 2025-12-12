<?php 
session_start();
require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['admin'])) {
  header('Location: login.php');
  exit;
}

// In add_student.php / enroll_student.php:
$allowed_roles = ['Super Admin', 'Teacher'];
if (!in_array($_SESSION['admin']['role'] ?? 'Guest', $allowed_roles)) {
    // Redirect to a safe page or show an error
    header('Location: dashboard.php?error=access_denied');
    exit;
}

$currentPage = 'Enroll Student'; 
include 'admin_Header.php'; 

// --- Data Fetching for Enrollment Form ---
$students_result = $mysqli->query("SELECT id, student_id, first_name, middle_name, last_name, CONCAT(first_name, ' ', IFNULL(middle_name, ''), ' ', last_name) as full_name, college, department, course_section FROM students ORDER BY full_name ASC");
$students = [];
while ($row = $students_result->fetch_assoc()) {
  $students[] = $row;
}

$courses_result = $mysqli->query("SELECT course_id, course_code, course_name, college, department FROM courses ORDER BY course_code ASC");
$courses = [];
while ($row = $courses_result->fetch_assoc()) {
  $courses[] = $row;
}

// --- Enrollment Submission Logic ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll_student'])) {
  $student_id = $_POST['student_id']; 
  $semester = $_POST['semester'];
  $academic_year = $_POST['academic_year'];
  $courses_data = json_decode($_POST['courses'], true);

  if (is_array($courses_data)) {
    foreach ($courses_data as $c) {
      $course_id = $c['id'];
      $instructor = trim($c['instructor']);

      $course_details_stmt = $mysqli->prepare("SELECT course_code, course_name FROM courses WHERE course_id=?");
      if (!$course_details_stmt) { error_log("Course details prepare failed: " . $mysqli->error); continue; }
      $course_details_stmt->bind_param("i", $course_id);
      $course_details_stmt->execute();
      $course_details = $course_details_stmt->get_result()->fetch_assoc();
      $course_details_stmt->close();

      if ($course_details) {
        $course_code = $course_details['course_code'];
        $course_name = $course_details['course_name'];

        $check = $mysqli->prepare("SELECT 1 FROM enrollments WHERE student_id=? AND course_id=? AND semester=? AND academic_year=?");
        if (!$check) { error_log("Duplicate check prepare failed: " . $mysqli->error); continue; }
        $check->bind_param("iiss", $student_id, $course_id, $semester, $academic_year);
        $check->execute();
        $check->store_result();

        if ($check->num_rows === 0) {
          $stmt = $mysqli->prepare("INSERT INTO enrollments (student_id, course_id, course_code, course_name, instructor, semester, academic_year, date_enrolled, status) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 'Enrolled')");
          if (!$stmt) { error_log("Insert prepare failed: " . $mysqli->error); $check->close(); continue; }
          $stmt->bind_param("iisssss", $student_id, $course_id, $course_code, $course_name, $instructor, $semester, $academic_year);
          $stmt->execute();
          $stmt->close();
        }
        $check->close();
      }
    }
  }
  header("Location: enroll_student.php");
  exit;
}

$enrollments_query = "
  SELECT e.enrollment_id,
           s.student_id,
           s.first_name, s.middle_name, s.last_name,
           s.college, s.department, s.course_section,
           e.course_code, e.course_name, e.instructor, e.semester, e.academic_year, e.date_enrolled
  FROM enrollments e
  JOIN students s ON e.student_id = s.id 
  ORDER BY e.date_enrolled DESC
";
$enrollments = $mysqli->query($enrollments_query);

$enrolled_data_for_js = [];
if ($enrollments->num_rows > 0) {
    $enrollments->data_seek(0);
    while ($row = $enrollments->fetch_assoc()) {
        $enrolled_data_for_js[] = [
            'student_id' => $row['student_id'], 
            'course_code' => $row['course_code'],
            'semester' => $row['semester'],
            'academic_year' => $row['academic_year'],
        ];
    }
    $enrollments->data_seek(0);
}
?> 

<style>
/* 🔑 FIX: This ensures the body background (set in admin_Header.php) fills the entire viewport height. */
body { 
    min-height: 100vh;
}

/* === MAIN LAYOUT ADJUSTMENTS === */
.page-content { padding: 60px 40px 40px; width: 100%; box-sizing: border-box; }

/* FIX: Reduced max-width to 950px to compress the box */
.form-container { 
    margin: 0 auto 40px auto; 
    background: #fff; 
    border-radius: 12px; 
    box-shadow: 0 6px 20px rgba(0,0,0,0.15); 
    padding: 20px 25px; 
    width: 90%; 
    max-width: 950px; /* Reduced from 1200px */
}

.form-content { display: flex; justify-content: space-between; align-items: flex-start; gap: 30px; flex-wrap: wrap; }

/* FIX: Adjusted Flex basis for better side-by-side fit */
.input-section { flex: 1 1 55%; display: flex; flex-direction: column; gap: 20px; }
.preview-section { flex: 1 1 35%; min-width: 300px; display: flex; flex-direction: column; }

.student-info-section, .course-details-section { padding: 15px 0; width: 100%; text-align: left; }
h1, h2, h3 { color: #333; margin-bottom: 15px; }
.student-info-section h3, .course-details-section h3 { text-align: left; margin-left: 0; }
.preview-section h3 { text-align: center; }
label { font-weight: 600; display: block; margin-bottom: 4px; text-align: left; font-size: 14px; }

input, select { padding: 8px; border: 1px solid #ccc; border-radius: 6px; margin-bottom: 12px; }
button { background: #cc0000; color: white; border: none; border-radius: 6px; padding: 10px 25px; cursor: pointer; font-weight: 600; }
button:hover { background: #a80000; }

.searchable-dropdown { position: relative; display: block; width: 100%; margin: 0 0 8px 0; }
.suggestions { position: absolute; background: #fff; border: 1px solid #ccc; width: 100%; max-height: 180px; overflow-y: auto; display: none; z-index: 999; left: 0; right: 0; text-align: left; }
.suggestions div { padding: 8px; cursor: pointer; border-bottom: 1px solid #eee; }
.suggestions div:hover { background: #f0f0f0; }
.suggestion-detail { font-size: 0.9em; color: #666; display: block; }

table { width: 100%; border-collapse: collapse; font-size: 14px; }
th, td { border: 1px solid #000000ff; padding: 10px; text-align: center; }
th { background: #cc0000; color: white; }

/* FIX: Changed inputs to 100% width to fill the narrower columns properly */
#enrollForm input[type="text"],
#enrollForm input[type="email"],
#enrollForm select { 
    width: 100%; /* Changed from max-width: 70% */
    margin: 0 0 10px 0; 
    display: block; 
    padding: 8px 10px; 
    border-radius: 6px; 
    font-size: 14px; 
    box-sizing: border-box; 
    text-align: left; 
}

#enrollForm .searchable-dropdown { 
    width: 100%; /* Changed from max-width: 70% */
}
#enrollForm .searchable-dropdown > input { width: 100%; margin: 0; }

#addCourseBtn { 
    margin: 10px 0 0 0; 
    width: 100%; /* Full width button */
    display: block; 
}
.preview-section button[type="submit"] { width: 100%; max-width: none; margin-top: 15px; }

/* Filter Panel Styling */
.filter-group { display: flex; gap: 10px; margin-bottom: 5px; width: 100%; }
.filter-group > div { flex: 1; display: flex; flex-direction: column; }

.enrolled-section { margin: 0 auto 40px auto; background: #fff; border-radius: 12px; box-shadow: 0 6px 20px rgba(0,0,0,0.15); padding: 30px; width: 90%; max-width: 1200px; box-sizing: border-box; }
.enrolled-section h2 { text-align: center; }
.filter-panel { display: flex; flex-wrap: nowrap; justify-content: space-between; align-items: stretch; gap: 0.8%; margin-bottom: 20px; padding: 8px 0; box-sizing: border-box; overflow-x: auto; }
.filter-panel > * { flex: 0 0 13.5%; min-width: 150px; box-sizing: border-box; display: flex; align-items: center; }
.filter-panel input[type="text"], .filter-panel select { width: 100%; height: 44px; padding: 0 12px; font-size: 14px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; line-height: 1; background-color: #fff; }
.filter-actions { display: flex; justify-content: center; align-items: center; width: 100%; margin-top: 18px; margin-bottom: 30px; }
#clearFilters { background: #cc0000; color: #fff; border: none; border-radius: 8px; padding: 10px 26px; font-size: 15px; font-weight: 600; cursor: pointer; transition: background 0.2s ease; }
#clearFilters:hover { background: #a80000; transform: scale(1.05); }

@media (max-width: 900px) {
  .form-content { flex-direction: column; }
  .input-section, .preview-section { flex: 1 1 100%; width: 100%; }
}
</style>

<div class="page-content"> 
  
    <div class="form-container">
    <div style="background: #e9e9e9ff; border-radius: 10px; padding: 25px; border: 2px solid #ddd;">
      <h1 style="text-align:center; color:#333; margin-bottom:25px; font-size: 24px;">📚 Enroll Student</h1>
      <form method="POST" id="enrollForm">
        <input type="hidden" name="courses" id="coursesData">
        <div class="form-content">
            
            <div class="input-section">
                
                <div class="student-info-section">
                    <h3>Student Information</h3> 
                    <label>College</label>
                    <select id="filterCollege"><option value="">Select College</option></select>
                    <label>Department</label>
                    <select id="filterDepartment"><option value="">Select Department</option></select>
                    <label>Search Student</label>
                    <div class="searchable-dropdown">
                      <input type="text" id="studentSearch" placeholder="Search by name, ID, or section..." autocomplete="off">
                      <div class="suggestions" id="studentSuggestions"></div>
                    </div>
                    <input type="hidden" name="student_id" id="selectedStudent">
                </div>

                <div class="course-details-section">
                    <h3>Course Enrollment Details</h3>
                    
                    <div class="filter-group">
                        <div>
                            <label>College</label>
                            <select id="courseFilterCollege"><option value="">Select College</option></select>
                        </div>
                        <div>
                            <label>Department</label>
                            <select id="courseFilterDepartment" disabled><option value="">Select Department</option></select>
                        </div>
                    </div>                    
                    
                    <label>Course (Filtered)</label>
                    <div class="searchable-dropdown">
                      <input type="text" id="courseSearch" placeholder="Type course code or name..." autocomplete="off">
                      <div class="suggestions" id="courseSuggestions"></div>
                    </div>
                    <input type="hidden" id="selectedCourse">
                    
                    <label>Instructor</label>
                    <input type="text" id="instructorInput" placeholder="Enter instructor name">
                    
                    <label>Semester</label>
                    <select name="semester" id="semester" required>
                      <option value="">Select Semester</option>
                      <option>1st Semester</option><option>2nd Semester</option><option>Summer</option>
                    </select>
                    
                    <label>Academic Year</label>
                    <input type="text" id="academic_year" name="academic_year" placeholder="e.g. 2025-2026" required>
                    
                    <button type="button" id="addCourseBtn">➕ Add Course to Preview</button>
                </div>
            </div>

            <div class="preview-section preview-card">
              <h3 style="text-align:center; margin-top:0;">Selected Courses Preview</h3>
              <div style="flex-grow: 1; overflow-y: auto; margin-bottom: 10px; border: 1px solid #ccc; border-radius: 6px; background: #fff; max-height: 400px;">
                  <table id="previewTable" style="border: none;">
                    <thead><tr><th>Code</th><th>Instructor</th><th>Action</th></tr></thead>
                    <tbody><tr><td colspan="3">No courses added yet.</td></tr></tbody>
                  </table>
              </div>
              <button type="submit" name="enroll_student">📚 Enroll Student</button>
            </div>
        </div>
      </form>
    </div>
  </div>

    <div class="enrolled-section">
    <h2>Enrolled Students</h2>
    
        <div class="filter-panel">
            <div class="searchable-dropdown">
                <input type="text" id="filterStudent" placeholder="🔍 Student Name/ID">
                <div class="suggestions" id="studentFilterSuggestions"></div>
            </div>
            <input type="text" id="filterCourseSection" placeholder="📘 Course & Section">
            <select id="filterCollege2"><option value="">🏫 All Colleges</option></select>
            <select id="filterDepartment2" disabled><option value="">🏢 All Departments</option></select>
            <div class="searchable-dropdown">
                <input type="text" id="filterCourseSubject" placeholder="📖 Course / Subject">
                <div class="suggestions" id="subjectFilterSuggestions"></div>
            </div>
            <select id="filterSemester"><option value="">🗓️ All Semesters</option><option>1st Semester</option><option>2nd Semester</option><option>Summer</option></select>
            <input type="text" id="filterYear" placeholder="📅 Academic Year">
    </div>
    
        <div class="filter-actions">
      <button id="clearFilters">❌ Clear Filters</button>
    </div>

  <table id="enrolledTable">
    <thead>
      <tr>
        <th>Student ID</th><th>First Name</th><th>Middle Name</th><th>Last Name</th>
        <th>College</th><th>Department</th><th>Course & Section</th><th>Course</th>
        <th>Instructor</th><th>Semester</th><th>Academic Year</th><th>Date Enrolled</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($enrollments && $enrollments->num_rows > 0): while ($row = $enrollments->fetch_assoc()): ?>
        <tr data-student-id="<?= htmlspecialchars($row['student_id']) ?>">
          <td><?= htmlspecialchars($row['student_id']) ?></td>
          <td><?= htmlspecialchars($row['first_name']) ?></td>
          <td><?= htmlspecialchars($row['middle_name']) ?></td>
          <td><?= htmlspecialchars($row['last_name']) ?></td>
          <td><?= htmlspecialchars($row['college']) ?></td>
          <td><?= htmlspecialchars($row['department']) ?></td>
          <td><?= htmlspecialchars($row['course_section']) ?></td>
          <td><?= htmlspecialchars($row['course_code'] . " - " . $row['course_name']) ?></td>
          <td><?= htmlspecialchars($row['instructor']) ?></td>
          <td><?= htmlspecialchars($row['semester']) ?></td>
          <td><?= htmlspecialchars($row['academic_year']) ?></td>
          <td><?= htmlspecialchars($row['date_enrolled']) ?></td>
        </tr>
      <?php endwhile; else: ?>
        <tr><td colspan="12">No students enrolled yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div> 
<script>
// Data exported from PHP
const students = <?= json_encode($students, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
const courses = <?= json_encode($courses, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
const allEnrollments = <?= json_encode($enrolled_data_for_js, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;

// Hardcoded departments
const departmentOptions = {"College of Engineering": ["Civil Engineering","Mechanical Engineering","Electrical Engineering","Computer Engineering","Electronics Engineering"],"College of Computing Studies": ["Computer Science","Information Technology","Associate in Computer Technology","Information Systems"],"College of Science and Mathematics": ["Biology","Chemistry","Mathematics","Physics","Environmental Science"],"College of Agriculture": ["Agricultural Economics","Agronomy","Animal Science","Fisheries","Soil Science"],"College of Law": ["Law Department","Legal Management","Juris Doctor"],"College of Liberal Arts": ["Political Science","Communication","History","Philosophy","English"],"College of Nursing": ["Nursing","Midwifery","Health Care Management"],"College of Asian and Islamic Studies": ["Islamic Studies","Asian Studies"],"College of Forestry and Environmental Studies": ["Forestry","Environmental Management"],"College of Criminal Justice Education": ["Criminology","Forensic Studies"],"College of Home Economics": ["Nutrition","Family Resource Management","Hospitality Management"],"College of Medicine": ["General Medicine","Surgery","Pediatrics","Internal Medicine"],"College of Public Administration and Development Studies": ["Public Administration","Development Studies","Local Governance"],"College of Sports Science and Physical Education": ["Sports Science","Physical Education","Coaching"],"College of Social Work and Community Development": ["Social Work","Community Development"],"College of Teacher Education": ["Elementary Education","Secondary Education","Special Education"],"College of Business and Accountancy": ["Accountancy","Business Administration","Marketing Management","Financial Management","Economics"],"College of Arts and Humanities": ["Communication","English Language Studies","Visual Arts","Psychology","Philosophy"],"College of Nursing and Health Sciences": ["Nursing","Pharmacy","Medical Technology","Public Health"]};

// --- Initialization ---
function populateCollegeSelects() {
  const collegeKeys = Object.keys(departmentOptions);
  const selects = [document.getElementById('filterCollege'), document.getElementById('filterCollege2'), document.getElementById('courseFilterCollege')]; 
  selects.forEach(sel => {
    if(sel.options.length <= 1) { 
      collegeKeys.forEach(col => {
        const opt = document.createElement('option');
        opt.value = col; opt.textContent = col;
        sel.appendChild(opt);
      });
    }
  });
}

function populateDepartmentSelect(college, deptSelect, includeAllOption = true) {
  deptSelect.innerHTML = '';
  const isFilterTable = deptSelect.id === 'filterDepartment2';

  if (includeAllOption) {
    const def = document.createElement('option');
    def.value = '';
    def.textContent = isFilterTable ? '🏢 All Departments' : 'Select Department';
    deptSelect.appendChild(def);
  } else if (!isFilterTable) {
    const def = document.createElement('option');
    def.value = '';
    def.textContent = 'Select Department';
    deptSelect.appendChild(def);
  }

  if (departmentOptions[college]) {
    departmentOptions[college].forEach(d => {
      const opt = document.createElement('option');
      opt.value = d; opt.textContent = d;
      deptSelect.appendChild(opt);
    });
    deptSelect.disabled = false;
  } else {
    deptSelect.disabled = true;
  }
}

populateCollegeSelects();

const mainCollege = document.getElementById('filterCollege');
const mainDepartment = document.getElementById('filterDepartment');
const courseFilterCollege = document.getElementById('courseFilterCollege');
const courseFilterDepartment = document.getElementById('courseFilterDepartment');
const filterCollege2 = document.getElementById('filterCollege2');
const filterDepartment2 = document.getElementById('filterDepartment2');

function clearChildren(el){ while(el.firstChild) el.removeChild(el.firstChild); }

function syncFilters(sourceId, value) {
    let newCollege = '';
    if (sourceId === 'filterCollege' || sourceId === 'courseFilterCollege' || sourceId === 'filterCollege2') {
        newCollege = value;
    } else {
        newCollege = mainCollege.value || courseFilterCollege.value || filterCollege2.value;
    }

    let newDepartment = '';
    if (sourceId === 'filterDepartment' || sourceId === 'courseFilterDepartment' || sourceId === 'filterDepartment2') {
        newDepartment = value;
    } else {
        newDepartment = mainDepartment.value || courseFilterDepartment.value || filterDepartment2.value;
    }

    if (sourceId !== 'filterCollege') mainCollege.value = newCollege;
    if (sourceId !== 'courseFilterCollege') courseFilterCollege.value = newCollege;
    if (sourceId !== 'filterCollege2') filterCollege2.value = newCollege;
    
    populateDepartmentSelect(newCollege, mainDepartment, false);
    populateDepartmentSelect(newCollege, courseFilterDepartment, false);
    populateDepartmentSelect(newCollege, filterDepartment2, true);
    
    if (sourceId !== 'filterDepartment' && newDepartment) {
        mainDepartment.value = departmentOptions[newCollege]?.includes(newDepartment) ? newDepartment : '';
    } else if (sourceId === 'filterDepartment') {
         mainDepartment.value = value;
    }
    
    if (sourceId !== 'courseFilterDepartment' && newDepartment) {
        courseFilterDepartment.value = departmentOptions[newCollege]?.includes(newDepartment) ? newDepartment : '';
    } else if (sourceId === 'courseFilterDepartment') {
         courseFilterDepartment.value = value;
    }
    
    if (sourceId !== 'filterDepartment2' && newDepartment) {
        filterDepartment2.value = departmentOptions[newCollege]?.includes(newDepartment) ? newDepartment : '';
    } else if (sourceId === 'filterDepartment2') {
         filterDepartment2.value = value;
    }

    updateStudentSuggestions(); 
    updateCourseSuggestions(); 
    filterEnrolledTable(); 
}

mainCollege.addEventListener('change', (e) => syncFilters('filterCollege', e.target.value));
mainDepartment.addEventListener('change', (e) => syncFilters('filterDepartment', e.target.value));
courseFilterCollege.addEventListener('change', (e) => syncFilters('courseFilterCollege', e.target.value));
courseFilterDepartment.addEventListener('change', (e) => syncFilters('courseFilterDepartment', e.target.value));
filterCollege2.addEventListener('change', (e) => syncFilters('filterCollege2', e.target.value));
filterDepartment2.addEventListener('change', (e) => syncFilters('filterDepartment2', e.target.value));

// --- Student Search ---
const studentSearch = document.getElementById('studentSearch');
const studentSuggestions = document.getElementById('studentSuggestions');
const selectedStudentInput = document.getElementById('selectedStudent');

function filterStudents(query, collegeFilter, deptFilter) {
  const q = query.trim().toLowerCase();
  return students.filter(s => {
    if (collegeFilter && s.college !== collegeFilter) return false;
    if (deptFilter && s.department !== deptFilter) return false;
    const fullName = [s.first_name, s.middle_name, s.last_name].filter(Boolean).join(' ').toLowerCase();
    const hay = `${fullName} ${s.student_id.toLowerCase()} ${(s.course_section || '').toLowerCase()}`;
    return hay.includes(q);
  });
}

function updateStudentSuggestions() {
  const q = studentSearch.value;
  const col = mainCollege.value;
  const dep = mainDepartment.value;

  const results = q || col || dep ? filterStudents(q, col, dep) : []; 
  clearChildren(studentSuggestions);
  
  if (results.length === 0) {
    studentSuggestions.style.display = 'none';
    return;
  }
  
  results.forEach(s => {
    const fullName = [s.first_name, s.middle_name, s.last_name].filter(Boolean).join(' ');
    const div = document.createElement('div');
    div.innerHTML = `<strong>${fullName}</strong><span class="suggestion-detail"><br>ID: ${s.student_id} | Sec: ${s.course_section || 'N/A'}</span>`;
    div.dataset.id = s.student_id;
    div.addEventListener('click', () => {
      studentSearch.value = `${fullName} (${s.student_id})`;
      selectedStudentInput.value = s.id; 
      studentSuggestions.style.display = 'none';
    });
    studentSuggestions.appendChild(div);
  });
  studentSuggestions.style.display = 'block';
}
studentSearch.addEventListener('input', updateStudentSuggestions);

document.addEventListener('click', (e) => {
  if (!e.target.closest('#studentSearch') && !e.target.closest('#studentSuggestions')) { 
    if (!selectedStudentInput.value) { studentSearch.value = ''; }
    studentSuggestions.style.display = 'none'; 
  }
  if (!e.target.closest('#courseSearch') && !e.target.closest('#courseSuggestions')) { courseSuggestions.style.display = 'none'; }
});

// --- Course Search ---
const courseSearch = document.getElementById('courseSearch');
const courseSuggestions = document.getElementById('courseSuggestions');
const selectedCourseInput = document.getElementById('selectedCourse');

function filterCourses(query, collegeFilter, deptFilter) {
  const q = query.trim().toLowerCase();
  return courses.filter(c => {
    if (collegeFilter && c.college !== collegeFilter) return false;
    if (deptFilter && c.department !== deptFilter) return false;
    const hay = ((c.course_code || '') + ' ' + (c.course_name || '')).toLowerCase();
    return hay.includes(q);
  });
}

function updateCourseSuggestions() {
  const q = courseSearch.value;
  const col = courseFilterCollege.value; 
  const dep = courseFilterDepartment.value; 
  
  const results = q || col || dep ? filterCourses(q, col, dep) : [];
  clearChildren(courseSuggestions);
  
  if (results.length === 0) {
    courseSuggestions.style.display = 'none';
    return;
  }
  
  results.forEach(c => {
    const div = document.createElement('div');
    div.textContent = `${c.course_code} - ${c.course_name} (${c.department || 'No Dept'})`;
    div.dataset.id = c.course_id;
    div.addEventListener('click', () => {
      courseSearch.value = div.textContent;
      selectedCourseInput.value = c.course_id;
      courseSuggestions.style.display = 'none';
    });
    courseSuggestions.appendChild(div);
  });
  courseSuggestions.style.display = 'block';
}
courseSearch.addEventListener('input', updateCourseSuggestions);

// --- Preview & Enroll ---
let selectedCourses = []; 
const previewTable = document.getElementById('previewTable').querySelector('tbody');
const coursesDataInput = document.getElementById('coursesData');
const addCourseBtn = document.getElementById('addCourseBtn');
const instructorInput = document.getElementById('instructorInput');

function refreshPreviewTable() {
  clearChildren(previewTable);
  if (selectedCourses.length === 0) {
    const tr = document.createElement('tr');
    const td = document.createElement('td');
    td.colSpan = 3;
    td.textContent = 'No courses added yet.';
    tr.appendChild(td);
    previewTable.appendChild(tr);
    coursesDataInput.value = '';
    return;
  }
  selectedCourses.forEach((c, idx) => {
    const tr = document.createElement('tr');
    const tdCourse = document.createElement('td');
    tdCourse.textContent = `${c.course_code}`;
    tdCourse.title = c.course_name;
    const tdInstructor = document.createElement('td');
    tdInstructor.textContent = c.instructor || '';
    const tdAction = document.createElement('td');
    const delBtn = document.createElement('button');
    delBtn.type = 'button';
    delBtn.textContent = 'Remove';
    delBtn.style.cssText = 'background: #ff4d4d; border: none; color: #fff; padding: 6px 10px; border-radius: 6px; cursor: pointer; font-size: 12px; margin: 0; width: auto;';
    
    delBtn.addEventListener('click', () => {
      selectedCourses.splice(idx, 1);
      refreshPreviewTable();
    });
    tdAction.appendChild(delBtn);
    tr.appendChild(tdCourse);
    tr.appendChild(tdInstructor);
    tr.appendChild(tdAction);
    previewTable.appendChild(tr);
  });
  coursesDataInput.value = JSON.stringify(selectedCourses.map(c => ({ id: c.id, instructor: c.instructor })));
}

addCourseBtn.addEventListener('click', () => {
  const studentId = selectedStudentInput.value;
  const courseId = selectedCourseInput.value;
  const course = courses.find(x => String(x.course_id) === String(courseId));
  const academicYear = document.getElementById('academic_year').value.trim();
  const semester = document.getElementById('semester').value;
  const instructor = instructorInput.value.trim();

  if (!studentId) { alert('Please select a student first.'); return; }
  if (!courseId) { alert('Please choose a course from suggestions.'); return; }
  if (!course) { alert('Selected course not found.'); return; }
  if (!academicYear || !semester) { alert('Please select a Semester and Academic Year.'); return; }
  if (selectedCourses.some(sc => String(sc.id) === String(courseId))) { alert('This course is already added to preview.'); return; }
  
  const isAlreadyEnrolled = allEnrollments.some(e => 
    e.student_id === studentId && 
    e.course_code === course.course_code && 
    e.semester === semester && 
    e.academic_year === academicYear
  );

  if(isAlreadyEnrolled) {
      alert(`Student ${studentId} is already enrolled in ${course.course_code} for ${semester}, ${academic_year}.`);
      return;
  }

  selectedCourses.push({ id: course.course_id, course_code: course.course_code, course_name: course.course_name, instructor });
  
  selectedCourseInput.value = '';
  courseSearch.value = '';
  instructorInput.value = '';
  refreshPreviewTable();
});

// --- Table Filtering ---
const filterStudentInput = document.getElementById('filterStudent');
const filterCourseSectionInput = document.getElementById('filterCourseSection');
const filterCourseSubjectInput = document.getElementById('filterCourseSubject');
const filterSemesterSelect = document.getElementById('filterSemester');
const filterYearInput = document.getElementById('filterYear'); 
const enrolledTableBody = document.querySelector('#enrolledTable tbody');
const tableRows = Array.from(enrolledTableBody.querySelectorAll('tr')); 

function filterEnrolledTable() {
  const studentQuery = filterStudentInput.value.toLowerCase().trim();
  const sectionQuery = filterCourseSectionInput.value.toLowerCase().trim();
  const collegeFilter = filterCollege2.value;
  const departmentFilter = filterDepartment2.value;
  const subjectQuery = filterCourseSubjectInput.value.toLowerCase().trim();
  const semesterFilter = filterSemesterSelect.value;
  const yearQuery = filterYearInput.value.toLowerCase().trim();
  
  tableRows.forEach(row => {
    if (row.cells.length <= 1 || row.classList.contains('no-data')) { 
        row.style.display = 'none'; 
        return; 
    }
    const studentId = row.cells[0].textContent.toLowerCase();
    const firstName = row.cells[1].textContent.toLowerCase();
    const middleName = row.cells[2].textContent.toLowerCase();
    const lastName = row.cells[3].textContent.toLowerCase();
    const college = row.cells[4].textContent;
    const department = row.cells[5].textContent;
    const courseSection = row.cells[6].textContent.toLowerCase();
    const course = row.cells[7].textContent.toLowerCase(); 
    const semester = row.cells[9].textContent;
    const academicYear = row.cells[10].textContent.toLowerCase();

    const fullName = `${firstName} ${middleName} ${lastName}`.trim();
    const studentMatch = (studentId.includes(studentQuery) || fullName.includes(studentQuery));
    const sectionMatch = courseSection.includes(sectionQuery);
    const collegeMatch = !collegeFilter || college === collegeFilter;
    const departmentMatch = !departmentFilter || department === departmentFilter;
    const subjectMatch = course.includes(subjectQuery);
    const semesterMatch = !semesterFilter || semester === semesterFilter;
    const yearMatch = academicYear.includes(yearQuery);

    if (studentMatch && sectionMatch && collegeMatch && departmentMatch && subjectMatch && semesterMatch && yearMatch) {
      row.style.display = 'table-row';
    } else {
      row.style.display = 'none';
    }
  });

  const visibleDataRows = tableRows.filter(row => row.cells.length > 1 && row.style.display === 'table-row');
  let noDataRow = enrolledTableBody.querySelector('tr td[colspan="12"]');
  if (!noDataRow) {
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = 12;
      tr.appendChild(td);
      enrolledTableBody.appendChild(tr);
      noDataRow = td;
  }
  
  if (visibleDataRows.length === 0) {
      noDataRow.parentNode.style.display = 'table-row';
      noDataRow.textContent = students.length > 0 ? 'No enrolled students match your filters.' : 'No students enrolled yet.';
  } else {
      noDataRow.parentNode.style.display = 'none';
  }
}

populateCollegeSelects();
refreshPreviewTable();
filterEnrolledTable(); 

filterStudentInput.addEventListener('input', filterEnrolledTable);
filterCourseSectionInput.addEventListener('input', filterEnrolledTable);
filterCourseSubjectInput.addEventListener('input', filterEnrolledTable);
filterSemesterSelect.addEventListener('change', filterEnrolledTable);
filterYearInput.addEventListener('input', filterEnrolledTable);

document.getElementById('clearFilters').addEventListener('click', () => {
  filterStudentInput.value = '';
  filterCourseSectionInput.value = '';
  filterCourseSubjectInput.value = '';
  filterSemesterSelect.value = '';
  filterYearInput.value = '';
  mainCollege.value = '';
  courseFilterCollege.value = '';
  syncFilters('clearFilters', '');
});

populateDepartmentSelect(courseFilterCollege.value, courseFilterDepartment, false);
</script>
</body>
</html>