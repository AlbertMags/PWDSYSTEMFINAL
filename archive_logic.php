<?php
include("db_connect.php");
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// --- ANNOUNCEMENT ARCHIVE LOGIC ---
if (isset($_GET['archive_announcement'])) {
    $id = intval($_GET['archive_announcement']);
    $get = $conn->query("SELECT * FROM announcements WHERE id = $id");
    if ($get->num_rows > 0) {
        $data = $get->fetch_assoc();
        $title = mysqli_real_escape_string($conn, $data['title']);
        $msg = mysqli_real_escape_string($conn, $data['message']);
        $img = $data['image'];
        $created = $data['created_at'];

        $archive_query = "INSERT INTO announcement_archive (id, title, message, image, original_created_at) 
                          VALUES ($id, '$title', '$msg', '$img', '$created')";

        if ($conn->query($archive_query)) {
            $conn->query("DELETE FROM announcements WHERE id = $id");
            $_SESSION['active_tab'] = 'announcements';
            header("Location: support_center?tab=announcements&status=archived");
            exit;
        }
    }
}

// --- NEWS ARCHIVE LOGIC (NEW) ---
if (isset($_GET['archive_news'])) {
    $id = intval($_GET['archive_news']);
    
    // 1. Get the news data
    $get = $conn->query("SELECT * FROM news WHERE id = $id");
    if ($get->num_rows > 0) {
        $data = $get->fetch_assoc();
        $title = mysqli_real_escape_string($conn, $data['title']);
        $content = mysqli_real_escape_string($conn, $data['content']);
        $img = $data['image'];
        $event_date = $data['event_date'];
        $created = $data['created_at'];

        // 2. Insert into news_archive table
        $archive_query = "INSERT INTO news_archive (id, title, content, image, event_date, original_created_at) 
                          VALUES ($id, '$title', '$content', '$img', '$event_date', '$created')";

        if ($conn->query($archive_query)) {
            // 3. Delete from main news table
            $conn->query("DELETE FROM news WHERE id = $id");
            
            $_SESSION['active_tab'] = 'news';
            header("Location: support_center?tab=news&status=archived");
            exit;
        }
    }
}
// --- SERVICE / PROGRAM ARCHIVE LOGIC ---
if (isset($_GET['archive_service'])) {
    $id = intval($_GET['archive_service']);
    
    $get = $conn->query("SELECT * FROM services WHERE id = $id");
    if ($get->num_rows > 0) {
        $data = $get->fetch_assoc();
        
        $title    = mysqli_real_escape_string($conn, $data['title']);
        $category = mysqli_real_escape_string($conn, $data['category']);
        $status   = mysqli_real_escape_string($conn, $data['status']);
        $provider = mysqli_real_escape_string($conn, $data['provider']);
        $desc     = mysqli_real_escape_string($conn, $data['description']);
        $location = mysqli_real_escape_string($conn, $data['location']);
        $contact  = mysqli_real_escape_string($conn, $data['contact']);
        $schedule = mysqli_real_escape_string($conn, $data['schedule']);
        $created  = $data['created_at'];

        $archive_query = "INSERT INTO service_archive (id, title, category, status, provider, description, location, contact, schedule, original_created_at) 
                          VALUES ($id, '$title', '$category', '$status', '$provider', '$desc', '$location', '$contact', '$schedule', '$created')";

        if ($conn->query($archive_query)) {
            $conn->query("DELETE FROM services WHERE id = $id");
            $_SESSION['active_tab'] = 'services';
            header("Location: support_center?tab=services&status=archived");
            exit;
        }
    }
}

?>