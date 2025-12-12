<?php
session_start();
require_once __DIR__ . '/config.php';

$message = "";
$error = "";

// ✅ Detect logout success
if (isset($_GET['message']) && $_GET['message'] === 'loggedout') {
  $message = "✅ You’ve been logged out successfully.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = $_POST['email'];
  $password = $_POST['password'];

  $stmt = $mysqli->prepare("SELECT * FROM students WHERE email = ?");
  $stmt->bind_param('s', $email);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows === 1) {
    $student = $result->fetch_assoc();

     if (password_verify($password, $student['password_hash'])) {
      // ✅ Login success — reload full record to include generated student_id
      $refresh = $mysqli->prepare("SELECT * FROM students WHERE id = ?");
      $refresh->bind_param('i', $student['id']);
      $refresh->execute();
      $student_full = $refresh->get_result()->fetch_assoc();
      $refresh->close();

      $_SESSION['student'] = $student_full;

      header('Location: student_dashboard.php');
      exit;
    } else {
      $error = "❌ Incorrect password.";
    }
  } else {
    $error = "⚠️ No account found with that email.";
  }

  $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Student Login</title>
  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
      background: linear-gradient(135deg, #ff4d4d 0%, #ff6666 50%, #ff9999 100%);
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .login-container {
      width: 100%;
      max-width: 400px;
      background: #fff;
      padding: 40px 50px;
      border-radius: 14px;
      box-shadow: 0 6px 18px rgba(0,0,0,0.15);
      text-align: center;
      animation: fadeIn 0.4s ease-in-out;
    }

    h1 {
      color: #000000ff;
      margin-bottom: 25px;
      font-size: 1.8em;
      text-align: center;
    }

    input {
      width: 100%;
      padding: 10px;
      margin: 10px 0;
      border-radius: 6px;
      border: 1px solid #ccc;
      font-size: 15px;
      box-sizing: border-box;
    }

    button {
      width: 100%;
      padding: 12px;
      border: none;
      border-radius: 6px;
      background: linear-gradient(135deg, #ff4d4d, #b71c1c);
      color: white;
      font-weight: 600;
      font-size: 15px;
      cursor: pointer;
      margin-top: 10px;
      transition: 0.3s;
    }

    button:hover {
      background: linear-gradient(135deg, #ff6666, #a31515);
    }

    .message {
      margin-bottom: 12px;
      font-weight: 600;
    }

    .message.error {
      color: #b71c1c;
    }

    .message.success {
      color: green;
    }

    .footer {
      margin-top: 18px;
      font-size: 14px;
      color: #444;
    }

    .footer a {
      color: #b71c1c;
      text-decoration: none;
      font-weight: 600;
      transition: 0.2s;
    }

    .footer a:hover {
      text-decoration: underline;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: scale(0.95); }
      to { opacity: 1; transform: scale(1); }
    }
  </style>
</head>
<body>
  <div class="login-container">
    <h1>Student Login</h1>

    <?php if (!empty($message)): ?>
      <div class="message success"><?= htmlspecialchars($message) ?></div>
    <?php elseif (!empty($error)): ?>
      <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <input type="email" name="email" placeholder="School Email" required>
      <input type="password" name="password" placeholder="Password" required>
      <button type="submit">Login</button>
    </form>

    <div class="footer">
      <p>Need an account? Contact your course instructor or admin.</p>
      <a href="student_dashboard.php">⬅ Back to Home</a>
    </div>
  </div>
  <script>
  // Keyboard shortcut: Ctrl + Alt + L for ADMIN LOGIN
  document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.altKey && e.key.toLowerCase() === 'l') {
      window.location.href = 'admin/login.php'; 
    }
  });
  </script>
</body>
</html>
