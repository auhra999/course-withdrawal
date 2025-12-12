<?php
// config.php

// Database credentials
$host = 'localhost';
$user = 'root';
$pass = '';
$db  = 'course_withdrawal_request'; // Your correct DB name

// Create MySQLi connection
$mysqli = new mysqli($host, $user, $pass, $db);

// Check connection
if ($mysqli->connect_error) {
    die("Database connection failed: " . $mysqli->connect_error);
}

// Optional: set charset
$mysqli->set_charset("utf8mb4");
