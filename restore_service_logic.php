<?php
include("db_connect.php");
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (isset($_POST['id'])) {
    $id = intval($_POST['id']);
    
    // 1. Get the data from service_archive
    // Make sure your service_archive table has these same column names!
    $query = "SELECT * FROM service_archive WHERE id = $id";
    $result = $conn->query($query);

    if ($result && $result->num_rows > 0) {
        $data = $result->fetch_assoc();
        
        // Escape strings to match your actual table columns
        $title    = mysqli_real_escape_string($conn, $data['title']);
        $category = mysqli_real_escape_string($conn, $data['category']);
        $status   = mysqli_real_escape_string($conn, $data['status']);
        $provider = mysqli_real_escape_string($conn, $data['provider']);
        $desc     = mysqli_real_escape_string($conn, $data['description']);
        $location = mysqli_real_escape_string($conn, $data['location']);
        $contact  = mysqli_real_escape_string($conn, $data['contact']);
        $schedule = mysqli_real_escape_string($conn, $data['schedule']);
        $created  = $data['original_created_at'];

        // 2. Insert back into main services table using your ACTUAL columns
        $restore_sql = "INSERT INTO services (id, title, category, status, provider, description, location, contact, schedule, created_at) 
                        VALUES ($id, '$title', '$category', '$status', '$provider', '$desc', '$location', '$contact', '$schedule', '$created')";

        if ($conn->query($restore_sql)) {
            // 3. Delete from archive table
            $conn->query("DELETE FROM service_archive WHERE id = $id");
            echo "success";
        } else {
            echo "Database Error: " . $conn->error;
        }
    } else {
        echo "Service post not found in archive.";
    }
} else {
    echo "No ID provided.";
}
?>