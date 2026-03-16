<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("db_connect.php");

// Validate that PWDs and a Program are selected
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['pwd_ids']) && !empty($_POST['program_name'])) {
    
    // Determine the Program Name
    $program_name = ($_POST['program_name'] === 'Other') 
                    ? mysqli_real_escape_string($conn, $_POST['other_program_name']) 
                    : mysqli_real_escape_string($conn, $_POST['program_name']);

    // Fallback if "Other" was empty
    if(empty($program_name)) { 
        $program_name = "General Distribution"; 
    }

    $remarks = mysqli_real_escape_string($conn, $_POST['remarks']);
    $pwd_ids = $_POST['pwd_ids']; 
    $success_count = 0;

    /* UPDATED PREPARED STATEMENT:
       We join the 'pwd' and 'barangay' tables within the SELECT 
       to grab the names and IDs as a 'snapshot' of this moment.
    */
    $stmt = $conn->prepare("
        INSERT INTO distribution_logs (pwd_id, applicant_name, barangay_id, barangay_name, program_name, remarks, date_encoded) 
        SELECT 
            p.id, 
            UPPER(CONCAT(p.last_name, ', ', p.first_name)), 
            p.barangay_id, 
            b.brgy_name, 
            ?, 
            ?, 
            NOW() 
        FROM pwd p
        JOIN barangay b ON p.barangay_id = b.id
        WHERE p.id = ?
    ");

    foreach ($pwd_ids as $id) {
        // Bind parameters: s = string (program), s = string (remarks), i = integer (pwd_id)
        $stmt->bind_param("ssi", $program_name, $remarks, $id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $success_count++;
            }
        }
    }

  $stmt->close();
    $conn->close();

    // CLEAR any previous output buffers to ensure only "success" is sent
    ob_clean(); 

    if ($success_count > 0) {
        echo "success"; // This must be exactly "success"
    } else {
        echo "No records were inserted.";
    }
    exit; // Stop further execution

}
?>