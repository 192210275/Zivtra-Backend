<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') sendError("Only GET allowed", 405);

$doctorId = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;
if (!$doctorId) sendError("doctor_id is required");

$conn = getConnection();

// 1. Fetch Therapy Statistics (Count of active/completed plans grouped by therapy)
// We will return total counts for "Vamana", "Virechana", "Basti", "Nasya", "Raktamokshana", "Abhyanga"
$statsQuery = "SELECT therapy_type, COUNT(*) as count FROM therapy_plans WHERE doctor_id = ? GROUP BY therapy_type";
$stmt = $conn->prepare($statsQuery);
$stmt->bind_param("i", $doctorId);
$stmt->execute();
$res = $stmt->get_result();

$stats = [
    "Vamana" => 0,
    "Virechana" => 0,
    "Basti" => 0,
    "Nasya" => 0,
    "Raktamokshana" => 0,
    "Abhyanga" => 0
];
$totalPlans = 0;

while ($row = $res->fetch_assoc()) {
    $type = $row['therapy_type'];
    if (array_key_exists($type, $stats)) {
        $stats[$type] = (int)$row['count'];
        $totalPlans += (int)$row['count'];
    }
}
$stmt->close();

// Calculate percentage for stats
$statList = [];
foreach ($stats as $type => $count) {
    $percentage = $totalPlans > 0 ? round(($count / $totalPlans) * 100) : 0;
    $statList[$type] = [
        "count" => $count,
        "percentage" => $percentage
    ];
}

// 2. Fetch Recent Plans (Top 5 most recent plans for this doctor)
$recentQuery = "SELECT tp.plan_id, tp.therapy_type, tp.status, tp.created_at, tp.duration_days, p.full_name as patient_name
                FROM therapy_plans tp
                JOIN patients p ON tp.patient_id = p.patient_id
                WHERE tp.doctor_id = ?
                ORDER BY tp.created_at DESC LIMIT 5";
$stmt2 = $conn->prepare($recentQuery);
$stmt2->bind_param("i", $doctorId);
$stmt2->execute();
$res2 = $stmt2->get_result();

$recentPlans = [];
while ($row = $res2->fetch_assoc()) {
    $recentPlans[] = [
        "plan_id"      => $row['plan_id'],
        "patient_name" => $row['patient_name'],
        "therapy_type" => $row['therapy_type'],
        "duration"     => $row['duration_days'] . " days",
        "created_on"   => date("M d, Y", strtotime($row['created_at'])),
        "status"       => ucfirst(strtolower($row['status']))
    ];
}
$stmt2->close();

$conn->close();

sendSuccess([
    "statistics" => $statList,
    "recent_plans" => $recentPlans
], "Therapy data fetched successfully");
?>
