<?php
// Dual Approval Handling Logic (admin/process_approval.php)
// This script assumes:
// 1. You have a valid database connection in $conn.
// 2. The admin's role ('Teacher' or 'Registrar') and ID are stored in the session.
// 3. The request_id and action ('approve' or 'decline') are passed via POST.

// Include your configuration and database connection file here
// require_once 'config.php'; 
// require_once 'db_connect.php'; 

// --- Configuration Placeholder (Replace with your actual setup) ---
// For testing purposes, define placeholders if session isn't set up yet:
// $_SESSION['admin_id'] = 1; 
// $_SESSION['admin_role'] = 'Teacher'; // Change to 'Registrar' to test that role

// You must establish your $conn object here (mysqli connection)
// $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
// if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }
// ------------------------------------------------------------------


// 1. Get Input and Admin Context
$request_id = $_POST['request_id'] ?? null;
$action = $_POST['action'] ?? null; // 'approve' or 'decline'
$current_admin_id = $_SESSION['admin_id'] ?? null;
$current_admin_role = $_SESSION['admin_role'] ?? ''; // Ensure this comes from your actual auth system

// Basic validation
if (!$request_id || !$action || !$current_admin_id || !in_array($action, ['approve', 'decline'])) {
    // Redirect back with an error or show an error message
    header("Location: dashboard.php?error=Invalid request parameters.");
    exit;
}

// Map the action to the status string
$new_individual_status = ($action === 'approve') ? 'Approved' : 'Declined';

// Determine which column to update based on the admin's role
$status_column = '';
$admin_id_column = '';

if ($current_admin_role === 'Teacher') {
    $status_column = 'teacher_status';
    $admin_id_column = 'teacher_admin_id';
} elseif ($current_admin_role === 'Registrar') {
    $status_column = 'registrar_status';
    $admin_id_column = 'registrar_admin_id';
} else {
    // Admin role is not recognized or authorized to perform this action
    header("Location: dashboard.php?error=Unauthorized role action.");
    exit;
}

// Start a transaction for safe database updates
$conn->begin_transaction();

try {
    // 2. Update the Individual Approval Status in the DB
    $stmt = $conn->prepare("UPDATE withdrawal_requests SET {$status_column} = ?, {$admin_id_column} = ? WHERE request_id = ?");
    $stmt->bind_param("sii", $new_individual_status, $current_admin_id, $request_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to update individual status: " . $stmt->error);
    }
    $stmt->close();

    // 3. Retrieve the Current Dual Status for Evaluation
    $query = "SELECT student_id, course_id, teacher_status, registrar_status FROM withdrawal_requests WHERE request_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $request = $result->fetch_assoc();
    $stmt->close();

    if (!$request) {
        throw new Exception("Request not found after update.");
    }

    $teacher_status = $request['teacher_status'];
    $registrar_status = $request['registrar_status'];
    $student_id = $request['student_id'];
    $course_id = $request['course_id'];
    $final_status = 'Pending'; // Default state

    // 4. Core Logic: Determine the Final Status
    if ($teacher_status === 'Declined' || $registrar_status === 'Declined') {
        // Rule: If EITHER party declines, the request is definitively Declined.
        $final_status = 'Declined';
        
    } elseif ($teacher_status === 'Approved' && $registrar_status === 'Approved') {
        // Rule: If BOTH parties explicitly approve, the request is Approved.
        $final_status = 'Approved';

        // --- Execute Final Withdrawal Action ---
        // This is where you would unenroll the student and log the official withdrawal.
        
        // Find the enrollment record to ensure the withdrawal is correctly processed
        $enrollment_query = "SELECT enrollment_id FROM enrollments WHERE student_id = ? AND course_id = ?";
        $enrollment_stmt = $conn->prepare($enrollment_query);
        $enrollment_stmt->bind_param("ii", $student_id, $course_id);
        $enrollment_stmt->execute();
        $enrollment_result = $enrollment_stmt->get_result();
        $enrollment = $enrollment_result->fetch_assoc();
        $enrollment_stmt->close();

        if ($enrollment) {
            $enrollment_id = $enrollment['enrollment_id'];

            // A. Log the Withdrawal (Insert into 'withdrawals' table)
            // Assuming your 'withdrawals' table stores the final, successful withdrawal data
            $log_stmt = $conn->prepare("INSERT INTO withdrawals (enrollment_id, date_withdrawn) VALUES (?, NOW())");
            $log_stmt->bind_param("i", $enrollment_id);
            $log_stmt->execute();
            $log_stmt->close();
            
            // B. Remove Enrollment (Delete from 'enrollments' table)
            $delete_stmt = $conn->prepare("DELETE FROM enrollments WHERE enrollment_id = ?");
            $delete_stmt->bind_param("i", $enrollment_id);
            $delete_stmt->execute();
            $delete_stmt->close();
        }
    }
    // Else (if one is approved and one is pending), $final_status remains 'Pending'.

    // 5. Update the Overall Final Status in the DB
    $update_final_stmt = $conn->prepare("UPDATE withdrawal_requests SET status = ? WHERE request_id = ?");
    $update_final_stmt->bind_param("si", $final_status, $request_id);
    
    if (!$update_final_stmt->execute()) {
        throw new Exception("Failed to update final status: " . $update_final_stmt->error);
    }
    $update_final_stmt->close();

    // Commit the transaction
    $conn->commit();
    $message = "Request ID {$request_id} status updated successfully. Final status: {$final_status}.";

} catch (Exception $e) {
    // Rollback if any step failed
    $conn->rollback();
    $message = "Transaction failed: " . $e->getMessage();
    error_log($message);
    header("Location: dashboard.php?error=" . urlencode($message));
    exit;
}

// Redirect with success message
header("Location: dashboard.php?message=" . urlencode($message));
exit;
?>