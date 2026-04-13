<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$data      = json_decode(file_get_contents("php://input"), true);
$doctorId  = isset($data['doctor_id'])   ? intval($data['doctor_id'])        : 0;
$patientId = isset($data['patient_id'])  ? intval($data['patient_id'])       : 0;
$therapy   = isset($data['therapy_type'])? trim($data['therapy_type'])       : '';
$dateStr   = isset($data['date'])        ? trim($data['date'])               : '';
$timeStr   = isset($data['time'])        ? trim($data['time'])               : '';
$duration  = isset($data['duration'])    ? trim($data['duration'])           : '';
$room      = isset($data['room'])        ? trim($data['room'])               : '';
$prepInstr = isset($data['preparation_instructions']) ? trim($data['preparation_instructions']) : '';
$notes     = isset($data['notes'])       ? trim($data['notes'])              : '';

if (!$doctorId)  sendError("doctor_id is required");
if (!$patientId) sendError("patient_id is required");
if (!$therapy)   sendError("therapy_type is required");
if (!$dateStr)   sendError("date is required");
if (!$timeStr)   sendError("time is required");

// Combine date and time is no longer needed since we have separate columns

$conn = getConnection();

// Ensure duration, room, and preparation_instructions columns exist (graceful fallback)
$stmt = $conn->prepare(
    "INSERT INTO appointments
       (patient_id, doctor_id, appointment_date, appointment_time, therapy_type, duration, location, preparation_instructions, notes, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled')"
);

if (!$stmt) {
    // Fallback: try without optional columns
    $stmt = $conn->prepare(
        "INSERT INTO appointments
           (patient_id, doctor_id, appointment_date, appointment_time, therapy_type, status)
         VALUES (?, ?, ?, ?, ?, 'scheduled')"
    );
    $stmt->bind_param("iisss", $patientId, $doctorId, $dateStr, $timeStr, $therapy);
} else {
    $stmt->bind_param("iisssssss", $patientId, $doctorId, $dateStr, $timeStr, $therapy, $duration, $room, $prepInstr, $notes);
}

if ($stmt->execute()) {
    $appointmentId = $stmt->insert_id;
    $stmt->close();
    $conn->close();
    sendSuccess(['appointment_id' => $appointmentId], "Session scheduled successfully");
} else {
    $err = $conn->error;
    $stmt->close();
    $conn->close();
    sendError("Failed to schedule session: " . $err, 500);
}
?>
