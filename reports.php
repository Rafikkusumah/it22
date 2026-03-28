<?php
// reports.php - Laporan dan History Peminjaman
require_once 'config.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

$db = getDB();

// ========== FILTER PARAMETERS ==========
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // Default: awal bulan ini
$end_date = $_GET['end_date'] ?? date('Y-m-d'); // Default: hari ini
$status_filter = $_GET['status'] ?? '';
$type_filter = $_GET['type'] ?? '';

// Convert dates for database query (add time for request_date)
$start_datetime = $start_date . ' 00:00:00';
$end_datetime = $end_date . ' 23:59:59';

// ========== GET STATISTICS ==========
$stats_sql = "SELECT 
    COUNT(*) as total_loans,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved_count,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected_count,
    SUM(CASE WHEN status = 'Returned' THEN 1 ELSE 0 END) as returned_count,
    SUM(CASE WHEN status = 'Approved' AND expected_return_date < CURDATE() THEN 1 ELSE 0 END) as overdue_count
    FROM loans WHERE request_date BETWEEN ? AND ?";
    
$stats_params = [$start_datetime, $end_datetime];
if ($status_filter) {
    $stats_sql .= " AND status = ?";
    $stats_params[] = $status_filter;
}

$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->execute($stats_params);
$stats = $stats_stmt->fetch();

// ========== GET ASSET TYPES ==========
$type_stmt = $db->query("SELECT DISTINCT a.type FROM assets a JOIN loans l ON a.asset_code = l.asset_code ORDER BY a.type");
$asset_types = $type_stmt->fetchAll();

// ========== GET LOAN HISTORY ==========
$sql = "
    SELECT 
        l.*,
        a.type as asset_type,
        a.brand as asset_brand,
        a.model as asset_model,
        a.processor as asset_processor,
        a.ram as asset_ram,
        a.storage as asset_storage,
        u.username as approved_by_name
    FROM loans l
    JOIN assets a ON l.asset_code = a.asset_code
    LEFT JOIN users u ON l.approved_by = u.id
    WHERE l.request_date BETWEEN ? AND ?
";

$params = [$start_datetime, $end_datetime];

if ($status_filter) {
    $sql .= " AND l.status = ?";
    $params[] = $status_filter;
}

if ($type_filter) {
    $sql .= " AND a.type = ?";
    $params[] = $type_filter;
}

$sql .= " ORDER BY l.request_date DESC, l.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$loans = $stmt->fetchAll();

// ========== GET TOP BORROWERS ==========
$top_borrowers_sql = "
    SELECT 
        full_name,
        email,
        COUNT(*) as loan_count,
        SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved_count,
        SUM(CASE WHEN status = 'Returned' THEN 1 ELSE 0 END) as returned_count
    FROM loans
    WHERE request_date BETWEEN ? AND ?
    GROUP BY full_name, email
    ORDER BY loan_count DESC
    LIMIT 10
";

$top_stmt = $db->prepare($top_borrowers_sql);
$top_stmt->execute([$start_datetime, $end_datetime]);
$top_borrowers = $top_stmt->fetchAll();

// ========== GET MOST BORROWED ASSETS ==========
$top_assets_sql = "
    SELECT 
        a.asset_code,
        a.type,
        a.brand,
        a.model,
        COUNT(*) as loan_count,
        SUM(CASE WHEN l.status = 'Approved' THEN 1 ELSE 0 END) as approved_count,
        SUM(CASE WHEN l.status = 'Returned' THEN 1 ELSE 0 END) as returned_count
    FROM assets a
    JOIN loans l ON a.asset_code = l.asset_code
    WHERE l.request_date BETWEEN ? AND ?
    GROUP BY a.asset_code, a.type, a.brand, a.model
    ORDER BY loan_count DESC
    LIMIT 10
";

$top_assets_stmt = $db->prepare($top_assets_sql);
$top_assets_stmt->execute([$start_datetime, $end_datetime]);
$top_assets = $top_assets_stmt->fetchAll();

// ========== GET LOAN TRENDS (Last 12 months) ==========
$trends_sql = "
    SELECT 
        DATE_FORMAT(request_date, '%Y-%m') as month,
        COUNT(*) as total_loans,
        SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved_loans,
        SUM(CASE WHEN status = 'Returned' THEN 1 ELSE 0 END) as returned_loans,
        SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected_loans
    FROM loans
    WHERE request_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(request_date, '%Y-%m')
    ORDER BY month ASC
";

$trends_stmt = $db->query($trends_sql);
$trends = $trends_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Peminjaman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --success-color: #4cc9f0;
            --warning-color: #f8961e;
            --danger-color: #f72585;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .sidebar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            min-height: 100vh;
            color: white;
            box-shadow: 3px 0 15px rgba(0,0,0,0.1);
            position: fixed;
            width: 250px;
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .nav-link:hover, .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
        }
        
        .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -250px;
            }
            .main-content {
                margin-left: 0;
            }
            .sidebar.active {
                margin-left: 0;
            }
        }
        
        .mobile-menu-btn {
            display: none;
        }
        
        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
                position: fixed;
                top: 15px;
                left: 15px;
                z-index: 1001;
                background: var(--primary-color);
                color: white;
                border: none;
                border-radius: 8px;
                padding: 8px 12px;
            }
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border: none;
            transition: transform 0.3s;
            cursor: pointer;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            margin: 10px 0 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .table-card {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .status-pending { 
            background-color: rgba(255, 193, 7, 0.15); 
            color: #856404;
            border: 1px solid #ffc107;
        }
        
        .status-approved { 
            background-color: rgba(40, 167, 69, 0.15); 
            color: #155724;
            border: 1px solid #28a745;
        }
        
        .status-rejected { 
            background-color: rgba(220, 53, 69, 0.15); 
            color: #721c24;
            border: 1px solid #dc3545;
        }
        
        .status-returned { 
            background-color: rgba(0, 123, 255, 0.15); 
            color: #004085;
            border: 1px solid #007bff;
        }
        
        .overdue-badge {
            background-color: rgba(220, 53, 69, 0.15);
            color: #dc3545;
            border: 1px solid #dc3545;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            height: 300px;
        }
        
        .top-list {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .top-list-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .top-list-item:last-child {
            border-bottom: none;
        }
        
        .loan-count {
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .export-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .date-display {
            background: #e9ecef;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <!-- Mobile Menu Button -->
    <button class="mobile-menu-btn" id="mobileMenuToggle">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4 class="mb-0">
                <i class="fas fa-chart-bar me-2"></i>
                IT Loan System
            </h4>
            <small class="text-white-50">Laporan & Analisis</small>
        </div>
        
        <nav class="nav flex-column mt-4">
            <a class="nav-link" href="admin_dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a class="nav-link" href="asset_management.php">
                <i class="fas fa-laptop"></i> Manage Assets
            </a>
            <!-- <a class="nav-link" href="loan_management.php">
                <i class="fas fa-exchange-alt"></i> Loan Management
            </a> -->
            <a class="nav-link active" href="reports.php">
                <i class="fas fa-chart-bar"></i> Reports
            </a>
            <hr class="text-white-50 mx-3 my-4">
            <a class="nav-link text-warning" href="admin_logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1">
                    <i class="fas fa-chart-line me-2"></i> Laporan Peminjaman
                </h2>
                <p class="text-muted mb-0">
                    <i class="fas fa-calendar-alt me-1"></i>
                    Periode: <?php echo date('d M Y', strtotime($start_date)); ?> - <?php echo date('d M Y', strtotime($end_date)); ?>
                </p>
            </div>
            <div class="d-flex align-items-center">
                <div class="user-avatar me-2">
                    <?php echo substr($_SESSION['admin_name'] ?? 'A', 0, 1); ?>
                </div>
                <div>
                    <small class="text-muted">Admin</small>
                    <div class="fw-bold"><?php echo $_SESSION['admin_name'] ?? 'Administrator'; ?></div>
                </div>
            </div>
        </div>
        
        <!-- Filter Form -->
        <div class="filter-card">
            <form method="GET" id="filterForm" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Dari Tanggal</label>
                    <input type="date" class="form-control" name="start_date" 
                           value="<?php echo htmlspecialchars($start_date); ?>" max="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" class="form-control" name="end_date" 
                           value="<?php echo htmlspecialchars($end_date); ?>" max="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status">
                        <option value="">Semua Status</option>
                        <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Approved" <?php echo $status_filter == 'Approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="Rejected" <?php echo $status_filter == 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="Returned" <?php echo $status_filter == 'Returned' ? 'selected' : ''; ?>>Returned</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Jenis Asset</label>
                    <select class="form-select" name="type">
                        <option value="">Semua Jenis</option>
                        <?php foreach($asset_types as $type): ?>
                            <option value="<?php echo htmlspecialchars($type['type']); ?>" 
                                <?php echo $type_filter == $type['type'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['type']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter me-1"></i> Terapkan Filter
                        </button>
                        <a href="reports.php" class="btn btn-outline-secondary">
                            <i class="fas fa-redo me-1"></i> Reset Filter
                        </a>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="stat-card text-center" onclick="filterStatus('')">
                    <div class="stat-icon mx-auto" style="background-color: rgba(67, 97, 238, 0.1); color: var(--primary-color);">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stat-number text-primary"><?php echo $stats['total_loans'] ?? 0; ?></div>
                    <div class="stat-label">Total Peminjaman</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="stat-card text-center" onclick="filterStatus('Approved')">
                    <div class="stat-icon mx-auto" style="background-color: rgba(40, 167, 69, 0.1); color: #28a745;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number text-success"><?php echo $stats['approved_count'] ?? 0; ?></div>
                    <div class="stat-label">Disetujui</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="stat-card text-center" onclick="filterStatus('Pending')">
                    <div class="stat-icon mx-auto" style="background-color: rgba(255, 193, 7, 0.1); color: #ffc107;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number text-warning"><?php echo $stats['pending_count'] ?? 0; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="stat-card text-center" onclick="filterStatus('Rejected')">
                    <div class="stat-icon mx-auto" style="background-color: rgba(220, 53, 69, 0.1); color: #dc3545;">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-number text-danger"><?php echo $stats['rejected_count'] ?? 0; ?></div>
                    <div class="stat-label">Ditolak</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="stat-card text-center" onclick="filterStatus('Returned')">
                    <div class="stat-icon mx-auto" style="background-color: rgba(0, 123, 255, 0.1); color: #007bff;">
                        <i class="fas fa-undo"></i>
                    </div>
                    <div class="stat-number text-info"><?php echo $stats['returned_count'] ?? 0; ?></div>
                    <div class="stat-label">Dikembalikan</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="stat-card text-center" onclick="showOverdueLoans()">
                    <div class="stat-icon mx-auto" style="background-color: rgba(220, 53, 69, 0.1); color: #dc3545;">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-number text-danger"><?php echo $stats['overdue_count'] ?? 0; ?></div>
                    <div class="stat-label">Terlambat</div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Left Column: Charts and Top Lists -->
            <div class="col-lg-4">
                <!-- Top Borrowers -->
                <div class="top-list">
                    <h5 class="mb-3">
                        <i class="fas fa-users me-2"></i> Top 10 Peminjam
                    </h5>
                    <?php if(empty($top_borrowers)): ?>
                        <div class="text-center text-muted py-3">
                            <i class="fas fa-user-slash fa-2x mb-2"></i>
                            <p>Tidak ada data peminjam</p>
                        </div>
                    <?php else: ?>
                        <?php foreach($top_borrowers as $index => $borrower): ?>
                            <div class="top-list-item">
                                <div>
                                    <div class="fw-bold"><?php echo htmlspecialchars($borrower['full_name']); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($borrower['email']); ?></small>
                                </div>
                                <div class="text-end">
                                    <div class="loan-count"><?php echo $borrower['loan_count']; ?>x</div>
                                    <small class="text-muted">
                                        <?php echo $borrower['approved_count']; ?> disetujui
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Most Borrowed Assets -->
                <div class="top-list">
                    <h5 class="mb-3">
                        <i class="fas fa-laptop me-2"></i> Top 10 Asset Paling Sering Dipinjam
                    </h5>
                    <?php if(empty($top_assets)): ?>
                        <div class="text-center text-muted py-3">
                            <i class="fas fa-box-open fa-2x mb-2"></i>
                            <p>Tidak ada data peminjaman</p>
                        </div>
                    <?php else: ?>
                        <?php foreach($top_assets as $index => $asset): ?>
                            <div class="top-list-item">
                                <div>
                                    <div class="fw-bold"><?php echo htmlspecialchars($asset['asset_code']); ?></div>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($asset['brand']); ?> 
                                        <?php echo htmlspecialchars($asset['model']); ?>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <div class="loan-count"><?php echo $asset['loan_count']; ?>x</div>
                                    <small class="text-muted">
                                        <?php echo $asset['returned_count']; ?> dikembalikan
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Right Column: Loan History Table -->
            <div class="col-lg-8">
                <div class="table-card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-history me-2"></i> History Peminjaman
                            <span class="badge bg-secondary ms-2"><?php echo count($loans); ?> transaksi</span>
                        </h5>
                        <div class="export-buttons">
                            <button class="btn btn-sm btn-success" onclick="exportToExcel()">
                                <i class="fas fa-file-excel me-1"></i> Excel
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="exportToPDF()">
                                <i class="fas fa-file-pdf me-1"></i> PDF
                            </button>
                            <button class="btn btn-sm btn-secondary" onclick="printReport()">
                                <i class="fas fa-print me-1"></i> Print
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table id="loansTable" class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Tanggal</th>
                                        <th>Peminjam</th>
                                        <th>Asset</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($loans as $loan): 
                                        $status_class = strtolower($loan['status']);
                                        $is_overdue = ($loan['status'] == 'Approved' && 
                                                     strtotime($loan['expected_return_date']) < time());
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-dark">#<?php echo $loan['id']; ?></span>
                                        </td>
                                        <td>
                                            <div><?php echo date('d M Y', strtotime($loan['request_date'])); ?></div>
                                            <small class="text-muted">
                                                <?php echo date('H:i', strtotime($loan['request_date'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars($loan['full_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($loan['email']); ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars($loan['asset_code']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($loan['asset_type']); ?></small>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $status_class; ?>">
                                                <i class="fas fa-circle" style="font-size: 8px;"></i>
                                                <?php echo $loan['status']; ?>
                                            </span>
                                            <?php if($is_overdue): ?>
                                                <br>
                                                <small class="text-danger">
                                                    <i class="fas fa-clock me-1"></i>
                                                    Terlambat
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" 
                                                    onclick="viewLoanDetails(<?php echo $loan['id']; ?>)">
                                                <i class="fas fa-eye"></i> Detail
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if(empty($loans)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <i class="fas fa-inbox fa-2x text-muted mb-3"></i>
                                            <p class="text-muted">Tidak ada data peminjaman dalam periode ini</p>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Summary -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="top-list">
                            <h5 class="mb-3">
                                <i class="fas fa-chart-pie me-2"></i> Ringkasan Status
                            </h5>
                            <div class="top-list-item">
                                <div class="text-success">Disetujui</div>
                                <div class="fw-bold"><?php echo $stats['approved_count'] ?? 0; ?> peminjaman</div>
                            </div>
                            <div class="top-list-item">
                                <div class="text-warning">Pending</div>
                                <div class="fw-bold"><?php echo $stats['pending_count'] ?? 0; ?> peminjaman</div>
                            </div>
                            <div class="top-list-item">
                                <div class="text-danger">Ditolak</div>
                                <div class="fw-bold"><?php echo $stats['rejected_count'] ?? 0; ?> peminjaman</div>
                            </div>
                            <div class="top-list-item">
                                <div class="text-info">Dikembalikan</div>
                                <div class="fw-bold"><?php echo $stats['returned_count'] ?? 0; ?> peminjaman</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="top-list">
                            <h5 class="mb-3">
                                <i class="fas fa-info-circle me-2"></i> Info Periode
                            </h5>
                            <div class="top-list-item">
                                <div>Tanggal Mulai</div>
                                <div class="fw-bold"><?php echo date('d M Y', strtotime($start_date)); ?></div>
                            </div>
                            <div class="top-list-item">
                                <div>Tanggal Akhir</div>
                                <div class="fw-bold"><?php echo date('d M Y', strtotime($end_date)); ?></div>
                            </div>
                            <div class="top-list-item">
                                <div>Total Peminjaman</div>
                                <div class="fw-bold text-primary"><?php echo $stats['total_loans'] ?? 0; ?> transaksi</div>
                            </div>
                            <div class="top-list-item">
                                <div>Peminjaman Aktif</div>
                                <div class="fw-bold text-success"><?php echo $stats['approved_count'] ?? 0; ?> aktif</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Loan Details Modal -->
    <div class="modal fade" id="loanDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-file-invoice me-2"></i> Detail Peminjaman
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="loanDetailsContent">
                    <!-- Content will be loaded via AJAX -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-primary" onclick="printLoanDetails()">
                        <i class="fas fa-print me-1"></i> Cetak
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script>
        // Mobile menu toggle
        document.getElementById('mobileMenuToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('mobileMenuToggle');
            
            if (window.innerWidth <= 768 && 
                !sidebar.contains(event.target) && 
                !toggleBtn.contains(event.target) &&
                sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        });
        
        // Initialize DataTable
        $(document).ready(function() {
            $('#loansTable').DataTable({
                pageLength: 25,
                order: [[1, 'desc']],
                language: {
                    search: "Cari peminjaman:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                    paginate: {
                        first: "Pertama",
                        last: "Terakhir",
                        next: "Berikutnya",
                        previous: "Sebelumnya"
                    }
                },
                dom: 'Bfrtip',
                buttons: [
                    {
                        extend: 'excel',
                        text: '<i class="fas fa-file-excel me-1"></i> Excel',
                        className: 'btn btn-success btn-sm',
                        title: 'Laporan Peminjaman'
                    },
                    {
                        extend: 'pdf',
                        text: '<i class="fas fa-file-pdf me-1"></i> PDF',
                        className: 'btn btn-danger btn-sm',
                        title: 'Laporan Peminjaman'
                    },
                    {
                        extend: 'print',
                        text: '<i class="fas fa-print me-1"></i> Print',
                        className: 'btn btn-secondary btn-sm',
                        title: 'Laporan Peminjaman'
                    }
                ]
            });
        });
        
        // Filter functions
        function filterStatus(status) {
            const url = new URL(window.location.href);
            url.searchParams.set('status', status);
            window.location.href = url.toString();
        }
        
        function showOverdueLoans() {
            const url = new URL(window.location.href);
            url.searchParams.set('status', 'Approved');
            window.location.href = url.toString();
        }
        
        // View loan details
        function viewLoanDetails(loanId) {
            // Show loading
            $('#loanDetailsContent').html(`
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-3">Memuat data...</p>
                </div>
            `);
            
            // Fetch loan details via AJAX
            $.ajax({
                url: 'get_loan_details.php',
                method: 'GET',
                data: { id: loanId },
                success: function(response) {
                    $('#loanDetailsContent').html(response);
                },
                error: function() {
                    $('#loanDetailsContent').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Gagal memuat data peminjaman. Silakan coba lagi.
                        </div>
                    `);
                }
            });
            
            const detailsModal = new bootstrap.Modal(document.getElementById('loanDetailsModal'));
            detailsModal.show();
        }
        
        // Export functions
        function exportToExcel() {
            const table = $('#loansTable').DataTable();
            const data = table.buttons.exportData();
            
            const ws = XLSX.utils.json_to_sheet(data.body);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Laporan Peminjaman');
            
            const filename = `Laporan_Peminjaman_${getCurrentDate()}.xlsx`;
            
            XLSX.writeFile(wb, filename);
        }
        
        function exportToPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            doc.setFontSize(16);
            doc.text('Laporan Peminjaman', 105, 15, { align: 'center' });
            
            doc.setFontSize(10);
            doc.text(
                `Periode: ${$('input[name="start_date"]').val()} s/d ${$('input[name="end_date"]').val()}`,
                105, 22, { align: 'center' }
            );
            
            doc.autoTable({
                html: '#loansTable',
                startY: 30,
                theme: 'grid',
                styles: { fontSize: 8 },
                headStyles: { fillColor: [67, 97, 238] }
            });
            
            const pageCount = doc.internal.getNumberOfPages();
            for(let i = 1; i <= pageCount; i++) {
                doc.setPage(i);
                doc.setFontSize(8);
                doc.text(
                    `Halaman ${i} dari ${pageCount} - Dicetak pada: ${new Date().toLocaleString()}`,
                    105, doc.internal.pageSize.height - 10,
                    { align: 'center' }
                );
            }
            
            doc.save(`Laporan_Peminjaman_${getCurrentDate()}.pdf`);
        }
        
        function printReport() {
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Laporan Peminjaman</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        h1 { color: #333; }
                        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #f5f5f5; }
                        .status { padding: 4px 8px; border-radius: 12px; font-size: 12px; }
                    </style>
                </head>
                <body>
                    <h1>Laporan Peminjaman</h1>
                    <p><strong>Periode:</strong> ${$('input[name="start_date"]').val()} s/d ${$('input[name="end_date"]').val()}</p>
                    <p><strong>Total Data:</strong> ${$('#loansTable tbody tr').length} transaksi</p>
                    ${document.getElementById('loansTable').outerHTML}
                    <script>
                        window.onload = function() { window.print(); window.close(); }
                    <\/script>
                </body>
                </html>
            `);
            printWindow.document.close();
        }
        
        function printLoanDetails() {
            const printContent = document.getElementById('loanDetailsContent').innerHTML;
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Detail Peminjaman</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        h3 { color: #333; }
                        .info-box { border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px; }
                    </style>
                </head>
                <body>
                    ${printContent}
                    <script>
                        window.onload = function() { window.print(); }
                    <\/script>
                </body>
                </html>
            `);
            printWindow.document.close();
        }
        
        // Helper function
        function getCurrentDate() {
            const now = new Date();
            return `${now.getFullYear()}-${(now.getMonth()+1).toString().padStart(2,'0')}-${now.getDate().toString().padStart(2,'0')}`;
        }
        
        // Auto-set max date for date inputs
        document.querySelectorAll('input[type="date"]').forEach(input => {
            if (!input.value) {
                if (input.name === 'start_date') {
                    input.value = new Date().toISOString().split('T')[0];
                }
                if (input.name === 'end_date') {
                    input.value = new Date().toISOString().split('T')[0];
                }
            }
        });
    </script>
</body>
</html>