<?php
require_once 'db.php';
$conn = getConnection();

$queries = [
    "ALTER TABLE doctors ADD COLUMN success_rate DECIMAL(5,2) DEFAULT 0.00;",
    "ALTER TABLE patients ADD COLUMN success_rate DECIMAL(5,2) DEFAULT 0.00;",
    "ALTER TABLE patients ADD COLUMN diet_plan TEXT DEFAULT 'Diet is not given by doctor';",
    "ALTER TABLE patients ADD COLUMN diet_days INT DEFAULT 0;"
];

foreach ($queries as $q) {
    if ($conn->query($q)) {
        echo "Successfully executed: $q\n";
    } else {
        echo "Error or already applied: " . $conn->error . " -> $q\n";
    }
}
$conn->close();
?>
