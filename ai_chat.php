<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

// This is where you would put your Gemini API Key.
// Leaving it empty will use the local fallback logic.
define('GEMINI_API_KEY', '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError("Only POST allowed", 405);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    sendError("Invalid JSON input", 400);
}

$patient_id = isset($input['patient_id']) ? intval($input['patient_id']) : 0;
$message = trim(isset($input['message']) ? $input['message'] : '');

if (!$patient_id || empty($message)) {
    sendError("patient_id and message are required", 400);
}

$conn = getConnection();
$context = fetchPatientContext($conn, $patient_id);
$conn->close();

if (!empty(GEMINI_API_KEY)) {
    // Call Gemini API if key is available
    $reply = callGeminiAPI(GEMINI_API_KEY, $message, $context);
} else {
    // Fallback logic if no API key is set
    $reply = generateLocalFallbackResponse($message, $context);
}

sendSuccess(["reply" => $reply], "Message processed successfully");


/**
 * Fetches relevant data for the patient to provide context to the AI
 */
function fetchPatientContext($conn, $patient_id) {
    $context = [];
    $today = date('Y-m-d');

    // 1. Patient Info
    $stmt = $conn->prepare("SELECT full_name, age, dosha_type FROM patients WHERE patient_id = ?");
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $context['patient_info'] = $row;
    }
    $stmt->close();

    // 2. Upcoming Appointments
    $stmt = $conn->prepare("
        SELECT a.appointment_date, a.appointment_time, a.therapy_type, d.full_name as doctor_name 
        FROM appointments a 
        JOIN doctors d ON a.doctor_id = d.doctor_id 
        WHERE a.patient_id = ? AND a.appointment_date >= ? AND a.status != 'Cancelled'
        ORDER BY a.appointment_date ASC, a.appointment_time ASC LIMIT 3
    ");
    $stmt->bind_param("is", $patient_id, $today);
    $stmt->execute();
    $res = $stmt->get_result();
    $context['upcoming_appointments'] = [];
    while ($row = $res->fetch_assoc()) {
        $context['upcoming_appointments'][] = $row;
    }
    $stmt->close();

    // 3. Latest Health Metrics
    $stmt = $conn->prepare("SELECT pain_level, sleep_quality, energy_level, recorded_at FROM health_metrics WHERE patient_id = ? ORDER BY recorded_at DESC LIMIT 1");
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $context['latest_metrics'] = $row;
    }
    $stmt->close();

    return $context;
}

/**
 * Calls the Google Gemini API (Mock Implementation / Template)
 */
function callGeminiAPI($api_key, $message, $context) {
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=" . $api_key;
    
    // Construct a prompt that gives the AI the user's data context
    $system_prompt = "You are Zivtra AI, a helpful medical assistant for patients in an Ayurvedic clinic app. ";
    $system_prompt .= "Here is the patient's data context:\n";
    $system_prompt .= json_encode($context) . "\n\n";
    $system_prompt .= "Answer the patient's question based strictly on their data. Be concise and friendly.";
    
    $data = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $system_prompt . "\n\nPatient asks: " . $message]
                ]
            ]
        ]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpcode == 200 && $response) {
        $result = json_decode($response, true);
        if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            return $result['candidates'][0]['content']['parts'][0]['text'];
        }
    }
    
    return "I'm having trouble connecting to my brain right now. Please try again later. ($httpcode)";
}

/**
 * Fallback logic if no API key is provided
 */
function generateLocalFallbackResponse($message, $context) {
    $msg_lower = strtolower($message);
    
    if (strpos($msg_lower, 'appointment') !== false || strpos($msg_lower, 'session') !== false || strpos($msg_lower, 'schedule') !== false) {
        if (empty($context['upcoming_appointments'])) {
            return "You don't have any upcoming appointments scheduled at the moment.";
        } else {
            $reply = "Here are your upcoming appointments:\n";
            foreach ($context['upcoming_appointments'] as $appt) {
                $reply .= "- " . date('M j, Y', strtotime($appt['appointment_date'])) . " at " . date('g:i A', strtotime($appt['appointment_time'])) . " for " . $appt['therapy_type'] . " with Dr. " . $appt['doctor_name'] . "\n";
            }
            return trim($reply);
        }
    }
    
    if (strpos($msg_lower, 'health') !== false || strpos($msg_lower, 'metric') !== false || strpos($msg_lower, 'pain') !== false || strpos($msg_lower, 'sleep') !== false) {
        if (empty($context['latest_metrics'])) {
            return "I couldn't find any recent health metrics for you. Please update your metrics in the Health section.";
        } else {
            $m = $context['latest_metrics'];
            return "Based on your latest update on " . date('M j', strtotime($m['recorded_at'])) . ", your pain level was " . $m['pain_level'] . "/10, sleep quality was " . $m['sleep_quality'] . "/10, and energy level was " . $m['energy_level'] . "/10.";
        }
    }
    
    if (strpos($msg_lower, 'hello') !== false || strpos($msg_lower, 'hi') !== false) {
        $name = isset($context['patient_info']['full_name']) ? explode(' ', $context['patient_info']['full_name'])[0] : "there";
        return "Hello, $name! I'm your Zivtra AI assistant. How can I help you regarding your health, appointments, or therapies today?";
    }
    
    return "I'm your Zivtra AI assistant. I can help you with your 'upcoming appointments', 'latest health metrics', and other related questions based on your profile.";
}
?>
