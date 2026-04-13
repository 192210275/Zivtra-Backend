<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Fetch all staff members (Doctors + Admins)
    $conn = getConnection();
    
    // Get Doctors (includes Therapists, Nurses)
    $docResult = $conn->query("SELECT doctor_id AS id, full_name, speciality AS role, 'Doctor' AS table_type, is_active FROM doctors ORDER BY full_name ASC");
    $staffList = [];
    
    while ($row = $docResult->fetch_assoc()) {
        $staffList[] = [
            'id' => $row['id'],
            'full_name' => $row['full_name'],
            'role' => $row['role'],
            'type' => 'medical', // for UI to know it's a doctor type
            'status' => $row['is_active'] ? 'Active' : 'Inactive'
        ];
    }
    
    // Get Admins (includes Receptionists)
    // Note: admins table might not have an is_active column by default, assuming Active if present.
    $adminResult = $conn->query("SELECT admin_id AS id, full_name, role_title AS role, 'Admin' AS table_type FROM admins ORDER BY full_name ASC");
    
    while ($row = $adminResult->fetch_assoc()) {
        $staffList[] = [
            'id' => $row['id'],
            'full_name' => $row['full_name'],
            'role' => $row['role'] ? $row['role'] : 'Admin',
            'type' => 'administrative',
            'status' => 'Active' // Hardcoded for admins for now unless schema has it
        ];
    }
    
    // Sort combined array alphabetically
    usort($staffList, function($a, $b) {
        return strcmp($a['full_name'], $b['full_name']);
    });
    
    $conn->close();
    sendSuccess($staffList, "Staff list fetched successfully");

} elseif ($method === 'POST') {
    // Add new staff member
    $data = json_decode(file_get_contents("php://input"), true);
    if (!$data && !empty($_POST)) $data = $_POST;
    
    if (empty($data['full_name']) || empty($data['email']) || empty($data['phone']) || empty($data['password']) || empty($data['role'])) {
        sendError("All fields are required (full_name, email, phone, password, role)");
    }
    
    $name = trim($data['full_name']);
    $email = trim($data['email']);
    $phone = trim($data['phone']);
    $password = trim($data['password']); // The user explicitly requested NO hashing
    $role = trim($data['role']);
    
    $conn = getConnection();
    
    // Determine which table to insert into based on role
    $isMedicalStaff = in_array(strtolower($role), ['doctor', 'therapist', 'nurse', 'senior doctor', 'junior doctor']);
    
    if ($isMedicalStaff) {
        // Default values for new doctors
        $is_active = 1;
        
        $stmt = $conn->prepare("INSERT INTO doctors (full_name, email, phone, speciality, password, is_active) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $name, $email, $phone, $role, $password, $is_active);
        
        if ($stmt->execute()) {
            sendSuccess(['id' => $stmt->insert_id, 'role' => $role], "Medical staff added successfully");
        } else {
            if ($conn->errno == 1062) { // Duplicate entry
                sendError("A user with this email already exists");
            } else {
                sendError("Failed to add medical staff: " . $stmt->error);
            }
        }
        $stmt->close();
    } else {
        // Administrative staff (Admin, Receptionist, etc)
        $stmt = $conn->prepare("INSERT INTO admins (full_name, email, phone, role_title, password) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email, $phone, $role, $password);
        
        if ($stmt->execute()) {
            sendSuccess(['id' => $stmt->insert_id, 'role' => $role], "Administrative staff added successfully");
        } else {
            if ($conn->errno == 1062) { // Duplicate entry
                sendError("A user with this email already exists");
            } else {
                sendError("Failed to add administrative staff: " . $stmt->error);
            }
        }
        $stmt->close();
    }
    
    $conn->close();

} else {
    sendError("Only GET and POST allowed", 405);
}
?>
