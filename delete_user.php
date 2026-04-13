<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError("Only POST allowed", 405);
}

$data = json_decode(file_get_contents("php://input"), true);
if (!$data && !empty($_POST)) $data = $_POST;

if (empty($data['id']) || empty($data['role'])) {
    sendError("User ID and Role are required");
}

$id = intval($data['id']);
$role = trim($data['role']);

$conn = getConnection();

$table = "";
$idColumn = "";

if (strcasecmp($role, 'Patient') === 0) {
    $table = "patients";
    $idColumn = "patient_id";
} elseif (strcasecmp($role, 'Doctor') === 0) {
    $table = "doctors";
    $idColumn = "doctor_id";
} elseif (strcasecmp($role, 'Admin') === 0) {
    $table = "admins";
    $idColumn = "admin_id";
} else {
    sendError("Invalid role specified");
}

$stmt = $conn->prepare("DELETE FROM $table WHERE $idColumn = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        sendSuccess(null, "User deleted successfully");
    } else {
        sendError("User not found or already deleted");
    }
} else {
    // If there's a foreign key constraint preventing deletion (e.g. they have sessions)
    // we could catch that, but a gentle error message is fine here.
    sendError("Failed to delete user. They may have active records in the system.");
}

$stmt->close();
$conn->close();
?>
