<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$patient_id = isset($_POST['patient_id']) ? intval($_POST['patient_id']) : 0;
$pain       = isset($_POST['pain']) ? intval($_POST['pain']) : -1;
$sleep      = isset($_POST['sleep']) ? floatval($_POST['sleep']) : -1;
$energy     = isset($_POST['energy']) ? intval($_POST['energy']) : -1;

if (!$patient_id || $pain < 0 || $sleep < 0 || $energy < 0) {
    sendError("patient_id, pain, sleep, and energy are required");
}

$conn = getConnection();
$today = date('Y-m-d');

// Check if a metric for this patient already exists today
$stmt = $conn->prepare("SELECT metric_id FROM health_metrics WHERE patient_id = ? AND recorded_at = ?");
$stmt->bind_param("is", $patient_id, $today);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update existing record
    $stmt->close();
    $updateStmt = $conn->prepare("UPDATE health_metrics SET pain_level = ?, sleep_quality = ?, energy_level = ? WHERE patient_id = ? AND recorded_at = ?");
    $updateStmt->bind_param("idiis", $pain, $sleep, $energy, $patient_id, $today);
    
    if ($updateStmt->execute()) {
        sendSuccess(null, "Health metrics updated for today");
    } else {
        sendError("Failed to update health metrics");
    }
    $updateStmt->close();
} else {
    // Insert new record
    $stmt->close();
    $insertStmt = $conn->prepare("INSERT INTO health_metrics (patient_id, pain_level, sleep_quality, energy_level, recorded_at) VALUES (?, ?, ?, ?, ?)");
    $insertStmt->bind_param("iiids", $patient_id, $pain, $sleep, $energy, $today);
    
    if ($insertStmt->execute()) {
        sendSuccess(null, "Health metrics saved successfully");
    } else {
        sendError("Failed to save health metrics");
    }
    $insertStmt->close();
}

$conn->close();
?>
