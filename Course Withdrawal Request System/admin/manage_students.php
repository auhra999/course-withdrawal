<?php
// File: Course Withdrawal Request System/admin/manage_students.php
// This page manages the list of registered students (View, Edit, Delete) with filtering capabilities.

session_start();
// Use the new configuration setup
require_once __DIR__ . '/../config.php';

// Basic connection check
if (!isset($mysqli) || $mysqli->connect_error) {
    die("Error: Could not establish database connection. Please check config.php.");
}

// Only allow admins
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

$currentPage = 'Manage Students';
// Assuming the admin_Header.php includes Bootstrap/FontAwesome setup, and closes the necessary tags like <body>
include 'admin_Header.php'; 

$message = '';

// ---------------------------
// Handle POST actions
// ---------------------------

// Helper: sanitize input (simple)
function s($v) {
    return trim($v);
}

// Delete student (we rely on ON DELETE CASCADE to remove enrollments/withdrawals)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_student'])) {
    $student_id = s($_POST['student_id'] ?? '');

    if ($student_id !== '') {
        // Use a transaction for safety
        $mysqli->begin_transaction();
        
        try {
            // 1. Delete associated withdrawal requests (Explicitly deleting requests first is safer)
            $stmt_req = $mysqli->prepare("DELETE FROM withdrawal_requests WHERE student_id = ?");
            if (!$stmt_req) throw new Exception("Prepare failed (requests): " . htmlspecialchars($mysqli->error));
            $stmt_req->bind_param("s", $student_id);
            $stmt_req->execute();
            $stmt_req->close();

            // 2. Delete the student (which cascades to enrollments, and then withdrawals via enrollment_id)
            $stmt_student = $mysqli->prepare("DELETE FROM students WHERE student_id = ?");
            if (!$stmt_student) throw new Exception("Prepare failed (student): " . htmlspecialchars($mysqli->error));
            $stmt_student->bind_param("s", $student_id);

            if ($stmt_student->execute()) {
                $mysqli->commit();
                $message = "🗑️ Student account deleted (related data removed successfully).";
            } else {
                throw new Exception("Execution failed (student): " . htmlspecialchars($stmt_student->error));
            }
            $stmt_student->close();
        } catch (Exception $e) {
            $mysqli->rollback();
            $message = "❌ Error deleting student: " . $e->getMessage();
        }
        
        // Use session for message handling across redirect
        $_SESSION['message'] = $message;
        // Redirect to clear POST data
        header("Location: manage_students.php");
        exit;
    } else {
        $message = "⚠️ No student selected for deletion.";
    }
}


// Update student info
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_student'])) {
    $student_id = s($_POST['student_id'] ?? '');
    $first_name = s($_POST['first_name'] ?? '');
    $middle_name = s($_POST['middle_name'] ?? '');
    $last_name = s($_POST['last_name'] ?? '');
    $email = s($_POST['email'] ?? '');
    $college = s($_POST['college'] ?? '');
    $department = s($_POST['department'] ?? '');
    $course_section = s($_POST['course_section'] ?? '');
    $phone = s($_POST['phone'] ?? '');

    if ($student_id === '') {
        $message = "❌ Missing student id.";
    } else {
        // Basic validation (you can extend)
        if ($first_name === '' || $last_name === '' || $email === '' || $college === '' || $department === '' || $course_section === '' || $phone === '') {
            $message = "⚠️ All fields except Middle Name are required.";
        } else {
            $stmt = $mysqli->prepare("UPDATE students SET first_name = ?, middle_name = ?, last_name = ?, email = ?, college = ?, department = ?, course_section = ?, phone = ? WHERE student_id = ?");
            if ($stmt) {
                $stmt->bind_param("sssssssss", $first_name, $middle_name, $last_name, $email, $college, $department, $course_section, $phone, $student_id);
                if ($stmt->execute()) {
                    $message = "✅ Student information updated successfully.";
                } else {
                    $message = "❌ Update failed: " . htmlspecialchars($mysqli->error);
                }
                $stmt->close();
            } else {
                $message = "❌ Prepare failed: " . htmlspecialchars($mysqli->error);
            }
        }
    }
}

// Reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $student_id = s($_POST['student_id'] ?? '');
    if ($student_id === '') {
        $message = "❌ Missing student id for password reset.";
    } else {
        // default password '123456' 
        $new_hash = password_hash('123456', PASSWORD_DEFAULT);

        $stmt = $mysqli->prepare("UPDATE students SET password_hash = ? WHERE student_id = ?");
        if ($stmt) {
            $stmt->bind_param("ss", $new_hash, $student_id);
            if ($stmt->execute()) {
                $message = "🔑 Password reset successfully. Default password: 123456";
            } else {
                $message = "❌ Failed to reset password: " . htmlspecialchars($mysqli->error);
            }
            $stmt->close();
        } else {
            $message = "❌ Prepare failed: " . htmlspecialchars($mysqli->error);
        }
    }
}

// Check for and display session messages (e.g., success/error from redirection)
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}


// ---------------------------
// Fetch students for display
// ---------------------------
$result = $mysqli->query("
    SELECT *,
      CONCAT_WS(' ', first_name, middle_name, last_name) AS full_name_display
    FROM students
    ORDER BY first_name ASC
");

// If query fails, create a placeholder empty result to avoid breaking the page
if ($result === false) {
    $message = $message ?: "❌ Failed to fetch students: " . htmlspecialchars($mysqli->error);
    // Create an empty array to avoid errors in the template rendering below
    $students_rows = [];
} else {
    $students_rows = $result->fetch_all(MYSQLI_ASSOC);
    // free original result
    $result->free();
}

// $mysqli->close(); // Connection closed in admin_Header.php or other included files if needed
?>

<style>
/* NOTE ON BODY STYLE: The body style was REMOVED here because admin_Header.php already defines it
    and includes the crucial padding-top to clear the fixed navbar.
*/

/* --- Original/Container Styles --- */
.container {
    width: 95%;
    max-width: 1800px;
    /* FIX: Changed margin-top from 80px to 20px. 
       The 80px body padding in admin_Header.php pushes content below the navbar, 
       so adding another 80px here caused the huge gap. */
    margin: 20px auto 40px auto; 
    padding: 40px 50px;
    overflow-x: auto;
    /* Set background back to white/opaque */
    background: #ffffff; 
    color: #333; /* Dark text for contrast against white background */
    border-radius: 13px;
    box-shadow: 0 6px 25px rgba(0, 0, 0, 0.4); 
}

/* Set h1 color to the red theme for contrast */
h1 { text-align: center; color: #b71c1c; margin-bottom: 30px; } 

/* General text within container should be readable against white */
.container p, .container label {
    color: #333;
}

/* Table container styling for visibility (now redundant, but kept for consistency) */
.table-responsive-container {
    background-color: transparent; /* Changed to transparent as container is already white */
    border-radius: 8px;
    padding: 15px;
    /* Removed box-shadow to avoid double shadow effects */
}

.message { display: block; padding: 10px 18px; margin: 0 auto 20px auto; border-radius: 8px; font-weight: 500; text-align: center; width: fit-content; }
.message.error { background: #ffe0e0; border: 1px solid #ff9b9b; color: #a31515; }
.message.success { background: #e6f9e6; border: 1px solid #6cc96c; color: #256d25; }

table { width: 100%; min-width: 1200px; border-collapse: collapse; margin-top: 20px; font-size: 15px; background-color: #ffffff; }
th, td { border: 1px solid #ddd; padding: 10px 15px; text-align: center; word-wrap: break-word; color: #333; }
th { background-color: #b71c1c; color: white; font-size: 17px; letter-spacing: 0.3px; border-color: #b71c1c; }
tr:nth-child(even) { background-color: #f8f8f8; }
tr:hover { background-color: #fff0f0; } /* Adjusted hover color */

.btn { display: inline-block; padding: 6px 14px; border-radius: 20px; border: none; font-size: 13px; cursor: pointer; font-weight: 500; transition: 0.2s ease; }
.btn-reset { background-color: #28a745; color: white; }
.btn-edit { background-color: #007bff; color: white; }
.btn-delete { background-color: #dc3545; color: white; }
.btn-reset:hover { background-color: #218838; }
.btn-edit:hover { background-color: #0056b3; }
.btn-delete:hover { background-color: #b02a37; }
.actions { display: flex; gap: 6px; align-items: center; justify-content: center; }
.modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); /* Darker overlay */ justify-content: center; align-items: center; z-index: 1000; }
.modal { background: #fff; padding: 25px 30px; border-radius: 10px; width: 500px; max-width: 95%; box-shadow: 0 8px 30px rgba(0,0,0,0.4); animation: fadeIn 0.3s ease-in-out; }
.modal h2 { margin-top: 0; color: #b71c1c; text-align: center; font-size: 22px; }
.modal input, .modal select { display: block; width: 85%; margin: 8px auto; padding: 10px 12px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; box-sizing: border-box; } /* Widened inputs */
.modal .btn-save { background-color: #b71c1c; color: white; border: none; padding: 10px 20px; border-radius: 20px; font-weight: 600; cursor: pointer; margin-top: 10px; transition: 0.2s; }
.modal .btn-save:hover { background-color: #a31515; }
.modal .btn-cancel { background: #b8b8b8; color: #474747; padding: 10px 20px; border-radius: 20px; border: none; font-weight: 500; cursor: pointer; margin-left: 10px; }
.filter-panel { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 10px; margin-bottom: 25px; }
.filter-panel input[type="text"], .filter-panel select { height: 38px; line-height: 38px; padding: 0 12px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; font-family: 'Segoe UI', sans-serif; box-sizing: border-box; width: 210px; color: #333; }
.searchable-dropdown { position: relative; display: inline-block; }
.suggestions { position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 1px solid #ccc; border-radius: 6px; max-height: 180px; overflow-y: auto; display: none; z-index: 9999; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
.suggestions div { padding: 8px 10px; cursor: pointer; font-size: 14px; color: #333; }
.suggestions div:hover { background: #f0f0f0; }
#clearFilters { background: #ff4d4d; color: #fff; border: none; border-radius: 6px; height: 38px; padding: 0 20px; font-size: 14px; font-weight: 600; cursor: pointer; transition: background 0.2s ease; }
#clearFilters:hover { background: #cc0000; }
@keyframes fadeIn { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
</style>

<div class="container">
    <h1>Manage Student Accounts</h1>

    <?php if ($message): ?>
    <div class="message <?= (strpos($message, '✅') !== false || strpos( $message, '🔑') !== false || strpos($message, '🗑️') !== false) ? 'success' : 'error' ?>">
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

<div class="table-responsive-container"> <div class="filter-panel">
        <div class="searchable-dropdown">
            <input type="text" id="filterStudentID" placeholder="🆔 Search Student ID" autocomplete="off">
            <div class="suggestions" id="suggestStudentID"></div>
        </div>

        <div class="searchable-dropdown">
            <input type="text" id="filterStudentName" placeholder="🔍 Search Student Name" autocomplete="off">
            <div class="suggestions" id="suggestStudentName"></div>
        </div>

        <div class="searchable-dropdown">
            <input type="text" id="filterCourseSection" placeholder="📘 Course & Section" autocomplete="off">
            <div class="suggestions" id="suggestCourseSection"></div>
        </div>

        <select id="filterCollege">
            <option value="">🏫 All Colleges</option>
        </select>

        <select id="filterDepartment" disabled>
            <option value="">🏢 All Departments</option>
        </select>

        <button id="clearFilters" class="btn">❌ Clear Filters</button>
    </div>

    <table>
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Full Name</th>
                <th>First Name</th>
                <th>Middle Name</th>
                <th>Last Name</th>
                <th>Email</th>
                <th>College</th>
                <th>Department</th>
                <th>Course & Section</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($students_rows)): foreach ($students_rows as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['student_id']) ?></td>
                <td><?= htmlspecialchars($row['full_name_display']) ?></td>
                <td><?= htmlspecialchars($row['first_name']) ?></td>
                <td><?= htmlspecialchars($row['middle_name']) ?></td>
                <td><?= htmlspecialchars($row['last_name']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><?= htmlspecialchars($row['college']) ?></td>
                <td><?= htmlspecialchars($row['department']) ?></td>
                <td><?= htmlspecialchars($row['course_section']) ?></td>
                <td><?= htmlspecialchars($row['phone']) ?></td>
                <td>
                    <div class="actions">
                        <form method="POST" class="inline" onsubmit="return confirm('Reset password for <?= htmlspecialchars($row['full_name_display']) ?> to 123456?');">
                            <input type="hidden" name="student_id" value="<?= htmlspecialchars($row['student_id']) ?>">
                            <button type="submit" name="reset_password" class="btn btn-reset">Reset Password</button>
                        </form>

                        <button type="button" class="btn btn-edit" onclick='openEditModal(<?= json_encode($row, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)'>Edit</button>

                        <form method="POST" class="inline" onsubmit="return confirm('WARNING: Are you sure you want to delete student <?= htmlspecialchars($row['full_name_display']) ?> (ID: <?= htmlspecialchars($row['student_id']) ?>) and all associated data (enrollments, requests)?');">
                            <input type="hidden" name="student_id" value="<?= htmlspecialchars($row['student_id']) ?>">
                            <button type="submit" name="delete_student" class="btn btn-delete">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="11">No students found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div> </div>

<div id="editModal" class="modal-overlay">
    <div class="modal">
        <h2>✏️ Edit Student Information</h2>
        <form method="POST">
            <input type="hidden" name="update_student" value="1">
            <input type="hidden" name="student_id" id="edit_student_id">

            <input type="text" name="first_name" id="edit_first_name" placeholder="First Name" required>
            <input type="text" name="middle_name" id="edit_middle_name" placeholder="Middle Name">
            <input type="text" name="last_name" id="edit_last_name" placeholder="Last Name" required>
            
            <input type="email" name="email" id="edit_email" placeholder="Email" required>
            
            <select name="college" id="edit_college" required>
                <option value="">Select College</option>
            </select>

            <select name="department" id="edit_department" required>
                <option value="">Select Department</option>
            </select>

            <input type="text" name="course_section" id="edit_course_section" placeholder="Course & Section" required>
            <input type="text" name="phone" id="edit_phone" placeholder="Phone" required>

            <div style="text-align:center; margin-top:20px;">
                <button type="submit" class="btn-save">💾 Save Changes</button>
                <button type="button" class="btn-cancel" onclick="closeEditModal()">❌ Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
// JavaScript for filtering, suggestions, and the Edit Modal logic
const filterStudentID = document.getElementById('filterStudentID');
const filterStudentName = document.getElementById('filterStudentName');
const filterCourseSection = document.getElementById('filterCourseSection');
const filterCollege = document.getElementById('filterCollege');
const filterDepartment = document.getElementById('filterDepartment');
const clearFilters = document.getElementById('clearFilters');
const suggestStudentID = document.getElementById('suggestStudentID');
const suggestStudentName = document.getElementById('suggestStudentName');
const suggestCourseSection = document.getElementById('suggestCourseSection');

// NOTE: This JSON structure MUST match what is expected in both the filter and edit modal logic.
const departmentOptions = {
    "College of Engineering": ["Civil Engineering","Mechanical Engineering","Electrical Engineering","Computer Engineering","Electronics Engineering"],
    "College of Computing Studies": ["Computer Science","Information Technology","Associate in Computer Technology","Information Systems"],
    "College of Science and Mathematics": ["Biology","Chemistry","Mathematics","Physics","Environmental Science"],
    "College of Agriculture": ["Agricultural Economics","Agronomy","Animal Science","Fisheries","Soil Science"],
    "College of Law": ["Law Department","Legal Management","Juris Doctor"],
    "College of Liberal Arts": ["Political Science","Communication","History","Philosophy","English"],
    "College of Nursing": ["Nursing","Midwifery","Health Care Management"],
    "College of Asian and Islamic Studies": ["Islamic Studies","Asian Studies"],
    "College of Forestry and Environmental Studies": ["Forestry","Environmental Management"],
    "College of Criminal Justice Education": ["Criminology","Forensic Studies"],
    "College of Home Economics": ["Nutrition","Family Resource Management","Hospitality Management"],
    "College of Medicine": ["General Medicine","Surgery","Pediatrics","Internal Medicine"],
    "College of Public Administration and Development Studies": ["Public Administration","Development Studies","Local Governance"],
    "College of Sports Science and Physical Education": ["Sports Science","Physical Education","Coaching"],
    "College of Social Work and Community Development": ["Social Work","Community Development"],
    "College of Teacher Education": ["Elementary Education","Secondary Education","Special Education"],
    "College of Business and Accountancy": ["Accountancy","Business Administration","Marketing Management","Financial Management","Economics"],
    "College of Arts and Humanities": ["Communication","English Language Studies","Visual Arts","Psychology","Philosophy"],
    "College of Nursing and Health Sciences": ["Nursing","Pharmacy","Medical Technology","Public Health"]
};

function populateCollegeSelect(selectEl, selectedValue = '') {
    selectEl.innerHTML = (selectEl.id === 'filterCollege') ? '<option value="">🏫 All Colleges</option>' : '<option value="">Select College</option>';
    Object.keys(departmentOptions).forEach(col => {
        const opt = document.createElement('option');
        opt.value = col;
        opt.textContent = col;
        if (col === selectedValue) opt.selected = true;
        selectEl.appendChild(opt);
    });
}

function populateDepartmentSelect(collegeSelectEl, deptSelectEl, selectedValue = '') {
    deptSelectEl.innerHTML = (deptSelectEl.id === 'filterDepartment') ? '<option value="">🏢 All Departments</option>' : '<option value="">Select Department</option>';
    const college = collegeSelectEl.value;
    if (college && departmentOptions[college]) {
        departmentOptions[college].forEach(dep => {
            const opt = document.createElement('option');
            opt.value = dep;
            opt.textContent = dep;
            if (dep === selectedValue) opt.selected = true;
            deptSelectEl.appendChild(opt);
        });
        deptSelectEl.disabled = false;
    } else if (deptSelectEl.id === 'filterDepartment') {
        deptSelectEl.disabled = true;
    }
}

populateCollegeSelect(filterCollege);

filterCollege.addEventListener('change', () => {
    populateDepartmentSelect(filterCollege, filterDepartment);
    applyFilters();
});
filterDepartment.addEventListener('change', applyFilters);

function clearSuggestions(el) {
    while (el.firstChild) el.removeChild(el.firstChild);
    el.style.display = 'none';
}

function applyFilters() {
    const idQ = filterStudentID.value.trim().toLowerCase();
    const nameQ = filterStudentName.value.trim().toLowerCase();
    const sectionQ = filterCourseSection.value.trim().toLowerCase();
    const collegeQ = filterCollege.value;
    const deptQ = filterDepartment.value;

    document.querySelectorAll('table tbody tr').forEach(row => {
        const studentID = row.cells[0].textContent.trim().toLowerCase();
        const fullName = row.cells[1].textContent.trim().toLowerCase();
        const college = row.cells[6].textContent.trim();
        const department = row.cells[7].textContent.trim();
        const courseSection = row.cells[8].textContent.trim().toLowerCase();

        let visible = true;
        if (idQ && !studentID.includes(idQ)) visible = false;
        if (nameQ && !fullName.includes(nameQ)) visible = false;
        if (sectionQ && !courseSection.includes(sectionQ)) visible = false;
        if (collegeQ && college !== collegeQ) visible = false;
        if (deptQ && department !== deptQ) visible = false;

        row.style.display = visible ? '' : 'none';
    });
}

function suggestFromTable(inputEl, suggestBox, colIndex) {
    const query = inputEl.value.trim().toLowerCase();
    const collegeFilterVal = filterCollege.value;
    const deptFilterVal = filterDepartment.value;

    clearSuggestions(suggestBox);
    if (!query) return;

    const matches = new Set();
    document.querySelectorAll('table tbody tr').forEach(row => {
        const college = row.cells[6].textContent.trim();
        const dept = row.cells[7].textContent.trim();

        if (collegeFilterVal && college !== collegeFilterVal) return;
        if (deptFilterVal && dept !== deptFilterVal) return;

        const text = row.cells[colIndex].textContent.trim();
        if (text.toLowerCase().includes(query)) matches.add(text);
    });

    matches.forEach(val => {
        const div = document.createElement('div');
        div.textContent = val;
        div.addEventListener('click', () => {
            inputEl.value = val;
            clearSuggestions(suggestBox);
            applyFilters();
        });
        suggestBox.appendChild(div);
    });

    if (matches.size > 0) suggestBox.style.display = 'block';
}

filterStudentID.addEventListener('input', () => suggestFromTable(filterStudentID, suggestStudentID, 0));
filterStudentName.addEventListener('input', () => suggestFromTable(filterStudentName, suggestStudentName, 1));
filterCourseSection.addEventListener('input', () => suggestFromTable(filterCourseSection, suggestCourseSection, 8));

document.addEventListener('click', (e) => {
    if (!e.target.closest('.searchable-dropdown')) {
        clearSuggestions(suggestStudentID);
        clearSuggestions(suggestStudentName);
        clearSuggestions(suggestCourseSection);
    }
});

clearFilters.addEventListener('click', () => {
    filterStudentID.value = '';
    filterStudentName.value = '';
    filterCourseSection.value = '';
    filterCollege.value = '';
    filterDepartment.innerHTML = '<option value="">🏢 All Departments</option>';
    filterDepartment.disabled = true;
    applyFilters();
});

const editModal = document.getElementById('editModal');
const editCollege = document.getElementById('edit_college');
const editDepartment = document.getElementById('edit_department');

editCollege.addEventListener('change', () => {
    populateDepartmentSelect(editCollege, editDepartment);
});

function openEditModal(data) {
    document.getElementById('edit_student_id').value = data.student_id;
    document.getElementById('edit_first_name').value = data.first_name || '';
    document.getElementById('edit_middle_name').value = data.middle_name || '';
    document.getElementById('edit_last_name').value = data.last_name || '';
    document.getElementById('edit_email').value = data.email || '';
    document.getElementById('edit_course_section').value = data.course_section || '';
    document.getElementById('edit_phone').value = data.phone || '';

    populateCollegeSelect(editCollege, data.college || '');
    populateDepartmentSelect(editCollege, editDepartment, data.department || '');

    editModal.style.display = 'flex';
}

function closeEditModal() {
    editModal.style.display = 'none';
}
</script>

<?php
// Note: admin_Header.php is assumed to open <body>, and the closing tags
// are already included at the end of the content you provided.
?>

</body>
</html>