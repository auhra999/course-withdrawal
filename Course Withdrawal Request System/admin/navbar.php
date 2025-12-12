<?php
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<nav>
  <div class="nav-left">
    <a href="dashboard.php">🏠 Dashboard</a>
    <a href="admins.php">👤 Manage Admins</a>
    <a href="add_student.php">➕ Add Student</a>
    <a href="enroll_student.php">📚 Enroll Student</a>
    <a href="manage_students.php">🧾 Manage Students</a>
    <a href="profile.php">⚙️ Profile</a>
  </div>
  <div class="nav-right">
    <img src="uploads/<?= !empty($_SESSION['admin']['profile_image']) ? htmlspecialchars($_SESSION['admin']['profile_image']) : 'default.jpg' ?>" 
         alt="Admin Avatar" class="nav-avatar">
    <a href="logout.php" class="logout">🚪 Logout</a>
  </div>
</nav>
