<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
include 'db_connect.php';

// Capture current search/filter parameters so exported data matches the table view
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$sql = "SELECT * FROM devices WHERE 1=1";

if (!empty($search)) {
    $sql .= " AND (hostname LIKE '%$search%' OR assigned_user LIKE '%$search%' OR os_version LIKE '%$search%')";
}

if ($status_filter == 'compliant') {
    $sql .= " AND defender_status = 'Active' AND mdm_enrolled = 'Yes'";
} elseif ($status_filter == 'non_compliant') {
    $sql .= " AND (defender_status != 'Active' OR mdm_enrolled != 'Yes')";
} elseif ($status_filter == 'defender_issue') {
    $sql .= " AND defender_status != 'Active'";
} elseif ($status_filter == 'no_mdm') {
    $sql .= " AND mdm_enrolled = 'No'";
}

$sql .= " ORDER BY last_audit_date DESC";
$result = mysqli_query($conn, $sql);

// Set headers to force download as CSV file
$filename = "IT_Compliance_Report_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Set CSV Column Headers
fputcsv($output, array('Device ID', 'Hostname', 'Assigned User', 'OS Version', 'Microsoft Defender', 'MDM Enrolled', 'Overall Compliance', 'Last Audit Date', 'Remarks'));

// Loop through records and write to CSV
while ($row = mysqli_fetch_assoc($result)) {
    $compliance_status = ($row['defender_status'] == 'Active' && $row['mdm_enrolled'] == 'Yes') ? 'COMPLIANT' : 'NON-COMPLIANT';
    
    fputcsv($output, array(
        $row['device_id'],
        $row['hostname'],
        $row['assigned_user'],
        $row['os_version'],
        $row['defender_status'],
        $row['mdm_enrolled'],
        $compliance_status,
        $row['last_audit_date'],
        $row['remarks']
    ));
}

fclose($output);
exit();
?>