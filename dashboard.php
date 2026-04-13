<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') sendError("Only GET allowed", 405);

$role = isset($_GET['role']) ? trim($_GET['role']) : '';
$id   = isset($_GET['id'])   ? intval($_GET['id'])  : 0;

if (!$role || !$id) sendError("role and id are required");

$conn = getConnection();
$today = date('Y-m-d');

// Suppress MySQL errors for missing columns/tables
mysqli_report(MYSQLI_REPORT_OFF);

if ($role === 'Admin') {
    // --- Counts ---
    // Active Patients count now means exclusively patients with an active therapy plan and status = Active
    $r1 = $conn->query("SELECT COUNT(DISTINCT p.patient_id) AS cnt FROM patients p INNER JOIN therapy_plans tp ON p.patient_id = tp.patient_id WHERE p.status = 'Active'");
    $totalPatients = $r1 ? (int)$r1->fetch_assoc()['cnt'] : 0;

    $r2 = $conn->query("SELECT COUNT(*) AS cnt FROM schedules WHERE slot_date = '$today'");
    if (!$r2) $r2 = $conn->query("SELECT COUNT(*) AS cnt FROM appointments WHERE DATE(appointment_date) = '$today'");
    $todayAppts = $r2 ? (int)$r2->fetch_assoc()['cnt'] : 0;

    // Therapy session counts by type (try schedules first, fallback to appointments)
    $therapyRows = $conn->query(
        "SELECT therapy_type, COUNT(*) AS cnt FROM schedules
         WHERE therapy_type IS NOT NULL AND therapy_type != ''
         GROUP BY therapy_type ORDER BY cnt DESC LIMIT 6"
    );
    if (!$therapyRows) {
        $therapyRows = $conn->query(
            "SELECT therapy_type, COUNT(*) AS cnt FROM appointments
             WHERE therapy_type IS NOT NULL AND therapy_type != ''
             GROUP BY therapy_type ORDER BY cnt DESC LIMIT 6"
        );
    }
    $therapySessions = [];
    $maxTherapy = 1;
    if ($therapyRows) {
        while ($row = $therapyRows->fetch_assoc()) {
            $therapySessions[] = $row;
            if ($row['cnt'] > $maxTherapy) $maxTherapy = $row['cnt'];
        }
    }

    // Recent patients (last 5 registered)
    $recentPatientsRes = $conn->query(
        "SELECT full_name, created_at FROM patients ORDER BY created_at DESC LIMIT 5"
    );
    $recentPatients = [];
    if ($recentPatientsRes) {
        while ($row = $recentPatientsRes->fetch_assoc()) {
            $recentPatients[] = $row;
        }
    }

    // Recent appointments (try schedules, then appointments table)
    $recentApptsRes = $conn->query(
        "SELECT slot_date AS appointment_date, patient_name, doctor_name AS therapy_type, status FROM schedules ORDER BY slot_date DESC LIMIT 5"
    );
    if (!$recentApptsRes) {
        $recentApptsRes = $conn->query(
            "SELECT a.appointment_date, p.full_name AS patient_name, a.therapy_type, a.status
             FROM appointments a JOIN patients p ON a.patient_id = p.patient_id
             ORDER BY a.appointment_date DESC LIMIT 5"
        );
    }
    $recentAppts = [];
    if ($recentApptsRes) {
        while ($row = $recentApptsRes->fetch_assoc()) {
            $recentAppts[] = $row;
        }
    }

    // Bed Occupancy — check if is_admitted column exists first
    $bedOccupancyCount = 0;
    $colCheck = $conn->query("SHOW COLUMNS FROM patients LIKE 'is_admitted'");
    if ($colCheck && $colCheck->num_rows > 0) {
        $bedRes = $conn->query("SELECT COUNT(*) AS cnt FROM patients WHERE is_admitted = 1");
        if ($bedRes) $bedOccupancyCount = (int)$bedRes->fetch_assoc()['cnt'];
    }

    // Monthly Revenue — use therapy_sessions (cost column)
    $monthStart = date('Y-m-01');
    $monthEnd   = date('Y-m-t');
    $monthlyRevenue = 0;
    
    $hasTherapyTable = $conn->query("SHOW TABLES LIKE 'therapy_sessions'")->num_rows > 0;
    if ($hasTherapyTable) {
        $revenueRes = $conn->query(
            "SELECT COALESCE(SUM(cost), 0) AS total
             FROM therapy_sessions
             WHERE is_paid = 1 AND DATE(created_at) BETWEEN '$monthStart' AND '$monthEnd'"
        );
        if ($revenueRes) {
            $monthlyRevenue = floatval($revenueRes->fetch_assoc()['total']);
        }
    }

    $conn->close();
    sendSuccess([
        'total_patients'      => $totalPatients,
        'today_appointments'  => $todayAppts,
        'therapy_sessions'    => $therapySessions,
        'max_therapy'         => $maxTherapy,
        'recent_patients'     => $recentPatients,
        'recent_appointments' => $recentAppts,
        'bed_occupancy_count' => $bedOccupancyCount,
        'bed_capacity_total'  => 18,
        'monthly_revenue'     => $monthlyRevenue
    ], "Admin dashboard data");

} elseif ($role === 'Doctor') {

    // Patients assigned to this doctor (using assigned_doctor_id)
    $myPatients = $conn->query(
        "SELECT COUNT(*) AS cnt FROM patients WHERE assigned_doctor_id = $id"
    )->fetch_assoc()['cnt'];

    // Today's sessions for this doctor (using appointments table as before)
    $todaySessions = $conn->query(
        "SELECT COUNT(*) AS cnt FROM appointments
         WHERE doctor_id = $id AND DATE(appointment_date) = '$today'"
    )->fetch_assoc()['cnt'];

    // This week sessions
    $weekStart = date('Y-m-d', strtotime('monday this week'));
    $weekEnd   = date('Y-m-d', strtotime('sunday this week'));
    $weekSessions = $conn->query(
        "SELECT COUNT(*) AS cnt FROM appointments
         WHERE doctor_id = $id AND appointment_date BETWEEN '$weekStart' AND '$weekEnd'"
    )->fetch_assoc()['cnt'];

    // New patients this week (assigned this week)
    $weekNewPatients = $conn->query(
        "SELECT COUNT(*) AS cnt FROM patients
         WHERE assigned_doctor_id = $id AND DATE(created_at) BETWEEN '$weekStart' AND '$weekEnd'"
    )->fetch_assoc()['cnt'];

    // Today's schedule
    $scheduleRes = $conn->query(
        "SELECT TIME_FORMAT(a.appointment_date,'%h:%i %p') AS appt_time,
                p.full_name AS patient_name, COALESCE(a.therapy_type, 'Consultation') as therapy_type, a.status
         FROM appointments a JOIN patients p ON a.patient_id = p.patient_id
         WHERE a.doctor_id = $id AND DATE(a.appointment_date) = '$today'
         ORDER BY a.appointment_date ASC"
    );
    $schedule = [];
    while ($row = $scheduleRes->fetch_assoc()) {
        $schedule[] = $row;
    }

    // Risk alerts (Reading from newly created table)
    $alertsRes = $conn->query(
        "SELECT r.alert_id, r.reason, p.patient_id, p.full_name as patient_name, COALESCE(p.age, 38) as age 
         FROM risk_alerts r
         JOIN patients p ON r.patient_id = p.patient_id
         WHERE r.doctor_id = $id AND r.status = 'Active'
         ORDER BY r.created_at DESC"
    );
    $alerts = [];
    while ($row = $alertsRes->fetch_assoc()) {
        // Mocking the physical/therapy progress data since those modules aren't built yet
        $reasonRand = rand(0, 1);
        $row['current_therapy'] = $reasonRand == 0 ? 'Virechana' : 'Basti';
        $row['sessions_completed'] = '3/10';
        $row['bp'] = '145/92 mmHg ↑';
        $row['hr'] = '78 bpm';
        $row['last_recorded'] = 'Today, 11:00 AM';
        $row['actions'] = "Monitor BP before and after each session\nConsider reducing therapy intensity\nSchedule consultation with cardiologist";
        
        $alerts[] = $row;
    }

    // Dynamic Success Rate Calculation:
    // 1. Get total distinct patients assigned to this doctor
    // 2. Count how many of those have recovery_progress >= 100%
    $successRateQuery = $conn->query(
        "SELECT 
            COUNT(p.patient_id) as total_patients,
            SUM(IF(p.recovery_progress >= 100, 1, 0)) as recovered_patients
         FROM patients p
         WHERE p.assigned_doctor_id = $id"
    );
    
    $calculatedSuccessRate = 0.00;
    if ($successRateQuery && $successRateQuery->num_rows > 0) {
        $srData = $successRateQuery->fetch_assoc();
        $totalP = (int)$srData['total_patients'];
        $recoveredP = (int)$srData['recovered_patients'];
        
        if ($totalP > 0) {
            $calculatedSuccessRate = round(($recoveredP / $totalP) * 100, 2);
        }
    }
    
    // Globally sync standard doctors table so it displays universally
    $conn->query("UPDATE doctors SET success_rate = $calculatedSuccessRate WHERE doctor_id = $id");

    $successRate = $calculatedSuccessRate;

    $conn->close();
    sendSuccess([
        'my_patients'      => $myPatients,
        'today_sessions'   => $todaySessions,
        'week_sessions'    => $weekSessions,
        'week_new_patients'=> $weekNewPatients,
        'schedule'         => $schedule,
        'alerts'           => $alerts,
        'alerts_count'     => count($alerts),
        'success_rate'     => $successRate
    ], "Doctor dashboard data");

} else { // Patient

    // Session count for this patient
    $sessionsCount = $conn->query(
        "SELECT COUNT(*) AS cnt FROM appointments WHERE patient_id = $id"
    )->fetch_assoc()['cnt'];

    // Upcoming next appointment
    $nextApptRes = $conn->query(
        "SELECT a.appointment_date, d.full_name AS doctor_name, a.therapy_type
         FROM appointments a JOIN doctors d ON a.doctor_id = d.doctor_id
         WHERE a.patient_id = $id AND a.appointment_date >= NOW()
         ORDER BY a.appointment_date ASC LIMIT 1"
    );
    $nextAppt = $nextApptRes->num_rows > 0 ? $nextApptRes->fetch_assoc() : null;

    // Patient metrics
    $patientRes = $conn->query(
        "SELECT full_name, blood_group, recovery_progress, heart_rate, dosha_vata, dosha_pitta, dosha_kapha, success_rate, diet_plan, diet_days 
         FROM patients WHERE patient_id = $id"
    )->fetch_assoc();

    // Get latest health metrics for pain and sleep
    $healthRes = $conn->query(
        "SELECT pain_level, sleep_quality FROM health_metrics WHERE patient_id = $id ORDER BY recorded_at DESC LIMIT 1"
    );
    $healthMetrics = $healthRes && $healthRes->num_rows > 0 ? $healthRes->fetch_assoc() : null;

    $conn->close();
    sendSuccess([
        'patient_name'  => $patientRes['full_name'] ?? '',
        'blood_group'   => $patientRes['blood_group'] ?? '',
        'recovery_progress' => $patientRes['recovery_progress'] ?? 0,
        'heart_rate'    => $patientRes['heart_rate'] ?? 72,
        'dosha_vata'    => $patientRes['dosha_vata'] ?? 35,
        'dosha_pitta'   => $patientRes['dosha_pitta'] ?? 30,
        'dosha_kapha'   => $patientRes['dosha_kapha'] ?? 35,
        'success_rate'  => $patientRes['success_rate'] ?? 0.00,
        'diet_plan'     => $patientRes['diet_plan'] ?? 'Diet is not given by doctor',
        'diet_days'     => $patientRes['diet_days'] ?? 0,
        'sessions_count'=> $sessionsCount,
        'next_appointment' => $nextAppt,
        'pain_level'    => $healthMetrics ? $healthMetrics['pain_level'] : '0/10',
        'sleep_quality' => $healthMetrics ? $healthMetrics['sleep_quality'] : '0h'
    ], "Patient dashboard data");
}
?>
