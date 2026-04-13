<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$data     = json_decode(file_get_contents("php://input"), true);
$email    = isset($data['email'])    ? trim($data['email'])    : '';
$password = isset($data['password']) ? trim($data['password']) : '';

if (!$email || !$password) sendError("Email and password are required");

$conn = getConnection();
$stmt = $conn->prepare("SELECT patient_id, full_name, email, phone, gender, blood_group, date_of_birth, address, profile_pic, assigned_doctor_id, password FROM patients WHERE email = ? AND is_active = 1");
$stmt->bind_param("s", $email); $stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) { $stmt->close(); $conn->close(); sendError("Invalid email or password"); }
$patient = $result->fetch_assoc(); $stmt->close();

if ($patient['password'] !== $password) { $conn->close(); sendError("Invalid email or password"); }
unset($patient['password']); $conn->close();
sendSuccess($patient, "Login successful");
?>
