<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError("Only POST allowed", 405);
}

$conn = getConnection();
$data = json_decode(file_get_contents("php://input"));

if (!isset($data->patient_id) || !isset($data->appointment_date)) {
    sendError("Missing required fields", 400);
}

$patientId = (int)$data->patient_id;
$doctorId = isset($data->doctor_id) ? (int)$data->doctor_id : "NULL";
$therapyType = $conn->real_escape_string($data->therapy_type ?? 'Consultation');
$appointmentDate = $conn->real_escape_string($data->appointment_date);
$appointmentTime = $conn->real_escape_string($data->appointment_time ?? '09:00:00');
$room = $conn->real_escape_string($data->room ?? '');

// Convert Time from 'HH:MM AM/PM' to 'HH:MM:ss' if necessary
$formattedTime = date("H:i:s", strtotime($appointmentTime));

$sql = "INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, therapy_type, status, notes, created_at) 
        VALUES ($patientId, $doctorId, '$appointmentDate', '$formattedTime', '$therapyType', 'Scheduled', 'Room: $room', NOW())";

if ($conn->query($sql)) {
    sendSuccess(["message" => "Appointment scheduled successfully!"]);
} else {
    sendError("Failed to schedule appointment: " . $conn->error);
}

$conn->close();
?>
