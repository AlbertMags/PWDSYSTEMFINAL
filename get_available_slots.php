<?php
include("db_connect.php");
header('Content-Type: application/json');

// Get month and year from request
$month = isset($_GET['m']) ? intval($_GET['m']) : (int)date('n');
$year = isset($_GET['y']) ? intval($_GET['y']) : (int)date('Y');

// Query MUST match your table name: doctor_time_slots
$query = "SELECT slot_date, COUNT(*) as open_count 
          FROM doctor_time_slots 
          WHERE is_available = 1 
          AND MONTH(slot_date) = $month 
          AND YEAR(slot_date) = $year 
          GROUP BY slot_date";

$res = $conn->query($query);
$summary = [];

if($res) {
    while($row = $res->fetch_assoc()) {
        // This creates an array like: {"2026-03-02": 1, "2026-03-04": 2}
        $summary[$row['slot_date']] = (int)$row['open_count'];
    }
}

echo json_encode($summary);
?>