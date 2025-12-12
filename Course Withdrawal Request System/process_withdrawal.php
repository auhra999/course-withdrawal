<?php
session_start();
require_once __DIR__ . '/config.php';

// 1. Check Login
if (!isset($_SESSION['student'])) {
    header('Location: student_login.php');
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 2. Get Form Data
    $enrollment_ids = $_POST['enrollment_ids'] ?? [];
    $reason = $_POST['reason'] ?? '';
    $other_reason = $_POST['otherReason'] ?? '';
    $additional_info = $_POST['additionalInfo'] ?? '';
    
    // 3. Validate Selection
    if (empty($enrollment_ids) || !is_array($enrollment_ids)) {
        echo "<script>
                alert('Error: No subjects selected. Please go back and select at least one subject.'); 
                window.history.back();
              </script>";
        exit;
    }

    // 4. Determine Final Reason
    $final_reason = ($reason === 'Other') ? $other_reason : $reason;

    // 5. Initialize Counters
    $successCount = 0;
    $duplicateCount = 0;

    // 6. Prepare SQL Statements
    // Query to CHECK if already requested
    $checkSql = "SELECT 1 FROM withdrawals WHERE enrollment_id = ?";
    // Query to INSERT new request
    $insertSql = "INSERT INTO withdrawals (enrollment_id, reason, other_reason, additional_info, status, date_submitted) 
                  VALUES (?, ?, ?, ?, 'Pending', NOW())";

    if (isset($pdo)) {
        // --- PDO VERSION ---
        $checkStmt = $pdo->prepare($checkSql);
        $insertStmt = $pdo->prepare($insertSql);

        foreach ($enrollment_ids as $id) {
            $id = intval($id);
            if ($id > 0) {
                // A. Check for duplicate
                $checkStmt->execute([$id]);
                if ($checkStmt->fetch()) {
                    $duplicateCount++; // Found existing request, skip
                } else {
                    // B. Insert if no duplicate found
                    if ($insertStmt->execute([$id, $reason, $other_reason, $additional_info])) {
                        $successCount++;
                    }
                }
            }
        }
    } elseif (isset($mysqli)) {
        // --- MySQLi VERSION ---
        $checkStmt = $mysqli->prepare($checkSql);
        $insertStmt = $mysqli->prepare($insertSql);

        foreach ($enrollment_ids as $id) {
            $id = intval($id);
            if ($id > 0) {
                // A. Check for duplicate
                $checkStmt->bind_param("i", $id);
                $checkStmt->execute();
                $checkStmt->store_result();
                
                if ($checkStmt->num_rows > 0) {
                    $duplicateCount++; // Found existing request, skip
                } else {
                    // B. Insert if no duplicate found
                    $insertStmt->bind_param("isss", $id, $reason, $other_reason, $additional_info);
                    if ($insertStmt->execute()) {
                        $successCount++;
                    }
                }
            }
        }
        $checkStmt->close();
        $insertStmt->close();
    }

    // 7. Feedback Logic
    if ($successCount > 0) {
        // If we had successes, even if there were some duplicates, go to history
        header('Location: withdrawal_history.php');
        exit;
    } elseif ($duplicateCount > 0 && $successCount == 0) {
        // If ONLY duplicates were found (student clicked same subject again)
        echo "<script>
                alert('Notice: You have already requested a withdrawal for the selected subject(s). No new request was sent.'); 
                window.location.href = 'withdrawal_history.php';
              </script>";
    } else {
        echo "<script>
                alert('Database Error: Could not submit request.'); 
                window.history.back();
              </script>";
    }
} else {
    header('Location: withdrawal_form.php');
    exit;
}
?>