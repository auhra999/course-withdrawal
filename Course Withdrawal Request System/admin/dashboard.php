<?php
session_start();

// ====================================================================================
// --- CRITICAL CONNECTION FIX: DIRECT INJECTION ---
// ====================================================================================
$host = 'localhost';
$user = 'root';
$pass = '';
$db  = 'course_withdrawal_request'; 

// Create MySQLi connection
$mysqli = new mysqli($host, $user, $pass, $db);

// Check connection
if ($mysqli->connect_error) {
    die("<h1>FATAL ERROR: Database connection failed. Please check credentials/DB name in dashboard.php.</h1>");
}
$mysqli->set_charset("utf8mb4");
// -----------------------------------------------------------------------------------


// --- AUTHENTICATION CHECK ---
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

$currentPage = 'Dashboard';
include 'admin_Header.php'; 

// Retrieve role from session
$logged_in_role = $_SESSION['admin']['role'] ?? 'Guest';


/**
 * Renders the action icons based on the user's role and the withdrawal status.
 */
function render_action_column($withdrawal_id, $status, $role) {
    
    // Confirmed working view link/span
    $view_link = '<span class="action-icon view-details" title="View Details" data-bs-toggle="modal" data-bs-target="#viewModal" data-id="' . $withdrawal_id . '">View</span>';
    
    $can_approve = false;
    $clean_status = trim($status); 

    // --- GUARANTEED BUTTON LOGIC: If status is Pending, show buttons ---
    if ($clean_status === 'Pending') {
        $can_approve = true;
    }
    
    // Registrar Check
    if (($role === 'Registrar' || $role === 'Super Admin') && $clean_status === 'Pending Registrar') {
        $can_approve = true;
    }

    if ($can_approve) {
        // INJECT PLAIN TEXT BUTTONS (Confirmed working)
        $approve_link = '<span class="action-btn approve-action" data-id="' . $withdrawal_id . '" data-action="approve" style="color: green; font-weight: bold; cursor: pointer;">[APPROVE]</span>';
        $deny_link = '<span class="action-btn deny-action" data-id="' . $withdrawal_id . '" data-action="deny" style="color: red; font-weight: bold; cursor: pointer;">[DENY]</span>';
        $actions = $view_link . ' | ' . $approve_link . ' | ' . $deny_link;
    } else {
        $actions = $view_link;
    }

    return '<div class="action-column-cell">' . $actions . '</div>';
}


// ====================================================================================
// --- DATA FETCHING (FINAL, CORRECT SQL from image_8fc723.png) ---
// Using confirmed column names (first_name, last_name, college, department).
// ====================================================================================
$query = "
    SELECT 
        w.withdrawal_id,
        w.date_submitted,
        w.status AS final_status, 
        w.reason,
        w.other_reason,
        w.additional_info,
        s.student_id,
        s.first_name AS first_name,      
        s.last_name AS last_name,        
        c.course_name,   
        e.semester,
        e.academic_year AS year,      
        e.instructor AS teacher,
        s.college AS college,            
        s.department AS department       
    FROM 
        withdrawals w
    LEFT JOIN 
        enrollments e ON w.enrollment_id = e.enrollment_id
    LEFT JOIN 
        students s ON e.student_id = s.student_id  
    LEFT JOIN 
        courses c ON e.course_id = c.course_id  
    ORDER BY 
        w.date_submitted DESC
";

// EXECUTE QUERY
$result = $mysqli->query($query);
$withdrawals = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $withdrawals[] = $row;
    }
} else {
    die("Query Error: " . $mysqli->error);
}

// --- STATS CALCULATION (unchanged) ---
$total_requests = count($withdrawals);
$approved_count = 0;
$pending_count = 0; 
$denied_count = 0;

foreach ($withdrawals as $w) {
    if ($w['final_status'] === 'Approved') {
        $approved_count++;
    } elseif ($w['final_status'] === 'Denied') {
        $denied_count++;
    } else {
        $pending_count++;
    }
}
?>

<div class="dashboard-overview">
    <div class="stats-grid">
        <div class="stat-card" style="background-color: #3f51b5;">
            <p class="stat-title">Total Requests</p>
            <h2 class="stat-count"><?= $total_requests ?></h2>
        </div>
        <div class="stat-card" style="background-color: #4caf50;">
            <p class="stat-title">Approved</p>
            <h2 class="stat-count"><?= $approved_count ?></h2>
        </div>
        <div class="stat-card" style="background-color: #ffc107; color: #333;">
            <p class="stat-title">Pending</p>
            <h2 class="stat-count"><?= $pending_count ?></h2>
        </div>
        <div class="stat-card" style="background-color: #f44336;">
            <p class="stat-title">Denied</p>
            <h2 class="stat-count"><?= $denied_count ?></h2>
        </div>
    </div>

    <h3 class="table-title">Withdrawal Requests</h3>

    <div class="filter-grid">
        <input type="text" placeholder="Search..." class="filter-input">
        <button class="filter-button clear-button" onclick="window.location.reload();">Refresh Table</button>
    </div>

    <div class="table-scroll">
        <table class="withdrawal-table">
            <thead>
                <tr>
                    <th>Student Name (ID)</th>
                    <th>Course Name</th>
                    <th>College</th>
                    <th>Department</th>
                    <th>Semester</th>
                    <th>Year</th>
                    <th>Teacher</th>
                    <th>Date Requested</th>
                    <th>Approval Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($withdrawals)): ?>
                    <tr>
                        <td colspan="10" style="text-align: center;">No withdrawal requests found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($withdrawals as $withdrawal): ?>
                    <tr>
                        <td>
                            <?php
                                // --- FIX 1: Ensure name parts are read and combined correctly ---
                                // Use array access directly to avoid issues with empty string checks
                                $first_name = $withdrawal['first_name'] ?? '';
                                $last_name = $withdrawal['last_name'] ?? '';
                                $student_name = trim(htmlspecialchars($first_name . ' ' . $last_name));
                                if (empty($student_name)) {
                                    $student_name = 'Unknown Student';
                                }
                            ?>
                            <?= $student_name ?>
                            <span class="student-id">(<?= htmlspecialchars($withdrawal['student_id'] ?? 'N/A') ?>)</span>
                        </td>
                        <td><?= htmlspecialchars($withdrawal['course_name'] ?? 'Unknown Course') ?></td>
                        
                        <td><?= htmlspecialchars($withdrawal['college'] ?? '') ?></td> 
                        <td><?= htmlspecialchars($withdrawal['department'] ?? '') ?></td>
                        
                        <td><?= htmlspecialchars($withdrawal['semester'] ?? '') ?></td>
                        <td><?= htmlspecialchars($withdrawal['year'] ?? '') ?></td>
                        <td><?= htmlspecialchars($withdrawal['teacher'] ?? '') ?></td>
                        <td><?= htmlspecialchars(date('M d, Y', strtotime($withdrawal['date_submitted']))) ?></td>
                        <td>
                            <?php 
                                $status_text = htmlspecialchars($withdrawal['final_status']);
                                $status_class = strtolower(str_replace(' ', '-', $status_text));
                                echo "<span class='status-badge status-{$status_class}'>" . $status_text . "</span>";
                            ?>
                        </td>
                        <td>
                            <?= render_action_column(
                                $withdrawal['withdrawal_id'], 
                                $withdrawal['final_status'], 
                                $logged_in_role
                            ); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewModalLabel">Withdrawal Request Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php 
include 'admin_Footer.php'; 
?>

<script>
$(document).ready(function() {
    // --- AJAX for View Details Modal (unchanged) ---
    $('.view-details').on('click', function() {
        var withdrawalId = $(this).data('id');
        $.ajax({
            url: 'api/fetch_withdrawal_details.php', 
            type: 'GET',
            data: { withdrawal_id: withdrawalId },
            success: function(data) {
                $('#viewModal .modal-body').html(data);
                $('#viewModal').modal('show');
            },
            error: function() {
                alert('Could not fetch withdrawal details.');
            }
        });
    });

    // --- AJAX for Approval/Denial (unchanged) ---
    $('.approve-action, .deny-action').on('click', function() {
        var withdrawalId = $(this).data('id');
        var action = $(this).data('action');
        var confirmationMessage = action === 'approve' 
            ? 'Are you sure you want to APPROVE this withdrawal request?'
            : 'Are you sure you want to DENY this withdrawal request?';

        if (confirm(confirmationMessage)) {
            $.ajax({
                url: 'api/process_withdrawal.php', 
                type: 'POST',
                data: { 
                    withdrawal_id: withdrawalId, 
                    action: action 
                },
                success: function(response) {
                    var data = JSON.parse(response);
                    alert(data.message);
                    if (data.status === 'success') {
                        window.location.reload(); 
                    }
                },
                error: function() {
                    alert('An error occurred during the update process.');
                }
            });
        }
    });
});
</script>