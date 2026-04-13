<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$data = json_decode(file_get_contents("php://input"), true);
if (!$data && !empty($_POST)) $data = $_POST;

if (empty($data['patient_id'])) sendError("patient_id is required");
if (empty($data['doctor_id'])) sendError("doctor_id is required");

$patient_id = intval($data['patient_id']);
$doctor_id  = intval($data['doctor_id']);

$recovery = isset($data['recovery_progress']) ? intval($data['recovery_progress']) : 0;
$heart_rate = isset($data['heart_rate']) ? intval($data['heart_rate']) : 72;
$vata = isset($data['dosha_vata']) ? intval($data['dosha_vata']) : 33;
$pitta = isset($data['dosha_pitta']) ? intval($data['dosha_pitta']) : 33;
$kapha = isset($data['dosha_kapha']) ? intval($data['dosha_kapha']) : 33;
$risk = isset($data['risk_level']) ? $data['risk_level'] : 'Low';

$blood_pressure = isset($data['blood_pressure']) ? $data['blood_pressure'] : '120/80';
$temperature = isset($data['temperature']) ? floatval($data['temperature']) : 98.6;
$weight = isset($data['weight']) ? floatval($data['weight']) : 70.0;
$is_admitted = isset($data['is_admitted']) ? intval($data['is_admitted']) : 0;
$diet_plan = isset($data['diet_plan']) ? $data['diet_plan'] : 'Diet is not given by doctor';
$diet_days = isset($data['diet_days']) ? intval($data['diet_days']) : 0;
$success_rate = isset($data['success_rate']) ? floatval($data['success_rate']) : 0.00;


$conn = getConnection();

// Verify doctor ownership
$check = $conn->prepare("SELECT p.patient_id FROM patients p JOIN appointments a ON p.patient_id = a.patient_id WHERE p.patient_id = ? AND a.doctor_id = ? LIMIT 1");
$check->bind_param("ii", $patient_id, $doctor_id);
$check->execute();
if ($check->get_result()->num_rows === 0) {
    sendError("Patient not found or unauthorized", 403);
}

// Update the metrics
$stmt = $conn->prepare("UPDATE patients 
    SET recovery_progress = ?, heart_rate = ?, 
        dosha_vata = ?, dosha_pitta = ?, dosha_kapha = ?, 
        risk_level = ?, blood_pressure = ?, temperature = ?, weight = ?, is_admitted = ?,
        diet_plan = ?, diet_days = ?, success_rate = ?
    WHERE patient_id = ?");

$stmt->bind_param("iiiiissddisidi", 
    $recovery, $heart_rate, 
    $vata, $pitta, $kapha, 
    $risk, $blood_pressure, $temperature, $weight, $is_admitted, 
    $diet_plan, $diet_days, $success_rate,
    $patient_id
);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    sendSuccess(null, "Patient metrics updated successfully");
} else {
    $err = $stmt->error;
    $stmt->close();
    $conn->close();
    sendError("Failed to update metrics: " . $err);
}
?>
