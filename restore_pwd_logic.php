<?php
include("db_connect.php");
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $full_name = mysqli_real_escape_string($conn, $_POST['name']);
    
    // Determine the target status based on the origin (official or pending)
    $target_status = (isset($_POST['origin']) && $_POST['origin'] === 'official') ? 'Official' : 'Pending';

    // 1. Get the barangay_id and the PWD ID for the notification
    $get_info = $conn->query("SELECT id, barangay_id FROM pwd WHERE id = $id");
    
    if($get_info && $get_info->num_rows > 0) {
        $row = $get_info->fetch_assoc();
        $brgy_id = $row['barangay_id'];
        $pwd_id = $row['id'];

        // 2. Update the PWD status and CLEAR the previous_status column
        $sql = "UPDATE pwd SET 
                status = '$target_status', 
                previous_status = NULL, 
                rejection_reason = NULL 
                WHERE id = $id";

        if ($conn->query($sql)) {
            // 3. Create notification 
            $msg = "The rejected request for ($full_name) has been Restored to $target_status status.";
            
            $notif_sql = "INSERT INTO notifications (barangay_id, pwd_id, user_type, message, status, read_by_brgy, created_at) 
                          VALUES ('$brgy_id', '$pwd_id', 'barangay', '$msg', 'unread', 0, NOW())";
            
            $conn->query($notif_sql);
            echo "success";
        } else {
            echo "Error: " . $conn->error;
        }
    } else {
        echo "Applicant not found.";
    }
}
?>