<?php
require_once __DIR__ . '/../config.php';

$code = $_POST['course_code'] ?? '';
$name = $_POST['course_name'] ?? '';
$college = $_POST['college'] ?? '';
$department = $_POST['department'] ?? '';

if ($code && $name && $college && $department) {
  $stmt = $mysqli->prepare("INSERT INTO courses (course_code, course_name, college, department) VALUES (?, ?, ?, ?)");
  $stmt->bind_param("ssss", $code, $name, $college, $department);
  $stmt->execute();
  echo "Course added successfully!";
} else {
  echo "Error: Missing fields.";
}
?>
