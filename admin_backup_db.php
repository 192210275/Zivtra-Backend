<?php
require_once 'db.php';
require_once 'response.php';
setJsonHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendError("Only GET allowed", 405);
}

$conn = getConnection();

$tables = ['patients', 'doctors', 'admins', 'therapy_sessions', 'appointments', 'therapy_plans'];

$backup = [];
$summary = [];

foreach ($tables as $table) {
    $result = $conn->query("SELECT * FROM `$table`");
    if (!$result) continue;

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $backup[$table] = $rows;
    $summary[] = ['table' => $table, 'count' => count($rows)];
}

$conn->close();

// Return both tables summary and the actual data count per table
sendSuccess([
    'summary'       => $summary,
    'generated_at'  => date('Y-m-d H:i:s'),
    'tables_backed_up' => count($tables)
], "Database backup summary generated successfully");
?>
