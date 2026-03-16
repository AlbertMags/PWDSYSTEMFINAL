<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("db_connect.php");

$request_id = '';
$status = '';
$schedule_date = "";
$rejection_reason = ""; 

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_id'])) {
    $request_id = mysqli_real_escape_string($conn, $_POST['request_id']);
    $action = $_POST['action'] ?? '';

    if ($action === 'approve') {
        $schedule_date = mysqli_real_escape_string($conn, $_POST['schedule_date']);
        $status = 'Approved';
    } 
    elseif ($action === 'reject') {
        $status = 'Rejected';
        // Your table uses 'remarks' for the reason
        $rejection_reason = isset($_POST['rejection_reason']) ? mysqli_real_escape_string($conn, $_POST['rejection_reason']) : "Rejected by MSWDO";
        $schedule_date = ""; 
    }
} 
elseif (isset($_GET['id']) && isset($_GET['action']) && $_GET['action'] == 'reject') {
    $request_id = mysqli_real_escape_string($conn, $_GET['id']);
    $status = 'Rejected';
    $rejection_reason = "Rejected via direct link";
}

if (!empty($status) && !empty($request_id)) {   
    
    // FETCH DATA
    $data_query = $conn->query("SELECT b.brgy_name, p.last_name, p.first_name, sr.service_type, sr.barangay_id, sr.pwd_id
                                FROM service_requests sr
                                LEFT JOIN barangay b ON sr.barangay_id = b.id
                                LEFT JOIN pwd p ON sr.pwd_id = p.id
                                WHERE sr.id = '$request_id'");
    
    $row = $data_query->fetch_assoc();
    $b_name = mysqli_real_escape_string($conn, $row['brgy_name'] ?? 'Unknown');
    $p_name = mysqli_real_escape_string($conn, ($row['last_name'] ?? '') . ", " . ($row['first_name'] ?? ''));
    $service = $row['service_type'];
    $target_brgy = $row['barangay_id'];
    $pwd_id = $row['pwd_id'];

    if ($status === 'Rejected') {
        // Updated to use 'remarks' and 'created_at' to match your DB image
        $sql = "UPDATE service_requests 
                SET status = 'Rejected', 
                    remarks = '$rejection_reason',
                    created_at = NOW(), 
                    barangay_name = '$b_name',
                    applicant_name = '$p_name',
                    schedule_date = ''
                WHERE id = '$request_id'";
    } else {
        $sql = "UPDATE service_requests 
                SET status = 'Approved', 
                    schedule_date = '$schedule_date',
                    barangay_name = '$b_name',
                    applicant_name = '$p_name'
                WHERE id = '$request_id'";
    }

    if ($conn->query($sql)) {
        // Notification Logic
        $notif_msg = ($status === 'Approved') 
            ? "Your request for '$service' has been Approved. Schedule: $schedule_date." 
            : "Your request for '$service' was Rejected. Reason: $rejection_reason";
        
        $notif_msg = mysqli_real_escape_string($conn, $notif_msg);
        
        // Ensure we notify both the Barangay and the specific PWD
        $notif_sql = "INSERT INTO notifications 
                      (barangay_id, pwd_id, user_type, message, status, created_at, read_by_admin, read_by_brgy, read_by_pwd) 
                      VALUES 
                      ('$target_brgy', '$pwd_id', 'barangay', '$notif_msg', 'unread', NOW(), 1, 0, 0)";
        
        $conn->query($notif_sql);

        echo "success"; 
        exit();
    } else {
        echo "Database Error: " . $conn->error;
        exit();
    }
} else {
    echo "invalid_request";
    exit();
}
?>