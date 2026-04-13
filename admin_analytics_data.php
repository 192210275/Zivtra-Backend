<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET') {
    sendError("Only GET method is allowed", 405);
}

$conn = getConnection();
$analytics = [];

try {
    // 1. Total Revenue (Sum of 'cost' where 'is_paid' = 1)
    $revenueQuery = "SELECT SUM(cost) AS total_revenue, COUNT(session_id) as paid_count FROM therapy_sessions WHERE is_paid = 1";
    $revResult = $conn->query($revenueQuery);
    $revRow = $revResult->fetch_assoc();
    
    $totalRevenue = $revRow['total_revenue'] ? floatval($revRow['total_revenue']) : 0.00;
    $paidCount = $revRow['paid_count'] ? intval($revRow['paid_count']) : 0;
    
    // Average Revenue
    $avgRevenue = $paidCount > 0 ? ($totalRevenue / $paidCount) : 0;
    
    $analytics['revenue'] = [
        'total' => $totalRevenue,
        'average' => $avgRevenue,
        'total_percent_change' => '+15', // Mock data for UI consistency
        'avg_percent_change' => '+8'    // Mock data for UI consistency
    ];
    
    // 2. Monthly Revenue Mock (For the charts in UI)
    $analytics['monthly_revenue'] = [
        ['month' => 'Jan', 'amount' => 45000, 'progress' => 67],
        ['month' => 'Feb', 'amount' => 52000, 'progress' => 78],
        ['month' => 'Mar', 'amount' => 48000, 'progress' => 72],
        ['month' => 'Apr', 'amount' => 61000, 'progress' => 91],
        ['month' => 'May', 'amount' => 55000, 'progress' => 82],
        ['month' => 'Jun', 'amount' => 67000, 'progress' => 100]
    ];
    
    // 3. Patient Metrics
    // New Patients (Count of patients added in last 30 days)
    $newPatientsQuery = "SELECT COUNT(*) as new_count FROM patients WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $newPatResult = $conn->query($newPatientsQuery);
    $newPatients = $newPatResult->fetch_assoc()['new_count'];
    
    $analytics['patient_metrics'] = [
        'new_patients' => intval($newPatients),
        'retention' => '89%', // Mock
        'avg_duration' => '14d', // Mock
        'satisfaction' => '4.8/5' // Mock
    ];
    
    // 4. Therapy Performance
    $therapyList = ['Basti', 'Vamana', 'Virechana', 'Nasya', 'Raktamokshana', 'Abhyanga'];
    $performance = [];
    
    foreach ($therapyList as $therapy) {
        // Look up total sessions and total paid revenue for each therapy
        $stmt = $conn->prepare("SELECT COUNT(*) as total_sessions, SUM(cost) as therapy_revenue FROM therapy_sessions WHERE session_type = ?");
        $stmt->bind_param("s", $therapy);
        $stmt->execute();
        $tResult = $stmt->get_result();
        $tRow = $tResult->fetch_assoc();
        
        $sessions = intval($tRow['total_sessions']);
        $therapyRev = floatval($tRow['therapy_revenue']);
        
        // Mock success rate between 85 and 98 to keep UI populated
        $successRate = rand(85, 98) . '%';
        
        // Only include therapies that have sessions, or default to some static mock ones if completely empty to keep UI looking good
        if ($sessions > 0 || in_array($therapy, ['Basti', 'Vamana', 'Virechana', 'Nasya', 'Raktamokshana'])) {
           $performance[$therapy] = [
               'sessions' => $sessions,
               'revenue' => $therapyRev,
               'success_rate' => ($sessions > 0) ? $successRate : (rand(85, 95).'%')
           ];
        }
    }
    
    $analytics['therapy_performance'] = $performance;
    
    sendSuccess($analytics, "Analytics fetched successfully");

} catch (Exception $e) {
    sendError("Database error: " . $e->getMessage());
}

$conn->close();
?>
