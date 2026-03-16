<?php
include 'db_connect.php';

$date = isset($_GET['date']) ? $conn->real_escape_string($_GET['date']) : '';
$time = isset($_GET['time']) ? $conn->real_escape_string($_GET['time']) : '';

if(empty($date) || empty($time)) { echo "0"; exit; }

$cleanTime = preg_replace('/[^0-9]/', '', $time);

// 1. Check if slot exists
$query = "SELECT id, is_available FROM doctor_time_slots WHERE slot_date = '$date' AND slot_time = '$cleanTime' LIMIT 1";
$res = $conn->query($query);

if($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    if($row['is_available'] == 1) {
        echo $row['id'];
    } else {
        echo "0"; // Slot was disabled by doctor
    }
} else {
    // 2. If it doesn't exist, it's available by default! Create it now.
    $insert = $conn->prepare("INSERT INTO doctor_time_slots (slot_date, slot_time, is_available) VALUES (?, ?, 1)");
    $insert->bind_param("ss", $date, $cleanTime);
    if($insert->execute()) {
        echo $insert->insert_id;
    } else {
        echo "0";
    }
}
?>