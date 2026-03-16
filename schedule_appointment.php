<?php
include 'db_connect.php';

if (!isset($_GET['id'])) { die("Error: No ID provided."); }
$pwd_id = intval($_GET['id']);

$month = isset($_GET['m']) ? intval($_GET['m']) : (int)date('n');
$year = isset($_GET['y']) ? intval($_GET['y']) : (int)date('Y');

$firstDay = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = date('t', $firstDay);
$dayOfWeek = date('w', $firstDay);

// FETCH DISABLED SLOTS (is_available = 0)
// Logic: Total Slots (7) - Disabled Slots = Open Slots
$disabled_counts = [];
$sql = "SELECT slot_date, COUNT(*) as c 
        FROM doctor_time_slots 
        WHERE is_available = 0 
        AND MONTH(slot_date) = ? 
        AND YEAR(slot_date) = ? 
        GROUP BY slot_date";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $month, $year);
$stmt->execute();
$res = $stmt->get_result();
while($r = $res->fetch_assoc()) { 
    $disabled_counts[$r['slot_date']] = $r['c']; 
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Assign Appointment</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; padding: 15px; }
        .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 8px; background: #fff; padding: 10px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .calendar-day { min-height: 85px; padding: 10px; border: 1px solid #eee; border-radius: 6px; background: #fff; transition: 0.2s; position: relative; }
        .day-num { font-weight: bold; margin-bottom: 5px; color: #333; }
        .status-pill { font-size: 0.7rem; padding: 4px; border-radius: 4px; display: block; text-align: center; margin-top: 10px; font-weight: 600; }
        
        .has-slots { background: #e8f5e9; border: 1px solid #c8e6c9; color: #2e7d32; cursor: pointer; }
        .has-slots:hover { background: #d0e8d2; }
        .no-slots { background: #ffebee; color: #c62828; border: 1px solid #ffcdd2; cursor: default; }
        .weekend { background: #f0f0f0; color: #999; cursor: default; opacity: 0.6; border: 1px solid #ddd; }
        
        #slotModal { display: none; position: fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:999; }
        .modal-content { background:#fff; width:320px; margin:10% auto; padding:20px; border-radius:12px; text-align:center; }
        .slot-btn { display:block; width:100%; padding:12px; margin:8px 0; background:#28a745; color:white; border:none; border-radius:6px; cursor:pointer; font-weight:bold; }
    </style>
</head>
<body>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
    <h3>Assign Screening Date</h3>
    <div>
        <a href="?id=<?=$pwd_id?>&m=<?=($month==1?12:$month-1)?>&y=<?=($month==1?$year-1:$year)?>">&larr; Prev</a>
        <strong style="margin: 0 15px;"><?= date('F Y', $firstDay) ?></strong>
        <a href="?id=<?=$pwd_id?>&m=<?=($month==12?1:$month+1)?>&y=<?=($month==12?$year+1:$year)?>">Next &rarr;</a>
    </div>
</div>

<div class="calendar-grid">
    <?php
    $days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
    foreach($days as $day) echo "<div style='text-align:center; font-weight:bold; color:#888;'>$day</div>";
    for ($i = 0; $i < $dayOfWeek; $i++) echo "<div></div>";

    for ($d = 1; $d <= $daysInMonth; $d++) {
        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
        $w = date('w', strtotime($dateStr));
        $isWeekend = ($w == 0 || $w == 6);
        
        $disabled = $disabled_counts[$dateStr] ?? 0;
        $openCount = 7 - $disabled;

        if ($isWeekend) {
            $class = "weekend";
            $text = "No Work";
            $click = "";
        } else {
            $class = ($openCount > 0) ? 'has-slots' : 'no-slots';
            $text = ($openCount > 0) ? "$openCount Slots Open" : "Closed";
            $click = ($openCount > 0) ? "onclick='openSlots(\"$dateStr\")'" : "";
        }
        
        echo "<div class='calendar-day $class' $click>
                <div class='day-num'>$d</div>
                <span class='status-pill $class'>$text</span>
              </div>";
    }
    ?>
</div>

<div id="slotModal">
    <div class="modal-content">
        <h4 id="modalTitle"></h4>
        <div id="slotsList"></div>
        <button onclick="document.getElementById('slotModal').style.display='none'" style="margin-top:10px; width:100%; cursor:pointer;">Cancel</button>
    </div>
</div>

<script>
const timeMap = {"800900":"8:00-9:00 AM", "9001000":"9:00-10:00 AM", "10001100":"10:00-11:00 AM", "11001200":"11:00-12:00 PM", "100200":"1:00-2:00 PM", "200300":"2:00-3:00 PM", "300400":"3:00-4:00 PM"};
const defaultTimes = ["800900", "9001000", "10001100", "11001200", "100200", "200300", "300400"];

async function openSlots(date) {
    document.getElementById('modalTitle').innerText = "Available Times: " + date;
    const list = document.getElementById('slotsList');
    list.innerHTML = "Checking schedule...";
    document.getElementById('slotModal').style.display = 'block';

    try {
        const res = await fetch('doctor/fetch_slots.php?date=' + date);
        const savedData = await res.json();
        
        list.innerHTML = "";
        let found = false;

        defaultTimes.forEach(tKey => {
            // If it's NOT in database, or is_available is 1, show it
            let isAvailable = true;
            if (savedData.hasOwnProperty(tKey) && savedData[tKey] === 0) {
                isAvailable = false;
            }

            if (isAvailable) {
                found = true;
                const btn = document.createElement('button');
                btn.className = 'slot-btn';
                btn.innerText = timeMap[tKey] || tKey;
                btn.onclick = () => confirmBooking(date, tKey);
                list.appendChild(btn);
            }
        });

        if(!found) list.innerHTML = "<p style='color:red;'>Fully booked or closed.</p>";
    } catch(err) {
        list.innerHTML = "Error loading slots.";
    }
}

function confirmBooking(date, time) {
    if(confirm("Assign this appointment?")) {
        // We first need to ensure a row exists in DB to get an ID
        const fd = new FormData();
        fd.append('id', '<?=$pwd_id?>');
        fd.append('date', date);
        fd.append('time', time);
        
        fetch('get_slot_id.php?date='+date+'&time='+time)
        .then(r => r.text())
        .then(slotId => {
            if(slotId === "0") {
                 alert("Could not secure slot. Please try again.");
            } else {
                const finalFd = new FormData();
                finalFd.append('id', '<?=$pwd_id?>');
                finalFd.append('slot_id', slotId);
                fetch('approve_pwd.php', { method:'POST', body:finalFd })
                .then(r => r.text())
                .then(res => {
                    if(res.trim() === "success") {
                        alert("Appointed Successfully!");
                        window.parent.location.reload();
                    } else { alert("Error: " + res); }
                });
            }
        });
    }
}
</script>
</body>
</html>