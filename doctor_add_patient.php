<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$data     = json_decode(file_get_contents("php://input"), true);
$doctorId = isset($data['doctor_id']) ? intval($data['doctor_id']) : 0;
$mode     = isset($data['mode'])      ? trim($data['mode'])          : 'register'; // register or link

if (!$doctorId) sendError("doctor_id is required");

$conn = getConnection();

if ($mode === 'link') {
    $patientId = isset($data['patient_id']) ? intval($data['patient_id']) : 0;
    if (!$patientId) sendError("patient_id is required for linking");

    $stmt = $conn->prepare("UPDATE patients SET assigned_doctor_id = ? WHERE patient_id = ?");
    $stmt->bind_param("ii", $doctorId, $patientId);
    
    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        sendSuccess(["patient_id" => $patientId], "Patient linked successfully");
    } else {
        $stmt->close();
        $conn->close();
        sendError("Failed to link patient: " . $conn->error);
    }
    exit;
}

// Mode: register (Default)
$name      = isset($data['full_name'])       ? trim($data['full_name'])       : '';
$email     = isset($data['email'])           ? trim($data['email'])           : '';
$password  = isset($data['password'])        ? trim($data['password'])        : '';
$phone     = isset($data['phone'])           ? trim($data['phone'])           : '';
$age       = isset($data['age'])             ? intval($data['age'])           : 0;
$doshaType = isset($data['dosha_type'])      ? trim($data['dosha_type'])      : '';
$therapy   = isset($data['initial_therapy']) ? trim($data['initial_therapy']) : '';

if (!$name)  sendError("Patient name is required");
if (!$email) sendError("Patient email is required");

// Check if email already exists
$check = $conn->prepare("SELECT patient_id FROM patients WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    $check->close(); $conn->close();
    sendError("Email already registered");
}
$check->close();

// Hash password or use default
$passHash = !empty($password) ? password_hash($password, PASSWORD_DEFAULT) : password_hash('changeme123', PASSWORD_DEFAULT);

// Insert patient
$stmt = $conn->prepare(
    "INSERT INTO patients (full_name, email, phone, password, age, assigned_doctor_id, dosha_type) VALUES (?, ?, ?, ?, ?, ?, ?)"
);
$stmt->bind_param("ssssiis", $name, $email, $phone, $passHash, $age, $doctorId, $doshaType);

if (!$stmt->execute()) {
    $stmt->close(); $conn->close();
    sendError("Failed to add patient: " . $conn->error, 500);
}
$patientId = $stmt->insert_id;
$stmt->close();

// Auto-scheduling removed as per user feedback. 
// Doctors should use the Schedule tab to add appointments.

$conn->close();
sendSuccess([
    "patient_id" => $patientId,
    "full_name"  => $name,
    "email"      => $email,
], "Patient registered successfully");
?>
