<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
include 'db_connect.php';

// 1. Overall Compliance Statistics
$total_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM devices");
$total_devices = mysqli_fetch_assoc($total_query)['total'];

$compliant_query = mysqli_query($conn, "SELECT COUNT(*) AS compliant FROM devices WHERE defender_status = 'Active' AND mdm_enrolled = 'Yes'");
$compliant_devices = mysqli_fetch_assoc($compliant_query)['compliant'];

$non_compliant = $total_devices - $compliant_devices;
$compliance_rate = ($total_devices > 0) ? round(($compliant_devices / $total_devices) * 100, 1) : 0;

// 2. Defender Status Breakdown
$def_active = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM devices WHERE defender_status = 'Active'"))['c'];
$def_outdated = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM devices WHERE defender_status = 'Outdated'"))['c'];
$def_inactive = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM devices WHERE defender_status = 'Inactive'"))['c'];

// 3. Recent Activity Feed (Latest 4 audited devices)
$activity_query = mysqli_query($conn, "SELECT hostname, assigned_user, defender_status, mdm_enrolled, last_audit_date FROM devices ORDER BY device_id DESC LIMIT 4");

// 4. Search and Filter Logic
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

$sql .= " ORDER BY last_audit_date DESC, device_id DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SecOps Compliance Portal | Endpoint Monitoring</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f4f6f9;
            color: #1e293b;
            overflow-x: hidden;
        }
        /* Sidebar Styling */
        .sidebar {
            width: 260px;
            min-height: 100vh;
            background-color: #0f172a;
            color: #cbd5e1;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            display: flex;
            flex-direction: column;
        }
        .sidebar-brand {
            padding: 22px 24px;
            border-bottom: 1px solid #1e293b;
            color: #ffffff;
            font-weight: 700;
            font-size: 1.1rem;
            letter-spacing: 0.3px;
        }
        .nav-section-title {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            padding: 20px 24px 8px;
            font-weight: 600;
        }
        .sidebar .nav-link {
            color: #94a3b8;
            padding: 11px 24px;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            border-left: 3px solid transparent;
            transition: all 0.15s ease;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: #ffffff;
            background-color: #1e293b;
            border-left-color: #38bdf8;
        }
        .sidebar .nav-link i {
            margin-right: 12px;
            font-size: 1.05rem;
        }
        /* Main Wrapper */
        .main-content {
            margin-left: 260px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .topbar {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 32px;
        }
        /* Enterprise Cards */
        .kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
            position: relative;
        }
        .kpi-card.accent-blue { border-left: 4px solid #2563eb; }
        .kpi-card.accent-green { border-left: 4px solid #10b981; }
        .kpi-card.accent-red { border-left: 4px solid #ef4444; }
        .kpi-card.accent-amber { border-left: 4px solid #f59e0b; }

        .panel-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 22px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }
        .table thead th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 16px;
        }
        .table tbody td {
            padding: 14px 16px;
            font-size: 0.88rem;
            border-bottom: 1px solid #f1f5f9;
        }
        .status-dot {
            height: 8px;
            width: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        @media (max-width: 992px) {
            .sidebar { width: 100%; position: relative; min-height: auto; }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

    <!-- Left Enterprise Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-brand d-flex align-items-center">
            <i class="bi bi-shield-shaded text-info fs-4 me-2"></i>
            <span>SecOps<span class="text-info">Monitor</span></span>
        </div>

        <div class="nav-section-title">Overview</div>
        <nav class="nav flex-column">
            <a class="nav-link <?php echo empty($status_filter) ? 'active' : ''; ?>" href="index.php">
                <i class="bi bi-grid-1x2"></i> Compliance Dashboard
            </a>
            <a class="nav-link" href="add_device.php">
                <i class="bi bi-plus-square"></i> Register Endpoint
            </a>
        </nav>

        <div class="nav-section-title">Quick Audits</div>
        <nav class="nav flex-column">
            <a class="nav-link <?php echo $status_filter == 'non_compliant' ? 'active' : ''; ?>" href="index.php?status=non_compliant">
                <i class="bi bi-exclamation-octagon text-danger"></i> Non-Compliant Devices
                <span class="badge bg-danger ms-auto rounded-pill"><?php echo $non_compliant; ?></span>
            </a>
            <a class="nav-link <?php echo $status_filter == 'defender_issue' ? 'active' : ''; ?>" href="index.php?status=defender_issue">
                <i class="bi bi-bug text-warning"></i> Defender Alerts
            </a>
            <a class="nav-link <?php echo $status_filter == 'no_mdm' ? 'active' : ''; ?>" href="index.php?status=no_mdm">
                <i class="bi bi-phone-vibrate text-info"></i> Unenrolled MDM
            </a>
        </nav>

        <div class="nav-section-title">Reporting</div>
        <nav class="nav flex-column">
            <a class="nav-link" href="export_csv.php?search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">
                <i class="bi bi-file-earmark-arrow-down text-success"></i> Export Audit CSV
            </a>
        </nav>

        <div class="mt-auto p-3 border-top border-secondary border-opacity-25">
            <div class="d-flex align-items-center justify-content-between">
                <div class="small">
                    <div class="text-white fw-semibold"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></div>
                    <div class="text-secondary" style="font-size: 0.75rem;">Security Analyst</div>
                </div>
                <a href="logout.php" class="btn btn-sm btn-outline-secondary text-light" title="Sign Out">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="main-content">
        <!-- Top Header Bar -->
        <header class="topbar d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-0 fw-bold text-dark">Endpoint Security Compliance</h5>
                <small class="text-muted">Microsoft Defender & Intune MDM Posture Monitoring</small>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                    <span class="status-dot bg-success"></span> WAMP Node Active • <?php echo date('d M Y'); ?>
                </span>
                <a href="add_device.php" class="btn btn-primary btn-sm px-3 py-2 fw-medium">
                    <i class="bi bi-plus-lg me-1"></i> New Audit Entry
                </a>
            </div>
        </header>

        <div class="container-fluid px-4 py-4">
            <!-- KPI Row -->
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="kpi-card accent-blue">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase">Managed Endpoints</div>
                                <h3 class="fw-bold mb-1 mt-1"><?php echo $total_devices; ?></h3>
                                <span class="text-muted" style="font-size: 0.78rem;">Active corporate assets</span>
                            </div>
                            <div class="bg-primary bg-opacity-10 text-primary p-2 rounded">
                                <i class="bi bi-pc-display fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="kpi-card accent-green">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase">Compliant Devices</div>
                                <h3 class="fw-bold mb-1 mt-1 text-success"><?php echo $compliant_devices; ?></h3>
                                <span class="text-success fw-medium" style="font-size: 0.78rem;">
                                    <i class="bi bi-arrow-up-right"></i> <?php echo $compliance_rate; ?>% posture score
                                </span>
                            </div>
                            <div class="bg-success bg-opacity-10 text-success p-2 rounded">
                                <i class="bi bi-shield-check fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="kpi-card accent-red">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase">Non-Compliant</div>
                                <h3 class="fw-bold mb-1 mt-1 text-danger"><?php echo $non_compliant; ?></h3>
                                <span class="text-danger" style="font-size: 0.78rem;">Requires remediation</span>
                            </div>
                            <div class="bg-danger bg-opacity-10 text-danger p-2 rounded">
                                <i class="bi bi-exclamation-triangle fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="kpi-card accent-amber">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase">Defender Issues</div>
                                <h3 class="fw-bold mb-1 mt-1 text-warning"><?php echo ($def_outdated + $def_inactive); ?></h3>
                                <span class="text-muted" style="font-size: 0.78rem;"><?php echo $def_inactive; ?> inactive, <?php echo $def_outdated; ?> outdated</span>
                            </div>
                            <div class="bg-warning bg-opacity-10 text-warning p-2 rounded">
                                <i class="bi bi-virus fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts & Activity Feed Row -->
            <div class="row g-3 mb-4">
                <div class="col-lg-4">
                    <div class="panel-card h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0">Compliance Distribution</h6>
                            <span class="badge bg-light text-secondary border">Live</span>
                        </div>
                        <div style="height: 210px; display: flex; justify-content: center;">
                            <canvas id="complianceChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="panel-card h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0">Defender Engine Status</h6>
                            <span class="badge bg-light text-secondary border">Endpoints</span>
                        </div>
                        <div style="height: 210px;">
                            <canvas id="defenderChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="panel-card h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0">Recent Audit Log</h6>
                            <i class="bi bi-clock-history text-muted"></i>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php while($act = mysqli_fetch_assoc($activity_query)): 
                                $act_ok = ($act['defender_status'] == 'Active' && $act['mdm_enrolled'] == 'Yes');
                            ?>
                            <div class="list-group-item px-0 py-2 border-bottom">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold small text-dark"><?php echo $act['hostname']; ?></span>
                                    <span class="badge <?php echo $act_ok ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'; ?>" style="font-size: 0.7rem;">
                                        <?php echo $act_ok ? 'Passed' : 'Flagged'; ?>
                                    </span>
                                </div>
                                <div class="text-muted" style="font-size: 0.78rem;">
                                    User: <?php echo $act['assigned_user']; ?> • <?php echo $act['last_audit_date']; ?>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Inventory Table Section -->
            <div class="panel-card">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <h6 class="fw-bold mb-0">Endpoint Inventory & Compliance Matrix</h6>
                        <small class="text-muted">Showing <?php echo mysqli_num_rows($result); ?> recorded devices</small>
                    </div>
                    <a href="export_csv.php?search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-download me-1"></i> Download CSV Report
                    </a>
                </div>

                <!-- Filter Controls -->
                <form method="GET" action="index.php" class="row g-2 mb-3">
                    <div class="col-md-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Filter by hostname, user, or OS..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All Compliance States</option>
                            <option value="compliant" <?php if($status_filter == 'compliant') echo 'selected'; ?>>Compliant Endpoints</option>
                            <option value="non_compliant" <?php if($status_filter == 'non_compliant') echo 'selected'; ?>>Non-Compliant Endpoints</option>
                            <option value="defender_issue" <?php if($status_filter == 'defender_issue') echo 'selected'; ?>>Defender Inactive / Outdated</option>
                            <option value="no_mdm" <?php if($status_filter == 'no_mdm') echo 'selected'; ?>>Missing MDM Enrollment</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-dark btn-sm w-100">Apply Filter</button>
                        <a href="index.php" class="btn btn-light border btn-sm" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Endpoint / Hostname</th>
                                <th>Assigned User</th>
                                <th>Operating System</th>
                                <th>Defender Agent</th>
                                <th>MDM Status</th>
                                <th>Posture</th>
                                <th>Last Check-in</th>
                                <th>Audit Notes</th>
                                <th class="text-end">Manage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($result)) { 
                                    $is_compliant = ($row['defender_status'] == 'Active' && $row['mdm_enrolled'] == 'Yes');
                                    
                                    // Dynamic icon based on hostname/OS
                                    $device_icon = 'bi-pc-display';
                                    if (stripos($row['hostname'], 'LAPTOP') !== false || stripos($row['hostname'], 'MAC') !== false) {
                                        $device_icon = 'bi-laptop';
                                    } elseif (stripos($row['hostname'], 'SERV') !== false) {
                                        $device_icon = 'bi-hdd-rack';
                                    } elseif (stripos($row['hostname'], 'TAB') !== false) {
                                        $device_icon = 'bi-tablet';
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="bi <?php echo $device_icon; ?> text-secondary fs-5 me-2"></i>
                                            <span class="fw-semibold text-dark"><?php echo $row['hostname']; ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo $row['assigned_user']; ?></td>
                                    <td class="text-muted"><?php echo $row['os_version']; ?></td>
                                    <td>
                                        <?php if($row['defender_status'] == 'Active'): ?>
                                            <span class="text-success fw-medium"><span class="status-dot bg-success"></span>Active</span>
                                        <?php elseif($row['defender_status'] == 'Outdated'): ?>
                                            <span class="text-warning fw-medium"><span class="status-dot bg-warning"></span>Outdated</span>
                                        <?php else: ?>
                                            <span class="text-danger fw-medium"><span class="status-dot bg-danger"></span>Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($row['mdm_enrolled'] == 'Yes'): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Enrolled</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border">Unenrolled</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($is_compliant): ?>
                                            <span class="badge bg-success-subtle text-success border border-success px-2 py-1">
                                                Compliant
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger px-2 py-1">
                                                Non-Compliant
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted small"><?php echo $row['last_audit_date']; ?></td>
                                    <td class="text-muted small" style="max-width: 200px;"><?php echo $row['remarks']; ?></td>
                                    <td class="text-end">
                                        <a href="edit_device.php?id=<?php echo $row['device_id']; ?>" class="btn btn-sm btn-light border me-1" title="Edit Record">
                                            <i class="bi bi-pencil text-dark"></i>
                                        </a>
                                        <a href="delete_device.php?id=<?php echo $row['device_id']; ?>" class="btn btn-sm btn-light border" title="Remove Record" onclick="return confirm('Remove this endpoint from compliance monitoring?');">
                                            <i class="bi bi-trash text-danger"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php } ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="bi bi-search fs-3 d-block mb-2"></i>
                                        No endpoints matched your current filter criteria.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Enterprise System Footer -->
        <footer class="mt-auto px-4 py-3 border-top bg-white text-muted small d-flex justify-content-between">
            <span>IT Security Compliance Monitoring System • Internal Endpoint Governance</span>
            <span>Build v1.4.0 | Local WAMP Environment</span>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const ctx1 = document.getElementById('complianceChart').getContext('2d');
        new Chart(ctx1, {
            type: 'doughnut',
            data: {
                labels: ['Compliant', 'Non-Compliant'],
                datasets: [{
                    data: [<?php echo $compliant_devices; ?>, <?php echo $non_compliant; ?>],
                    backgroundColor: ['#10b981', '#ef4444'],
                    borderWidth: 0,
                    cutout: '70%'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, padding: 15 } }
                }
            }
        });

        const ctx2 = document.getElementById('defenderChart').getContext('2d');
        new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: ['Active', 'Outdated', 'Inactive'],
                datasets: [{
                    label: 'Endpoints',
                    data: [<?php echo $def_active; ?>, <?php echo $def_outdated; ?>, <?php echo $def_inactive; ?>],
                    backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                    borderRadius: 4,
                    barThickness: 36
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                },
                plugins: { legend: { display: false } }
            }
        });
    </script>
</body>
</html>