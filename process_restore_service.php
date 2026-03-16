<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include("db_connect.php");

if(isset($_POST['id'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    
    // 1. Fetch details: Get the BRGY_ID from the request, not just the session
    $fetch_sql = "SELECT sr.service_type, sr.barangay_id, sr.pwd_id, p.first_name, p.last_name 
                  FROM service_requests sr 
                  LEFT JOIN pwd p ON sr.pwd_id = p.id 
                  WHERE sr.id = '$id' LIMIT 1";
    $fetch_res = $conn->query($fetch_sql);

    if ($fetch_res && $fetch_res->num_rows > 0) {
        $data = $fetch_res->fetch_assoc();
        $service = $data['service_type'];
        $pwd_id = $data['pwd_id'];
        $target_brgy_id = $data['barangay_id']; // Use the ID from the record
        $applicant = $data['last_name'] . ", " . $data['first_name'];
        
        // 2. Update the request status back to Pending
        $sql = "UPDATE service_requests SET status = 'Pending', remarks = NULL, schedule_date = NULL WHERE id = '$id'";
        
        if($conn->query($sql)) {
            // 3. Prepare Notification Message
            $notif_msg = "The rejected request for $service ($applicant) has been Restored to Pending status.";
            $user_type = 'barangay';
            $status = 'unread';
            
            // Flags for visibility
            $read_admin = 1; // Admin doesn't need to see their own action
            $read_brgy = 0;  // This makes it show up for the Barangay
            $read_pwd = 0;

            // Use prepared statement to prevent the syntax error seen in your screenshot
            $stmt = $conn->prepare("INSERT INTO notifications 
                (barangay_id, pwd_id, user_type, message, status, read_by_admin, read_by_brgy, read_by_pwd) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->bind_param("iisssiii", $target_brgy_id, $pwd_id, $user_type, $notif_msg, $status, $read_admin, $read_brgy, $read_pwd);
            
            if($stmt->execute()) {
                echo "success";
            } else {
                echo "error_notif: " . $stmt->error;
            }
        } else {
            echo "error_update: " . $conn->error;
        }
    } else {
        echo "record_not_found";
    }
}
?>