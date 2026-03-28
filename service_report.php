<?php
// service_report.php - Service Report
require_once 'config.php';

// Check if admin is logged in (optional - bisa view tanpa login)
$is_admin_logged_in = isset($_SESSION['admin_logged_in']);

// But require login for CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    if (!$is_admin_logged_in) {
        header('Location: admin_login.php');
        exit;
    }
}

$db = getDB();

// Get filter values
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$report_type = $_GET['report_type'] ?? 'summary';

// Build date filter query
$date_filter = "WHERE DATE(created_at) BETWEEN ? AND ?";
$date_params = [$date_from, $date_to];

// Get overall statistics
$stats_sql = "
    SELECT 
        COUNT(*) as total_tickets,
        SUM(CASE WHEN status = 'Closed' THEN 1 ELSE 0 END) as closed_tickets,
        SUM(CASE WHEN status != 'Closed' THEN 1 ELSE 0 END) as active_tickets,
        AVG(DATEDIFF(closed_at, created_at)) as avg_closure_time
    FROM service_tickets
    $date_filter
";
$stmt = $db->prepare($stats_sql);
$stmt->execute($date_params);
$overall_stats = $stmt->fetch();

// Get total count for percentage calculation
$total_sql = "SELECT COUNT(*) as total FROM service_tickets $date_filter";
$total_stmt = $db->prepare($total_sql);
$total_stmt->execute($date_params);
$total_result = $total_stmt->fetch();
$total_tickets = $total_result['total'] ?? 1;

// Get status breakdown
$status_sql = "
    SELECT 
        status,
        COUNT(*) as count
    FROM service_tickets
    $date_filter
    GROUP BY status
    ORDER BY count DESC
";
$stmt = $db->prepare($status_sql);
$stmt->execute($date_params);
$status_breakdown = $stmt->fetchAll();

// Calculate percentage in PHP
foreach ($status_breakdown as &$row) {
    $row['percentage'] = $total_tickets > 0 ? round(($row['count'] / $total_tickets) * 100, 2) : 0;
}

// Get division breakdown
$division_sql = "
    SELECT 
        division,
        COUNT(*) as count,
        SUM(CASE WHEN status = 'Closed' THEN 1 ELSE 0 END) as closed_count
    FROM service_tickets
    $date_filter
    GROUP BY division
    ORDER BY count DESC
";
$stmt = $db->prepare($division_sql);
$stmt->execute($date_params);
$division_breakdown = $stmt->fetchAll();

// Get detailed report data
$detail_sql = "
    SELECT 
        st.ticket_number,
        st.user_name,
        st.division,
        st.inventory_code,
        st.item_type,
        st.vendor_name,
        st.status,
        st.created_at,
        st.closed_at,
        DATEDIFF(IFNULL(st.closed_at, NOW()), st.created_at) as days_open
    FROM service_tickets st
    $date_filter
    ORDER BY st.created_at DESC
";
$stmt = $db->prepare($detail_sql);
$stmt->execute($date_params);
$detailed_reports = $stmt->fetchAll();

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="service_report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Headers
    fprintf($output, "%s,%s,%s,%s,%s,%s,%s,%s,%s,%s\n",
        'Ticket Number', 'User Name', 'Division', 'Inventory Code', 
        'Item Type', 'Vendor', 'Status', 'Created Date', 'Closed Date', 'Days Open'
    );
    
    // Data rows
    foreach ($detailed_reports as $row) {
        fprintf($output, "%s,%s,%s,%s,%s,%s,%s,%s,%s,%d\n",
            $row['ticket_number'],
            $row['user_name'],
            $row['division'],
            $row['inventory_code'],
            $row['item_type'],
            $row['vendor_name'] ?? '',
            $row['status'],
            date('d/m/Y H:i', strtotime($row['created_at'])),
            $row['closed_at'] ? date('d/m/Y H:i', strtotime($row['closed_at'])) : '',
            $row['days_open']
        );
    }
    
    fclose($output);
    exit;
}

// Status colors
$status_colors = [
    'Input Data' => 'secondary',
    'Waiting TISA' => 'info',
    'Waiting ITRF' => 'warning',
    'Waiting Courier Pickup' => 'primary',
    'In Service' => 'warning',
    'Closed' => 'success'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --accent-color: #4cc9f0;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --card-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
        }

        * {
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: #f5f7fb;
            color: #333;
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.2);
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.3rem;
        }

        .container-main {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-header {
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header h1 {
            font-weight: 700;
            color: var(--dark-color);
            margin: 0;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            margin-bottom: 20px;
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            border-radius: 12px 12px 0 0;
            padding: 20px;
            font-weight: 600;
        }

        .card-body {
            padding: 25px;
        }

        .filter-section {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
            margin-bottom: 20px;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .form-control, .form-select {
            border: 2px solid #dee2e6;
            border-radius: 8px;
            padding: 10px 15px;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.15);
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-export {
            background-color: var(--success-color);
            color: white;
        }

        .btn-export:hover {
            background-color: #27ae60;
            color: white;
            text-decoration: none;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            border-left: 4px solid var(--primary-color);
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
            margin-top: 8px;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin-top: 20px;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            margin-bottom: 0;
        }

        table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: var(--dark-color);
            border-bottom: 2px solid #dee2e6;
            padding: 15px;
            font-size: 0.9rem;
        }

        table td {
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
        }

        .breakdown-table {
            width: 100%;
        }

        .breakdown-row {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .breakdown-row:last-child {
            border-bottom: none;
        }

        .breakdown-label {
            font-weight: 500;
            flex: 1;
        }

        .breakdown-value {
            text-align: right;
            font-weight: 600;
            color: var(--primary-color);
        }

        .breakdown-percentage {
            text-align: right;
            width: 80px;
            font-size: 0.9rem;
            color: #6c757d;
        }

        .back-button {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: #5a6268;
            color: white;
            text-decoration: none;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="admin_dashboard.php">
                <i class="bi bi-tools"></i> IT Service System
            </a>
            <div class="navbar-nav ms-auto">
                <?php if ($is_admin_logged_in): ?>
                    <span class="nav-link text-white">Admin: <?php echo $_SESSION['admin_name'] ?? 'Admin'; ?></span>
                    <a class="nav-link text-white" href="admin_logout.php">Logout</a>
                <?php else: ?>
                    <a class="nav-link text-white" href="admin_login.php">
                        <i class="bi bi-shield-lock"></i> Admin Login
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-main">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="bi bi-file-earmark-pdf"></i> Service Report</h1>
            <a href="service_management.php" class="back-button">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        <!-- Filter Section -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-funnel"></i> Filter Report
            </div>
            <div class="card-body">
                <form method="GET" class="filter-section">
                    <div class="form-group">
                        <label for="date_from" class="form-label">Dari Tanggal</label>
                        <input 
                            type="date" 
                            class="form-control" 
                            id="date_from" 
                            name="date_from"
                            value="<?php echo htmlspecialchars($date_from); ?>"
                        >
                    </div>
                    <div class="form-group">
                        <label for="date_to" class="form-label">Sampai Tanggal</label>
                        <input 
                            type="date" 
                            class="form-control" 
                            id="date_to" 
                            name="date_to"
                            value="<?php echo htmlspecialchars($date_to); ?>"
                        >
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i> Filter
                        </button>
                        <a href="service_report.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-clockwise"></i> Reset
                        </a>
                        <?php if ($is_admin_logged_in): ?>
                            <a href="?date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&export=csv" class="btn btn-export">
                                <i class="bi bi-download"></i> Export CSV
                            </a>
                        <?php else: ?>
                            <a href="admin_login.php" class="btn btn-warning">
                                <i class="bi bi-shield-lock"></i> Login untuk Export
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Overall Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $overall_stats['total_tickets'] ?? 0; ?></div>
                <div class="stat-label">Total Tickets</div>
            </div>
            <div class="stat-card" style="border-left-color: var(--success-color);">
                <div class="stat-value" style="color: var(--success-color);">
                    <?php echo $overall_stats['closed_tickets'] ?? 0; ?>
                </div>
                <div class="stat-label">Closed Tickets</div>
            </div>
            <div class="stat-card" style="border-left-color: var(--warning-color);">
                <div class="stat-value" style="color: var(--warning-color);">
                    <?php echo $overall_stats['active_tickets'] ?? 0; ?>
                </div>
                <div class="stat-label">Active Tickets</div>
            </div>
            <div class="stat-card" style="border-left-color: var(--accent-color);">
                <div class="stat-value" style="color: var(--accent-color);">
                    <?php echo round($overall_stats['avg_closure_time'] ?? 0); ?>
                </div>
                <div class="stat-label">Avg Days to Close</div>
            </div>
        </div>

        <!-- Status Breakdown -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-pie-chart"></i> Status Breakdown
            </div>
            <div class="card-body">
                <?php if (empty($status_breakdown)): ?>
                    <p style="color: #999; text-align: center;">No data available</p>
                <?php else: ?>
                    <div class="breakdown-table">
                        <?php foreach ($status_breakdown as $row): ?>
                            <div class="breakdown-row">
                                <div class="breakdown-label">
                                    <span class="badge bg-<?php echo $status_colors[$row['status']] ?? 'secondary'; ?>">
                                        <?php echo htmlspecialchars($row['status']); ?>
                                    </span>
                                </div>
                                <div class="breakdown-percentage">
                                    <?php echo $row['percentage']; ?>%
                                </div>
                                <div class="breakdown-value">
                                    <?php echo $row['count']; ?> ticket(s)
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Division Breakdown -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-building"></i> Division Breakdown
            </div>
            <div class="card-body">
                <?php if (empty($division_breakdown)): ?>
                    <p style="color: #999; text-align: center;">No data available</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Division</th>
                                    <th class="text-center">Total Tickets</th>
                                    <th class="text-center">Closed</th>
                                    <th class="text-center">Completion Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($division_breakdown as $row): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($row['division']); ?></strong></td>
                                        <td class="text-center"><?php echo $row['count']; ?></td>
                                        <td class="text-center"><?php echo $row['closed_count']; ?></td>
                                        <td class="text-center">
                                            <?php echo round(($row['closed_count'] / $row['count']) * 100, 2); ?>%
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Detailed Report -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-table"></i> Detailed Report
            </div>
            <div class="card-body">
                <?php if (empty($detailed_reports)): ?>
                    <p style="color: #999; text-align: center;">No data available</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Ticket #</th>
                                    <th>User</th>
                                    <th>Division</th>
                                    <th>Inventory Code</th>
                                    <th>Item</th>
                                    <th>Vendor</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Days Open</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($detailed_reports as $row): ?>
                                    <tr>
                                        <td>
                                            <a href="service_detail.php?id=0" style="color: var(--primary-color); text-decoration: none; font-weight: 600;">
                                                <?php echo htmlspecialchars($row['ticket_number']); ?>
                                            </a>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                                        <td><small><?php echo htmlspecialchars($row['division']); ?></small></td>
                                        <td><?php echo htmlspecialchars($row['inventory_code']); ?></td>
                                        <td><?php echo htmlspecialchars($row['item_type']); ?></td>
                                        <td><?php echo htmlspecialchars($row['vendor_name'] ?? '-'); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $status_colors[$row['status']] ?? 'secondary'; ?>">
                                                <?php echo htmlspecialchars($row['status']); ?>
                                            </span>
                                        </td>
                                        <td><small><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></small></td>
                                        <td><strong><?php echo $row['days_open']; ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
