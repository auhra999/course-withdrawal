<?php
session_start();
require_once __DIR__ . '/../config.php'; // Adjust path if needed

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // 1. Prepare query to fetch admin details
    // Ensure $mysqli is correctly initialized in config.php
    $stmt = $mysqli->prepare("SELECT admin_id, username, password_hash, name, role, email, phone FROM admins WHERE username = ?");
    
    // Check if the prepare was successful
    if ($stmt === false) {
        $error = 'Database error: Could not prepare statement.';
    } else {
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($id, $uname, $hash, $name, $role, $email, $phone);
            $stmt->fetch();

            // 2. Verify password securely
            if (password_verify($password, $hash)) {
                // Set session data
                $_SESSION['admin'] = [
                    'admin_id' => $id,
                    'username' => $uname,
                    'name' => $name,
                    'role' => $role,  // Super Admin, Teacher, Registrar, or others
                    'email' => $email,
                    'phone' => $phone
                ];

                // 3. Redirect based on role
                if ($role === 'Super Admin') {
                    header('Location: admins.php');
                } elseif ($role === 'Teacher') {
                    header('Location: add_student.php');
                } elseif ($role === 'Registrar') {
                    header('Location: manage_students.php');
                } else {
                    // Default redirection for any other role
                    header('Location: dashboard.php');
                }
                exit; // Always exit after a header redirect
            } else {
                $error = 'Incorrect password.';
            }
        } else {
            $error = 'Admin not found.';
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login</title>
<style>
body {
    background: linear-gradient(120deg, #ff4d4d, #ff7676);
    font-family: 'Segoe UI', sans-serif;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    margin: 0;
}
.login-box {
    background: #fff;
    width: 400px;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    padding: 40px;
    text-align: center;
}
h2 { margin-bottom: 25px; color: #cc0000; }
input {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 15px;
    box-sizing: border-box; /* Ensures padding is inside the width */
}
button {
    background-color: #cc0000;
    color: white;
    border: none;
    padding: 12px;
    width: 100%;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
    transition: background-color 0.2s;
}
button:hover { background-color: #a80000; }
.error { 
    color: #dc3545; /* Red color for error */
    background: #f8d7da; /* Light red background */
    border: 1px solid #f5c6cb;
    padding: 10px;
    border-radius: 6px;
    margin-bottom: 15px;
}
</style>
</head>
<body>
<div class="login-box">
    <h2>Admin Login</h2>
    <?php if($error): ?>
        <div class="error">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>
</div>
</body>
</html>