<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$data = json_decode(file_get_contents("php://input"));
if (!$data) sendError("Invalid JSON data");

$doctorId = isset($data->doctor_id) ? intval($data->doctor_id) : 0;
$patientId = isset($data->patient_id) ? intval($data->patient_id) : 0;
$sessionType = isset($data->session_type) ? trim($data->session_type) : '';
$observations = isset($data->observations) ? trim($data->observations) : '';
$recommendations = isset($data->recommendations) ? trim($data->recommendations) : '';
$cost = isset($data->cost) ? floatval($data->cost) : 0.00;
$isPaid = isset($data->is_paid) ? intval($data->is_paid) : 0;

if (!$doctorId) sendError("doctor_id is required");
if (!$patientId) sendError("patient_id is required");
if (empty($sessionType)) sendError("session_type is required");

$conn = getConnection();

// Ensure the table exists
$createTableQuery = "CREATE TABLE IF NOT EXISTS therapy_sessions (
    session_id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    patient_id INT NOT NULL,
    session_type VARCHAR(100) NOT NULL,
    observations TEXT,
    recommendations TEXT,
    cost DECIMAL(10,2) DEFAULT 0.00,
    is_paid TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id),
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id)
)";

try {
    $conn->query($createTableQuery);

    $insertQuery = "INSERT INTO therapy_sessions (doctor_id, patient_id, session_type, observations, recommendations, cost, is_paid) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insertQuery);
    $stmt->bind_param("iisssdi", $doctorId, $patientId, $sessionType, $observations, $recommendations, $cost, $isPaid);

    if ($stmt->execute()) {
        sendSuccess(["session_id" => $stmt->insert_id], "Session recorded successfully");
    } else {
        sendError("Failed to record session: " . $stmt->error);
    }
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    sendError("Database Error: " . $e->getMessage(), 500);
}

$conn->close();
?>
