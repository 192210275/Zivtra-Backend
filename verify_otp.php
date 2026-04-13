<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$data  = json_decode(file_get_contents("php://input"), true);
$email = isset($data['email']) ? trim($data['email']) : '';
$role  = isset($data['role'])  ? trim($data['role'])  : '';
$otp   = isset($data['otp'])   ? trim($data['otp'])   : '';

if (!$email || !$role || !$otp) sendError("Email, role, and OTP are required");

$conn = getConnection();
$stmt = $conn->prepare("SELECT log_id FROM otp_logs WHERE email = ? AND user_role = ? AND otp = ? AND is_used = 0 AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
$stmt->bind_param("sss", $email, $role, $otp); $stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) { $stmt->close(); $conn->close(); sendError("Invalid or expired OTP"); }
$logId = $result->fetch_assoc()['log_id']; $stmt->close();

$upd = $conn->prepare("UPDATE otp_logs SET is_used = 1 WHERE log_id = ?");
$upd->bind_param("i", $logId); $upd->execute(); $upd->close(); $conn->close();
sendSuccess([], "OTP verified successfully");
?>
