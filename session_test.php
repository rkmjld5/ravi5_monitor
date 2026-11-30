<?php
/*
RAVI5 TEMPORARY SESSION TEST
Delete this file after testing.
*/

require_once __DIR__ . "/config.php";

header("Content-Type: text/plain; charset=UTF-8");

echo "RAVI5 SESSION TEST\n";
echo "------------------\n";

echo "Session name: " . session_name() . "\n";
echo "Session ID exists: " .
    (session_id() !== "" ? "YES" : "NO") . "\n";

echo "Login flag: ";
var_export($_SESSION["ravi4_patient_logged_in"] ?? "NOT SET");
echo "\n";

echo "Patient ID: ";
var_export($_SESSION["ravi4_patient_id"] ?? "NOT SET");
echo "\n";

echo "Patient name: ";
var_export($_SESSION["ravi4_patient_name"] ?? "NOT SET");
echo "\n";

echo "Device ID: ";
var_export($_SESSION["ravi4_device_id"] ?? "NOT SET");
echo "\n";

echo "Session cookie received: ";
var_export($_COOKIE[session_name()] ?? "NOT RECEIVED");
echo "\n";
?>
