<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include("../db_connect.php"); 

// --- 1. Save Toggle State (In doctor_schedule.php) ---

if (isset($_POST['toggle_slot'])) {
    $date = $_POST['slot_date'];
    // We already cleaned it in JS, but we do it again here for safety
    $cleanTime = preg_replace('/[^0-9]/', '', $_POST['slot_time']); 
    $status = intval($_POST['status']);
    
    $stmt = $conn->prepare("INSERT INTO doctor_time_slots (slot_date, slot_time, is_available) 
                            VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE is_available = ?");
    // $cleanTime is now a string like "10001100" which VARCHAR handles perfectly
    $stmt->bind_param("ssii", $date, $cleanTime, $status, $status);
    $stmt->execute();
    exit; 
}
// --- 2. Calendar Logic ---
$month = isset($_GET['m']) ? intval($_GET['m']) : (int)date('n');
$year = isset($_GET['y']) ? intval($_GET['y']) : (int)date('Y');
$firstDayOfMonth = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = date('t', $firstDayOfMonth);
$monthName = date('F', $firstDayOfMonth);
$dayOfWeek = date('w', $firstDayOfMonth);

$availability_summary = [];
$res = $conn->query("SELECT slot_date, 
                     SUM(CASE WHEN is_available = 0 THEN 1 ELSE 0 END) as disabled_count
                     FROM doctor_time_slots 
                     WHERE MONTH(slot_date) = $month AND YEAR(slot_date) = $year 
                     GROUP BY slot_date");
if($res) {
    while($row = $res->fetch_assoc()) {
        $availability_summary[$row['slot_date']] = ['disabled' => (int)$row['disabled_count']];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Schedule Manager</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; padding: 20px; background: #f4f7f6; }
        .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 10px; background: #fff; padding: 15px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .calendar-day { min-height: 100px; padding: 10px; border: 1px solid #eee; cursor: pointer; border-radius: 8px; background: #fff; position: relative; }
        .day-num { font-weight: bold; }
        .weekend { background: #f0f0f0; cursor: default; opacity: 0.6; }
        .status-pill { font-size: 0.7rem; padding: 2px 8px; border-radius: 10px; display: inline-block; margin-top: 5px; font-weight: 600; }
        .has-slots { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
        .no-slots { background: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }
        #timeModal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal-content { background: #fff; width: 400px; margin: 50px auto; padding: 20px; border-radius: 12px; position: relative; }
        .close-x { position: absolute; top: 15px; right: 20px; font-size: 24px; cursor: pointer; border: none; background: none; }
        .time-slot-item { display: flex; justify-content: space-between; align-items: center; padding: 12px; border-bottom: 1px solid #eee; }
        .switch { position: relative; display: inline-block; width: 46px; height: 24px; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 24px; }
        .slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: #28a745; }
        input:checked + .slider:before { transform: translateX(22px); }
    </style>
</head>
<body>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <h2>Screening Time Management</h2>
    <div>
        <a href="?m=<?= ($month==1?12:$month-1) ?>&y=<?= ($month==1?$year-1:$year) ?>">&larr; Prev</a>
        <span style="font-weight:bold; margin: 0 15px;"><?= $monthName ?> <?= $year ?></span>
        <a href="?m=<?= ($month==12?1:$month+1) ?>&y=<?= ($month==12?$year+1:$year) ?>">Next &rarr;</a>
    </div>
</div>

<div class="calendar-grid">
    <?php
    $days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
    foreach($days as $day) echo "<div style='text-align:center; font-weight:bold; color:#666;'>$day</div>";
    for ($i = 0; $i < $dayOfWeek; $i++) echo "<div></div>";

    for ($d = 1; $d <= $daysInMonth; $d++) {
        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
        $currentDayOfWeek = date('w', strtotime($dateStr));
        $isWeekend = ($currentDayOfWeek == 0 || $currentDayOfWeek == 6);
        $stats = $availability_summary[$dateStr] ?? ['disabled' => 0];
        
        $activeCount = 7 - $stats['disabled'];
        $class = ($activeCount > 0) ? 'has-slots' : 'no-slots';
        $text = ($isWeekend) ? "No Work" : (($activeCount > 0) ? "$activeCount Slots Open" : "Field Day / Closed");
        if($isWeekend) $class = "weekend";

        $onClick = $isWeekend ? "" : "onclick='openTimePicker(\"$dateStr\")'";
        echo "<div class='calendar-day " . ($isWeekend ? 'weekend' : '') . "' $onClick>
                <div class='day-num'>$d</div>
                <div class='status-pill $class'>$text</div>
              </div>";
    }
    ?>
</div>

<div id="timeModal">
    <div class="modal-content">
        <button class="close-x" onclick="closeModal()">&times;</button>
        <h3 id="modalDateDisplay">Select Times</h3>
        <div id="timeSlotsContainer"></div>
        <button onclick="closeModal()" style="width:100%; margin-top:20px; padding:12px; background:#28a745; color:#fff; border:none; border-radius:5px; cursor:pointer; font-weight:bold;">Save & Close</button>
    </div>
</div>

<script>
const times = ["8:00-9:00", "9:00-10:00", "10:00-11:00", "11:00-12:00", "1:00-2:00", "2:00-3:00", "3:00-4:00"];

async function openTimePicker(date) {
    const container = document.getElementById('timeSlotsContainer');
    document.getElementById('modalDateDisplay').innerText = "Schedule for " + date;
    container.innerHTML = 'Verifying with Database...';
    document.getElementById('timeModal').style.display = 'block';

    try {
        const response = await fetch(`fetch_slots.php?date=${date}&v=${Date.now()}`);
        const savedSlots = await response.json();

        container.innerHTML = '';
        times.forEach(time => {
            // Strip everything but numbers from the array string to match the PHP key
            const numericKey = time.replace(/[^0-9]/g, '');
            
            let isChecked = true;
            if (savedSlots.hasOwnProperty(numericKey) && Number(savedSlots[numericKey]) === 0) {
                isChecked = false;
            }
            
            const div = document.createElement('div');
            div.className = 'time-slot-item';
            div.innerHTML = `
                <span>${time}</span>
                <label class="switch">
                    <input type="checkbox" ${isChecked ? 'checked' : ''} onchange="toggleSlot('${date}', '${time}', this.checked)">
                    <span class="slider"></span>
                </label>`;
            container.appendChild(div);
        });
    } catch (e) {
        container.innerHTML = 'Error loading data.';
    }
}

// --- Updated toggleSlot Function ---
async function toggleSlot(date, time, isChecked) {
    // CLEAN IT HERE IN JS FIRST
    const cleanTime = time.replace(/[^0-9]/g, '');
    
    const formData = new FormData();
    formData.append('toggle_slot', '1');
    formData.append('slot_date', date);
    formData.append('slot_time', cleanTime); // Send the cleaned numeric string
    formData.append('status', isChecked ? 1 : 0);
    
    try {
        const response = await fetch('doctor_schedule_settings.php', { 
            method: 'POST', 
            body: formData 
        });
        console.log("Saved: " + cleanTime);
    } catch (err) {
        console.error("Save failed", err);
    }
}

// --- Updated closeModal Function ---
// This ensures we only reload AFTER the switches are done saving
function closeModal() {
    window.location.reload(); 
}
</script>
</body>
</html>