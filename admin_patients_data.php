<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendError("Only GET allowed", 405);
}

$conn = getConnection();

$filterTherapy = (isset($_GET['filter']) && $_GET['filter'] === 'therapy');

// 1. Get stats
$stats = [
    'active' => 0,
    'discharged' => 0,
    'total' => 0
];

$res = $conn->query("
    SELECT 
        SUM(CASE WHEN status = 'Discharged' THEN 1 ELSE 0 END) as discharged,
        COUNT(*) as total,
        (SELECT COUNT(DISTINCT p2.patient_id) FROM patients p2 INNER JOIN therapy_plans tp ON p2.patient_id = tp.patient_id WHERE p2.status = 'Active') as active
    FROM patients
");
if ($res && $row = $res->fetch_assoc()) {
    $stats['active'] = (int)$row['active'];
    $stats['discharged'] = (int)$row['discharged'];
    $stats['total'] = (int)$row['total'];
}

// 2. Get doctors and their patient load
$doctors = [];
$docRes = $conn->query("
    SELECT 
        d.doctor_id, d.full_name,
        COUNT(p.patient_id) as patient_count
    FROM doctors d
    LEFT JOIN patients p ON d.doctor_id = p.assigned_doctor_id AND p.status = 'Active'
    GROUP BY d.doctor_id
    ORDER BY patient_count DESC
");
if ($docRes) {
    while ($row = $docRes->fetch_assoc()) {
        $doctors[] = [
            'doctor_id' => $row['doctor_id'],
            'name' => 'Dr. ' . $row['full_name'],
            'patient_count' => (int)$row['patient_count']
        ];
    }
}

// 3. Get patients — if filter=therapy, only those with a therapy plan
$patients = [];
if ($filterTherapy) {
    $patRes = $conn->query("
        SELECT DISTINCT
            p.patient_id, p.full_name, p.status, p.age, p.phone, p.created_at,
            d.full_name as doctor_name
        FROM patients p
        INNER JOIN therapy_plans tp ON tp.patient_id = p.patient_id
        LEFT JOIN doctors d ON p.assigned_doctor_id = d.doctor_id
        ORDER BY p.patient_id DESC
    ");
} else {
    $patRes = $conn->query("
        SELECT 
            p.patient_id, p.full_name, p.status, p.age, p.phone, p.created_at,
            d.full_name as doctor_name
        FROM patients p
        LEFT JOIN doctors d ON p.assigned_doctor_id = d.doctor_id
        ORDER BY p.patient_id DESC
    ");
}
if ($patRes) {
    while ($row = $patRes->fetch_assoc()) {
        $pid = $row['patient_id'];
        
        // Fetch current therapy
        $therapyRes = $conn->query("SELECT therapy_type FROM therapy_plans WHERE patient_id = $pid ORDER BY created_at DESC LIMIT 1");
        $therapy = "None";
        if ($tRow = $therapyRes->fetch_assoc()) {
            $therapy = $tRow['therapy_type'];
        }

        // Fetch session progress
        $sessionsTotal = 0;
        $sessionsCompleted = 0;
        $sesRes = $conn->query("SELECT status, COUNT(*) as count FROM appointments WHERE patient_id = $pid GROUP BY status");
        if ($sesRes) {
            while ($sRow = $sesRes->fetch_assoc()) {
                $c = (int)$sRow['count'];
                $sessionsTotal += $c;
                if ($sRow['status'] === 'Completed') {
                    $sessionsCompleted += $c;
                }
            }
        }
        
        // Mock 10 sessions total if there are completed sessions but no plan
        if ($sessionsTotal == 0 && $sessionsCompleted > 0) $sessionsTotal = 10;
        if ($sessionsTotal == 0) { $sessionsTotal = 10; $sessionsCompleted = 0; } // default visual
        
        // Format admit date
        $admitDate = "Unknown";
        if ($row['created_at']) {
            $admitDate = date('M j, Y', strtotime($row['created_at']));
        }

        $doc = $row['doctor_name'];
        $assignedDoc = ($doc && trim($doc) !== '') ? 'Dr. ' . $doc : 'Unassigned';

        $patients[] = [
            'patient_id' => $row['patient_id'],
            'name' => $row['full_name'],
            'status' => $row['status'] ?: 'Active', // Default
            'age' => $row['age'],
            'phone' => $row['phone'] ?? '',
            'admit_date' => $admitDate,
            'assigned_doctor' => $assignedDoc,
            'current_therapy' => $therapy,
            'sessions_completed' => $sessionsCompleted,
            'sessions_total' => $sessionsTotal
        ];
    }
}

$conn->close();

sendSuccess([
    'stats' => $stats,
    'doctors' => $doctors,
    'patients' => $patients
], "Admin patients data fetched");
?>
