<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$data      = json_decode(file_get_contents("php://input"), true);
$doctorId  = isset($data['doctor_id']) ? intval($data['doctor_id']) : 0;
$patientId = isset($data['patient_id']) ? intval($data['patient_id']) : 0;
$therapy   = isset($data['therapy_type']) ? trim($data['therapy_type']) : '';
$duration  = isset($data['duration_days']) ? intval($data['duration_days']) : 0;
$sessions  = isset($data['sessions']) ? intval($data['sessions']) : 0;
$notes     = isset($data['notes']) ? trim($data['notes']) : '';

if (!$doctorId || !$patientId || empty($therapy) || !$duration || !$sessions) {
    sendError("Missing required fields (doctor_id, patient_id, therapy_type, duration_days, sessions)");
}

$conn = getConnection();

// Verify patient exists
$checkStmt = $conn->prepare("SELECT 1 FROM patients WHERE patient_id = ?");
$checkStmt->bind_param("i", $patientId);
$checkStmt->execute();
if ($checkStmt->get_result()->num_rows === 0) {
    sendError("Patient not found");
}

try {
    $stmt = $conn->prepare("INSERT INTO therapy_plans (patient_id, doctor_id, therapy_type, duration_days, total_sessions, notes) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        sendError("Database prepare failed: " . $conn->error);
    }
    $stmt->bind_param("iisiis", $patientId, $doctorId, $therapy, $duration, $sessions, $notes);

    if ($stmt->execute()) {
        $planId = $stmt->insert_id;
        sendSuccess(["plan_id" => $planId], "Treatment plan created successfully");
    } else {
        sendError("Failed to create treatment plan: " . $conn->error);
    }
} catch (mysqli_sql_exception $e) {
    sendError("Database Error: " . $e->getMessage());
}
?>
