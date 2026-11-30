<?php
/*
=========================================================
RAVI5 PATIENT MONITORING SYSTEM
File: patient_access.php

PURPOSE:
1. Verify Ravi5 patient login.
2. Read the exact patient ID and device ID from session.
3. Verify that exact patient-device assignment.
4. Check assignment enabled status and validity dates.

IMPORTANT:
RAVI5 ONLY.
Do not change Ravi4 files.
=========================================================
*/

// -------------------------------------------------------
// 1. LOAD RAVI5 CONFIGURATION AND SESSION
// -------------------------------------------------------

require_once __DIR__ . "/config.php";

date_default_timezone_set("Asia/Kolkata");

// -------------------------------------------------------
// 2. CHECK PATIENT LOGIN SESSION
// -------------------------------------------------------

if (
    !isset($_SESSION["ravi4_patient_logged_in"]) ||
    $_SESSION["ravi4_patient_logged_in"] !== true ||
    empty($_SESSION["ravi4_patient_id"]) ||
    empty($_SESSION["ravi4_patient_name"]) ||
    empty($_SESSION["ravi4_device_id"])
) {
    header("Location: login.php");
    exit;
}

// -------------------------------------------------------
// 3. GET EXACT PATIENT INFORMATION FROM SESSION
// -------------------------------------------------------

$patient_id   = trim((string)$_SESSION["ravi4_patient_id"]);
$patient_name = trim((string)$_SESSION["ravi4_patient_name"]);
$device_id    = trim((string)$_SESSION["ravi4_device_id"]);

// -------------------------------------------------------
// 4. VERIFY DATABASE CONNECTION
// -------------------------------------------------------

if (!isset($db) || !($db instanceof mysqli)) {
    error_log("Ravi5 patient_access: Database connection unavailable.");
    die("Database connection is unavailable.");
}

// -------------------------------------------------------
// 5. VERIFY EXACT PATIENT + DEVICE ASSIGNMENT
// -------------------------------------------------------

$sql = "
    SELECT
        patient_id,
        device_id,
        enabled,
        start_date_time,
        end_date_time
    FROM patient_devices
    WHERE patient_id = ?
      AND device_id = ?
    LIMIT 1
";

$stmt = $db->prepare($sql);

if (!$stmt) {
    error_log("Ravi5 patient_access prepare error: " . $db->error);
    die("Unable to verify patient access.");
}

$stmt->bind_param("ss", $patient_id, $device_id);

if (!$stmt->execute()) {
    error_log("Ravi5 patient_access execute error: " . $stmt->error);
    $stmt->close();
    die("Unable to verify patient access.");
}

$result = $stmt->get_result();
$assignment = $result->fetch_assoc();
$stmt->close();

// -------------------------------------------------------
// 6. STOP ACCESS IF ASSIGNMENT IS INVALID
// -------------------------------------------------------

function ravi5_stop_patient_access($reason)
{
    error_log("Ravi5 patient access stopped: " . $reason);

    $_SESSION = [];

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }

    header("Location: login.php?error=" . urlencode($reason));
    exit;
}

if (!$assignment) {
    ravi5_stop_patient_access("assignment");
}

// -------------------------------------------------------
// 7. CHECK ASSIGNMENT ENABLED STATUS
// -------------------------------------------------------

if ((int)$assignment["enabled"] !== 1) {
    ravi5_stop_patient_access("disabled");
}

// -------------------------------------------------------
// 8. CHECK ASSIGNMENT START AND END DATES
// -------------------------------------------------------

$timezone = new DateTimeZone("Asia/Kolkata");
$now = new DateTime("now", $timezone);

if (!empty($assignment["start_date_time"])) {

    $validFrom = new DateTime(
        $assignment["start_date_time"],
        $timezone
    );

    if ($now < $validFrom) {
        ravi5_stop_patient_access("notstarted");
    }
}

if (!empty($assignment["end_date_time"])) {

    $validUntil = new DateTime(
        $assignment["end_date_time"],
        $timezone
    );

    if ($now > $validUntil) {
        ravi5_stop_patient_access("expired");
    }
}

// -------------------------------------------------------
// 9. PATIENT ACCESS APPROVED
// -------------------------------------------------------

// These variables are available to Ravi5 pages:
//
// $patient_id
// $patient_name
// $device_id

?>
