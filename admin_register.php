<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$data     = json_decode(file_get_contents("php://input"), true);
$name     = isset($data['full_name']) ? trim($data['full_name']) : '';
$email    = isset($data['email'])     ? trim($data['email'])     : '';
$phone    = isset($data['phone'])     ? trim($data['phone'])     : '';
$password = isset($data['password'])  ? trim($data['password'])  : '';

if (!$name || !$email || !$phone || !$password) sendError("All fields are required");
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) sendError("Invalid email format");

$conn  = getConnection();
$check = $conn->prepare("SELECT admin_id FROM admins WHERE email = ?");
$check->bind_param("s", $email); $check->execute(); $check->store_result();
if ($check->num_rows > 0) { $check->close(); $conn->close(); sendError("Email already registered"); }
$check->close();

$stmt   = $conn->prepare("INSERT INTO admins (full_name, email, phone, password) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $name, $email, $phone, $password);

if ($stmt->execute()) {
    $id = $stmt->insert_id; $stmt->close(); $conn->close();
    sendSuccess(["admin_id" => $id, "full_name" => $name, "email" => $email], "Admin registered successfully");
} else {
    $stmt->close(); $conn->close(); sendError("Registration failed", 500);
}
?>
