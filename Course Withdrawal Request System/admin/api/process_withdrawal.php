<?php
session_start();
// Correct standard path: up two levels from /admin/api/ to the root to find config.php
require_once '../../config.php'; 

header('Content-Type: application/json');

// 1. Check Authentication
if (!isset($_SESSION['admin'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_role = $_SESSION['admin']['role']; // Expected: 'Teacher', 'Registrar', 'Super Admin'

// 2. Get Input Data
$input = json_decode(file_get_contents('php://input'), true);
$withdrawal_id = $input['id'] ?? null;
$action = $input['action'] ?? null; // 'approve' or 'deny'

if (!$withdrawal_id || !$action) {
    echo json_encode(['success' => false, 'message' => 'Missing data']);
    exit;
}

// 3. Get Current Status (Reads the single 'status' column)
$stmt = $mysqli->prepare("SELECT status FROM withdrawals WHERE withdrawal_id = ?");
$stmt->bind_param("i", $withdrawal_id);
$stmt->execute();
$result = $stmt->get_result();
$withdrawal = $result->fetch_assoc();

if (!$withdrawal) {
    echo json_encode(['success' => false, 'message' => 'Request not found']);
    exit;
}

$current_status = $withdrawal['status'];
$new_status = $current_status;

// 4. Apply Workflow Logic
if ($action === 'deny') {
    // Denial is final
    $new_status = 'Denied';
} elseif ($action === 'approve') {
    
    // Teacher Approval Logic: Pending -> Pending Registrar
    if ($user_role === 'Teacher' || $user_role === 'Super Admin') {
        if ($current_status === 'Pending') {
            $new_status = 'Pending Registrar'; // EXACT target status string
        }
    }
    
    // Registrar Approval Logic: Pending Registrar -> Approved
    if ($user_role === 'Registrar' || $user_role === 'Super Admin') {
        if ($current_status === 'Pending Registrar') { // EXACT required status string
            $new_status = 'Approved';
        }
    }
}

// 5. Update Database if status changed (Updates only the single 'status' column)
if ($new_status !== $current_status) {
    // *** CRITICAL: We only update the 'status' column, ignoring 'registrar_status' ***
    $update = $mysqli->prepare("UPDATE withdrawals SET status = ? WHERE withdrawal_id = ?"); 
    $update->bind_param("si", $new_status, $withdrawal_id);
    
    if ($update->execute()) {
        echo json_encode(['success' => true, 'new_status' => $new_status]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database update failed: ' . $mysqli->error]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No status change required or action not allowed for your role.']);
}
?>