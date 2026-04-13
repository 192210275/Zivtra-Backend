<?php
require_once 'db.php';
$conn = getConnection();
$tables = ['doctors', 'patients', 'therapy_plans'];
$result = [];
foreach ($tables as $t) {
    $res = $conn->query("DESCRIBE $t");
    if ($res) {
        $cols = [];
        while ($row = $res->fetch_assoc()) {
            $cols[] = $row;
        }
        $result[$t] = $cols;
    }
}
file_put_contents('schema.json', json_encode($result, JSON_PRETTY_PRINT));
?>
