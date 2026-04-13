<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') sendError("Only GET allowed", 405);

$role = isset($_GET['role']) ? trim($_GET['role']) : '';
$id   = isset($_GET['id'])   ? intval($_GET['id'])  : 0;

if (!$role || !$id) sendError("role and id are required");
if (!in_array($role, ['Patient', 'Doctor', 'Admin'])) sendError("Invalid role");

$conn = getConnection();

if ($role === 'Patient') {
    $stmt = $conn->prepare(
        "SELECT patient_id, full_name, email, phone, gender, blood_group, date_of_birth, age,
                address, emergency_contact_name, emergency_contact_phone, success_rate
         FROM patients WHERE patient_id = ?"
    );
    $stmt->bind_param("i", $id);
} elseif ($role === 'Doctor') {
    $stmt = $conn->prepare(
        "SELECT doctor_id, full_name, email, phone, speciality, experience, license_number, education, success_rate
         FROM doctors WHERE doctor_id = ?"
    );
    $stmt->bind_param("i", $id);
} else {
    $stmt = $conn->prepare(
        "SELECT admin_id, full_name, email, phone, role_title, department
         FROM admins WHERE admin_id = ?"
    );
    $stmt->bind_param("i", $id);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close(); $conn->close();
    sendError("User not found", 404);
}

$data = $result->fetch_assoc();
$stmt->close(); $conn->close();
sendSuccess($data, "Profile fetched");
?>
