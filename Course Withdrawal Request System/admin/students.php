<?php
session_start();
require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['admin'])) {
  header('Location: login.php');
  exit;
}

$msg = "";

// Add student (admin creates account)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
  $student_no = trim($_POST['student_no']);
  $full_name = trim($_POST['full_name']);
  $email = trim($_POST['email']);
  $password = trim($_POST['password']);
  $college = trim($_POST['college']);
  $department = trim($_POST['department']);
  $section = trim($_POST['section']);

  if (empty($email) || empty($password) || empty($full_name)) {
    $msg = "Please fill required fields.";
  } else {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $mysqli->prepare("INSERT INTO students (student_no, full_name, email, password_hash, college, department, section) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $student_no, $full_name, $email, $hash, $college, $department, $section);
    if ($stmt->execute()) {
      $msg = "✅ Student account created.";
    } else {
      $msg = "❌ Error: " . $mysqli->error;
    }
    $stmt->close();
  }
}

// Enroll student to course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll_student'])) {
  $student_id = intval($_POST['student_id']);
  $course_code = trim($_POST['course_code']);
  $course_name = trim($_POST['course_name']);
  $instructor = trim($_POST['instructor']);
  $semester = trim($_POST['semester']);
  $section = trim($_POST['section_enroll']);

  if (!$student_id || empty($course_code) || empty($course_name)) {
    $msg = "Please select a student and provide course code/name.";
  } else {
    $stmt = $mysqli->prepare("INSERT INTO enrollments (student_id, course_code, course_name, instructor, semester, section) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $student_id, $course_code, $course_name, $instructor, $semester, $section);
    if ($stmt->execute()) {
      $msg = "✅ Student enrolled successfully.";
    } else {
      $msg = "❌ Error: " . $mysqli->error;
    }
    $stmt->close();
  }
}

// Fetch students & count enrollments
$students = $mysqli->query("
  SELECT s.*, COUNT(e.enrollment_id) AS enroll_count
  FROM students s
  LEFT JOIN enrollments e ON s.student_id = e.student_id
  GROUP BY s.student_id
  ORDER BY s.full_name ASC
");

// Fetch all enrollments (for display if needed)
$enrollments = $mysqli->query("
  SELECT e.*, s.full_name, s.student_no, s.email
  FROM enrollments e
  JOIN students s ON e.student_id = s.student_id
  ORDER BY e.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin — Students & Enrollments</title>
<style>
  body { font-family: 'Segoe UI', sans-serif; background: linear-gradient(120deg,#ff4d4d,#ff7676); margin:0; padding:0;}
  nav { background:#cc0000; color:#fff; padding:12px 30px; display:flex; justify-content:space-between; align-items:center;}
  nav a{ color:#fff; text-decoration:none; margin-right:12px; font-weight:600;}
  .wrap { max-width:1100px; margin:28px auto; background:#fff5f5; padding:20px; border-radius:12px; box-shadow:0 6px 18px rgba(0,0,0,0.12);}
  h1{ color:#cc0000; margin:0 0 16px;}
  .grid{ display:grid; grid-template-columns:1fr 1fr; gap:18px;}
  input, select { width:100%; padding:8px 10px; border:1px solid #ccc; border-radius:6px; }
  button { background:#cc0000; color:#fff; padding:8px 12px; border:none; border-radius:6px; cursor:pointer; font-weight:600;}
  table{ width:100%; border-collapse:collapse; margin-top:16px;}
  th,td{ border:1px solid #ddd; padding:8px; text-align:left;}
  th{ background:#cc0000; color:#fff;}
  .msg { margin:8px 0; color:#333; font-weight:600;}
</style>
</head>
<body>

<div class="wrap">
  <h1>Students & Enrollments</h1>
  <div class="msg"><?= $msg ?></div>

  <div class="grid">
    <!-- Add student -->
    <div>
      <h3>Create Student Account</h3>
      <form method="POST">
        <label>Student No (optional)</label>
        <input name="student_no" placeholder="e.g. 2020-00123">
        <label>Full name</label>
        <input name="full_name" required>
        <label>Email (use school format)</label>
        <input name="email" type="email" required placeholder="juan.dela.cruz@wmsu.edu.ph">
        <label>Password</label>
        <input name="password" type="password" required placeholder="temporary password">
        <label>College</label>
        <input name="college">
        <label>Department</label>
        <input name="department">
        <label>Section</label>
        <input name="section">
        <div style="margin-top:8px;">
          <button type="submit" name="add_student">➕ Create Student</button>
        </div>
      </form>
    </div>

    <!-- Enroll student -->
    <div>
      <h3>Enroll Student to Course</h3>
      <form method="POST">
        <label>Select Student</label>
        <select name="student_id" required>
          <option value="">-- select student --</option>
          <?php while ($s = $students->fetch_assoc()): ?>
            <option value="<?= $s['student_id'] ?>"><?= htmlspecialchars($s['full_name'] . ' — ' . $s['email']) ?></option>
          <?php endwhile; ?>
        </select>
        <label>Course Code</label>
        <input name="course_code" required placeholder="e.g. CS101">
        <label>Course Name</label>
        <input name="course_name" required placeholder="e.g. Intro to Programming">
        <label>Instructor</label>
        <input name="instructor" placeholder="Instructor name">
        <label>Semester</label>
        <input name="semester" placeholder="e.g. 1st Semester 2024">
        <label>Section</label>
        <input name="section_enroll" placeholder="e.g. BSCS 1A">
        <div style="margin-top:8px;">
          <button type="submit" name="enroll_student">✅ Enroll Student</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Students list -->
  <h3 style="margin-top:18px;">All Students</h3>
  <?php
    // re-query students for table display
    $studentsTable = $mysqli->query("SELECT s.*, COUNT(e.enrollment_id) AS enroll_count
                                     FROM students s
                                     LEFT JOIN enrollments e ON s.student_id=e.student_id
                                     GROUP BY s.student_id ORDER BY s.full_name ASC");
  ?>
  <table>
    <thead><tr><th>#</th><th>Name</th><th>Email</th><th>College</th><th>Department</th><th>Section</th><th>Enrollments</th></tr></thead>
    <tbody>
      <?php $i=1; while($r = $studentsTable->fetch_assoc()): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><?= htmlspecialchars($r['full_name']) ?></td>
        <td><?= htmlspecialchars($r['email']) ?></td>
        <td><?= htmlspecialchars($r['college']) ?></td>
        <td><?= htmlspecialchars($r['department']) ?></td>
        <td><?= htmlspecialchars($r['section']) ?></td>
        <td><?= $r['enroll_count'] ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <!-- Enrollments list -->
  <h3 style="margin-top:18px;">Recent Enrollments</h3>
  <table>
    <thead><tr><th>#</th><th>Student</th><th>Course</th><th>Section</th><th>Instructor</th><th>Semester</th><th>Date</th></tr></thead>
    <tbody>
      <?php $idx=1; while($e = $enrollments->fetch_assoc()): ?>
      <tr>
        <td><?= $idx++ ?></td>
        <td><?= htmlspecialchars($e['full_name'] . ' (' . $e['email'] .')') ?></td>
        <td><?= htmlspecialchars($e['course_code'] . ' — ' . $e['course_name']) ?></td>
        <td><?= htmlspecialchars($e['section']) ?></td>
        <td><?= htmlspecialchars($e['instructor']) ?></td>
        <td><?= htmlspecialchars($e['semester']) ?></td>
        <td><?= htmlspecialchars($e['created_at']) ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>
</body>
</html>
