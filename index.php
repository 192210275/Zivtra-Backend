<?php
require_once 'response.php';
setJsonHeaders();
sendSuccess([
    "api"     => "Zivtra REST API",
    "version" => "1.0",
    "status"  => "running",
    "endpoints" => [
        "POST patient_register.php",
        "POST patient_login.php",
        "POST doctor_register.php",
        "POST doctor_login.php",
        "POST admin_register.php",
        "POST admin_login.php",
        "POST forgot_password.php",
        "POST verify_otp.php",
        "POST reset_password.php"
    ]
], "Zivtra API is up and running");
?>
