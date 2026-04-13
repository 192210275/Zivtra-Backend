<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$data = json_decode(file_get_contents("php://input"), true);
$patient_id = isset($data['patient_id']) ? intval($data['patient_id']) : 0;

if ($patient_id <= 0) sendError("Invalid patient ID");

$conn = getConnection();
$stmt = $conn->prepare("UPDATE patients SET status = 'Discharged', is_admitted = 0 WHERE patient_id = ?");
$stmt->bind_param("i", $patient_id);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    sendSuccess(null, "Patient discharged successfully");
} else {
    $stmt->close();
    $conn->close();
    sendError("Failed to discharge patient", 500);
}
?>
