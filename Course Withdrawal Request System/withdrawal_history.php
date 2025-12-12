<?php
session_start();
require_once __DIR__ . '/config.php';

// Redirect if not logged in
if (!isset($_SESSION['student'])) {
  header('Location: student_login.php');
  exit;
}

$student = $_SESSION['student'];

// 1. Get the Student's Internal ID (integer)
// We need this because the 'enrollments' table uses the internal ID, not the string ID.
$student_internal_id = 0;
$stmt = $mysqli->prepare("SELECT id FROM students WHERE student_id = ?");
$stmt->bind_param("s", $student['student_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $student_internal_id = $row['id'];
}
$stmt->close();

// 2. Fetch withdrawal history (Using the correct JOINs)
// connects withdrawals -> enrollments -> courses
$query = "
    SELECT 
        w.withdrawal_id,
        w.date_submitted,
        w.status,
        w.reason,
        w.other_reason,
        c.course_code,
        c.course_name,
        e.instructor,
        e.semester
    FROM withdrawals w
    JOIN enrollments e ON w.enrollment_id = e.enrollment_id
    JOIN courses c ON e.course_id = c.course_id
    WHERE e.student_id = ?
    GROUP BY w.enrollment_id  -- <--- THIS LINE HIDES DUPLICATES
    ORDER BY w.date_submitted DESC
";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $student_internal_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Withdrawal History</title>
<style>
body {
  margin: 0;
  font-family: 'Segoe UI', sans-serif;
  background: linear-gradient(135deg, #ff4d4d 0%, #ff6666 50%, #ff9999 100%);
  color: #333;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

/* ✅ Navbar identical to student dashboard */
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

/* ✅ Match dashboard navbar gradient order */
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
  background: linear-gradient(135deg, #ff6666, #ff0000);
}

nav .nav-right a:nth-child(4) {
  background: linear-gradient(135deg, #d32f2f, #b71c1c);
}
nav .nav-right a:nth-child(4):hover {
  background: linear-gradient(135deg, #ff1a1a, #b30000);
}

nav .nav-right a:nth-child(5) {
  background: linear-gradient(135deg, #b30000, #ff4d4d);
}
nav .nav-right a:nth-child(5):hover {
  background: linear-gradient(135deg, #ff1a1a, #b30000);
}

/* ===== Container ===== */
.container {
  flex: 1;
  display: flex;
  justify-content: center;
  align-items: flex-start;
  padding: 60px 20px;
}

/* ===== History Box ===== */
.history-box {
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
  padding: 70px 100px;
  text-align: center;
  width: 95%;
  max-width: 1100px;
  animation: fadeIn 0.5s ease;
  margin-top: 20px;
}

.history-box h1 {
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
  font-size: 1.05em;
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

/* Status colors */
.status-pending { color: #d17f00; font-weight: 600; }
.status-approved { color: #28a745; font-weight: 600; }
.status-rejected { color: #dc3545; font-weight: 600; }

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
    <a href="student_dashboard.php" class="nav-home">🏠 Home</a>
    <a href="view_subjects.php" class="nav-enrolled">📚 Enrolled Subjects</a>
    <a href="withdrawal_history.php" class="nav-withdrawal">🕘 Withdrawal History</a>
    <a href="withdrawal_form.php" class="nav-withdrawal">📄 Withdrawal Form</a>
    <a href="student_profile.php" class="nav-profile">👤 Profile</a>
    <a href="student_logout.php" class="nav-logout">🚪 Logout</a>
  </div>
</nav>

<div class="container">
  <div class="history-box">
    <h1>🕘 Withdrawal History</h1>
    <table>
      <thead>
        <tr>
          <th>Request ID</th>
          <th>Course</th>
          <th>Reason</th>
          <th>Status</th>
          <th>Date Submitted</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($result && $result->num_rows > 0): ?>
          <?php while ($row = $result->fetch_assoc()): 
              // Logic to display specific reason if "Other" was chosen
              $displayReason = htmlspecialchars($row['reason']);
              if ($row['reason'] === 'Other' && !empty($row['other_reason'])) {
                  $displayReason = htmlspecialchars($row['other_reason']);
              }
          ?>
            <tr>
              <td>#<?= htmlspecialchars($row['withdrawal_id']) ?></td>
              <td>
                <strong><?= htmlspecialchars($row['course_code']) ?></strong><br>
                <span style="font-size: 0.9em; color: #666;"><?= htmlspecialchars($row['course_name']) ?></span>
              </td>
              <td><?= $displayReason ?></td>
              <td class="status-<?= strtolower($row['status']) ?>">
                <?= htmlspecialchars($row['status']) ?>
              </td>
              <td><?= htmlspecialchars(date("F j, Y", strtotime($row['date_submitted']))) ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="5">No withdrawal history found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>