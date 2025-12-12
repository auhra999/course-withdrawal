<?php
session_start();
require_once __DIR__ . '/config.php';

// Redirect if not logged in
if (!isset($_SESSION['student'])) {
  header('Location: student_login.php');
  exit;
}

$student = $_SESSION['student'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Dashboard</title>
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

/* Home */
nav .nav-right a:nth-child(1) {
  background: linear-gradient(135deg, #ff6666, #ff4d4d);
}
nav .nav-right a:nth-child(1):hover {
  background: linear-gradient(135deg, #ff8080, #ff3333);
}

/* Withdrawal Form */
nav .nav-right a:nth-child(2) {
  background: linear-gradient(135deg, #ff4d4d, #ff3333);
}
nav .nav-right a:nth-child(2):hover {
  background: linear-gradient(135deg, #ff6666, #ff1a1a);
}

/* Profile */
nav .nav-right a:nth-child(3) {
  background: linear-gradient(135deg, #b30000, #ff4d4d);
}
nav .nav-right a:nth-child(3):hover {
  background: linear-gradient(135deg, #ff6666, #ff1a1a);
}

/* Logout */
nav .nav-right a:nth-child(4) {
  background: linear-gradient(135deg, #ff0000, #cc0000);
}
nav .nav-right a:nth-child(4):hover {
  background: linear-gradient(135deg, #ff6666, #ff1a1a);
}


/* ===== Main Container ===== */
.container {
  flex: 1;
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 80px 20px;
}

/* ===== Dashboard Box ===== */
.dashboard-box {
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
  padding: 80px 100px;
  text-align: center;
  width: 90%;
  max-width: 900px;
  animation: fadeIn 0.5s ease;
}

.dashboard-box h1 {
  font-size: 2.4em;
  color: #000000ff;
  margin-bottom: 10px;
}

.dashboard-box p {
  font-weight: 500;
  margin-bottom: 40px;
  color: #444;
  font-size: 1.1em;
}

/* ===== Buttons ===== */
.button-group {
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 20px;
}

.button-group a {
  text-decoration: none;
  color: white;
  padding: 14px 28px;
  border-radius: 8px;
  font-weight: 600;
  font-size: 1em;
  transition: 0.3s ease;
  background: linear-gradient(135deg, #ff6666, #ff4d4d);
}

.button-group a:hover {
  background: linear-gradient(135deg, #ff8080, #ff3333);
  transform: scale(1.05);
}

@keyframes fadeIn {
  from { opacity: 0; transform: scale(0.95); }
  to { opacity: 1; transform: scale(1); }
}
</style>
</head>
<body>

<!-- ✅ Navbar -->
<nav>
  <div class="nav-left">
    <span>🎓</span>
    <span>Student Dashboard</span>
  </div>
  <div class="nav-right">
    <a href="student_dashboard.php">🏠 Home</a>
    <a href="withdrawal_form.php">📄 Withdrawal Form</a>
    <a href="student_profile.php" class="nav-profile">👤 Profile</a>
    <a href="student_logout.php" style="
     background-color: #cc0000;
     color: white;
     padding: 8px 14px;
     border-radius: 6px;
     text-decoration: none;
     font-weight: 600;
     ">🚪 Logout</a>
  </div>
</nav>

<!-- ✅ Main Section -->
<div class="container">
  <div class="dashboard-box">
    <h1>Welcome, <?= htmlspecialchars($student['full_name']) ?> 👋</h1>
    <p><?= htmlspecialchars($student['email']) ?></p>

    <div class="button-group">
      <a href="withdrawal_form.php">📄 Submit Withdrawal Request</a>
      <a href="view_subjects.php">📚 View Enrolled Subjects</a>
      <a href="withdrawal_history.php">🕘 View Withdrawal History</a>
    </div>
  </div>
</div>

</body>
</html>
