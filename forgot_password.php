<?php
require_once 'db.php';
require_once 'response.php';

setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$data  = json_decode(file_get_contents("php://input"), true);
$email = isset($data['email']) ? trim($data['email']) : '';
$role  = isset($data['role'])  ? trim($data['role'])  : '';

if (!$email || !$role) sendError("Email and role are required");
if (!in_array($role, ['Patient', 'Doctor', 'Admin'])) sendError("Invalid role");

$conn  = getConnection();
$table = strtolower($role) . 's';
$check = $conn->prepare("SELECT email FROM $table WHERE email = ?");
$check->bind_param("s", $email); $check->execute(); $check->store_result();
if ($check->num_rows === 0) { $check->close(); $conn->close(); sendError("No account found with this email"); }
$check->close();

$otp       = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
$expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

$stmt = $conn->prepare("INSERT INTO otp_logs (user_role, email, otp, expires_at) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $role, $email, $otp, $expiresAt);
$stmt->execute(); $stmt->close(); $conn->close();

// ── Send via PHPMailer if vendor available ──
$vendorPath = __DIR__ . '/vendor/autoload.php';
if (file_exists($vendorPath)) {
    require_once $vendorPath;
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'king66662003@gmail.com';
        $mail->Password   = 'king6666#1';
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->setFrom('no-reply@zivtra.com', 'Zivtra Care');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Zivtra - Password Reset OTP';
        $mail->Body    = "Hello,<br><br>Your OTP is: <b>$otp</b><br><br>Valid for 10 minutes.";
        $mail->AltBody = "Your OTP is: $otp (valid 10 minutes)";
        $mail->send();
    } catch (Exception $e) {
        // PHPMailer failed — OTP still returned in response for local dev
    }
}

sendSuccess(["otp" => $otp, "expires_at" => $expiresAt], "OTP sent to $email");
?>
