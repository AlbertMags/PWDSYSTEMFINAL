<?php
include("db_connect.php");
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (isset($_POST['id'])) {
    $id = intval($_POST['id']);

    // 1. Get the data from news_archive
    $query = "SELECT * FROM news_archive WHERE id = $id";
    $result = $conn->query($query);

    if ($result && $result->num_rows > 0) {
        $data = $result->fetch_assoc();
        
        // Escape strings to prevent SQL errors
        $title = mysqli_real_escape_string($conn, $data['title']);
        $content = mysqli_real_escape_string($conn, $data['content']);
        $img = $data['image'];
        $event_date = $data['event_date'];
        $created = $data['original_created_at'];

        // 2. Insert back into main news table
        // We include the original ID to maintain consistency
        $restore_sql = "INSERT INTO news (id, title, content, image, event_date, created_at) 
                        VALUES ($id, '$title', '$content', '$img', '$event_date', '$created')";

        if ($conn->query($restore_sql)) {
            // 3. Delete from archive table
            $conn->query("DELETE FROM news_archive WHERE id = $id");
            echo "success";
        } else {
            echo "Error restoring to news table: " . $conn->error;
        }
    } else {
        echo "News entry not found in archive.";
    }
} else {
    echo "No ID provided.";
}
?>