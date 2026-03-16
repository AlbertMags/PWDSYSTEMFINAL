<?php
include 'db_connect.php';

// Helper function to make time readable for the notification
function formatTimeLabel($t) {
    $map = [
        "800900"=>"8:00-9:00 AM", "9001000"=>"9:00-10:00 AM", 
        "10001100"=>"10:00-11:00 AM", "11001200"=>"11:00-12:00 PM", 
        "100200"=>"1:00-2:00 PM", "200300"=>"2:00-3:00 PM", "300400"=>"3:00-4:00 PM"
    ];
    return isset($map[$t]) ? $map[$t] : $t;
}

if (isset($_POST['id'], $_POST['slot_id'])) {
    $id = intval($_POST['id']);
    $slot_id = intval($_POST['slot_id']);

    if ($id <= 0 || $slot_id <= 0) {
        die("error: Invalid data provided.");
    }

    $conn->begin_transaction();

    try {
        // 1. Get Applicant details
        $pwd_stmt = $conn->prepare("SELECT first_name, last_name, barangay_id FROM pwd WHERE id = ?");
        $pwd_stmt->bind_param("i", $id);
        $pwd_stmt->execute();
        $pwd = $pwd_stmt->get_result()->fetch_assoc();
        $pwd_stmt->close();

        if (!$pwd) {
            throw new Exception("Applicant not found.");
        }

        // 2. NEW: Get Slot details (Date and Time) for the notification
        $slot_info_stmt = $conn->prepare("SELECT slot_date, slot_time FROM doctor_time_slots WHERE id = ?");
        $slot_info_stmt->bind_param("i", $slot_id);
        $slot_info_stmt->execute();
        $slot_data = $slot_info_stmt->get_result()->fetch_assoc();
        $slot_info_stmt->close();

        if (!$slot_data) {
            throw new Exception("Slot details not found.");
        }

        // 3. Mark the doctor slot as BOOKED
        $update_slot = $conn->prepare("UPDATE doctor_time_slots SET is_available = 0 WHERE id = ? AND is_available = 1");
        $update_slot->bind_param("i", $slot_id);
        $update_slot->execute();

        if ($update_slot->affected_rows === 0) {
            throw new Exception("Slot is already booked by another user.");
        }
        $update_slot->close();

        // 4. Update PWD status and link slot
        $stmt = $conn->prepare("UPDATE pwd SET status = 'Screening', appointment_slot_id = ? WHERE id = ?");
        $stmt->bind_param("ii", $slot_id, $id);
        $stmt->execute();
        $stmt->close();

        // 5. Send notification with DATE and TIME
        $fullname = $pwd['first_name'] . " " . $pwd['last_name'];
        $readableDate = date("F j, Y", strtotime($slot_data['slot_date']));
        $readableTime = formatTimeLabel($slot_data['slot_time']);
        
        $msg = "Appointment scheduled for $fullname on $readableDate at $readableTime. Status: Screening.";
        
        $notif = $conn->prepare("INSERT INTO notifications (barangay_id, message, created_at) VALUES (?, ?, NOW())");
        $notif->bind_param("is", $pwd['barangay_id'], $msg);
        $notif->execute();
        $notif->close();

        $conn->commit();
        echo "success";

    } catch (Exception $e) {
        $conn->rollback();
        echo "error: " . $e->getMessage();
    }
} else {
    echo "error: Missing POST data.";
} 
?>