<?php
include("db_connect.php");
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (isset($_POST['id']) && isset($_POST['reason'])) {
    $id = intval($_POST['id']);
    $reason = $conn->real_escape_string($_POST['reason']);

    // 1. Get PWD info and CURRENT status before rejecting
    $info_sql = "SELECT first_name, last_name, barangay_id, status FROM pwd WHERE id = $id";
    $info_res = $conn->query($info_sql);
    
    if ($info_res && $row = $info_res->fetch_assoc()) {
        $pwd_name = $row['first_name'] . " " . $row['last_name'];
        $brgy_id = $row['barangay_id'];
        $current_status = $row['status']; // This is 'Pending', 'Official', etc.

        // 2. Update status to 'Rejected' AND save the old status in 'previous_status'
        $sql = "UPDATE pwd SET 
                previous_status = '$current_status', 
                status = 'Rejected', 
                rejection_reason = '$reason' 
                WHERE id = $id";

        if ($conn->query($sql)) {
            // 3. Insert Notification for the specific Barangay
            $notif_msg = "Application Rejected: The application for $pwd_name has been denied. Reason: $reason";
            
            $notif_sql = "INSERT INTO notifications (barangay_id, message, user_type, read_by_brgy, created_at) 
                          VALUES ('$brgy_id', '$notif_msg', 'barangay', 0, NOW())";
            
            $conn->query($notif_sql);

            echo "success";
        } else {
            echo "Error: " . $conn->error;
        }
    } else {
        echo "Error: Record not found.";
    }
}
?>