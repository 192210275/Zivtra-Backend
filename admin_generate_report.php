<?php
require_once 'db.php';
require_once 'response.php';

setJsonHeaders();
mysqli_report(MYSQLI_REPORT_OFF);

$type      = isset($_REQUEST['type']) ? $_REQUEST['type'] : 'General';
$fromDate  = isset($_REQUEST['from_date']) ? $_REQUEST['from_date'] : date('Y-m-01');
$toDate    = isset($_REQUEST['to_date']) ? $_REQUEST['to_date'] : date('Y-m-d');
$format    = isset($_REQUEST['format']) ? strtoupper($_REQUEST['format']) : 'JSON';

$conn = getConnection();

// Handle different report types
$data = [];
$filename = "report_" . strtolower(str_replace(' ', '_', $type)) . "_" . date('YmdHis');

switch ($type) {
    case 'DashboardSummary':
        // 1. Patients Joined
        $res1 = $conn->prepare("SELECT COUNT(*) as cnt FROM patients WHERE DATE(created_at) BETWEEN ? AND ?");
        $res1->bind_param("ss", $fromDate, $toDate); $res1->execute();
        $patientsJoined = $res1->get_result()->fetch_assoc()['cnt'];

        // 2. Appointments Conducted (using therapy_sessions as the source of "completed" sessions)
        $res2 = $conn->prepare("SELECT COUNT(*) as cnt FROM therapy_sessions WHERE DATE(created_at) BETWEEN ? AND ?");
        $res2->bind_param("ss", $fromDate, $toDate); $res2->execute();
        $apptCount = $res2->get_result()->fetch_assoc()['cnt'] ?: 0;

        // 3. Revenue Generated (using therapy_sessions cost)
        $revenue = 0;
        $res3 = $conn->prepare("SELECT SUM(cost) as total FROM therapy_sessions WHERE DATE(created_at) BETWEEN ? AND ?");
        $res3->bind_param("ss", $fromDate, $toDate); $res3->execute();
        $revenue = $res3->get_result()->fetch_assoc()['total'] ?: 0;

        $data = [
            ["Metric" => "Date Range", "Value" => "$fromDate to $toDate"],
            ["Metric" => "Patients Joined", "Value" => $patientsJoined],
            ["Metric" => "Therapy Sessions Completed", "Value" => $apptCount],
            ["Metric" => "Revenue Generated", "Value" => "$" . number_format($revenue, 2)]
        ];
        break;

    case 'DetailedRevenue':
    case 'Analytics':
        $hasTherapyTable = $conn->query("SHOW TABLES LIKE 'therapy_sessions'")->num_rows > 0;
        if ($hasTherapyTable) {
            // Patient-wise revenue
            $res1 = $conn->prepare("SELECT p.full_name as patient_name, SUM(s.cost) as paid_amount, COUNT(s.session_id) as session_count
                                   FROM therapy_sessions s JOIN patients p ON s.patient_id = p.patient_id
                                   WHERE DATE(s.created_at) BETWEEN ? AND ? GROUP BY s.patient_id");
            $res1->bind_param("ss", $fromDate, $toDate); $res1->execute();
            $patients = $res1->get_result();
            while ($row = $patients->fetch_assoc()) {
                $data[] = ["Category" => "Patient Payment", "Detail" => $row['patient_name'], "Amount" => $row['paid_amount'], "Sessions" => $row['session_count']];
            }

            // Therapy-wise revenue
            $res2 = $conn->prepare("SELECT session_type as therapy_type, SUM(cost) as total FROM therapy_sessions 
                                   WHERE DATE(created_at) BETWEEN ? AND ? AND session_type != '' GROUP BY session_type");
            $res2->bind_param("ss", $fromDate, $toDate); $res2->execute();
            $therapies = $res2->get_result();
            while ($row = $therapies->fetch_assoc()) {
                $data[] = ["Category" => "Therapy Revenue", "Detail" => $row['therapy_type'], "Amount" => $row['total'], "Sessions" => "-"];
            }

            // Month-wise revenue
            $res3 = $conn->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(cost) as total
                                   FROM therapy_sessions WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY month ORDER BY month DESC");
            $res3->bind_param("ss", $fromDate, $toDate); $res3->execute();
            $months = $res3->get_result();
            while ($row = $months->fetch_assoc()) {
                $data[] = ["Category" => "Monthly Trend", "Detail" => $row['month'], "Amount" => $row['total'], "Sessions" => "-"];
            }
        } else {
            $data = [["Error" => "No therapy sessions found to generate detailed revenue."]];
        }
        break;

    case 'Patients':
        $sql = "SELECT full_name, email, phone, gender, created_at FROM patients WHERE DATE(created_at) BETWEEN ? AND ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $fromDate, $toDate);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) $data[] = $row;
        break;

    case 'Appointments':
    case 'Schedules':
        // Try schedules first, fallback to appointments
        $sql = "SELECT slot_date as date, patient_name, doctor_name as provider, therapy_type, status FROM schedules WHERE slot_date BETWEEN ? AND ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $fromDate, $toDate);
        if (!$stmt->execute()) {
            $sql = "SELECT a.appointment_date as date, p.full_name as patient_name, a.therapy_type, a.status 
                    FROM appointments a JOIN patients p ON a.patient_id = p.patient_id 
                    WHERE DATE(a.appointment_date) BETWEEN ? AND ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $fromDate, $toDate);
            $stmt->execute();
        }
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) $data[] = $row;
        break;

    default:
        $data = [
            ["Report" => $type],
            ["From" => $fromDate],
            ["To" => $toDate],
            ["Status" => "Generated Successfully"]
        ];
        break;
}

if ($format === 'CSV') {
    $reportsDir = 'reports';
    if (!is_dir($reportsDir)) {
        mkdir($reportsDir, 0777, true);
    }
    
    $filePath = $reportsDir . '/' . $filename . '.csv';
    $fp = fopen($filePath, 'w');
    
    if (!empty($data)) {
        // Headers
        fputcsv($fp, array_keys($data[0]));
        // Rows
        foreach ($data as $row) {
            fputcsv($fp, $row);
        }
    } else {
        fputcsv($fp, ["No data found for the selected criteria"]);
    }
    
    fclose($fp);
    
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $baseUrl = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
    $downloadUrl = $baseUrl . '/' . $filePath;
    
    sendSuccess([
        "download_url" => $downloadUrl,
        "filename" => $filename . '.csv',
        "record_count" => count($data)
    ], "CSV Report generated successfully");
} else {
    sendSuccess([
        "report_data" => $data,
        "record_count" => count($data)
    ], "JSON Report generated successfully");
}

$conn->close();
