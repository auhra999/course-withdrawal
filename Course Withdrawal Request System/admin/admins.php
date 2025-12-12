<?php
session_start();
// Assuming config.php defines $mysqli connection object
require_once __DIR__ . '/../config.php';

// Check if the user is authenticated as an admin
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

// In admins.php, right after the initial checks:
$allowed_roles = ['Super Admin'];
if (!in_array($_SESSION['admin']['role'] ?? 'Guest', $allowed_roles)) {
    // Redirect to a safe page or show an error
    header('Location: dashboard.php?error=access_denied');
    exit;
}

// Store the admin_id of the current user for self-check permissions
$current_admin_id = $_SESSION['admin']['admin_id'] ?? 0;
$current_admin_role = $_SESSION['admin']['role'] ?? null;
$currentPage = 'Manage Admins'; 
include 'admin_header.php'; // Includes the Navbar and Global Body styles

$message = "";

// =======================================
// == START: PHP LOGIC FOR CRUD OPERATIONS ==
// =======================================

// 1. Check for and display session message (for POST-Redirect-GET success)
if (isset($_SESSION['message'])) {
    // Keeping user's original message div structure
    $message = '<div class="msg ' . (strpos($_SESSION['message'], 'successfully') !== false ? 'success' : 'error') . '">' . $_SESSION['message'] . '</div>';
    unset($_SESSION['message']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // --- ADD ADMIN ---
    if ($action === 'add') {
        $first_name = $mysqli->real_escape_string(trim($_POST['first_name']));
        $middle_name = $mysqli->real_escape_string(trim($_POST['middle_name']));
        $last_name = $mysqli->real_escape_string(trim($_POST['last_name']));
        $role = $mysqli->real_escape_string(trim($_POST['role']));
        $email = $mysqli->real_escape_string(trim($_POST['email']));
        $phone = $mysqli->real_escape_string(trim($_POST['phone']));
        $username = $mysqli->real_escape_string(trim($_POST['username']));
        $raw_password = $_POST['password']; 

        // Concatenate for 'name' column (Full Name)
        $full_name = trim($first_name . ' ' . $middle_name . ' ' . $last_name);
        
        // Hash the password securely
        $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);
        $default_profile_image = 'default.jpg'; 
        $is_active = 1; // New admin is always active upon creation.

        // Check for existing username or email
        $check_stmt = $mysqli->prepare("SELECT admin_id FROM admins WHERE username = ? OR email = ?");
        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();
        $check_stmt->store_result();

        if ($check_stmt->num_rows > 0) {
            $_SESSION['message'] = 'Error: Username or Email already exists.';
        } else {
            // Using password_hash column name from your DB schema
            $insert_stmt = $mysqli->prepare("INSERT INTO admins (first_name, middle_name, last_name, name, role, email, phone, username, password_hash, profile_image, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            if ($insert_stmt === false) {
                 $_SESSION['message'] = 'Database error during preparation: ' . $mysqli->error;
            } else {
                $insert_stmt->bind_param("ssssssssssi", 
                    $first_name, 
                    $middle_name, 
                    $last_name, 
                    $full_name, 
                    $role, 
                    $email, 
                    $phone, 
                    $username, 
                    $hashed_password, 
                    $default_profile_image,
                    $is_active
                );
                
                if ($insert_stmt->execute()) {
                    $_SESSION['message'] = 'New Admin added successfully!';
                } else {
                    $_SESSION['message'] = 'Failed to add admin: ' . $insert_stmt->error;
                }
                $insert_stmt->close();
            }
        }
        $check_stmt->close();

        // **CRUCIAL STEP: POST-REDIRECT-GET**
        header('Location: admins.php'); 
        exit;
    }

    // --- UPDATE ADMIN ---
    if ($action === 'update' && isset($_POST['admin_id'])) {
        $admin_id = (int)$_POST['admin_id'];
        $first_name = $mysqli->real_escape_string(trim($_POST['first_name']));
        $middle_name = $mysqli->real_escape_string(trim($_POST['middle_name']));
        $last_name = $mysqli->real_escape_string(trim($_POST['last_name']));
        $full_name = trim($first_name . ' ' . $middle_name . ' ' . $last_name);
        $role = $mysqli->real_escape_string(trim($_POST['role']));
        $email = $mysqli->real_escape_string(trim($_POST['email']));
        $phone = $mysqli->real_escape_string(trim($_POST['phone']));
        $username = $mysqli->real_escape_string(trim($_POST['username']));
        $raw_password = $_POST['password']; 

        // Start building the query
        $query = "UPDATE admins SET first_name=?, middle_name=?, last_name=?, name=?, role=?, email=?, phone=?, username=?";
        $types = "ssssssss";
        $params = [
            $first_name, $middle_name, $last_name, $full_name, $role, $email, $phone, $username
        ];

        // Only update password if a new one is provided
        if (!empty($raw_password)) {
            $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);
            $query .= ", password_hash=?";
            $types .= "s";
            $params[] = $hashed_password;
        }

        $query .= " WHERE admin_id=?";
        $types .= "i";
        $params[] = $admin_id;

        $update_stmt = $mysqli->prepare($query);
        
        if ($update_stmt === false) {
            $_SESSION['message'] = 'Database error during update preparation: ' . $mysqli->error;
        } else {
            // Need to dynamically bind parameters
            $update_stmt->bind_param($types, ...$params);
            
            if ($update_stmt->execute()) {
                $_SESSION['message'] = 'Admin account updated successfully!';
            } else {
                $_SESSION['message'] = 'Error updating admin: ' . $update_stmt->error;
            }
            $update_stmt->close();
        }
        
        header('Location: admins.php'); 
        exit;
    }

    // --- TOGGLE ADMIN STATUS (Deactivate/Activate) ---
    if ($action === 'toggle_status' && isset($_POST['admin_id'])) {
        $admin_id = (int)$_POST['admin_id'];
        $new_status = (int)$_POST['new_status']; // 0 for inactive, 1 for active

        // Prevent admin from deactivating themselves
        if ($current_admin_id === $admin_id && $new_status === 0) {
            $_SESSION['message'] = 'Error: You cannot deactivate your own account.';
        } else {
            // This requires the 'is_active' column to exist in the 'admins' table
            $update_stmt = $mysqli->prepare("UPDATE admins SET is_active = ? WHERE admin_id = ?");
            
            if ($update_stmt === false) {
                 $_SESSION['message'] = 'Database error during status update preparation: ' . $mysqli->error;
            } else {
                $update_stmt->bind_param("ii", $new_status, $admin_id);
                
                if ($update_stmt->execute()) {
                    $status_msg = $new_status == 1 ? 'activated' : 'deactivated';
                    $_SESSION['message'] = "Admin account $status_msg successfully.";
                } else {
                    $_SESSION['message'] = 'Error updating status: ' . $update_stmt->error;
                }
                $update_stmt->close();
            }
        }
        header('Location: admins.php'); 
        exit;
    }

    // --- DELETE ADMIN ---
    if ($action === 'delete' && isset($_POST['admin_id'])) {
        $admin_id = (int)$_POST['admin_id'];
        
        // Prevent admin from deleting themselves
        if ($current_admin_id === $admin_id) {
            $_SESSION['message'] = 'Error: You cannot delete your own account.';
        } else {
            $delete_stmt = $mysqli->prepare("DELETE FROM admins WHERE admin_id = ?");

            if ($delete_stmt === false) {
                $_SESSION['message'] = 'Database error during deletion preparation: ' . $mysqli->error;
            } else {
                $delete_stmt->bind_param("i", $admin_id);
                
                if ($delete_stmt->execute()) {
                    $_SESSION['message'] = 'Admin account deleted permanently.';
                } else {
                    $_SESSION['message'] = 'Error deleting admin: ' . $delete_stmt->error;
                }
                $delete_stmt->close();
            }
        }
        header('Location: admins.php'); 
        exit;
    }
}

// =======================================
// == END: PHP LOGIC FOR CRUD OPERATIONS ==
// =======================================

// This query fetches the list of all admins for the table.
$result = $mysqli->query("SELECT *, IFNULL(is_active, 1) as is_active FROM admins ORDER BY admin_id ASC");
?>

<style>
/* =======================================
    == PAGE CONTENT STYLES (LOCAL TO admins.php) == 
    ======================================= */

/* --- FORM CARD & LAYOUT --- */
.form-card {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    padding: 40px;
    margin-bottom: 30px; 
    
    /* Using user's width and max-width */
    width: 95%;
    max-width: 1600px; 
}

/* --- NEW CSS: WRAPPER TO RESTRICT THE WIDTH OF THE ADD ADMIN FORM --- */
.add-admin-form-content {
    max-width: 800px; 
    margin: 0 auto; 
}

h1, h2 {
    text-align: center;
    color: #000;
    margin-bottom: 20px;
}

/* -------------------------------------------------------------------------------- */
/* --- FIX APPLIED HERE: SECTION TITLE STYLING FOR CONSISTENT SEPARATOR --- */
/* -------------------------------------------------------------------------------- */
.section-title {
    position: relative;
    font-size: 18px;
    font-weight: bold;
    color: #cc0000; /* Keeping the red color */
    text-align: center;
    margin-bottom: 25px; /* Increase margin below the whole element */
    padding-bottom: 10px; /* Space above the border line */
    /* Remove width, left, transform for proper centering within parent */
}

.section-title::after {
    content: "";
    display: block;
    width: 100px; /* Shorter, cleaner line width */
    border-bottom: 2px solid #cc0000; /* Solid line */
    margin: 10px auto 0; /* Centers the line below the title content */
}
/* -------------------------------------------------------------------------------- */
/* --- END FIX --- */
/* -------------------------------------------------------------------------------- */


.dual-flex {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    gap: 60px;
}
@media (max-width: 900px) {
    .dual-flex {
        flex-direction: column;
        gap: 20px;
    }
}


.form-group {
    display: flex;
    flex-direction: column;
    margin-bottom: 18px;
}

.half-side {
    flex: 1;
    display: flex;
    flex-direction: column;
    margin: 0 auto; 
    max-width: 350px; 
}

.half-side label {
    display: block;
    font-weight: 600;
    color: #333;
    margin-bottom: 5px;
    text-align: left;
    width: 100%;
}
.half-side input,
.half-side select {
    width: 100%;
    padding: 10px;
    border: 1px solid #bbb;
    border-radius: 6px;
    font-size: 14px;
    box-sizing: border-box;
}

/* --- BUTTONS --- */
button {
    background: #cc0000;
    color: white;
    border: none;
    border-radius: 6px;
    padding: 10px 15px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
    margin: 0 3px;
}

.action-btn {
    border: none;
    border-radius: 6px;
    padding: 6px 10px;
    font-weight: 600;
    color: white;
    cursor: pointer;
    white-space: nowrap; 
    margin: 3px 0;
}

.edit-btn { background: #007bff; }
.deactivate-btn { background: #ffc107; color: #000; }
.activate-btn { background: #28a745; } 
.delete-btn { background: #dc3545; }

/* --- TABLES --- */
.table-container {
    overflow-x: auto; 
}

table {
    width: 100%;
    min-width: 1200px; 
    border-collapse: collapse;
}

th, td {
    border: 1px solid #000;
    padding: 10px;
    text-align: center;
    vertical-align: middle;
}

th {
    background: #cc0000;
    color: white;
    font-size: 14px;
}

td {
    font-size: 14px;
}

.profile-thumb {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    margin: 0 auto;
    display: block;
}

/* --- MESSAGES --- */
.msg {
    text-align: center;
    margin-bottom: 20px;
    font-weight: 600;
    padding: 10px;
    border-radius: 8px;
}

.success {
    background: #d4edda;
    color: #155724;
}

.error {
    background: #f8d7da;
    color: #721c24;
}
</style>

<style>
/* Ensure the html and body elements take up the full viewport height */
html, body {
    height: 100%;
    margin: 0;
    padding: 0;
}

/* Apply the red linear gradient to the entire background */
/* We assume a gradient from a darker red to a lighter red, adjust colors as needed */
body {
    background: linear-gradient(120deg, #ff4d4d, #ff7676, #ee3939ff );
    background-attachment: fixed; /* Ensures the gradient covers the whole viewport even if content is short */
}

/* You might need to adjust the main wrapper for content if it's not the body */
/* If your content is wrapped in a div/main element immediately after the body, you may need to clear its background/padding */
/* If the existing CSS from admin_header.php already sets a background on the body, this will override it. */
</style>
<div class="form-card" style="max-width: 900px; margin: 0 auto 30px auto;">
    <div class="add-admin-form-content">
        <h1>Add New Admin</h1>
        <?= $message ?>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="dual-flex">
                <div class="half-side">
                    <div class="section-title">Personal Information</div>

                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="first_name" required>
                    </div>

                    <div class="form-group">
                        <label>Middle Name</label>
                        <input type="text" name="middle_name">
                    </div>

                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" required>
                    </div>

                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" required>
                            <option value="">Select Role</option>
                            <option value="Super Admin">Super Admin</option>
                            <option value="Teacher">Teacher</option>
                            <option value="Registrar">Registrar</option>
                        </select>
                    </div>
                </div>

                <div class="half-side">
                    <div class="section-title">Account Information</div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" required>
                    </div>

                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" required>
                    </div>

                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required>
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 25px;">
                <button type="submit" style="background:#cc0000; color:white; border:none; border-radius:8px; padding:12px 30px; font-size:16px; font-weight:bold; cursor:pointer;">
                    ➕ Add Admin
                </button>
            </div>

        </form>
    </div> </div>

<div class="form-card">
    <h2>Admin Account List</h2>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Admin ID</th>
                    <th>Profile</th>
                    <th>Full Name</th>
                    <th>First Name</th>
                    <th>Middle Name</th>
                    <th>Last Name</th>
                    <th>Role</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Username</th>
                    <th>Status</th> <th>Actions</th>
                </tr>
            </thead>
            <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['admin_id'] ?></td>
                <td><img src="uploads/<?= htmlspecialchars($row['profile_image'] ?: 'default.jpg') ?>" class="profile-thumb"></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['first_name']) ?></td>
                <td><?= htmlspecialchars($row['middle_name']) ?></td>
                <td><?= htmlspecialchars($row['last_name']) ?></td>
                <td><?= htmlspecialchars($row['role']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><?= htmlspecialchars($row['phone']) ?></td>
                <td><?= htmlspecialchars($row['username']) ?></td>
                <td>
                    <?php if ($row['is_active'] == 1): ?>
                        <span style="color:green; font-weight:600;">Active</span>
                    <?php else: ?>
                        <span style="color:#721c24; font-weight:600;">Inactive</span>
                    <?php endif; ?>
                </td>
                <td style="white-space: nowrap; text-align:center;">

                    <?php 
                    $isSuperAdmin = ($current_admin_role === 'Super Admin');
                    $isSelf = ($current_admin_id === (int)$row['admin_id']);
                    ?>

                    <?php if ($isSuperAdmin || $isSelf): ?>
                        <button type="button" class="action-btn edit-btn"
                            onclick='openEditModal(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                            ✏️ Edit
                        </button>
                    <?php endif; ?>

                    <?php if ($isSuperAdmin && !$isSelf): ?>
                        <?php 
                        $current_status = $row['is_active'];
                        $new_status = $current_status == 1 ? 0 : 1; // Toggle status
                        $button_text = $current_status == 1 ? '🔒 Deactivate' : '🔓 Activate';
                        $button_class = $current_status == 1 ? 'deactivate-btn' : 'activate-btn';
                        $confirm_msg = $current_status == 1 ? 'Are you sure you want to deactivate ' . htmlspecialchars($row['name']) . '?' : 'Are you sure you want to activate ' . htmlspecialchars($row['name']) . '?';
                        ?>
                        <form method="POST" style="display:inline-block; margin-left:6px;"
                            onsubmit="return showCustomConfirm('<?= $confirm_msg ?>', this)">
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="admin_id" value="<?= $row['admin_id'] ?>">
                            <input type="hidden" name="new_status" value="<?= $new_status ?>">
                            <button type="submit" class="action-btn <?= $button_class ?>"><?= $button_text ?></button>
                        </form>
                    <?php endif; ?>

                    <?php if ($isSuperAdmin && !$isSelf): ?>
                        <form method="POST" style="display:inline-block; margin-left:6px;"
                            onsubmit="return showCustomConfirm('WARNING: Are you sure you want to PERMANENTLY delete the account for <?= htmlspecialchars($row['name']) ?>? This action cannot be undone.', this)">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="admin_id" value="<?= $row['admin_id'] ?>">
                            <button type="submit" class="action-btn delete-btn">🗑 Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
        </table>
    </div>
</div>


<div id="customModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:2000; justify-content:center; align-items:center;">
    <div style="background:#fff; border-radius:12px; padding:25px; width:400px; max-width:90%; text-align:center; box-shadow:0 5px 15px rgba(0,0,0,0.5);">
        <p id="modalMessage" style="font-size:1rem; margin-bottom:20px; font-weight:500;"></p>
        <button type="button" onclick="confirmAction()" id="modalConfirmBtn" style="background:#cc0000; color:white; padding:8px 20px; border-radius:6px; margin-right:10px;">Yes, Proceed</button>
        <button type="button" onclick="cancelAction()" id="modalCancelBtn" style="background:#6c757d; color:white; padding:8px 20px; border-radius:6px;">Cancel</button>
    </div>
</div>

<div id="editModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; justify-content:center; align-items:center;">
    <div style="background:#fff; border-radius:12px; padding:30px; width:700px; max-width:95%; box-shadow:0 5px 15px rgba(0,0,0,0.3);">
        <h2 style="text-align:center; color:#cc0000; margin-bottom:20px;">✏️ Edit Admin</h2>
        <form method="POST" style="display:flex; flex-direction:column; gap:20px;">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="admin_id" id="edit_admin_id">

            <div style="display:flex; gap:25px; flex-wrap: wrap;">
                <div style="flex:1; min-width: 300px;">
                    <label>First Name</label>
                    <input type="text" name="first_name" id="edit_first" required style="width:100%;margin-bottom:10px;padding:8px;border:1px solid #ccc;border-radius:6px;">
                    
                    <label>Middle Name</label>
                    <input type="text" name="middle_name" id="edit_middle" style="width:100%;margin-bottom:10px;padding:8px;border:1px solid #ccc;border-radius:6px;">
                    
                    <label>Last Name</label>
                    <input type="text" name="last_name" id="edit_last" required style="width:100%;margin-bottom:10px;padding:8px;border:1px solid #ccc;border-radius:6px;">
                    
                    <label>Role</label>
                    <select name="role" id="edit_role" required style="width:100%;margin-bottom:10px;padding:8px;border:1px solid #ccc;border-radius:6px;">
                        <option value="Super Admin">Super Admin</option>
                        <option value="Teacher">Teacher</option>
                        <option value="Registrar">Registrar</option>
                    </select>
                </div>

                <div style="flex:1; min-width: 300px;">
                    <label>Email</label>
                    <input type="email" name="email" id="edit_email" required style="width:100%;margin-bottom:10px;padding:8px;border:1px solid #ccc;border-radius:6px;">
                    
                    <label>Phone</label>
                    <input type="text" name="phone" id="edit_phone" required style="width:100%;margin-bottom:10px;padding:8px;border:1px solid #ccc;border-radius:6px;">
                    
                    <label>Username</label>
                    <input type="text" name="username" id="edit_username" required style="width:100%;margin-bottom:10px;padding:8px;border:1px solid #ccc;border-radius:6px;">
                    
                    <label>New Password (optional)</label>
                    <input type="password" name="password" id="edit_password" placeholder="Leave blank to keep current password" style="width:100%;margin-bottom:10px;padding:8px;border:1px solid #ccc;border-radius:6px;">
                </div>
            </div>

            <div style="text-align:center;margin-top:10px;">
                <button type="submit" class="edit-btn" style="padding:10px 20px;">💾 Save Changes</button>
                <button type="button" onclick="closeEditModal()" class="delete-btn" style="padding:10px 20px;">❌ Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
// Global variable to hold the form element that needs submission
let formToSubmit = null;

function showCustomConfirm(message, form) {
    // 1. Store the form reference globally
    formToSubmit = form;
    
    // 2. Set the message and display the modal
    document.getElementById('modalMessage').textContent = message;
    document.getElementById('customModal').style.display = 'flex';
    
    // Prevents the original form from submitting immediately
    return false;
}

function confirmAction() {
    // User clicked 'Yes, Proceed'
    document.getElementById('customModal').style.display = 'none';
    
    if (formToSubmit) {
        // 3. Manually submit the stored form
        formToSubmit.submit();
    }
}

function cancelAction() {
    // User clicked 'Cancel'
    document.getElementById('customModal').style.display = 'none';
    formToSubmit = null; // Clear the reference
}

function openEditModal(data) {
    document.getElementById('edit_admin_id').value = data.admin_id;
    document.getElementById('edit_first').value = data.first_name;
    document.getElementById('edit_middle').value = data.middle_name;
    document.getElementById('edit_last').value = data.last_name;
    document.getElementById('edit_role').value = data.role;
    document.getElementById('edit_email').value = data.email;
    document.getElementById('edit_phone').value = data.phone;
    document.getElementById('edit_username').value = data.username;
    // Clear password field for security (optional change)
    document.getElementById('edit_password').value = ''; 
    document.getElementById('editModal').style.display = 'flex';
}
function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}
</script>
</div> 
</body>
</html>