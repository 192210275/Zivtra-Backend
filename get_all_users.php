<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $conn = getConnection();
    $allUsers = [];

    // 1. Get Patients
    $patientResult = $conn->query("SELECT patient_id AS id, full_name, email, phone, 'Patient' AS role FROM patients");
    while ($row = $patientResult->fetch_assoc()) {
        $allUsers[] = $row;
    }

    // 2. Get Doctors
    $docResult = $conn->query("SELECT doctor_id AS id, full_name, email, phone, 'Doctor' AS role FROM doctors");
    while ($row = $docResult->fetch_assoc()) {
        $allUsers[] = $row;
    }

    // 3. Get Admins
    $adminResult = $conn->query("SELECT admin_id AS id, full_name, email, phone, 'Admin' AS role FROM admins");
    while ($row = $adminResult->fetch_assoc()) {
        $allUsers[] = $row;
    }

    $conn->close();

    // Sort by name alphabetically
    usort($allUsers, function($a, $b) {
        return strcmp($a['full_name'], $b['full_name']);
    });

    sendSuccess($allUsers, "Users fetched successfully");

} else {
    sendError("Only GET method allowed", 405);
}
?>
