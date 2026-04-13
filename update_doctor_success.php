<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$data = json_decode(file_get_contents("php://input"), true);
if (!$data && !empty($_POST)) $data = $_POST;

if (empty($data['doctor_id'])) sendError("doctor_id is required");

$doctor_id = intval($data['doctor_id']);
$success_rate = isset($data['success_rate']) ? floatval($data['success_rate']) : 0.00;

$conn = getConnection();

$stmt = $conn->prepare("UPDATE doctors SET success_rate = ? WHERE doctor_id = ?");
$stmt->bind_param("di", $success_rate, $doctor_id);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    sendSuccess(null, "Success rate updated successfully");
} else {
    $err = $stmt->error;
    $stmt->close();
    $conn->close();
    sendError("Failed to update success rate: " . $err);
}
?>
