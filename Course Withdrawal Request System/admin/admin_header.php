<?php
// Retrieve the current user's role from the session. 
// We default to 'Guest' if the session variable isn't set, which prevents access to most links.
$user_role = $_SESSION['admin']['role'] ?? 'Guest';

// Function to dynamically set the 'active' class
function isActive($page, $currentPage) {
    return $page === $currentPage ? ' class="active"' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= $currentPage ?> - Admin Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

<style>
/* =======================================
    == CENTRALIZED NAVBAR & GLOBAL BODY STYLES == 
    =======================================
*/

/* --- GLOBAL BODY SETUP --- */
body {
    background: linear-gradient(120deg, #ff4d4d, #ff7676, #ee3939ff );
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    margin: 0;
    padding-top: 80px; 
}

/* ===== CONSISTENT NAVBAR ===== */
nav {
    background-color: #cc0000;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 40px; 
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
    position: fixed; 
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    height: 60px;
}
.nav-left, .nav-right {
    display: flex;
    align-items: center;
}
.nav-left {
    gap: 25px;
}
.nav-right {
    gap: 15px;
}
nav a {
    color: white;
    text-decoration: none;
    font-weight: 600;
    font-size: 15px;
    transition: opacity 0.2s ease, transform 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 5px; 
}
nav a:hover {
    opacity: 0.85;
    transform: scale(1.05);
    text-decoration: underline;
}
.nav-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid white;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.nav-avatar:hover {
    transform: scale(1.1);
    box-shadow: 0 0 8px rgba(255, 255, 255, 0.5);
}
.logout {
    color: white;
    text-decoration: none;
    font-weight: 600;
}
.logout:hover {
    text-decoration: underline;
}

/* ===== MAIN WRAPPER (CONTAINER/BACKGROUND FIX) ===== */
.main-wrapper {
    display: block; 
    max-width: 1300px; 
    width: 95%; 
    margin: 40px auto; 
    background-color: #ffffff; 
    padding: 40px; 
    border-radius: 12px;
    box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2); 
    min-height: calc(100vh - 160px); 
}

/* ===== DASHBOARD CONTENT STYLES (FROM PREVIOUS FIXES) ===== */

.dashboard-title {
    color: #333;
    border-bottom: 2px solid #eee;
    padding-bottom: 15px;
    margin-bottom: 30px;
    font-weight: 600;
}

/* 1. Stats Grid Layout Fix */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}
.stat-card {
    color: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    transition: transform 0.2s;
}
.stat-card:hover {
    transform: translateY(-5px);
}
.stat-title {
    margin: 0;
    font-size: 1em;
    opacity: 0.8;
}
.stat-count {
    margin: 5px 0 0;
    font-size: 2.5em;
    font-weight: 700;
}

/* 2. Filter Grid Layout Fix */
.table-title {
    margin-top: 0;
    margin-bottom: 20px;
    color: #555;
    font-weight: 600;
}
.filter-grid {
    display: grid;
    /* 3 columns wide, minimum size of 200px per column */
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
    gap: 15px;
    padding: 20px;
    border: 1px solid #ddd;
    border-radius: 8px;
    margin-bottom: 30px;
}

.filter-input, .filter-select, .filter-button {
    width: 100%;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 5px;
    box-sizing: border-box; /* Ensures padding is included in the element's total width/height */
    font-size: 0.9em;
}

.clear-button {
    background-color: #6c757d;
    color: white;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
}
.clear-button:hover {
    background-color: #5a6268;
}

/* 3. Table Layout Fix */
.table-scroll {
    overflow-x: auto; /* Allows horizontal scrolling for large tables */
    width: 100%;
}
.withdrawal-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1200px; /* Ensures table headers are not squashed */
}
.withdrawal-table thead th {
    background-color: #f8f8f8;
    color: #333;
    font-weight: 600;
    padding: 12px 10px;
    text-align: left;
    border-bottom: 2px solid #ddd;
    white-space: nowrap;
}
.withdrawal-table tbody td {
    padding: 12px 10px;
    border-bottom: 1px solid #eee;
    vertical-align: middle;
    font-size: 0.95em;
}
.withdrawal-table tbody tr:hover {
    background-color: #f9f9f9;
}

/* Status Badge Styling */
.status-badge {
    padding: 5px 10px;
    border-radius: 12px;
    font-weight: bold;
    font-size: 0.85em;
    color: white;
    display: inline-block;
}
.status-approved { background-color: #4CAF50; }
.status-denied { background-color: #F44336; }
.status-pending { background-color: #FFC107; color: #333; }
.status-default { background-color: #9e9e9e; }

/* Action Column Styling */
.action-column-cell {
    display: flex;
    gap: 8px;
    justify-content: center;
}
.action-icon {
    font-size: 1.2em;
    cursor: pointer;
    transition: color 0.2s;
}
.view-details { color: #2196F3; }
.approve-action { color: #4CAF50; }
.deny-action { color: #F44336; }

.view-details:hover { color: #0d47a1; }
.approve-action:hover { color: #1b5e20; }
.deny-action:hover { color: #b71c1c; }


/* Modal Fixes (Uses Bootstrap, but add custom styling for clarity) */
.modal-body h6 {
    color: #cc0000;
    font-weight: 700;
    margin-bottom: 15px;
}
.modal-body .list-group-item {
    padding-left: 0;
    border: none;
    font-size: 0.95em;
}
.modal-body strong {
    min-width: 90px;
    display: inline-block;
}

</style>
</head>
<body>
<nav>
    <div class="nav-left">
        
        <a href="dashboard.php"<?= isActive('Dashboard', $currentPage) ?>>🏠 Dashboard</a>
        
        <?php if ($user_role === 'Super Admin'): ?>
        <a href="admins.php"<?= isActive('Manage Admins', $currentPage) ?>>👤 Manage Admins</a>
        <?php endif; ?>
        
        <?php if ($user_role === 'Super Admin' || $user_role === 'Teacher'): ?>
        <a href="manage_students.php"<?= isActive('Manage Students', $currentPage) ?>>🧾 Manage Students</a> 
        <a href="add_student.php"<?= isActive('Academic Management', $currentPage) ?>>🎓 Academic Management</a>
        <a href="enroll_student.php"<?= isActive('Enroll Student', $currentPage) ?>>📚 Enroll Student</a>
        <?php endif; ?>
        
        <a href="profile.php"<?= isActive('Profile', $currentPage) ?>>⚙️ Profile</a>
        
        <a href="analytics.php"<?= isActive('Analytics', $currentPage) ?>>🧾 Analytics</a>

    </div>
    <div class="nav-right">
        <img src="uploads/<?= htmlspecialchars($_SESSION['admin']['profile_image'] ?? 'default.jpg') ?>" class="nav-avatar">
        <a href="logout.php" class="logout">🚪 Logout</a>
    </div>
</nav>

<div class="main-wrapper">