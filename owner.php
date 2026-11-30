<?php
/*
=========================================================
RAVI5 PATIENT MONITORING SYSTEM
FILE: owner.php

PURPOSE:
1. Patient-only monitoring dashboard.
2. Require patient_access.php authentication.
3. Display only the logged-in patient's records.
4. Display assigned device information.
5. Display latest monitoring readings.
6. Display latest alerts.
7. Provide access to the patient's full report.

IMPORTANT:
- No administrator functions are included.
- Patient ID comes from the authenticated session.
- URL parameters cannot select another patient.
- Ravi4 administration is not changed.
=========================================================
*/

require_once __DIR__ . "/patient_access.php";

date_default_timezone_set("Asia/Kolkata");

if (!isset($db) || !($db instanceof mysqli)) {
    die("Database connection is not available.");
}

$patient_id   = (string)$patient_id;
$patient_name = (string)$patient_name;
$device_id    = (string)$device_id;

function ravi5_owner_h($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function ravi5_owner_value($value, $suffix = "") {
    if ($value === null || $value === "") {
        return "—";
    }
    return htmlspecialchars((string)$value . $suffix, ENT_QUOTES, "UTF-8");
}

$patient = null;
$assignments = [];
$readings = [];
$alerts = [];
$page_errors = [];

/* -------------------------------------------------------
   1. PATIENT DETAILS
------------------------------------------------------- */

$stmt = $db->prepare("
    SELECT patient_id, full_name, age, blood_group, gender,
           contact, email, notes
    FROM patients
    WHERE patient_id = ?
    LIMIT 1
");

if ($stmt) {
    $stmt->bind_param("s", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $patient = $result ? $result->fetch_assoc() : null;
    $stmt->close();
} else {
    error_log("Ravi5 owner patient query error: " . $db->error);
    $page_errors[] = "Patient information could not be loaded.";
}

/* -------------------------------------------------------
   2. DEVICE ASSIGNMENT(S) FOR THIS PATIENT ONLY
------------------------------------------------------- */

$stmt = $db->prepare("
    SELECT device_id, description, enabled,
           start_date_time, end_date_time
    FROM patient_devices
    WHERE patient_id = ?
    ORDER BY device_id
");

if ($stmt) {
    $stmt->bind_param("s", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $assignments[] = $row;
        }
    }
    $stmt->close();
} else {
    error_log("Ravi5 owner assignment query error: " . $db->error);
    $page_errors[] = "Device assignment information could not be loaded.";
}

/* -------------------------------------------------------
   3. LATEST MONITORING READINGS
------------------------------------------------------- */

$stmt = $db->prepare("
    SELECT
        recorded_at,
        device_id,
        room_temperature,
        humidity,
        bpm,
        spo2,
        body_temperature,
        mode
    FROM monitoring_readings
    WHERE patient_id = ?
    ORDER BY recorded_at DESC
    LIMIT 50
");

if ($stmt) {
    $stmt->bind_param("s", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $readings[] = $row;
        }
    }
    $stmt->close();
} else {
    error_log("Ravi5 owner readings query error: " . $db->error);
    $page_errors[] = "Monitoring readings could not be loaded.";
}

/* -------------------------------------------------------
   4. LATEST ALERTS
------------------------------------------------------- */

$stmt = $db->prepare("
    SELECT
        recorded_at,
        device_id,
        parameter_name,
        measured_value,
        alert_message,
        acknowledged
    FROM alerts
    WHERE patient_id = ?
    ORDER BY recorded_at DESC
    LIMIT 50
");

if ($stmt) {
    $stmt->bind_param("s", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $alerts[] = $row;
        }
    }
    $stmt->close();
} else {
    error_log("Ravi5 owner alerts query error: " . $db->error);
    $page_errors[] = "Alert information could not be loaded.";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="refresh" content="5">
<title>Ravi5 Patient Dashboard</title>

<style>
    body {
        font-family: Arial, sans-serif;
        background: #f1f4f8;
        margin: 0;
        padding: 15px;
        color: #263238;
    }

    .container {
        max-width: 1200px;
        margin: auto;
    }

    .header, .panel {
        background: white;
        padding: 18px;
        margin-bottom: 18px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }

    h1, h2 {
        color: #263b55;
        margin-top: 0;
    }

    .header-line {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .button {
        display: inline-block;
        padding: 10px 15px;
        background: #1769aa;
        color: white;
        text-decoration: none;
        border-radius: 5px;
        margin: 4px;
    }

    .logout {
        background: #a83232;
    }

    .report {
        background: #218044;
    }

    .error {
        background: #ffe6e6;
        color: #900;
        padding: 10px;
        margin-bottom: 10px;
        border-radius: 5px;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 12px;
    }

    .info-item {
        background: #f7f9fb;
        padding: 12px;
        border-radius: 5px;
    }

    .info-item strong {
        display: block;
        margin-bottom: 5px;
        color: #42566b;
    }

    .table-wrap {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        min-width: 750px;
    }

    th, td {
        border: 1px solid #ddd;
        padding: 9px;
        text-align: left;
        font-size: 13px;
    }

    th {
        background: #eaf0f6;
        color: #263b55;
    }

    tr:nth-child(even) {
        background: #fafafa;
    }

    .empty {
        color: #777;
        padding: 12px;
    }

    .status {
        font-weight: bold;
    }

    @media (max-width: 600px) {
        body { padding: 8px; }
        .header, .panel { padding: 12px; }
    }
</style>
</head>

<body>
<div class="container">

    <div class="header">
        <div class="header-line">
            <div>
                <h1>Patient Monitoring Dashboard</h1>
                <div>Ravi5 Patient Monitoring System</div>
            </div>

            <div>
                <a class="button report" href="owner_patient.php">
                    Full Patient Report
                </a>
                <a class="button logout" href="logout.php">
                    Logout
                </a>
            </div>
        </div>

        <p>
            <strong>Logged-in patient:</strong>
            <?php echo ravi5_owner_h($patient_name); ?>
            &nbsp; | &nbsp;
            <strong>Patient ID:</strong>
            <?php echo ravi5_owner_h($patient_id); ?>
            &nbsp; | &nbsp;
            <strong>Login:</strong>
            <?php echo ravi5_owner_h($_SESSION["ravi4_username"] ?? ""); ?>
        </p>
    </div>

    <?php foreach ($page_errors as $message): ?>
        <div class="error"><?php echo ravi5_owner_h($message); ?></div>
    <?php endforeach; ?>

    <div class="panel">
        <h2>Patient Information</h2>

        <?php if ($patient): ?>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Patient Name</strong>
                    <?php echo ravi5_owner_h($patient["full_name"]); ?>
                </div>
                <div class="info-item">
                    <strong>Patient ID</strong>
                    <?php echo ravi5_owner_h($patient["patient_id"]); ?>
                </div>
                <div class="info-item">
                    <strong>Age</strong>
                    <?php echo ravi5_owner_value($patient["age"]); ?>
                </div>
                <div class="info-item">
                    <strong>Gender</strong>
                    <?php echo ravi5_owner_value($patient["gender"]); ?>
                </div>
                <div class="info-item">
                    <strong>Blood Group</strong>
                    <?php echo ravi5_owner_value($patient["blood_group"]); ?>
                </div>
                <div class="info-item">
                    <strong>Contact</strong>
                    <?php echo ravi5_owner_value($patient["contact"]); ?>
                </div>
                <div class="info-item">
                    <strong>Email</strong>
                    <?php echo ravi5_owner_value($patient["email"]); ?>
                </div>
            </div>
        <?php else: ?>
            <p class="empty">Patient details were not found.</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>Device Assignment</h2>

        <?php if (count($assignments) > 0): ?>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Device ID</th>
                        <th>Description</th>
                        <th>Enabled</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                    </tr>

                    <?php foreach ($assignments as $assignment): ?>
                        <tr>
                            <td><?php echo ravi5_owner_h($assignment["device_id"]); ?></td>
                            <td><?php echo ravi5_owner_value($assignment["description"]); ?></td>
                            <td>
                                <?php echo ((int)$assignment["enabled"] === 1) ? "Yes" : "No"; ?>
                            </td>
                            <td><?php echo ravi5_owner_value($assignment["start_date_time"]); ?></td>
                            <td><?php echo ravi5_owner_value($assignment["end_date_time"]); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php else: ?>
            <p class="empty">No device assignment was found for this patient.</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>Latest Monitoring Readings</h2>

        <?php if (count($readings) > 0): ?>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Date / Time</th>
                        <th>Device</th>
                        <th>Room Temp (°C)</th>
                        <th>Humidity (%)</th>
                        <th>BPM</th>
                        <th>SpO2 (%)</th>
                        <th>Body Temp (°C)</th>
                        <th>Mode</th>
                    </tr>

                    <?php foreach ($readings as $reading): ?>
                        <tr>
                            <td><?php echo ravi5_owner_h($reading["recorded_at"]); ?></td>
                            <td><?php echo ravi5_owner_h($reading["device_id"]); ?></td>
                            <td><?php echo ravi5_owner_value($reading["room_temperature"]); ?></td>
                            <td><?php echo ravi5_owner_value($reading["humidity"]); ?></td>
                            <td><?php echo ravi5_owner_value($reading["bpm"]); ?></td>
                            <td><?php echo ravi5_owner_value($reading["spo2"]); ?></td>
                            <td><?php echo ravi5_owner_value($reading["body_temperature"]); ?></td>
                            <td><?php echo ravi5_owner_value($reading["mode"]); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php else: ?>
            <p class="empty">No monitoring readings are available for this patient yet.</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>Latest Alerts</h2>

        <?php if (count($alerts) > 0): ?>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Date / Time</th>
                        <th>Device</th>
                        <th>Parameter</th>
                        <th>Measured Value</th>
                        <th>Alert Message</th>
                        <th>Acknowledged</th>
                    </tr>

                    <?php foreach ($alerts as $alert): ?>
                        <tr>
                            <td><?php echo ravi5_owner_h($alert["recorded_at"]); ?></td>
                            <td><?php echo ravi5_owner_h($alert["device_id"]); ?></td>
                            <td><?php echo ravi5_owner_h($alert["parameter_name"]); ?></td>
                            <td><?php echo ravi5_owner_value($alert["measured_value"]); ?></td>
                            <td><?php echo ravi5_owner_value($alert["alert_message"]); ?></td>
                            <td><?php echo ((int)$alert["acknowledged"] === 1) ? "Yes" : "No"; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php else: ?>
            <p class="empty">No alerts are available for this patient.</p>
        <?php endif; ?>
    </div>

    <p style="text-align:center;color:#777;font-size:12px;">
        Dashboard refreshes automatically every 5 seconds.
    </p>

</div>
</body>
</html>
