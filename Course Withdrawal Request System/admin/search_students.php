<?php
require_once __DIR__ . '/../config.php';

$query = $_GET['query'] ?? '';
$college = $_GET['college'] ?? '';

$stmt = $mysqli->prepare("
  SELECT student_id, full_name, course_section
  FROM students
  WHERE (student_id LIKE CONCAT('%', ?, '%') OR full_name LIKE CONCAT('%', ?, '%'))
  AND college = ?
  ORDER BY full_name ASC
  LIMIT 10
");
$stmt->bind_param('sss', $query, $query, $college);
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) $students[] = $row;

header('Content-Type: application/json');
echo json_encode($students);
