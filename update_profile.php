<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$data = json_decode(file_get_contents("php://input"), true);
$role = isset($data['role']) ? trim($data['role']) : '';
$id   = isset($data['id'])   ? intval($data['id'])  : 0;

if (!$role || !$id) sendError("role and id are required");
if (!in_array($role, ['Patient', 'Doctor', 'Admin'])) sendError("Invalid role");

$conn = getConnection();

if ($role === 'Patient') {
    $full_name   = $data['full_name']              ?? null;
    $phone       = $data['phone']                  ?? null;
    $gender      = $data['gender']                 ?? null;
    $blood_group = $data['blood_group']            ?? null;
    $dob         = $data['date_of_birth']          ?? null;
    $age         = isset($data['age']) ? intval($data['age']) : null;
    $address     = $data['address']                ?? null;
    $ec_name     = $data['emergency_contact_name'] ?? null;
    $ec_phone    = $data['emergency_contact_phone']?? null;

    $stmt = $conn->prepare(
        "UPDATE patients SET full_name=?, phone=?, gender=?, blood_group=?, date_of_birth=?,
         age=?, address=?, emergency_contact_name=?, emergency_contact_phone=?
         WHERE patient_id=?"
    );
    $stmt->bind_param("sssssissi", $full_name, $phone, $gender, $blood_group, $dob,
                                   $age, $address, $ec_name, $ec_phone, $id);

} elseif ($role === 'Doctor') {
    $full_name      = $data['full_name']      ?? null;
    $phone          = $data['phone']          ?? null;
    $speciality     = $data['speciality']     ?? null;
    $experience     = $data['experience']     ?? null;
    $license_number = $data['license_number'] ?? null;
    $education      = $data['education']      ?? null;
    $success_rate   = isset($data['success_rate']) ? (float)$data['success_rate'] : null;

    $stmt = $conn->prepare(
        "UPDATE doctors SET full_name=?, phone=?, speciality=?, experience=?, license_number=?, education=?, success_rate=COALESCE(?, success_rate)
         WHERE doctor_id=?"
    );
    $stmt->bind_param("ssssssdi", $full_name, $phone, $speciality, $experience, $license_number, $education, $success_rate, $id);

} else { // Admin
    $full_name  = $data['full_name']  ?? null;
    $phone      = $data['phone']      ?? null;
    $role_title = $data['role_title'] ?? null;
    $department = $data['department'] ?? null;

    $stmt = $conn->prepare(
        "UPDATE admins SET full_name=?, phone=?, role_title=?, department=? WHERE admin_id=?"
    );
    $stmt->bind_param("ssssi", $full_name, $phone, $role_title, $department, $id);
}

if ($stmt->execute() && $stmt->affected_rows >= 0) {
    $stmt->close(); $conn->close();
    sendSuccess([], "Profile updated successfully");
} else {
    $stmt->close(); $conn->close();
    sendError("Update failed", 500);
}
?>
