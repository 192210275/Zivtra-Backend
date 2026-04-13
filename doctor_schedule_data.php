<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') sendError("Only GET allowed", 405);

$doctorId = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;
if (!$doctorId) sendError("doctor_id is required");

$conn = getConnection();

$todayStr = date('Y-m-d');
$tomorrowStr = date('Y-m-d', strtotime('+1 day'));

// Get all appointments from today onwards, ordered by date
$query = "
    SELECT 
        a.appointment_id, a.appointment_date, a.appointment_time, a.therapy_type, a.duration, 
        a.location as room, a.preparation_instructions, a.status,
        p.full_name as patient_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.patient_id
    WHERE a.doctor_id = ? AND a.appointment_date >= ?
    ORDER BY a.appointment_date ASC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("is", $doctorId, $todayStr);
$stmt->execute();
$res = $stmt->get_result();

$today_sessions = [];
$tomorrow_sessions = [];

while ($row = $res->fetch_assoc()) {
    $apptDate = substr($row['appointment_date'], 0, 10);
    
    // Format time, e.g., 09:00:00 -> 09:00 AM
    $timeObj = strtotime($row['appointment_time']);
    $row['time_formatted'] = date('h:i A', $timeObj);
    
    if ($apptDate === $todayStr) {
        $today_sessions[] = $row;
    } else if ($apptDate === $tomorrowStr) {
        $tomorrow_sessions[] = $row;
    }
    // We could collect all future sessions too, but the UI only shows today and tomorrow.
}

$stmt->close();
$conn->close();

sendSuccess([
    'today_sessions' => $today_sessions,
    'tomorrow_sessions' => $tomorrow_sessions,
    'today_count' => count($today_sessions),
    'tomorrow_count' => count($tomorrow_sessions)
], "Schedule fetched");
?>
