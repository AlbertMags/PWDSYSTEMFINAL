<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("db_connect.php");

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $request_id = mysqli_real_escape_string($conn, $_GET['id']);

    // 1. Fetch details to copy to distribution_logs (Joining to get names)
    $fetch_sql = "SELECT sr.*, b.brgy_name, p.first_name, p.last_name 
                  FROM service_requests sr
                  LEFT JOIN barangay b ON sr.barangay_id = b.id
                  LEFT JOIN pwd p ON sr.pwd_id = p.id
                  WHERE sr.id = '$request_id' LIMIT 1";
    
    $result = $conn->query($fetch_sql);

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        $pwd_id = $row['pwd_id'];
        $barangay_id = $row['barangay_id'];
        $program_name = mysqli_real_escape_string($conn, $row['service_type']);
        $applicant_name = mysqli_real_escape_string($conn, $row['last_name'] . ", " . $row['first_name']);
        $barangay_name = mysqli_real_escape_string($conn, $row['brgy_name']);
        $remarks = mysqli_real_escape_string($conn, "Released from Barangay Request: " . $row['remarks']);
        $dist_date = date('Y-m-d H:i:s');

        $conn->begin_transaction();

        try {
            // A. Insert into distribution_logs (including snapshot names)
            $log_sql = "INSERT INTO distribution_logs 
                        (pwd_id, applicant_name, barangay_id, barangay_name, program_name, remarks, date_encoded) 
                        VALUES 
                        ('$pwd_id', '$applicant_name', '$barangay_id', '$barangay_name', '$program_name', '$remarks', '$dist_date')";
            $conn->query($log_sql);

            // B. Update status to 'Released'
            $update_sql = "UPDATE service_requests SET status = 'Released' WHERE id = '$request_id'";
            $conn->query($update_sql);

            // C. NOTIFY BARANGAY
            $notif_msg = mysqli_real_escape_string($conn, "The requested service '$program_name' for $applicant_name has been officially Released.");
            $notif_sql = "INSERT INTO notifications 
                          (barangay_id, pwd_id, user_type, message, status, created_at, read_by_admin, read_by_brgy, read_by_pwd) 
                          VALUES 
                          ('$barangay_id', '$pwd_id', 'barangay', '$notif_msg', 'unread', NOW(), 1, 0, 0)";
            $conn->query($notif_sql);

            $conn->commit();

            echo "<script>
                    alert('Service successfully Released and Barangay notified!');
                    window.location.href = 'index.php?page=program_distribution';
                  </script>";
        } catch (Exception $e) {
            $conn->rollback();
            echo "<script>alert('Error: " . $e->getMessage() . "'); window.location.href = 'index.php?page=program_distribution';</script>";
        }
    }
} else {
    header("Location: index.php?page=program_distribution");
    exit();
}
?>