<?php
require_once 'db.php';
$conn = getConnection();
$res = $conn->query("DESCRIBE appointments");
$cols = [];
while($row = $res->fetch_assoc()) {
    $cols[] = $row;
}
echo json_encode($cols, JSON_PRETTY_PRINT);
$conn->close();
?>
