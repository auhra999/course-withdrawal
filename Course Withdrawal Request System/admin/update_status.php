<?php
session_start();
require_once __DIR__ . '/../config.php';

// Security Check: Restrict access
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $withdrawal_id = intval($_POST['id']);
    $new_status = $_POST['status'];

    // Input Validation
    if (!in_array($new_status, ['Approved', 'Rejected'])) {
        // If status is invalid, stop here
        header("Location: dashboard.php");
        exit;
    }

    // Use a transaction to ensure both updates happen successfully
    $mysqli->begin_transaction();

    try {
        // 1. **CRITICAL FIX**: Update the 'withdrawals' table (the one the dashboard uses)
        $stmt_w = $mysqli->prepare("UPDATE withdrawals SET status = ? WHERE withdrawal_id = ?");
        $stmt_w->bind_param("si", $new_status, $withdrawal_id);
        
        if (!$stmt_w->execute()) {
            throw new Exception("Failed to update withdrawal status.");
        }
        $stmt_w->close();

        // 2. IF APPROVED: Update the related 'enrollments' status to 'withdrawn'
        if ($new_status === 'Approved') {
            // We use a subquery to find the enrollment_id linked by the withdrawal_id
            $stmt_e = $mysqli->prepare("
                UPDATE enrollments 
                SET status = 'withdrawn' 
                WHERE enrollment_id = (
                    SELECT enrollment_id FROM withdrawals WHERE withdrawal_id = ?
                )
            ");
            $stmt_e->bind_param("i", $withdrawal_id);

            if (!$stmt_e->execute()) {
                throw new Exception("Failed to update enrollment status.");
            }
            $stmt_e->close();
        }

        // Commit transaction if all updates were successful
        $mysqli->commit();
        
        // Success: Redirect back to the dashboard with the success message
        header("Location: dashboard.php?msg=updated");
        exit;

    } catch (Exception $e) {
        // Rollback transaction if any query failed
        $mysqli->rollback();
        
        // For debugging, you can echo the error, but for live use, just redirect:
        // echo "Database Error: " . $e->getMessage(); 
        
        header("Location: dashboard.php?msg=error"); // Redirect with an error flag
        exit;
    }
} else {
    // If not a POST request, redirect
    header("Location: dashboard.php");
    exit;
}
?>