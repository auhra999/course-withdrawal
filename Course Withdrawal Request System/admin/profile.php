<?php
session_start();
require_once __DIR__ . '/../config.php';

// 1. Check Login
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['admin']['username'];
$admin_data = [];

// Use a consistent connection method
$db = $pdo ?? $mysqli;

// 2. Fetch Fresh Admin Data
// NOTE: Added email and phone fields to the query.
if (isset($pdo)) {
    $stmt = $db->prepare("SELECT admin_id, name, username, role, profile_image, email, phone FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin_data = $stmt->fetch(PDO::FETCH_ASSOC);
} elseif (isset($mysqli)) {
    $stmt = $db->prepare("SELECT admin_id, name, username, role, profile_image, email, phone FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $admin_data = $stmt->get_result()->fetch_assoc();
}

$_SESSION['admin']['profile_image'] = $admin_data['profile_image'] ?? '';

// Initialize message
$message = "";

// 3. Update Profile Logic (Updated to include email and phone)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_profile'])) {
    $new_name = trim($_POST['name']);
    $new_username = trim($_POST['username']);
    $new_email = trim($_POST['email']); // NEW: Capture Email
    $new_phone = trim($_POST['phone']); // NEW: Capture Phone
    $new_image_name = $admin_data['profile_image'];

    // CHECK: Username uniqueness (Only check if the username has changed)
    if ($new_username !== $admin_data['username']) {
        if (isset($pdo)) {
            $check = $db->prepare("SELECT admin_id FROM admins WHERE username = ? AND admin_id != ?");
            $check->execute([$new_username, $admin_data['admin_id']]);
            if ($check->rowCount() > 0) {
                $message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>❌ Username already taken by another user!</div>";
            }
        } elseif (isset($mysqli)) {
             $check = $db->prepare("SELECT admin_id FROM admins WHERE username = ? AND admin_id != ?");
             $check->bind_param("si", $new_username, $admin_data['admin_id']);
             $check->execute();
             if ($check->get_result()->num_rows > 0) {
                 $message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>❌ Username already taken by another user!</div>";
             }
        }
    }

    // Handle Image Upload
    if (empty($message) && !empty($_FILES['profile_image']['name'])) {
        $targetDir = __DIR__ . '/../uploads/';
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $fileName = time() . "_" . basename($_FILES['profile_image']['name']);
        $targetPath = $targetDir . $fileName;
        $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $targetPath)) {
                // Delete old image if it exists
                $old_image = $admin_data['profile_image'];
                if (!empty($old_image) && $old_image !== 'default.jpg' && file_exists($targetDir . $old_image)) {
                    @unlink($targetDir . $old_image);
                }
                $new_image_name = $fileName;
            } else {
                $message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>❌ Failed to move uploaded file.</div>";
            }
        } else {
            $message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>❌ Invalid image type. Only JPG, JPEG, PNG, GIF allowed.</div>";
        }
    }

    // Update DB if no errors
    if (empty($message) || strpos($message, '❌') === false) {
        if (isset($pdo)) {
            // Updated query to include email and phone
            $stmt = $db->prepare("UPDATE admins SET name=?, username=?, email=?, phone=?, profile_image=? WHERE admin_id=?");
            $stmt->execute([$new_name, $new_username, $new_email, $new_phone, $new_image_name, $admin_data['admin_id']]);
        } elseif (isset($mysqli)) {
            // Updated query to include email and phone
            $stmt = $db->prepare("UPDATE admins SET name=?, username=?, email=?, phone=?, profile_image=? WHERE admin_id=?");
            $stmt->bind_param("sssssi", $new_name, $new_username, $new_email, $new_phone, $new_image_name, $admin_data['admin_id']);
            $stmt->execute();
        }

        // Refresh Session Data (important for header to show the correct image/username)
        $_SESSION['admin']['username'] = $new_username;
        $_SESSION['admin']['profile_image'] = $new_image_name;
        
        // Use a redirect/refresh to apply changes and clear POST data
        header("Refresh: 0; url=profile.php");
        exit;
    }
}

$currentPage = 'Profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile</title>
    
    <!-- Feather Icons for modern look -->
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <!-- AOS for subtle scroll animations -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Tailwind CSS (assumed to be included via your header/config or custom styles below) -->
</head>

<?php 
// Include Header (This opens the <body> and <div class="main-wrapper">)
if (file_exists('admin_header.php')) {
    include 'admin_header.php';
}
?>

<style>
    /* ============================================== */
    /* --- EMBEDDED CSS (NAVBAR AND GLOBAL STYLES) --- */
    /* ============================================== */

    /* ===== GLOBAL & NAVBAR STYLES (Retained from original) ===== */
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

    body {
        /* Updated background for better contrast with the card */
        background-color: #f7f8fc;
        font-family: 'Inter', 'Segoe UI', sans-serif;
        margin: 0;
        padding-top: 80px; /* Space for fixed navbar */
    }
    
    .nav-left, .nav-right {
        display: flex;
        align-items: center;
        gap: 25px;
    }

    nav a {
        color: white;
        text-decoration: none;
        font-weight: 600;
        font-size: 15px;
        transition: opacity 0.2s ease;
    }

    nav a:hover { opacity: 0.85; }

    .nav-avatar {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid white;
    }
    
    /* ============================================== */
    /* --- MODERN PROFILE CONTENT STYLES (CLEANED) --- */
    /* ============================================== */

    .profile-container {
        max-width: 1000px; /* Slightly wider card */
        margin: 40px auto;
        padding: 0 20px;
    }

    .profile-card {
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        display: grid;
        grid-template-columns: 300px 1fr; /* Fixed sidebar, flexible content */
        overflow: hidden;
    }

    /* --- Left Sidebar (Identity & Photo) --- */
    .profile-sidebar {
        background-color: #fcfcfd;
        border-right: 1px solid #e5e7eb;
        padding: 40px 30px;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .img-wrapper {
        position: relative;
        margin-bottom: 20px;
        display: inline-block;
    }

    .profile-img {
        width: 160px;
        height: 160px;
        border-radius: 50%;
        object-fit: cover;
        border: 5px solid #fff;
        box-shadow: 0 6px 15px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
    }
    .profile-img:hover {
        transform: scale(1.05);
    }

    .camera-icon {
        position: absolute;
        bottom: 0px;
        right: 0px;
        background: #cc0000;
        color: white;
        padding: 8px;
        border-radius: 50%;
        cursor: pointer;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        transition: transform 0.2s;
    }
    .camera-icon:hover { 
        transform: scale(1.1); 
        background: #a30000;
    }
    .camera-icon svg {
        width: 18px;
        height: 18px;
        stroke-width: 2.5;
    }

    .sidebar-name {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 5px;
    }

    .sidebar-role {
        display: inline-block;
        padding: 6px 16px;
        background-color: #fee2e2;
        color: #cc0000;
        font-size: 0.9rem;
        font-weight: 600;
        border-radius: 25px;
        margin-bottom: 30px;
    }

    .sidebar-meta {
        width: 100%;
        padding-top: 20px;
        border-top: 1px solid #e5e7eb;
        text-align: left;
    }
    .meta-item {
        display: flex;
        align-items: center;
        color: #6b7280;
        font-size: 0.95rem;
        margin-bottom: 15px;
    }
    .meta-item svg { margin-right: 12px; width: 18px; height: 18px; color: #cc0000; }

    /* --- Right Content (Form) --- */
    .profile-content {
        padding: 50px;
    }

    .section-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #374151;
        margin-bottom: 10px;
    }
    .section-subtitle {
        color: #9ca3af;
        margin-bottom: 30px;
        font-size: 0.95rem;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr; /* Two equal columns for alignment */
        gap: 30px 20px; /* Vertical and horizontal spacing */
        margin-bottom: 30px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
    }

    .form-label {
        font-size: 0.8rem;
        font-weight: 700;
        color: #4b5563;
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-input {
        padding: 12px 15px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        font-size: 0.95rem;
        color: #1f2937;
        background-color: #fff;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .form-input:focus {
        border-color: #cc0000;
        box-shadow: 0 0 0 3px rgba(204, 0, 0, 0.15);
        outline: none;
    }
    .form-input:disabled {
        background-color: #f3f4f6;
        color: #9ca3af;
    }

    /* Actions */
    .form-actions {
        display: flex;
        justify-content: flex-end;
        padding-top: 20px;
    }

    .btn-save {
        background-color: #cc0000;
        color: white;
        border: none;
        padding: 12px 35px;
        font-size: 1rem;
        font-weight: 600;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 4px 10px rgba(204, 0, 0, 0.3);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .btn-save:hover {
        background-color: #a30000;
        transform: translateY(-1px);
    }
    
    /* Responsive Design */
    @media (max-width: 768px) {
        .profile-card { grid-template-columns: 1fr; }
        .profile-sidebar { border-right: none; border-bottom: 1px solid #e5e7eb; padding: 30px 20px; }
        .profile-content { padding: 30px 20px; }
        .form-grid { grid-template-columns: 1fr; gap: 20px; } /* Stack inputs on mobile */
    }
</style>

<div class="profile-container">

    <!-- Flash Message Area -->
    <?php if($message) echo $message; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="update_profile" value="1">
        
        <div class="profile-card" data-aos="fade-up">
            
            <!-- LEFT SIDEBAR: Identity & Photo -->
            <div class="profile-sidebar">
                <div class="img-wrapper">
                    <?php 
                        $profileImageName = $admin_data['profile_image'] ?? '';
                        $imgSrc = !empty($profileImageName) && file_exists(__DIR__ . '/../uploads/' . $profileImageName) 
                                ? '../uploads/' . $profileImageName 
                                : 'https://placehold.co/160x160/cc0000/ffffff?text=ADMIN'; // Updated placeholder
                    ?>
                    <img id="profilePreview" src="<?= htmlspecialchars($imgSrc) ?>" class="profile-img" alt="Profile Image">
                    
                    <!-- Camera Icon acts as file upload trigger -->
                    <label for="fileUpload" class="camera-icon" title="Change Photo">
                        <i data-feather="camera"></i>
                    </label>
                    <!-- IMPORTANT: Removed the onchange auto-submit for better UX -->
                    <input type="file" id="fileUpload" name="profile_image" class="hidden" style="display:none">
                </div>

                <h2 class="sidebar-name"><?= htmlspecialchars($admin_data['name'] ?? 'Admin User') ?></h2>
                <span class="sidebar-role"><?= htmlspecialchars($admin_data['role'] ?? 'Administrator') ?></span>

                <div class="sidebar-meta">
                    <div class="meta-item">
                        <i data-feather="lock"></i>
                        <span>Admin ID: <strong>#<?= htmlspecialchars($admin_data['admin_id'] ?? 'N/A') ?></strong></span>
                    </div>
                    <div class="meta-item">
                        <i data-feather="user-check"></i>
                        <span>Username: <strong><?= htmlspecialchars($admin_data['username'] ?? 'N/A') ?></strong></span>
                    </div>
                </div>
            </div>

            <!-- RIGHT CONTENT: Edit Form -->
            <div class="profile-content">
                <h3 class="section-title">Manage Account Details</h3>
                <p class="section-subtitle">Update your personal and contact information below.</p>

                <div class="form-grid">
                    <!-- Full Name -->
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-input" 
                               value="<?= htmlspecialchars($admin_data['name'] ?? '') ?>" required>
                    </div>

                    <!-- Username -->
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-input" 
                               value="<?= htmlspecialchars($admin_data['username'] ?? '') ?>" required>
                    </div>

                    <!-- Email Address -->
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-input" 
                               value="<?= htmlspecialchars($admin_data['email'] ?? '') ?>" placeholder="name@school.edu">
                    </div>

                    <!-- Phone Number -->
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-input" 
                               value="<?= htmlspecialchars($admin_data['phone'] ?? '') ?>" placeholder="(123) 456-7890">
                    </div>
                    
                    <!-- Role (Read Only Display) -->
                    <div class="form-group">
                        <label class="form-label">Administrative Role</label>
                        <input type="text" class="form-input" 
                               value="<?= htmlspecialchars($admin_data['role'] ?? 'Admin') ?>" disabled>
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" name="update_profile" id="saveBtn" class="btn-save">
                        <i data-feather="save" style="width: 1.25rem;"></i> Save Changes
                    </button>
                </div>

            </div>
        </div>
    </form>
</div>

<script>
    AOS.init();
    feather.replace();
    
    // JS for instant image preview on manual selection
    document.addEventListener('DOMContentLoaded', () => {
        const fileInput = document.getElementById('fileUpload');
        const preview = document.getElementById('profilePreview');

        if (fileInput && preview) {
            fileInput.addEventListener('change', (event) => {
                const reader = new FileReader();
                reader.onload = () => {
                    preview.src = reader.result;
                };
                if (event.target.files[0]) {
                    reader.readAsDataURL(event.target.files[0]);
                }
            });
        }
    });
</script>

</div> 

<?php 
// Include Footer
if (file_exists('admin_footer.php')) {
    include 'admin_footer.php';
} else {
    echo "</body></html>";
}
?>