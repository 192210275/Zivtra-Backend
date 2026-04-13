<?php
function sendSuccess($data = [], $message = "Success") {
    echo json_encode(["success" => true, "message" => $message, "data" => $data]);
    exit();
}

function sendError($message = "Error", $code = 400) {
    http_response_code($code);
    echo json_encode(["success" => false, "message" => $message]);
    exit();
}

function setJsonHeaders() {
    header("Content-Type: application/json");
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
}
?>
