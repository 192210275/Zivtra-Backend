<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$data        = json_decode(file_get_contents("php://input"), true);
$email       = isset($data['email'])        ? trim($data['email'])        : '';
$role        = isset($data['role'])         ? trim($data['role'])         : '';
$newPassword = isset($data['new_password']) ? trim($data['new_password']) : '';

if (!$email || !$role || !$newPassword) sendError("Email, role, and new_password are required");
if (strlen($newPassword) < 6) sendError("Password must be at least 6 characters");
if (!in_array($role, ['Patient', 'Doctor', 'Admin'])) sendError("Invalid role");

$conn   = getConnection();
$table  = strtolower($role) . 's';
$hashed = password_hash($newPassword, PASSWORD_BCRYPT);

$stmt = $conn->prepare("UPDATE $table SET password = ? WHERE email = ?");
$stmt->bind_param("ss", $hashed, $email);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    $stmt->close(); $conn->close(); sendSuccess([], "Password reset successfully");
} else {
    $stmt->close(); $conn->close(); sendError("Password reset failed. Email not found.", 404);
}
?>
