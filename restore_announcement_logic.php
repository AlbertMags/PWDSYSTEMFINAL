<?php
include("db_connect.php");

if (isset($_POST['id'])) {
    $id = intval($_POST['id']);

    // 1. Get from Archive
    $get = $conn->query("SELECT * FROM announcement_archive WHERE id = $id");
    if ($get->num_rows > 0) {
        $data = $get->fetch_assoc();
        $title = mysqli_real_escape_string($conn, $data['title']);
        $msg = mysqli_real_escape_string($conn, $data['message']);
        $img = $data['image'];
        $created = $data['original_created_at'];

        // 2. Put back in Announcements
        $restore = "INSERT INTO announcements (id, title, message, image, created_at) 
                    VALUES ($id, '$title', '$msg', '$img', '$created')";
        
        if ($conn->query($restore)) {
            // 3. Remove from Archive
            $conn->query("DELETE FROM announcement_archive WHERE id = $id");
            echo "success";
        } else {
            echo "Error restoring: " . $conn->error;
        }
    } else {
        echo "Record not found.";
    }
}
?>