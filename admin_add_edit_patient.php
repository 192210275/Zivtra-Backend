<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError("Only POST allowed", 405);
}

$conn = getConnection();
$data = json_decode(file_get_contents("php://input"));

if (!isset($data->action)) {
    sendError("Invalid request", 400);
}

$action = $data->action;
$fullName = $conn->real_escape_string($data->full_name ?? '');
$age = (int)($data->age ?? 0);
$phone = $conn->real_escape_string($data->phone ?? '');
$doctorId = isset($data->assigned_doctor_id) ? $data->assigned_doctor_id : null;
$therapy = $conn->real_escape_string($data->initial_therapy ?? 'None');

if (empty($fullName) || $age <= 0) {
    sendError("Name and Age are required", 400);
}

if ($action === 'add') {
    $dummyEmail = strtolower(str_replace(' ', '.', $fullName)) . rand(100,999) . '@zivtra.com';
    $dummyPassword = password_hash('password123', PASSWORD_DEFAULT);
    $docIdSql = $doctorId ? (int)$doctorId : "NULL";

    $sql = "INSERT INTO patients (full_name, age, phone, assigned_doctor_id, email, password, status, created_at) 
            VALUES ('$fullName', $age, '$phone', $docIdSql, '$dummyEmail', '$dummyPassword', 'Active', NOW())";
            
    if ($conn->query($sql)) {
        $patientId = $conn->insert_id;
        if ($therapy !== 'None' && $doctorId) {
            $conn->query("INSERT INTO therapy_plans (patient_id, doctor_id, therapy_type, start_date, total_sessions, status) 
                          VALUES ($patientId, ".(int)$doctorId.", '$therapy', CURDATE(), 10, 'Active')");
        }
        sendSuccess(["message" => "Patient added successfully"]);
    } else {
        sendError("Failed to add patient: " . $conn->error);
    }
} else if ($action === 'edit') {
    $patientId = (int)($data->patient_id ?? 0);
    if ($patientId <= 0) {
        sendError("Invalid patient ID", 400);
    }
    
    $docIdSql = $doctorId ? (int)$doctorId : "NULL";
    
    $sql = "UPDATE patients 
            SET full_name = '$fullName', age = $age, phone = '$phone', assigned_doctor_id = $docIdSql 
            WHERE patient_id = $patientId";
            
    if ($conn->query($sql)) {
        if ($therapy !== 'None' && $doctorId) {
            $checkRes = $conn->query("SELECT plan_id FROM therapy_plans WHERE patient_id = $patientId AND status = 'Active' ORDER BY plan_id DESC LIMIT 1");
            if ($checkRes && $checkRes->num_rows > 0) {
                $planId = $checkRes->fetch_assoc()['plan_id'];
                $conn->query("UPDATE therapy_plans SET therapy_type = '$therapy', doctor_id = ".(int)$doctorId." WHERE plan_id = $planId");
            } else {
                $conn->query("INSERT INTO therapy_plans (patient_id, doctor_id, therapy_type, start_date, total_sessions, status) 
                              VALUES ($patientId, ".(int)$doctorId.", '$therapy', CURDATE(), 10, 'Active')");
            }
        }
        sendSuccess(["message" => "Patient updated successfully"]);
    } else {
        sendError("Failed to update patient: " . $conn->error);
    }
} else {
    sendError("Unknown action", 400);
}
?>
