<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
include 'db_connect.php';

if (isset($_POST['submit'])) {
    $hostname = $_POST['hostname'];
    $assigned_user = $_POST['assigned_user'];
    $os_version = $_POST['os_version'];
    $defender_status = $_POST['defender_status'];
    $mdm_enrolled = $_POST['mdm_enrolled'];
    $last_audit_date = date('Y-m-d');
    $remarks = $_POST['remarks'];

    $sql = "INSERT INTO devices (hostname, assigned_user, os_version, defender_status, mdm_enrolled, last_audit_date, remarks) 
            VALUES ('$hostname', '$assigned_user', '$os_version', '$defender_status', '$mdm_enrolled', '$last_audit_date', '$remarks')";

    if (mysqli_query($conn, $sql)) {
        header("Location: index.php?msg=success");
        exit();
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Device Record - IT Security Compliance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #f0f4f8 0%, #d9e2ec 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar { background-color: #102a43 !important; }
        .form-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            max-width: 650px;
            margin: 0 auto;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-dark shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand mb-0 h1" href="index.php">
                <i class="bi bi-shield-lock-fill text-info me-2"></i>
                IT Security Compliance Monitoring System
            </a>
        </div>
    </nav>

    <div class="container pb-5">
        <div class="form-card">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
                <h4 class="mb-0 fw-bold text-dark"><i class="bi bi-plus-circle text-primary me-2"></i>Add New Device Audit</h4>
                <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
            </div>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Device Hostname</label>
                    <input type="text" name="hostname" class="form-control" placeholder="e.g. HQ-DESKTOP-02" required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Assigned User</label>
                        <input type="text" name="assigned_user" class="form-control" placeholder="e.g. Sarah Ahmad" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">OS Version</label>
                        <input type="text" name="os_version" class="form-control" placeholder="e.g. Windows 11 Pro" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Microsoft Defender Status</label>
                        <select name="defender_status" class="form-select">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="Outdated">Outdated</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">MDM Enrolled</label>
                        <select name="mdm_enrolled" class="form-select">
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Remarks / Audit Notes</label>
                    <textarea name="remarks" class="form-control" rows="3" placeholder="Optional compliance notes..."></textarea>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" name="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-save me-1"></i> Save Device Record
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>