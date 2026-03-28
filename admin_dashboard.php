<?php
// admin_dashboard.php
require_once 'config.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

$db = getDB();

// Handle loan approval/rejection
if (isset($_GET['action']) && isset($_GET['loan_id'])) {
    $loan_id = $_GET['loan_id'];
    $action = $_GET['action'];
    
    if ($action == 'approve') {
        $stmt = $db->prepare("
            UPDATE loans SET status = 'Approved', 
            approved_by = ?, approved_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$_SESSION['admin_id'], $loan_id]);
        
        // Update asset status
        $stmt = $db->prepare("
            UPDATE assets a 
            JOIN loans l ON a.asset_code = l.asset_code 
            SET a.status = 'Loan' 
            WHERE l.id = ?
        ");
        $stmt->execute([$loan_id]);
        
        $_SESSION['message'] = "Loan approved successfully!";
        
    } elseif ($action == 'reject') {
        $stmt = $db->prepare("
            UPDATE loans SET status = 'Rejected', 
            approved_by = ?, approved_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$_SESSION['admin_id'], $loan_id]);
        
        // Reset asset status to Available
        $stmt = $db->prepare("
            UPDATE assets a 
            JOIN loans l ON a.asset_code = l.asset_code 
            SET a.status = 'Available', a.current_user = NULL 
            WHERE l.id = ?
        ");
        $stmt->execute([$loan_id]);
        
        $_SESSION['message'] = "Loan rejected!";
        
    } elseif ($action == 'return') {
        $stmt = $db->prepare("
            UPDATE loans SET status = 'Returned', 
            actual_return_date = CURDATE() 
            WHERE id = ?
        ");
        $stmt->execute([$loan_id]);
        
        // Reset asset status
        $stmt = $db->prepare("
            UPDATE assets a 
            JOIN loans l ON a.asset_code = l.asset_code 
            SET a.status = 'Available', a.current_user = NULL 
            WHERE l.id = ?
        ");
        $stmt->execute([$loan_id]);
        
        $_SESSION['message'] = "Asset returned successfully!";
    }
    
    header('Location: admin_dashboard.php');
    exit;
}

// Get statistics
$stats_stmt = $db->query("
    SELECT 
        (SELECT COUNT(*) FROM loans WHERE status = 'Pending') as pending_count,
        (SELECT COUNT(*) FROM loans WHERE status = 'Approved') as active_count,
        (SELECT COUNT(*) FROM loans WHERE status = 'Approved' AND expected_return_date < CURDATE()) as overdue_count,
        (SELECT COUNT(*) FROM assets WHERE status = 'Available') as available_assets,
        (SELECT COUNT(*) FROM assets) as total_assets
");
$stats = $stats_stmt->fetch();

// Get pending loans
$stmt = $db->prepare("
    SELECT l.*, a.type, a.processor 
    FROM loans l 
    JOIN assets a ON l.asset_code = a.asset_code 
    WHERE l.status = 'Pending' 
    ORDER BY l.request_date DESC
");
$stmt->execute();
$pending_loans = $stmt->fetchAll();

// Get active loans
$stmt = $db->prepare("
    SELECT l.*, a.type, a.processor 
    FROM loans l 
    JOIN assets a ON l.asset_code = a.asset_code 
    WHERE l.status = 'Approved' 
    ORDER BY l.expected_return_date ASC
");
$stmt->execute();
$active_loans = $stmt->fetchAll();

// Get overdue loans
$stmt = $db->prepare("
    SELECT l.*, a.type, a.processor 
    FROM loans l 
    JOIN assets a ON l.asset_code = a.asset_code 
    WHERE l.status = 'Approved' 
    AND l.expected_return_date < CURDATE()
    ORDER BY l.expected_return_date ASC
");
$stmt->execute();
$overdue_loans = $stmt->fetchAll();

// Get service tracking statistics
$service_stats_stmt = $db->query("
    SELECT 
        (SELECT COUNT(*) FROM service_tickets) as total_service_tickets,
        (SELECT COUNT(*) FROM service_tickets WHERE status = 'Closed') as closed_service_tickets,
        (SELECT COUNT(*) FROM service_tickets WHERE status != 'Closed') as active_service_tickets
");
$service_stats = $service_stats_stmt->fetch();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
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
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border: none;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .card-header {
            background: white !important;
            border-bottom: 2px solid #e9ecef;
            padding: 20px;
            border-radius: 15px 15px 0 0 !important;
        }
        
        .table-card {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .table-responsive {
            border-radius: 0 0 15px 15px;
        }
        
        .btn-action {
            padding: 5px 10px;
            font-size: 12px;
            border-radius: 6px;
            margin: 2px;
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
            .table td, .table th {
                padding: 8px 5px;
                font-size: 13px;
            }
            .btn-action {
                padding: 3px 6px;
                font-size: 11px;
            }
            .stat-card {
                padding: 15px;
                margin-bottom: 10px;
            }
            .stat-number {
                font-size: 24px;
            }
        }
        
        .badge-overdue {
            background-color: var(--danger-color);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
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
                <i class="fas fa-laptop-code me-2"></i>
                IT Loan System
            </h4>
            <small class="text-white-50">Administrator Panel</small>
        </div>
        
        <nav class="nav flex-column mt-4">
            <a class="nav-link active" href="admin_dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a class="nav-link" href="asset_management.php">
                <i class="fas fa-laptop"></i> Manage Assets
            </a>
            <!-- <a class="nav-link" href="loan_management.php">
                <i class="fas fa-exchange-alt"></i> Loan Management
            </a> -->
            <a class="nav-link" href="service_management.php">
                <i class="fas fa-tools"></i> Service Track
            </a>
            <a class="nav-link" href="service_report.php">
                <i class="fas fa-chart-pie"></i> Service Report
            </a>
            <a class="nav-link" href="reports.php">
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
                <h2 class="mb-1">Dashboard</h2>
                <p class="text-muted mb-0">
                    <i class="fas fa-calendar-alt me-1"></i>
                    <?php echo date('l, F j, Y'); ?>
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
        
        <?php if(isset($_SESSION['message'])): ?>
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(67, 97, 238, 0.1); color: var(--primary-color);">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number text-primary"><?php echo $stats['pending_count']; ?></div>
                    <div class="stat-label">Pending Requests</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(76, 201, 240, 0.1); color: var(--success-color);">
                        <i class="fas fa-laptop"></i>
                    </div>
                    <div class="stat-number text-info"><?php echo $stats['active_count']; ?></div>
                    <div class="stat-label">Active Loans</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(248, 150, 30, 0.1); color: var(--warning-color);">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-number text-warning"><?php echo $stats['overdue_count']; ?></div>
                    <div class="stat-label">Overdue</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(76, 201, 240, 0.1); color: var(--success-color);">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-number text-success">
                        <?php echo $stats['available_assets']; ?>/<?php echo $stats['total_assets']; ?>
                    </div>
                    <div class="stat-label">Available Assets</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(248, 150, 30, 0.1); color: var(--warning-color);">
                        <i class="fas fa-tools"></i>
                    </div>
                    <div class="stat-number text-warning"><?php echo $service_stats['active_service_tickets'] ?? 0; ?></div>
                    <div class="stat-label">Active Service Tickets</div>
                </div>
            </div>
        </div>
        
        <!-- Pending Loans -->
        <div class="card table-card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-clock text-warning me-2"></i>
                    Pending Loan Requests
                    <span class="badge bg-warning ms-2"><?php echo count($pending_loans); ?></span>
                </h5>
                <button class="btn btn-sm btn-outline-primary" onclick="exportTable('pendingTable')">
                    <i class="fas fa-download me-1"></i> Export
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="pendingTable">
                    <thead class="table-light">
                        <tr>
                            <th width="80">Loan ID</th>
                            <th>Asset</th>
                            <th>Borrower</th>
                            <th>Expected Return</th>
                            <th>Request Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pending_loans as $loan): ?>
                        <tr>
                            <td>
                                <span class="badge bg-secondary">#<?php echo $loan['id']; ?></span>
                            </td>
                            <td>
                                <div class="fw-bold"><?php echo htmlspecialchars($loan['asset_code']); ?></div>se
                                <small class="text-muted"><?php echo htmlspecialchars($loan['type']); ?></small>
                            </td>
                            <td>
                                <div class="fw-bold"><?php echo htmlspecialchars($loan['full_name']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($loan['email']); ?></small>
                            </td>
                            <td>
                                <i class="far fa-calendar-alt me-1 text-primary"></i>
                                <?php echo date('M j, Y', strtotime($loan['expected_return_date'])); ?>
                            </td>
                            <td>
                                <small><?php echo date('Y-m-d H:i', strtotime($loan['request_date'])); ?></small>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="admin_dashboard.php?action=approve&loan_id=<?php echo $loan['id']; ?>" 
                                       class="btn btn-success btn-action" title="Approve">
                                        <i class="fas fa-check"></i>
                                    </a>
                                    <a href="admin_dashboard.php?action=reject&loan_id=<?php echo $loan['id']; ?>" 
                                       class="btn btn-danger btn-action" title="Reject">
                                        <i class="fas fa-times"></i>
                                    </a>
                                    <button class="btn btn-info btn-action" data-bs-toggle="modal" 
                                            data-bs-target="#noteModal<?php echo $loan['id']; ?>" title="View Note">
                                        <i class="fas fa-sticky-note"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <!-- Note Modal -->
                        <div class="modal fade" id="noteModal<?php echo $loan['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">
                                            <i class="fas fa-sticky-note me-2"></i>
                                            Loan Note #<?php echo $loan['id']; ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="alert alert-light">
                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($loan['note'] ?: 'No note provided')); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if(empty($pending_loans)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <i class="fas fa-inbox fa-2x text-muted mb-3"></i>
                                <p class="text-muted">No pending loan requests</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="row">
            <!-- Overdue Loans -->
            <div class="col-lg-6 mb-4">
                <div class="card table-card h-100">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-exclamation-triangle text-danger me-2"></i>
                            Overdue Loans
                            <span class="badge bg-danger ms-2"><?php echo count($overdue_loans); ?></span>
                        </h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Asset</th>
                                    <th>Borrower</th>
                                    <th>Days Overdue</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($overdue_loans as $loan): 
                                    $days_overdue = floor((time() - strtotime($loan['expected_return_date'])) / (60*60*24));
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($loan['asset_code']); ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($loan['full_name']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($loan['email']); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge badge-overdue"><?php echo $days_overdue; ?> days</span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <button class="btn btn-info btn-action" title="Lihat Detail"
                                                    onclick="viewLoanDetails(<?php echo $loan['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <a href="send_notification.php?loan_id=<?php echo $loan['id']; ?>" 
                                               class="btn btn-warning btn-action" title="Kirim Email Reminder">
                                                <i class="fas fa-envelope"></i>
                                            </a>
                                            <a href="send_wa_notification.php?loan_id=<?php echo $loan['id']; ?>" 
                                               class="btn btn-success btn-action" title="Kirim WhatsApp Reminder" target="_blank">
                                                <i class="fab fa-whatsapp"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if(empty($overdue_loans)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4">
                                        <i class="fas fa-check-circle fa-2x text-success mb-3"></i>
                                        <p class="text-muted mb-0">No overdue loans</p>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Active Loans -->
            <div class="col-lg-6 mb-4">
                <div class="card table-card h-100">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-laptop text-primary me-2"></i>
                            Active Loans
                            <span class="badge bg-primary ms-2"><?php echo count($active_loans); ?></span>
                        </h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Asset</th>
                                    <th>Borrower</th>
                                    <th>Return Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($active_loans as $loan): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($loan['asset_code']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($loan['processor']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($loan['full_name']); ?></td>
                                    <td>
                                        <i class="far fa-calendar-alt me-1 text-primary"></i>
                                        <?php echo date('M j, Y', strtotime($loan['expected_return_date'])); ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <button class="btn btn-info btn-action" title="Lihat Detail"
                                                    onclick="viewLoanDetails(<?php echo $loan['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <a href="admin_dashboard.php?action=return&loan_id=<?php echo $loan['id']; ?>" 
                                               class="btn btn-success btn-action" title="Tandai Dikembalikan"
                                               onclick="return confirm('Apakah Anda yakin ingin menandai asset ini sebagai dikembalikan?')">
                                                <i class="fas fa-undo"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if(empty($active_loans)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4">
                                        <i class="fas fa-laptop fa-2x text-muted mb-3"></i>
                                        <p class="text-muted mb-0">No active loans</p>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <h6 class="mb-3">
                            <i class="fas fa-chart-line me-2"></i> Quick Stats
                        </h6>
                        <div class="row text-center">
                            <div class="col-md-3 col-6 mb-3">
                                <div class="border rounded p-3">
                                    <div class="text-primary fw-bold fs-4"><?php echo $stats['total_assets']; ?></div>
                                    <small class="text-muted">Total Assets</small>
                                </div>
                            </div>
                            <div class="col-md-3 col-6 mb-3">
                                <div class="border rounded p-3">
                                    <div class="text-success fw-bold fs-4"><?php echo $stats['available_assets']; ?></div>
                                    <small class="text-muted">Available Now</small>
                                </div>
                            </div>
                            <div class="col-md-3 col-6 mb-3">
                                <div class="border rounded p-3">
                                    <div class="text-warning fw-bold fs-4">
                                        <?php echo count($pending_loans) + count($active_loans); ?>
                                    </div>
                                    <small class="text-muted">Total Loans</small>
                                </div>
                            </div>
                            <div class="col-md-3 col-6 mb-3">
                                <div class="border rounded p-3">
                                    <div class="text-danger fw-bold fs-4"><?php echo count($overdue_loans); ?></div>
                                    <small class="text-muted">Require Attention</small>
                                </div>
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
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
        
        // Initialize DataTables
        $(document).ready(function() {
            $('#pendingTable').DataTable({
                pageLength: 10,
                responsive: true,
                language: {
                    search: "Search loans:",
                    lengthMenu: "Show _MENU_ entries"
                }
            });
        });
        
        // View loan details - same as reports.php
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
        
        // Print loan details
        function printLoanDetails() {
            const printContent = document.getElementById('loanDetailsContent').innerHTML;
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Detail Peminjaman</title>
                    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
                    <style>
                        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 20px; }
                        h3 { color: #333; }
                        .info-box { border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px; }
                        .status-badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
                        .status-pending { background-color: rgba(255, 193, 7, 0.15); color: #856404; border: 1px solid #ffc107; }
                        .status-approved { background-color: rgba(40, 167, 69, 0.15); color: #155724; border: 1px solid #28a745; }
                        .status-rejected { background-color: rgba(220, 53, 69, 0.15); color: #721c24; border: 1px solid #dc3545; }
                        .status-returned { background-color: rgba(0, 123, 255, 0.15); color: #004085; border: 1px solid #007bff; }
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
        
        // Export table function
        function exportTable(tableId) {
            let table = document.getElementById(tableId);
            let html = table.outerHTML;
            let blob = new Blob([html], {type: 'application/vnd.ms-excel'});
            let url = URL.createObjectURL(blob);
            let a = document.createElement('a');
            a.href = url;
            a.download = 'loans-report.xls';
            a.click();
        }
        
        // Auto-hide success message after 5 seconds
        setTimeout(function() {
            let alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                let bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>