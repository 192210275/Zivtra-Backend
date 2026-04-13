<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

$conn = getConnection();
$result = $conn->query("SELECT patient_id, full_name, email, phone FROM patients WHERE assigned_doctor_id IS NULL OR assigned_doctor_id = 0");
$patients = [];
while ($row = $result->fetch_assoc()) {
    $patients[] = $row;
}
$conn->close();
sendSuccess($patients, "Unassigned patients fetched");
?>
