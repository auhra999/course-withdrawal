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

// Set the current page title and include the shared header
$currentPage = 'Academic Management';
include 'admin_Header.php';

$message = "";

// -------------------------
// POST handling (add / delete)
// -------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // ADD STUDENT
  if (isset($_POST['add_student'])) {
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $last_name = trim($_POST['last_name']);
    $college = $_POST['college'];
    $department = $_POST['department'];
    $course_section = $_POST['course_section'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];

    // Use password_hash column and a secure hash
    $password_hash = password_hash('123456', PASSWORD_DEFAULT);
    $full_name = trim("$first_name $middle_name $last_name");

    $stmt = $mysqli->prepare("INSERT INTO students (first_name, middle_name, last_name, full_name, college, department, course_section, email, phone, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssss", $first_name, $middle_name, $last_name, $full_name, $college, $department, $course_section, $email, $phone, $password_hash);
    if ($stmt->execute()) {
      // generate student_id from auto-increment id
      $last_id = $stmt->insert_id;
      $year = date('Y');
      $student_id = sprintf("%s-%04d", $year, $last_id);
      $upd = $mysqli->prepare("UPDATE students SET student_id = ? WHERE id = ?");
      $upd->bind_param('si', $student_id, $last_id);
      $upd->execute();
      $upd->close();
      $message = "✅ Student added: {$student_id}";
    } else {
      $message = "❌ Error adding student: " . htmlspecialchars($stmt->error);
    }
    $stmt->close();
  }

  // ADD COURSE
  if (isset($_POST['add_course'])) {
    $course_code = trim($_POST['course_code']);
    $course_name = trim($_POST['course_name']);
    $course_college = trim($_POST['course_college']);
    $course_department = trim($_POST['course_department']);

    if ($course_code && $course_name && $course_college && $course_department) {
      $stmt = $mysqli->prepare("INSERT INTO courses (course_code, course_name, college, department) VALUES (?, ?, ?, ?)");
      $stmt->bind_param('ssss', $course_code, $course_name, $course_college, $course_department);
      if ($stmt->execute()) {
        $message = "✅ Course added: " . htmlspecialchars($course_code);
      } else {
        $message = "❌ Error adding course: " . htmlspecialchars($stmt->error);
      }
      $stmt->close();
    } else {
      $message = "⚠️ Fill all course fields to add a course.";
    }
  }

  // DELETE COURSE
  if (isset($_POST['delete_course'])) {
    $delete_code = $_POST['delete_course'];

    $stmt = $mysqli->prepare("DELETE FROM courses WHERE course_code = ?");
    $stmt->bind_param('s', $delete_code);
    if ($stmt->execute()) {
      // Redirect after successful delete to force fresh DB re-query and avoid stale JS data
      $stmt->close();
      header("Location: add_student.php");
      exit;
    } else {
      $message = "❌ Error deleting course: " . htmlspecialchars($stmt->error);
      $stmt->close();
    }
  }
}

// Fetch fresh course list (always done on page render)
$courses_result = $mysqli->query("SELECT * FROM courses ORDER BY course_code ASC");
$courses_list = [];
if ($courses_result) {
  while ($r = $courses_result->fetch_assoc()) {
    $courses_list[] = $r;
  }
  $courses_result->free();
}
?>

<style>
body {
  min-height: 100vh;
}

.form-card {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 6px 20px rgba(0,0,0,0.15);
  padding: 40px;
  width: 90%;
  max-width: 1250px;
  margin: 0 auto 35px;
  box-sizing: border-box;
}

h1, h2 {
  text-align: center;
  color: #000;
  margin-bottom: 20px;
}

.dual-flex {
  display: flex;
  justify-content: space-between;
  gap: 40px;
}
.half-side { flex: 1; }

.section-title {
  font-size: 18px;
  font-weight: bold;
  color: #cc0000;
  border-bottom: 2px solid #cc0000;
  padding-bottom: 5px;
  text-align: center;
  margin: 0 auto 15px auto;
  width: 60%;
  max-width: 300px;
}

.half-side input,
.half-side select {
  width: 85%;
  max-width: 400px;
  margin: 0 auto 12px auto;
  display: block;
  padding: 9px 10px;
  border: 1px solid #999999ff;
  border-radius: 6px;
  font-size: 15px;
  box-sizing: border-box;
}

.half-side label {
  width: 85%;
  max-width: 400px;
  margin: 0 auto 5px auto;
  display: block;
  font-weight: 600;
  color: #333;
  text-align: left;
}

button {
  width: 40%;
  max-width: 180px;
  margin: 15px auto 0 auto;
  display: block;
  background: #cc0000;
  color: white;
  border: none;
  border-radius: 6px;
  padding: 10px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s ease, transform 0.15s ease;
  text-align: center;
}
button:hover {
  background: #a80000;
  transform: scale(1.05);
}

.half-side:last-child button[name="add_student"] {
  margin-top: 8px;
  display: block;
  margin-left: auto;
  margin-right: auto;
  width: 60%;
  max-width: 200px;
}

table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 15px;
  font-size: 13px;
}
th, td {
  border: 1px solid #000000ff;
  padding: 10px;
  text-align: center;
}
th { background: #cc0000; color: white; }

#courseTable {
  width: 100%;
  margin: 0 auto;
  table-layout: auto;
  border-collapse: collapse;
  word-wrap: break-word;
  box-sizing: border-box;
}

#courseTable td form {
  display: flex;
  justify-content: center;
}
#courseTable .delete-btn {
  display: flex;
  justify-content: center;
  align-items: center;
  background: #cc0000;
  color: #fff;
  border: none;
  border-radius: 6px;
  padding: 8px 20px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  text-align: center;
  min-width: 75px;
  transition: background 0.2s ease, transform 0.15s ease;
}
#courseTable .delete-btn:hover {
  background: #a80000;
  transform: scale(1.05);
}
.filter-box {
  position: relative;
  display: flex;
  justify-content: space-between;
  margin-bottom: 10px;
  gap: 15px;
}
.filter-box input,
.filter-box select {
  flex: 1;
  height: 42px;
  padding: 8px 10px;
  border: 1px solid #ccc;
  border-radius: 6px;
  font-size: 14px;
  box-sizing: border-box;
}
.suggestions {
  position: absolute;
  top: 42px;
  left: 0;
  right: 0;
  background: white;
  border: 1px solid #ccc;
  border-radius: 6px;
  max-height: 180px;
  overflow-y: auto;
  display: none;
  z-index: 1000;
}
.suggestions div {
  padding: 8px;
  cursor: pointer;
}
.suggestions div:hover {
  background: #f0f0f0;
}
</style>

<div class="main-wrapper">

  <div class="form-card">
    <h1>Add Student</h1>

    <?php if ($message): ?>
      <div style="text-align:center; margin-bottom:12px; color:<?= strpos($message,'✅')!==false ? 'green' : 'red' ?>; font-weight:600;">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <form method="POST">
      <div class="dual-flex">
        <div class="half-side">
          <div class="section-title">Student Information</div>
          <label>First Name</label><input type="text" name="first_name" required>
          <label>Middle Name</label><input type="text" name="middle_name">
          <label>Last Name</label><input type="text" name="last_name" required>
          <label>Email</label><input type="email" name="email" required>
          <label>Phone Number</label><input type="text" name="phone" required>
        </div>

        <div class="half-side">
          <div class="section-title">Course Information</div>
          <label>College</label>
          <select id="college" name="college" required><option value="">Select College</option></select>
          <label>Department</label>
          <select id="department" name="department" required><option value="">Select Department</option></select>
          <label>Course & Section</label>
          <input type="text" name="course_section" placeholder="e.g. BSIT 3A" required>
          <button type="submit" name="add_student">➕ Add Student</button>
        </div>
      </div>
    </form>
  </div>

  <div class="form-card" style="max-width: 1600px; width: 95%;">
    <h2>Manage Courses</h2>
    <div class="dual-flex">
      <form method="POST" class="half-side">
        <div class="section-title">Add Course</div>
        <label>Course Code</label><input type="text" name="course_code" required>
        <label>Course Name</label><input type="text" name="course_name" required>
        <label>College</label><select id="course_college" name="course_college" required><option value="">Select College</option></select>
        <label>Department</label><select id="course_department" name="course_department" required><option value="">Select Department</option></select>
        <button type="submit" name="add_course">➕ Add Course</button>
      </form>

      <div class="half-side" style="position:relative;">
        <div class="section-title">Delete Course</div>
        <div class="filter-box">
          <div style="flex:1; position:relative;">
            <input type="text" id="searchCourse" placeholder="Search by course code...">
            <div class="suggestions" id="deleteSuggestions"></div>
          </div>
          <select id="filterCollege">
            <option value="">🎓 All Colleges</option>
          </select>
          <select id="filterDepartment" disabled>
            <option value="">🏢 All Departments</option>
          </select>
        </div>

        <table id="courseTable">
          <thead><tr><th>Code</th><th>Name</th><th>College</th><th>Department</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($courses_list as $c): ?>
            <tr>
              <td><?= htmlspecialchars($c['course_code']) ?></td>
              <td><?= htmlspecialchars($c['course_name']) ?></td>
              <td><?= htmlspecialchars($c['college']) ?></td>
              <td><?= htmlspecialchars($c['department']) ?></td>
              <td>
                <form method="POST" onsubmit="return confirm('Delete this course?');">
                  <input type="hidden" name="delete_course" value="<?= htmlspecialchars($c['course_code']) ?>">
                  <button type="submit" class="delete-btn">❌ Delete</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($courses_list)): ?>
            <tr><td colspan="5">No courses available.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<script>
const departmentOptions = {
  "College of Engineering": ["Civil Engineering", "Mechanical Engineering", "Electrical Engineering", "Computer Engineering"],
  "College of Agriculture": ["Agricultural Economics", "Agronomy", "Animal Science"],
  "College of Law": ["Law Department"],
  "College of Liberal Arts": ["Political Science", "Communication", "History"],
  "College of Nursing": ["Nursing Department"],
  "College of Asian and Islamic Studies": ["Islamic Studies", "Asian Studies"],
  "College of Computing Studies": ["Computer Science", "Information Technology", "Associate in Computer Technology"],
  "College of Forestry and Environmental Studies": ["Forestry", "Environmental Management"],
  "College of Criminal Justice Education": ["Criminology", "Forensic Studies"],
  "College of Home Economics": ["Nutrition", "Family Resource Management"],
  "College of Medicine": ["General Medicine", "Surgery", "Pediatrics"],
  "College of Public Administration and Development Studies": ["Public Administration", "Development Studies"],
  "College of Sports Science and Physical Education": ["Sports Science", "Physical Education"],
  "College of Science and Mathematics": ["Biology", "Chemistry", "Mathematics", "Physics"],
  "College of Social Work and Community Development": ["Social Work", "Community Development"],
  "College of Teacher Education": ["Elementary Education", "Secondary Education", "Special Education"],
  "College of Business and Accountancy": ["Accountancy","Business Administration","Marketing Management","Financial Management","Economics"],
  "College of Arts and Humanities": ["Communication","English Language Studies","Visual Arts","Psychology","Philosophy"],
  "College of Nursing and Health Sciences": ["Nursing","Pharmacy","Medical Technology","Public Health"]
};

function populateColleges() {
  const colleges = Object.keys(departmentOptions);
  [document.getElementById('college'), document.getElementById('course_college'), document.getElementById('filterCollege')].forEach(select => {
    if(select.options.length <= 1) {
      colleges.forEach(col => {
        const opt = document.createElement('option');
        opt.value = col; opt.textContent = col;
        select.appendChild(opt);
      });
    }
  });
}

function setupDynamicDropdown(collegeId, deptId) {
  document.getElementById(collegeId).addEventListener('change', function() {
    const selected = this.value;
    const dep = document.getElementById(deptId);
    dep.innerHTML = '<option value="">Select Department</option>';
    if (departmentOptions[selected]) {
      departmentOptions[selected].forEach(d => {
        const opt = document.createElement('option');
        opt.value = d; opt.textContent = d;
        dep.appendChild(opt);
      });
      dep.disabled = false;
    } else {
      dep.disabled = true;
    }
    applyCourseFilters();
  });
}

const coursesData = <?= json_encode($courses_list, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;

const searchCourse = document.getElementById('searchCourse');
const deleteSuggestions = document.getElementById('deleteSuggestions');
const courseRowsNodeList = document.querySelectorAll('#courseTable tbody tr');
let courseRows = Array.from(courseRowsNodeList);
const filterCollege = document.getElementById('filterCollege');
const filterDepartment = document.getElementById('filterDepartment');

function clearChildren(el){ while(el.firstChild) el.removeChild(el.firstChild); }

searchCourse.addEventListener('input', () => {
  const q = searchCourse.value.trim().toLowerCase();
  deleteSuggestions.innerHTML = '';
  if (!q) { deleteSuggestions.style.display = 'none'; applyCourseFilters(); return; }

  const matches = coursesData.filter(c => (c.course_code || '').toLowerCase().includes(q) || (c.course_name || '').toLowerCase().includes(q));
  if (matches.length === 0) { deleteSuggestions.style.display = 'none'; return; }

  matches.slice(0,10).forEach(c => {
    const div = document.createElement('div');
    div.textContent = `${c.course_code} - ${c.course_name}`;
    div.addEventListener('click', () => {
      searchCourse.value = c.course_code;
      deleteSuggestions.style.display = 'none';
      applyCourseFilters();
    });
    deleteSuggestions.appendChild(div);
  });
  deleteSuggestions.style.display = 'block';
  applyCourseFilters();
});

document.addEventListener('click', (e) => {
  if (!e.target.closest('#searchCourse')) deleteSuggestions.style.display = 'none';
});

filterDepartment.addEventListener('change', applyCourseFilters);
filterCollege.addEventListener('change', applyCourseFilters);

function applyCourseFilters() {
  const collegeFilter = filterCollege.value;
  const deptFilter = filterDepartment.value;
  const searchQuery = searchCourse.value.trim().toLowerCase();

  courseRows = Array.from(document.querySelectorAll('#courseTable tbody tr'));

  courseRows.forEach(row => {
    if (row.cells.length < 4) { row.style.display = 'none'; return; }

    const rowCode = row.cells[0].textContent.trim().toLowerCase();
    const rowName = row.cells[1].textContent.trim().toLowerCase();
    const rowCollege = row.cells[2].textContent.trim();
    const rowDept = row.cells[3].textContent.trim();
    let visible = true;

    if (collegeFilter && rowCollege !== collegeFilter) visible = false;
    if (deptFilter && rowDept !== deptFilter) visible = false;

    if (searchQuery && visible) {
      if (!(rowCode.includes(searchQuery) || rowName.includes(searchQuery))) visible = false;
    }

    row.style.display = visible ? '' : 'none';
  });
}

populateColleges();
setupDynamicDropdown('college', 'department');
setupDynamicDropdown('course_college', 'course_department');
setupDynamicDropdown('filterCollege', 'filterDepartment');
applyCourseFilters();
</script>
</body>
</html>
