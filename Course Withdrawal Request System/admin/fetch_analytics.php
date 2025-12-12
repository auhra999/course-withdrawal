<?php
// fetch_analytics.php
session_start();
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');

// 1. Security Check
if (!isset($_SESSION['admin'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$mysqli = $mysqli ?? ($conn ?? null);
if (!$mysqli) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// 2. Get Filters from POST request
// Note: 'all' filter values are converted to null for easy conditional logic
$college = isset($_POST['college']) && $_POST['college'] !== 'all' ? trim($_POST['college']) : null;
$department = isset($_POST['department']) && $_POST['department'] !== 'all' ? trim($_POST['department']) : null;
$semester = isset($_POST['semester']) && $_POST['semester'] !== 'all' ? trim($_POST['semester']) : null;

// 3. Build Dynamic WHERE Clauses using Prepared Statements
$params = [];
$types = "";
$where_clauses = [];

// Filter by College (stored in courses table)
if ($college) {
    $where_clauses[] = "c.college = ?";
    $params[] = $college;
    $types .= "s";
}
// Filter by Department (stored in courses table)
if ($department) {
    $where_clauses[] = "c.department = ?";
    $params[] = $department;
    $types .= "s";
}
// CRITICAL FIX: Filter by Enrollment Semester (e.semester), NOT Course Semester (c.semester)
if ($semester) {
    $where_clauses[] = "e.semester = ?";
    $params[] = $semester;
    $types .= "s";
}

// Create the base WHERE SQL string. If filters exist, prepend with ' AND ' for existing WHERE 1=1
$base_where_sql = count($where_clauses) > 0 ? " AND " . implode(" AND ", $where_clauses) : "";

// Helper function to execute prepared statements easily
function fetch_data($mysqli, $sql, $types, $params) {
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) return false;
    if (!empty($params)) {
        // Use the splat operator to bind parameters dynamically
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
}

$response = [];

// --- KPI 1: Total Enrolled Students (Filtered) ---
// Requires joining enrollments (e) to courses (c) to check all filter conditions
$sql = "SELECT COUNT(DISTINCT e.student_id) AS total 
        FROM enrollments e 
        JOIN courses c ON e.course_id = c.course_id 
        WHERE e.status = 'enrolled' $base_where_sql";
$res = fetch_data($mysqli, $sql, $types, $params);
$row = $res->fetch_assoc();
$response['total_students'] = $row['total'] ?? 0;

// --- KPI 2: Total Active Courses (Filtered) ---
// Requires joining enrollments (e) to courses (c) to check all filter conditions
$sql = "SELECT COUNT(DISTINCT c.course_id) AS total 
        FROM courses c 
        JOIN enrollments e ON c.course_id = e.course_id 
        WHERE e.status = 'enrolled' $base_where_sql";
$res = fetch_data($mysqli, $sql, $types, $params);
$row = $res->fetch_assoc();
$response['total_courses'] = $row['total'] ?? 0;

// --- KPI 3: Enrollment Slots (Estimate) ---
$response['total_enrollment_slots'] = $response['total_courses'] * 35; // Assuming max 35 slots per course

// --- KPI 4: Withdrawal Requests (Filtered) ---
// Joins withdrawals (w) -> enrollments (e) -> courses (c) to apply all filters
$sql = "SELECT 
            COUNT(w.withdrawal_id) AS total,
            SUM(CASE WHEN w.status = 'Pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN w.status = 'Approved' THEN 1 ELSE 0 END) AS approved
        FROM withdrawals w
        JOIN enrollments e ON w.enrollment_id = e.enrollment_id
        JOIN courses c ON e.course_id = c.course_id
        WHERE 1=1 $base_where_sql";
$res = fetch_data($mysqli, $sql, $types, $params);
$row = $res->fetch_assoc();
$response['total_withdrawal_requests'] = $row['total'] ?? 0;
$response['pending_requests'] = $row['pending'] ?? 0;
$approved_count = $row['approved'] ?? 0;
// Calculate approval rate
$response['approved_rate'] = ($response['total_withdrawal_requests'] > 0) 
    ? round(($approved_count / $response['total_withdrawal_requests']) * 100) 
    : 0;

// --- CHART DATA 1: Students by College (Filtered) ---
$colleges_data = [];
$sql = "SELECT c.college, COUNT(DISTINCT e.student_id) AS total 
        FROM enrollments e 
        JOIN courses c ON e.course_id = c.course_id 
        WHERE e.status = 'enrolled' $base_where_sql 
        GROUP BY c.college ORDER BY total DESC";
$res = fetch_data($mysqli, $sql, $types, $params);
while ($r = $res->fetch_assoc()) {
    $colleges_data[$r['college']] = (int)$r['total'];
}
$response['colleges'] = $colleges_data;

// --- CHART DATA 2: Students by Department (Filtered - Top 6) ---
$dept_data = [];
$sql = "SELECT c.department, COUNT(DISTINCT e.student_id) AS total 
        FROM enrollments e 
        JOIN courses c ON e.course_id = c.course_id 
        WHERE e.status = 'enrolled' $base_where_sql 
        GROUP BY c.department ORDER BY total DESC LIMIT 6";
$res = fetch_data($mysqli, $sql, $types, $params);
while ($r = $res->fetch_assoc()) {
    $dept_data[$r['department']] = (int)$r['total'];
}
$response['departments'] = $dept_data;

// --- TABLE DATA: Course, Section & Enrollment Detail (Filtered - Top 12) ---
$course_rows = [];
$sql = "SELECT c.course_name, c.section, c.college, c.department, COUNT(e.enrollment_id) as enrollment
        FROM courses c
        JOIN enrollments e ON c.course_id = e.course_id 
        WHERE e.status = 'enrolled' $base_where_sql
        GROUP BY c.course_id
        ORDER BY enrollment DESC
        LIMIT 12";
$res = fetch_data($mysqli, $sql, $types, $params);
while ($r = $res->fetch_assoc()) {
    $course_rows[] = [
        'course_name' => $r['course_name'],
        'section' => $r['section'] ?? 'N/A',
        'college' => $r['college'],
        'department' => $r['department'],
        'enrollment' => (int)$r['enrollment']
    ];
}
$response['course_sections'] = $course_rows;

// --- LIST DATA: Withdrawal Reasons (Filtered) ---
$reasons_data = [];
$sql = "SELECT w.reason, COUNT(w.withdrawal_id) AS total
        FROM withdrawals w
        JOIN enrollments e ON w.enrollment_id = e.enrollment_id
        JOIN courses c ON e.course_id = c.course_id
        WHERE 1=1 $base_where_sql
        GROUP BY w.reason ORDER BY total DESC";
$res = fetch_data($mysqli, $sql, $types, $params);
while ($r = $res->fetch_assoc()) {
    $key = $r['reason'] ?: 'Unspecified';
    $reasons_data[$key] = (int)$r['total'];
}
$response['reasons'] = $reasons_data;

// Output JSON
echo json_encode($response);
exit;
?>