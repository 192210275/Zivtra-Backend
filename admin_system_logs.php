<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendError("Only GET allowed", 405);
}

$conn = getConnection();
$logs = [];

// Suppress MySQL errors for tables that might not exist
mysqli_report(MYSQLI_REPORT_OFF);

// --- Patient registrations ---
$res = $conn->query("SELECT full_name, email, created_at FROM patients ORDER BY created_at DESC LIMIT 10");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $logs[] = [
            'action'    => 'Patient Registered',
            'detail'    => ($row['full_name'] ?? '') . ' (' . ($row['email'] ?? '') . ')',
            'timestamp' => $row['created_at'] ?? ''
        ];
    }
}

// --- Doctor registrations ---
$res = $conn->query("SELECT full_name, email, created_at FROM doctors ORDER BY created_at DESC LIMIT 10");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $logs[] = [
            'action'    => 'Doctor Registered',
            'detail'    => ($row['full_name'] ?? '') . ' (' . ($row['email'] ?? '') . ')',
            'timestamp' => $row['created_at'] ?? ''
        ];
    }
}

// --- Therapy sessions (table may not exist) ---
$res = $conn->query(
    "SELECT s.session_date,
            COALESCE(d.full_name,'Unknown') AS doc,
            COALESCE(p.full_name,'Unknown') AS pat
     FROM therapy_sessions s
     LEFT JOIN doctors  d ON s.doctor_id  = d.doctor_id
     LEFT JOIN patients p ON s.patient_id = p.patient_id
     ORDER BY s.session_date DESC LIMIT 10"
);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $logs[] = [
            'action'    => 'Therapy Session',
            'detail'    => 'Dr. ' . $row['doc'] . ' with ' . $row['pat'],
            'timestamp' => $row['session_date'] ?? ''
        ];
    }
}

// --- Schedules/Appointments ---
$res = $conn->query(
    "SELECT slot_date, patient_name, doctor_name, status FROM schedules ORDER BY slot_date DESC LIMIT 10"
);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $logs[] = [
            'action'    => 'Appointment ' . ($row['status'] ?? 'Scheduled'),
            'detail'    => ($row['patient_name'] ?? '') . ' with Dr. ' . ($row['doctor_name'] ?? ''),
            'timestamp' => $row['slot_date'] ?? ''
        ];
    }
}

$conn->close();

// Sort newest first
usort($logs, function($a, $b) { return strcmp($b['timestamp'], $a['timestamp']); });

if (empty($logs)) {
    $logs = [
        ['action' => 'System started',     'detail' => 'API running on XAMPP.',              'timestamp' => date('Y-m-d H:i:s')],
        ['action' => 'Database connected', 'detail' => 'MySQL connected successfully.',       'timestamp' => date('Y-m-d H:i:s', strtotime('-1 min'))],
        ['action' => 'No records yet',     'detail' => 'Register patients/doctors to see logs.', 'timestamp' => date('Y-m-d H:i:s', strtotime('-5 min'))],
    ];
}

sendSuccess(array_slice($logs, 0, 50), "System logs fetched");
?>
