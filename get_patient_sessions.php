<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') sendError("Only GET allowed", 405);

$patient_id = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : 0;

if (!$patient_id) {
    sendError("patient_id is required");
}

$conn = getConnection();

// Fetch appointments for this patient, joined with doctor info
$stmt = $conn->prepare("
    SELECT 
        a.appointment_id,
        a.therapy_type,
        a.appointment_date,
        a.appointment_time,
        a.status,
        a.location,
        a.preparation_instructions,
        d.full_name AS doctor_name
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.doctor_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
");
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$result = $stmt->get_result();

$upcoming = [];
$past = [];
$today = date('Y-m-d');

while ($row = $result->fetch_assoc()) {
    $appt_date = $row['appointment_date'];
    
    // Default mock data if empty
    if (empty($row['location'])) $row['location'] = "Clinic Room A";
    if (empty($row['preparation_instructions'])) $row['preparation_instructions'] = "• Please arrive 10 minutes early.\n• Bring previous medical records.";
    
    // Format date nicely
    $timestamp = strtotime($appt_date);
    if ($appt_date == $today) {
        $row['date_formatted'] = "Today";
    } elseif ($appt_date == date('Y-m-d', strtotime('+1 day'))) {
        $row['date_formatted'] = "Tomorrow";
    } else {
        $row['date_formatted'] = date('M j', $timestamp);
    }
    
    // Format time (e.g., 09:00:00 -> 9:00 AM)
    $row['time_formatted'] = date('g:i A', strtotime($row['appointment_time']));

    // Simple sorting: If date is in the past OR status is Completed/Cancelled, it's 'past'. Else 'upcoming'.
    if ($appt_date < $today || $row['status'] == 'Completed' || $row['status'] == 'Cancelled') {
        array_push($past, $row);
    } else {
        array_push($upcoming, $row);
    }
}

$data = [
    'upcoming' => $upcoming,
    'past' => $past,
    'counts' => [
        'this_week' => count($upcoming), // Simplified logic for mockup purposes
        'total' => count($upcoming) + count($past)
    ]
];

sendSuccess($data, "Sessions fetched successfully");

$stmt->close();
$conn->close();
?>
