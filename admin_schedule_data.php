<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendError("Only GET allowed", 405);
}

$conn = getConnection();
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$weekEnd = date('Y-m-d', strtotime('+7 days'));

// 1. Stats Calculation
$stats = [
    'today' => 0,
    'tomorrow' => 0,
    'this_week' => 0
];

$resToday = $conn->query("SELECT COUNT(*) as c FROM appointments WHERE appointment_date = '$today'");
if ($resToday) $stats['today'] = (int)$resToday->fetch_assoc()['c'];

$resTom = $conn->query("SELECT COUNT(*) as c FROM appointments WHERE appointment_date = '$tomorrow'");
if ($resTom) $stats['tomorrow'] = (int)$resTom->fetch_assoc()['c'];

$resWeek = $conn->query("SELECT COUNT(*) as c FROM appointments WHERE appointment_date >= '$today' AND appointment_date <= '$weekEnd'");
if ($resWeek) $stats['this_week'] = (int)$resWeek->fetch_assoc()['c'];

// 2. Today's Appointments (Detail Array)
$todayAppts = [];
$sqlTodayAppt = "
    SELECT a.appointment_id, a.appointment_time, a.status, 
           p.full_name as patient_name, d.full_name as doctor_name, a.therapy_type
    FROM appointments a
    LEFT JOIN patients p ON a.patient_id = p.patient_id
    LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
    WHERE a.appointment_date = '$today'
    ORDER BY a.appointment_time ASC
";
$resTodayDetail = $conn->query($sqlTodayAppt);
if ($resTodayDetail) {
    while($row = $resTodayDetail->fetch_assoc()) {
        $timeStr = date('g:i A', strtotime($row['appointment_time']));
        $todayAppts[] = [
            'id' => $row['appointment_id'],
            'time' => $timeStr,
            'patient_name' => $row['patient_name'] ?? 'Unknown Patient',
            'doctor_name' => $row['doctor_name'] ?? 'Unknown Doctor',
            'therapy_type' => $row['therapy_type'] ?? 'Consultation',
            'status' => $row['status'] // 'Scheduled', 'Completed', etc.
        ];
    }
}

// 3. Upcoming Days (Grouped by Date)
$upcomingDays = [];
$sqlUpcoming = "
    SELECT a.appointment_date, d.full_name as doctor_name, COUNT(*) as appt_count
    FROM appointments a
    LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
    WHERE a.appointment_date > '$today'
    GROUP BY a.appointment_date, a.doctor_id
    ORDER BY a.appointment_date ASC
    LIMIT 20
";
$resUpc = $conn->query($sqlUpcoming);
if ($resUpc) {
    $tempMap = [];
    while($row = $resUpc->fetch_assoc()) {
        $dt = $row['appointment_date'];
        if (!isset($tempMap[$dt])) {
            $tempMap[$dt] = [
                'date' => $dt,
                'total_appointments' => 0,
                'doctors' => []
            ];
        }
        $count = (int)$row['appt_count'];
        $tempMap[$dt]['total_appointments'] += $count;
        $docName = $row['doctor_name'] ?? 'Unknown';
        $tempMap[$dt]['doctors'][] = "$docName ($count)";
    }
    
    // Formatting for app parsing
    foreach ($tempMap as $dt => $data) {
        $displayDate = ($dt == $tomorrow) ? "Tomorrow" : date('M j', strtotime($dt));
        $upcomingDays[] = [
            'display_date' => $displayDate,
            'raw_date' => $dt,
            'total_appointments' => $data['total_appointments'],
            'doctors_summary' => implode('  ', $data['doctors'])
        ];
    }
}

// 4. Patients & Doctors for New Appointment Dropdowns
$patients = [];
$resPat = $conn->query("SELECT patient_id, full_name, assigned_doctor_id, status FROM patients WHERE status = 'Active' ORDER BY full_name ASC");
if ($resPat) {
    while($row = $resPat->fetch_assoc()) {
        $patients[] = $row;
    }
}

$doctors = [];
$resDoc = $conn->query("SELECT doctor_id, full_name as name, speciality FROM doctors ORDER BY full_name ASC");
if ($resDoc) {
    while($row = $resDoc->fetch_assoc()) {
        $doctors[] = $row;
    }
}

// Compile Payload
$responsePayload = [
    'stats' => $stats,
    'today_appointments' => $todayAppts,
    'upcoming_days' => array_values($upcomingDays),
    'patients' => $patients,
    'doctors' => $doctors
];

sendSuccess($responsePayload);
$conn->close();
?>
