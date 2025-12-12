<?php
session_start();
require_once __DIR__ . '/config.php';

// 1. Check if user is logged in
if (!isset($_SESSION['student'])) {
    header('Location: student_login.php');
    exit;
}

$student = $_SESSION['student'];

// 2. Get the Student's Internal ID (Primary Key)
// We try to get it from the session first. If not there, we query the DB.
$student_internal_id = 0;

if (isset($student['id'])) {
    $student_internal_id = intval($student['id']);
} else {
    // Fallback: Fetch ID using the School ID string (e.g., "2025-0034")
    if (isset($mysqli)) {
        // Assuming config.php uses $mysqli
        $stmt = $mysqli->prepare("SELECT id FROM students WHERE student_id = ?");
        $stmt->bind_param("s", $student['student_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $student_internal_id = intval($row['id']);
        }
        $stmt->close();
    } elseif (isset($pdo)) {
        // Fallback if config.php uses $pdo
        $stmt = $pdo->prepare("SELECT id FROM students WHERE student_id = ?");
        $stmt->execute([$student['student_id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $student_internal_id = intval($row['id']);
        }
    }
}

// 3. Fetch Enrolled Subjects
// We use the Internal ID ($student_internal_id) to match the enrollment
$enrollments = [];

if ($student_internal_id > 0) {
    $query = "
        SELECT 
            c.course_code, 
            c.course_name, 
            e.enrollment_id,
            e.semester, 
            e.academic_year, 
            e.instructor, 
            e.date_enrolled, 
            e.status
        FROM enrollments e
        JOIN courses c ON e.course_id = c.course_id
        WHERE e.student_id = ?
        ORDER BY e.date_enrolled DESC
    ";

    if (isset($mysqli)) {
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("i", $student_internal_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $enrollments[] = $row;
        }
        $stmt->close();
    } elseif (isset($pdo)) {
        $stmt = $pdo->prepare($query);
        $stmt->execute([$student_internal_id]);
        $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Enrolled Subjects</title>
<style>
/* ===== Background Theme ===== */
body {
  margin: 0;
  font-family: 'Segoe UI', sans-serif;
  background: linear-gradient(135deg, #ff4d4d 0%, #ff6666 50%, #ff9999 100%);
  color: #333;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

/* ===== Navbar ===== */
nav {
  background: #fff;
  color: #b71c1c;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 25px 70px;
  box-shadow: 0 3px 12px rgba(0, 0, 0, 0.15);
}

nav .nav-left {
  display: flex;
  align-items: center;
  font-size: 1.6em;
  font-weight: 700;
}

nav .nav-left span {
  color: #b71c1c;
  font-size: 32px;
  margin-right: 10px;
}

nav .nav-right a {
  color: white;
  text-decoration: none;
  font-weight: 600;
  margin-left: 20px;
  padding: 10px 20px;
  border-radius: 8px;
  transition: 0.25s;
}

/* Navbar button gradients */
nav .nav-right a:nth-child(1) {
  background: linear-gradient(135deg, #ff6666, #ff4d4d);
}
nav .nav-right a:nth-child(1):hover {
  background: linear-gradient(135deg, #ff8080, #ff3333);
}

nav .nav-right a:nth-child(2) {
  background: linear-gradient(135deg, #ff4d4d, #ff3333);
}
nav .nav-right a:nth-child(2):hover {
  background: linear-gradient(135deg, #ff6666, #ff1a1a);
}

nav .nav-right a:nth-child(3) {
  background: linear-gradient(135deg, #ff3333, #ff1a1a);
}
nav .nav-right a:nth-child(3):hover {
  background: linear-gradient(135deg, #ff6666, #ff1a1a);
}

nav .nav-right a:nth-child(4) {
  background: linear-gradient(135deg, #b30000, #ff4d4d);
}
nav .nav-right a:nth-child(4):hover {
  background: linear-gradient(135deg, #ff1a1a, #b30000);
}

/* Logout button */
nav .nav-right a:nth-child(5) {
  background: linear-gradient(135deg, #ff1a1a, #b30000);
  color: white;
}
nav .nav-right a:nth-child(5):hover {
  background: linear-gradient(135deg, #ff4d4d, #990000);
}

/* ===== Container ===== */
.container {
  flex: 1;
  display: flex;
  justify-content: center;
  align-items: flex-start;
  padding: 60px 20px;
}

/* ===== Subjects Box ===== */
.subjects-box {
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
  padding: 70px 100px;
  text-align: center;
  width: 95%;
  max-width: 1100px;
  animation: fadeIn 0.5s ease;
  margin-top: 30px;
}

.subjects-box h1 {
  font-size: 2.2em;
  color: #b71c1c;
  margin-bottom: 25px;
}

/* ===== Table ===== */
table {
  width: 100%;
  border-collapse: collapse;
  background: white;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
}

th, td {
  padding: 16px 18px;
  border-bottom: 1px solid #ddd;
  text-align: center;
  font-size: 1em;
}

th {
  background: #b71c1c;
  color: #fff;
  font-weight: 600;
}

tr:hover {
  background: #fff4f4;
  transition: 0.25s;
}

.status {
  font-weight: 600;
}
.status-enrolled { color: #007bff; }
.status-withdrawn { color: #dc3545; }

/* ===== Animation ===== */
@keyframes fadeIn {
  from { opacity: 0; transform: scale(0.95); }
  to { opacity: 1; transform: scale(1); }
}
</style>
</head>
<body>

<nav>
  <div class="nav-left">
    <span>🎓</span>
    <span>Student Dashboard</span>
  </div>
  <div class="nav-right">
    <a href="student_dashboard.php">🏠 Home</a>
    <a href="withdrawal_history.php">🕘 Withdrawal History</a>
    <a href="withdrawal_form.php">📄 Withdrawal Form</a>
    <a href="student_profile.php" class="nav-profile">👤 Profile</a>
    <a href="student_logout.php">🚪 Logout</a>
  </div>
</nav>

<div class="container">
  <div class="subjects-box">
    <h1>📚 Enrolled Subjects</h1>
    <table>
      <thead>
        <tr>
          <th>Course Code</th>
          <th>Course Name</th>
          <th>Instructor</th>
          <th>Semester</th>
          <th>Academic Year</th>
          <th>Date Enrolled</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($enrollments) > 0): ?>
          <?php foreach ($enrollments as $row): ?>
            <tr style="<?= strtolower($row['status']) === 'withdrawn' ? 'background:#f8d7da; color:#721c24;' : '' ?>">
              <td><?= htmlspecialchars($row['course_code'] ?? '') ?></td>
              <td><?= htmlspecialchars($row['course_name'] ?? '') ?></td>
              <td><?= htmlspecialchars($row['instructor'] ?? 'N/A') ?></td>
              <td><?= htmlspecialchars($row['semester'] ?? 'N/A') ?></td>
              <td><?= htmlspecialchars($row['academic_year'] ?? '') ?></td>
              <td><?= date("F j, Y", strtotime($row['date_enrolled'])) ?></td>
              <td>
                <?php if (strtolower($row['status']) === 'withdrawn'): ?>
                  <span style="background:#dc3545; color:white; padding:6px 12px; border-radius:20px; font-weight:bold;">
                    Withdrawn
                  </span>
                <?php else: ?>
                  <span style="background:#28a745; color:white; padding:6px 12px; border-radius:20px; font-weight:bold;">
                    Enrolled
                  </span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="7">No enrolled subjects found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

</body>
</html>