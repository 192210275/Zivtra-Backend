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
$today = date('Y-m-d');

// Get the latest health metrics for this patient (pain, sleep, energy)
$stmt = $conn->prepare("SELECT pain_level, sleep_quality, energy_level, recorded_at FROM health_metrics WHERE patient_id = ? ORDER BY recorded_at DESC LIMIT 1");
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$result = $stmt->get_result();

$metrics_data = array(
    'pain' => null,
    'sleep' => null,
    'energy' => null,
    'recorded_at' => null,
    'is_today' => false
);

if ($row = $result->fetch_assoc()) {
    $metrics_data['pain'] = $row['pain_level'];
    $metrics_data['sleep'] = $row['sleep_quality'];
    $metrics_data['energy'] = $row['energy_level'];
    $metrics_data['recorded_at'] = $row['recorded_at'];
    $metrics_data['is_today'] = ($row['recorded_at'] === $today);
}
$stmt->close();

// Get the latest vital signs from the patients table
$vital_stmt = $conn->prepare("SELECT blood_pressure, heart_rate, temperature, weight FROM patients WHERE patient_id = ?");
$vital_stmt->bind_param("i", $patient_id);
$vital_stmt->execute();
$vital_result = $vital_stmt->get_result();

if ($vital_row = $vital_result->fetch_assoc()) {
    $metrics_data['blood_pressure'] = $vital_row['blood_pressure'];
    $metrics_data['heart_rate'] = $vital_row['heart_rate'];
    $metrics_data['temperature'] = $vital_row['temperature'];
    $metrics_data['weight'] = $vital_row['weight'];
} else {
    $metrics_data['blood_pressure'] = '120/80';
    $metrics_data['heart_rate'] = 72;
    $metrics_data['temperature'] = 98.6;
    $metrics_data['weight'] = 70.0;
}
$vital_stmt->close();

sendSuccess($metrics_data, "Metrics fetched successfully");

$stmt->close();
$conn->close();
?>
