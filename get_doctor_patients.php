<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') sendError("Only GET allowed", 405);

$doctorId = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;
if (!$doctorId) sendError("doctor_id is required");

$conn = getConnection();

// All patients who have had at least one appointment with this doctor, PLUS
// patients added by this doctor (via doctor_add_patient.php) shown via appointments.
// Also return ALL patients so doctor can schedule with any patient.
    $stmt = $conn->prepare("
    SELECT 
        p.patient_id, p.full_name, p.phone, p.age, p.dosha_type, 
        p.recovery_progress as progress, p.heart_rate, p.dosha_vata, p.dosha_pitta, p.dosha_kapha, p.risk_level,
        p.blood_pressure, p.temperature, p.weight, p.is_admitted,
        COALESCE(
            (SELECT therapy_type FROM therapy_plans tp WHERE tp.patient_id = p.patient_id ORDER BY created_at DESC LIMIT 1),
            'None'
        ) as current_therapy,
        COALESCE(
            (SELECT appointment_date FROM appointments a WHERE a.patient_id = p.patient_id AND appointment_date >= CURDATE() ORDER BY appointment_date ASC LIMIT 1),
            'Not scheduled'
        ) as next_session
    FROM patients p
    WHERE p.assigned_doctor_id = ?
    ORDER BY p.full_name ASC
");
    
    $stmt->bind_param("i", $doctorId);
    $stmt->execute();
    $res = $stmt->get_result();
    
    $patients = [];
    while ($row = $res->fetch_assoc()) {
    // Clean up next session
    if ($row['next_session'] !== 'Not scheduled') {
        $row['next_session'] = date("M d, h:i A", strtotime($row['next_session']));
    }

    $patients[] = $row;
}

$conn->close();
sendSuccess(['patients' => $patients], "Patient list fetched");
?>
