<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError("Only POST allowed", 405);

$alert_id = isset($_POST['alert_id'])   ? intval($_POST['alert_id'])  : 0;
$action   = isset($_POST['action'])     ? trim($_POST['action'])      : '';
$notes    = isset($_POST['notes'])      ? trim($_POST['notes'])       : '';

if (!$alert_id || !$action) sendError("alert_id and action are required");

$conn = getConnection();

if ($action === 'add_note') {
    if (empty($notes)) sendError("Notes cannot be empty");
    
    // Append the notes or prepend them
    $dateStr = date('Y-m-d H:i');
    $stmt = $conn->prepare("UPDATE risk_alerts SET notes = CONCAT(IFNULL(notes, ''), '\n[$dateStr] ', ?) WHERE alert_id = ?");
    $stmt->bind_param("si", $notes, $alert_id);
    
    if ($stmt->execute()) {
        sendSuccess(null, "Notes added successfully");
    } else {
        sendError("Failed to add notes");
    }
    $stmt->close();
}
elseif ($action === 'mark_resolved') {
    $stmt = $conn->prepare("UPDATE risk_alerts SET status = 'Resolved' WHERE alert_id = ?");
    $stmt->bind_param("i", $alert_id);
    
    if ($stmt->execute()) {
        sendSuccess(null, "Alert marked as resolved");
    } else {
        sendError("Failed to mark alert as resolved");
    }
    $stmt->close();
}
else {
    sendError("Invalid action");
}

$conn->close();
?>
