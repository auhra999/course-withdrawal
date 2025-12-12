<?php
session_start();
require_once __DIR__ . '/config.php';

// Redirect if not logged in
if (!isset($_SESSION['student'])) {
  header('Location: student_login.php');
  exit;
}

$student = $_SESSION['student'];
$message = "";

// 1. Re-fetch full student data (to ensure we have fresh info like current name/image)
// We assume the table columns are: student_id, full_name, email, college, department, course_section, profile_image, password
if (isset($mysqli)) {
    $stmt = $mysqli->prepare("SELECT student_id, full_name, email, college, department, course_section, profile_image, password FROM students WHERE student_id = ?");
    $stmt->bind_param("s", $student['student_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $student_data = $result->fetch_assoc();
    $stmt->close();
    
    // Update session data with fresh DB data
    if ($student_data) {
        $student = array_merge($student, $student_data);
        $_SESSION['student'] = $student;
    }
}

// --- 2. Unified Profile Update (Name + Image) Logic ---
if (isset($_POST['update_profile'])) {
    $new_name = trim($_POST['full_name']); 
    $new_image = $student['profile_image'];

    // Handle Image Upload
    if (!empty($_FILES['profile_image']['name'])) {
        $file = $_FILES['profile_image'];
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        
        $fileName = basename($file['name']);
        $targetFilePath = $targetDir . time() . "_" . $fileName; 
        $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));

        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($file['tmp_name'], $targetFilePath)) {
                // Delete old image if it exists and is not default
                $old_image = $student['profile_image'];
                if (!empty($old_image) && strpos($old_image, 'default') === false && file_exists($old_image)) {
                    @unlink($old_image); 
                }
                $new_image = $targetFilePath;
            } else {
                $message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>❌ Error uploading file.</div>";
            }
        } else {
            $message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>❌ Only JPG, JPEG, PNG, GIF allowed.</div>";
        }
    }

    // Proceed if no errors
    if (empty($message) || strpos($message, '❌') === false) {
        $stmt = $mysqli->prepare("UPDATE students SET full_name = ?, profile_image = ? WHERE student_id = ?");
        $stmt->bind_param("sss", $new_name, $new_image, $student['student_id']);
        $stmt->execute();
        $stmt->close();

        // Update session and local variable immediately
        $_SESSION['student']['full_name'] = $new_name;
        $_SESSION['student']['profile_image'] = $new_image;
        $student['full_name'] = $new_name;
        $student['profile_image'] = $new_image;
        
        $message = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4'>✅ Profile updated successfully!</div>";
    }
}

// --- 3. Change Password Logic ---
if (isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];

    // Verify against the password hash from DB
    if (password_verify($currentPassword, $student['password'])) {
        if ($newPassword === $confirmPassword) {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $mysqli->prepare("UPDATE students SET password = ? WHERE student_id = ?");
            $update->bind_param("ss", $newHash, $student['student_id']);
            $update->execute();
            $update->close();
            
            // Update local variable so user can change password again without reload if needed
            $student['password'] = $newHash;
            $message = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4'>✅ Password changed successfully!</div>";
        } else {
            $message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>❌ New passwords do not match.</div>";
        }
    } else {
        $message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>❌ Current password is incorrect.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Profile</title>
<!-- Include Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>

<!-- Your Original Navbar Styles -->
<style>
body {
  margin: 0;
  font-family: 'Segoe UI', sans-serif;
  /* Using Tailwind classes on body tag for background instead */
  color: #333;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

/* Navbar */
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

/* Button colors */
nav .nav-right a:nth-child(1) { background: linear-gradient(135deg, #ff6666, #ff4d4d); }
nav .nav-right a:nth-child(2) { background: linear-gradient(135deg, #ff4d4d, #ff3333); }
nav .nav-right a:nth-child(3) { background: linear-gradient(135deg, #ff3333, #ff1a1a); }
nav .nav-right a:nth-child(4) { background: linear-gradient(135deg, #d32f2f, #b71c1c); }
nav .nav-right a:nth-child(5) { background: linear-gradient(135deg, #ff1a1a, #b30000); }
nav .nav-right a:nth-child(6) { background: linear-gradient(135deg, #b30000, #ff4d4d); }
nav .nav-right a:hover { filter: brightness(1.1); }
</style>
</head>
<body class="min-h-screen" style="background: linear-gradient(135deg, #ff4d4d 0%, #ff6666 50%, #ff9999 100%);">

<!-- Navbar -->
<nav>
  <div class="nav-left">
    <span>🎓</span>
    <span>Student Dashboard</span>
  </div>
  <div class="nav-right">
    <a href="student_dashboard.php">🏠 Home</a>
    <a href="withdrawal_form.php">📄 Withdrawal Form</a>
    <a href="view_subjects.php">📚 View Enrolled Subjects</a>
    <a href="withdrawal_history.php">🕘 Withdrawal History</a>
    <a href="student_profile.php">👤 Profile</a>
    <a href="student_logout.php">🚪 Logout</a>
  </div>
</nav>

<!-- ===== Main Content (New Layout) ===== -->
<div class="flex-1 flex justify-center items-start p-8">
    
    <!-- Profile Card -->
    <div class="w-full max-w-4xl bg-white rounded-xl shadow-2xl overflow-hidden" data-aos="fade-up">
      
      <!-- Header / Message Area -->
      <div class="p-8 text-center border-b border-gray-100">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">👤 Student Profile</h1>
        <p class="text-gray-500">Manage your personal and academic details</p>
        <?php if($message) echo "<div class='mt-4'>$message</div>"; ?>
      </div>

      <!-- Profile Update Form (Name & Image) -->
      <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="update_profile" value="1">

          <div class="grid grid-cols-1 md:grid-cols-3 gap-0">
            
            <!-- Left Col: Photo, Editable Name, ID -->
            <div class="p-8 bg-gray-50 text-center border-r border-gray-100">
                <div class="relative inline-block mb-4">
                    <?php 
                        $imgSrc = !empty($student['profile_image']) ? $student['profile_image'] : 'uploads/default.png';
                        // Fallback if file missing
                        if (!file_exists($imgSrc)) $imgSrc = 'https://via.placeholder.com/150?text=Student';
                    ?>
                    <img id="profilePreview" src="<?= htmlspecialchars($imgSrc) ?>" 
                         class="w-40 h-40 rounded-full object-cover border-4 border-white shadow-lg mx-auto" 
                         alt="Profile Image">
                </div>
                
                <!-- Editable Name Input -->
                <div class="mb-2">
                    <label class="block text-xs text-gray-400 font-bold uppercase mb-1">Full Name</label>
                    <input type="text" name="full_name" value="<?= htmlspecialchars($student['full_name']) ?>" required 
                           class="w-full text-center bg-white border border-gray-300 rounded px-2 py-1 text-gray-800 font-bold focus:outline-none focus:border-red-500">
                </div>
                
                <p class="text-sm text-gray-500 font-mono mb-4">Student ID: <?= htmlspecialchars($student['student_id']) ?></p>

                <!-- Change Photo Button -->
                <label class="block w-full cursor-pointer bg-white border border-gray-300 rounded-md shadow-sm py-2 px-3 text-sm leading-4 font-medium text-gray-700 hover:bg-gray-100 focus:outline-none transition mt-4">
                    Change Photo
                    <!-- Trigger submit on change is optional, but here we use a Save button for everything -->
                    <input type="file" name="profile_image" class="hidden" onchange="previewImage(event)">
                </label>
            </div>

            <!-- Middle & Right Col: Academic Info -->
            <div class="col-span-2 p-8 flex flex-col justify-center">
                
                <div class="mb-8">
                    <h3 class="text-lg font-bold text-red-800 border-b pb-2 mb-4 flex items-center">
                        <i data-feather="book-open" class="w-5 h-5 mr-2"></i> Academic Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                        
                        <!-- Email -->
                        <div class="p-4 bg-gray-50 rounded border border-gray-100">
                            <span class="block text-gray-400 text-xs uppercase font-bold mb-1">Email</span>
                            <span class="font-medium text-gray-800 text-sm flex items-center truncate" title="<?= htmlspecialchars($student['email']) ?>">
                                <i data-feather="mail" class="w-4 h-4 mr-2 text-red-500"></i>
                                <?= htmlspecialchars($student['email']) ?>
                            </span>
                        </div>

                        <!-- College -->
                        <div class="p-4 bg-gray-50 rounded border border-gray-100">
                            <span class="block text-gray-400 text-xs uppercase font-bold mb-1">College</span>
                            <span class="font-medium text-gray-800 text-sm flex items-center">
                                <i data-feather="briefcase" class="w-4 h-4 mr-2 text-red-500"></i>
                                <?= htmlspecialchars($student['college']) ?>
                            </span>
                        </div>

                        <!-- Department -->
                        <div class="p-4 bg-gray-50 rounded border border-gray-100">
                            <span class="block text-gray-400 text-xs uppercase font-bold mb-1">Department</span>
                            <span class="font-medium text-gray-800 text-sm flex items-center">
                                <i data-feather="layers" class="w-4 h-4 mr-2 text-red-500"></i>
                                <?= htmlspecialchars($student['department']) ?>
                            </span>
                        </div>

                        <!-- Course/Section -->
                        <div class="p-4 bg-gray-50 rounded border border-gray-100">
                            <span class="block text-gray-400 text-xs uppercase font-bold mb-1">Course Section</span>
                            <span class="font-medium text-gray-800 text-sm flex items-center">
                                <i data-feather="bookmark" class="w-4 h-4 mr-2 text-red-500"></i>
                                <?= htmlspecialchars($student['course_section']) ?>
                            </span>
                        </div>

                    </div>
                </div>

                <!-- Update Button - ALIGNED LEFT -->
                <div class="text-left mt-4">
                    <button type="submit" name="update_profile" id="saveProfileBtn" class="bg-gradient-to-r from-red-600 to-red-800 hover:from-red-700 hover:to-red-900 text-white font-bold py-2 px-6 rounded-lg text-sm transition shadow-md transform hover:-translate-y-0.5">
                        Save Profile Changes
                    </button>
                </div>

            </div>

          </div>
      </form>
      
      <!-- Password Change Section - VERTICAL & ALIGNED LEFT -->
      <div class="p-8 border-t border-gray-100">
          <h3 class="text-lg font-bold text-gray-700 border-b pb-2 mb-4 flex items-center">
              <i data-feather="lock" class="w-5 h-5 mr-2"></i> Change Password
          </h3>
          <form method="POST">
              <input type="hidden" name="change_password" value="1">
              
              <!-- Vertical Layout Left Aligned (Removed mx-auto) -->
              <div class="flex flex-col space-y-4 max-w-md">
                  
                  <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                      <input type="password" name="current_password" required 
                             class="w-full border border-gray-300 rounded px-3 py-2 text-gray-700 focus:outline-none focus:border-red-500">
                  </div>
                  
                  <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                      <input type="password" name="new_password" required 
                             class="w-full border border-gray-300 rounded px-3 py-2 text-gray-700 focus:outline-none focus:border-red-500">
                  </div>
                  
                  <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                      <input type="password" name="confirm_password" required 
                             class="w-full border border-gray-300 rounded px-3 py-2 text-gray-700 focus:outline-none focus:border-red-500">
                  </div>
              </div>
              
              <!-- Password Button - ALIGNED LEFT -->
              <div class="text-left mt-6">
                  <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white font-bold py-2 px-6 rounded-lg text-sm transition shadow-md transform hover:-translate-y-0.5">
                      Update Password
                  </button>
              </div>
          </form>
      </div>

    </div>
</div>

<script>
    AOS.init();
    feather.replace();
    
    function previewImage(event){
        const reader = new FileReader();
        reader.onload = () => document.getElementById('profilePreview').src = reader.result;
        if(event.target.files[0]) reader.readAsDataURL(event.target.files[0]);
    }
</script>

</body>
</html>