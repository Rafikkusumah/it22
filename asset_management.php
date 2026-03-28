<?php
// asset_management.php - Versi lengkap dengan CRUD dan DELETE yang berfungsi
require_once 'config.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

$db = getDB();
$message = '';
$success = '';
$error = '';

// ========== HANDLE DELETE ACTION ==========
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    try {
        // Cek apakah asset ada
        $stmt = $db->prepare("SELECT asset_code FROM assets WHERE id = ?");
        $stmt->execute([$id]);
        $asset = $stmt->fetch();
        
        if ($asset) {
            $asset_code = $asset['asset_code'];
            
            // Cek apakah ada loan yang terkait dengan asset ini
            $stmt = $db->prepare("SELECT COUNT(*) as loan_count FROM loans WHERE asset_code = ?");
            $stmt->execute([$asset_code]);
            $result = $stmt->fetch();
            $loan_count = $result['loan_count'];
            
            if ($loan_count > 0) {
                // Jika ada loan terkait, tampilkan error
                $_SESSION['error'] = "Cannot delete asset '" . $asset_code . "' because it has " . $loan_count . " associated loan(s). Delete the loan(s) first.";
            } else {
                // Delete asset
                $stmt = $db->prepare("DELETE FROM assets WHERE id = ?");
                $stmt->execute([$id]);
                
                if ($stmt->rowCount() > 0) {
                    $_SESSION['message'] = "Asset '" . $asset_code . "' deleted successfully!";
                } else {
                    $_SESSION['error'] = "Failed to delete asset. Asset not found.";
                }
            }
        } else {
            $_SESSION['error'] = "Asset not found!";
        }
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error deleting asset: " . $e->getMessage();
    }
    
    // Redirect kembali ke halaman ini
    header('Location: asset_management.php');
    exit;
}

// ========== HANDLE ADD ASSET ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_asset'])) {
    // Hanya gunakan kolom yang ada di database
    $asset_code = trim($_POST['asset_code']);
    $type = $_POST['type'];
    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $processor = trim($_POST['processor'] ?? '');
    $ram = trim($_POST['ram'] ?? '');
    $storage = trim($_POST['storage'] ?? '');
    $status = $_POST['status'];
    
    // Handle date inputs - convert empty strings to NULL
    $purchase_date = !empty($_POST['purchase_date']) ? $_POST['purchase_date'] : null;
    $warranty_expiry = !empty($_POST['warranty_expiry']) ? $_POST['warranty_expiry'] : null;
    $location = trim($_POST['location'] ?? '');
    
    // Validasi
    if (empty($asset_code) || empty($type) || empty($status)) {
        $_SESSION['error'] = "Please fill in all required fields (Asset Code, Type, Status)";
    } else {
        try {
            // Check if asset code already exists
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM assets WHERE asset_code = ?");
            $stmt->execute([$asset_code]);
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                $_SESSION['error'] = "Asset Code '$asset_code' already exists!";
            } else {
                $stmt = $db->prepare("
                    INSERT INTO assets (
                        asset_code, type, brand, model, processor, ram, storage, 
                        status, purchase_date, warranty_expiry, location
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $asset_code, $type, $brand, $model, $processor, $ram, $storage,
                    $status, $purchase_date, $warranty_expiry, $location
                ]);
                
                $_SESSION['message'] = "Asset '$asset_code' added successfully!";
            }
            
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    }
    
    header('Location: asset_management.php');
    exit;
}

// ========== HANDLE EDIT ASSET ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_asset'])) {
    $id = intval($_POST['asset_id']);
    $asset_code = trim($_POST['asset_code']);
    $type = $_POST['type'];
    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $processor = trim($_POST['processor'] ?? '');
    $ram = trim($_POST['ram'] ?? '');
    $storage = trim($_POST['storage'] ?? '');
    $status = $_POST['status'];
    $purchase_date = !empty($_POST['purchase_date']) ? $_POST['purchase_date'] : null;
    $warranty_expiry = !empty($_POST['warranty_expiry']) ? $_POST['warranty_expiry'] : null;
    $location = trim($_POST['location'] ?? '');
    
    if (empty($asset_code) || empty($type) || empty($status)) {
        $_SESSION['error'] = "Please fill in all required fields (Asset Code, Type, Status)";
    } else {
        try {
            // Check if asset code already exists (excluding current asset)
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM assets WHERE asset_code = ? AND id != ?");
            $stmt->execute([$asset_code, $id]);
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                $_SESSION['error'] = "Asset Code '$asset_code' already exists!";
            } else {
                $stmt = $db->prepare("
                    UPDATE assets SET
                        asset_code = ?, type = ?, brand = ?, model = ?, 
                        processor = ?, ram = ?, storage = ?, status = ?, 
                        purchase_date = ?, warranty_expiry = ?, location = ?
                    WHERE id = ?
                ");
                
                $stmt->execute([
                    $asset_code, $type, $brand, $model, $processor, $ram, $storage,
                    $status, $purchase_date, $warranty_expiry, $location, $id
                ]);
                
                $_SESSION['message'] = "Asset '$asset_code' updated successfully!";
            }
            
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    }
    
    header('Location: asset_management.php');
    exit;
}

// ========== GET STATISTICS ==========
$stats_stmt = $db->query("
    SELECT 
        (SELECT COUNT(*) FROM assets WHERE status = 'Available') as available_count,
        (SELECT COUNT(*) FROM assets WHERE status = 'Loan') as loan_count,
        (SELECT COUNT(*) FROM assets WHERE status = 'Maintenance') as maintenance_count,
        (SELECT COUNT(*) FROM assets) as total_count,
        (SELECT COUNT(*) FROM assets WHERE warranty_expiry < CURDATE()) as expired_warranty,
        (SELECT COUNT(*) FROM assets WHERE warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)) as expiring_soon
");
$stats = $stats_stmt->fetch();

// ========== GET ALL ASSETS ==========
$sql = "SELECT * FROM assets ORDER BY asset_code";
$stmt = $db->query($sql);
$assets = $stmt->fetchAll();

// Get message and error from session
if (isset($_SESSION['message'])) {
    $success = $_SESSION['message'];
    unset($_SESSION['message']);
}

if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asset Management</title>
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
        
        .table-card {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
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
        
        .status-available { 
            background-color: rgba(76, 201, 240, 0.15); 
            color: #0c5460;
            border: 1px solid #4cc9f0;
        }
        
        .status-loan { 
            background-color: rgba(248, 150, 30, 0.15); 
            color: #856404;
            border: 1px solid #f8961e;
        }
        
        .status-maintenance { 
            background-color: rgba(247, 37, 133, 0.15); 
            color: #721c24;
            border: 1px solid #f72585;
        }
        
        .asset-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border-left: 4px solid var(--primary-color);
        }
        
        .asset-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .asset-code {
            font-weight: bold;
            color: var(--primary-color);
            font-size: 16px;
        }
        
        .asset-spec {
            font-size: 13px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .btn-action {
            padding: 6px 12px;
            font-size: 13px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-view {
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary-color);
            border: 1px solid rgba(67, 97, 238, 0.3);
        }
        
        .btn-view:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .filter-bar {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #dee2e6;
            padding: 10px 15px;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        .badge-count {
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            margin-left: 5px;
        }
        
        .warranty-badge {
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 10px;
            margin-top: 5px;
            display: inline-block;
        }
        
        .warranty-expired {
            background-color: #ffe6e6;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .warranty-soon {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .warranty-good {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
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
        
        .tab-content {
            padding: 20px 0;
        }
        
        .nav-tabs {
            border-bottom: 2px solid #e9ecef;
        }
        
        .nav-tabs .nav-link {
            border: none;
            color: #6c757d;
            font-weight: 500;
            padding: 10px 20px;
            border-radius: 8px 8px 0 0;
            margin-right: 5px;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            background-color: white;
            border-bottom: 3px solid var(--primary-color);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-state i {
            font-size: 64px;
            color: #dee2e6;
            margin-bottom: 20px;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box .form-control {
            padding-left: 45px;
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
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
            <a class="nav-link" href="admin_dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a class="nav-link active" href="asset_management.php">
                <i class="fas fa-laptop"></i> Manage Assets
            </a>
            <!-- <a class="nav-link" href="loan_management.php">
                <i class="fas fa-exchange-alt"></i> Loan Management
            </a> -->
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
                <h2 class="mb-1">Asset Management</h2>
                <p class="text-muted mb-0">
                    <i class="fas fa-box me-1"></i>
                    Manage and track all IT assets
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
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="stat-card text-center" onclick="filterAssets('all')">
                    <div class="stat-icon mx-auto" style="background-color: rgba(67, 97, 238, 0.1); color: var(--primary-color);">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <div class="stat-number text-primary"><?php echo $stats['total_count']; ?></div>
                    <div class="stat-label">Total Assets</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="stat-card text-center" onclick="filterAssets('available')">
                    <div class="stat-icon mx-auto" style="background-color: rgba(76, 201, 240, 0.1); color: var(--success-color);">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number text-success"><?php echo $stats['available_count']; ?></div>
                    <div class="stat-label">Available</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="stat-card text-center" onclick="filterAssets('loan')">
                    <div class="stat-icon mx-auto" style="background-color: rgba(248, 150, 30, 0.1); color: var(--warning-color);">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stat-number text-warning"><?php echo $stats['loan_count']; ?></div>
                    <div class="stat-label">On Loan</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="stat-card text-center" onclick="filterAssets('maintenance')">
                    <div class="stat-icon mx-auto" style="background-color: rgba(247, 37, 133, 0.1); color: var(--danger-color);">
                        <i class="fas fa-tools"></i>
                    </div>
                    <div class="stat-number text-danger"><?php echo $stats['maintenance_count']; ?></div>
                    <div class="stat-label">Maintenance</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="stat-card text-center" onclick="showExpiringWarranty()">
                    <div class="stat-icon mx-auto" style="background-color: rgba(255, 193, 7, 0.1); color: #ffc107;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number" style="color: #ffc107;"><?php echo $stats['expiring_soon']; ?></div>
                    <div class="stat-label">Warranty Soon</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6">
                <div class="stat-card text-center" onclick="showExpiredWarranty()">
                    <div class="stat-icon mx-auto" style="background-color: rgba(220, 53, 69, 0.1); color: #dc3545;">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-number text-danger"><?php echo $stats['expired_warranty']; ?></div>
                    <div class="stat-label">Warranty Expired</div>
                </div>
            </div>
        </div>
        
        <!-- Filter and Search Bar -->
        <div class="filter-bar">
            <div class="row g-3 align-items-center">
                <div class="col-md-4">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" class="form-control" id="searchInput" placeholder="Search assets...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="statusFilter">
                        <option value="">All Status</option>
                        <option value="Available">Available</option>
                        <option value="Loan">On Loan</option>
                        <option value="Maintenance">Maintenance</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="typeFilter">
                        <option value="">All Types</option>
                        <option value="Laptop">Laptop</option>
                        <option value="Desktop">Desktop</option>
                        <option value="Monitor">Monitor</option>
                        <option value="Printer">Printer</option>
                        <option value="Projector">Projector</option>
                        <option value="Tablet">Tablet</option>
                        <option value="Smartphone">Smartphone</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#addAssetModal">
                        <i class="fas fa-plus me-1"></i> Add Asset
                    </button>
                </div>
            </div>
        </div>
        
        <!-- View Toggle -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <button type="button" class="btn btn-outline-secondary btn-sm me-2" id="gridViewBtn">
                    <i class="fas fa-th-large"></i> Grid
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="tableViewBtn">
                    <i class="fas fa-list"></i> Table
                </button>
            </div>
            <div class="text-muted">
                Showing <span id="assetCount"><?php echo count($assets); ?></span> assets
            </div>
        </div>
        
        <!-- Grid View -->
        <div class="row" id="gridView">
            <?php foreach($assets as $asset): 
                // Determine warranty status
                $warranty_badge = '';
                if ($asset['warranty_expiry'] && $asset['warranty_expiry'] != '0000-00-00') {
                    $expiry_date = strtotime($asset['warranty_expiry']);
                    $today = time();
                    $days_left = floor(($expiry_date - $today) / (60 * 60 * 24));
                    
                    if ($days_left < 0) {
                        $warranty_badge = '<span class="warranty-badge warranty-expired">Expired</span>';
                    } elseif ($days_left <= 30) {
                        $warranty_badge = '<span class="warranty-badge warranty-soon">' . $days_left . ' days left</span>';
                    } else {
                        $warranty_badge = '<span class="warranty-badge warranty-good">Warranty</span>';
                    }
                }
                
                $status_class = strtolower($asset['status']);
            ?>
            <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12 asset-item" 
                 data-status="<?php echo $asset['status']; ?>"
                 data-type="<?php echo $asset['type']; ?>">
                <div class="asset-card">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <div class="asset-code"><?php echo htmlspecialchars($asset['asset_code']); ?></div>
                            <div class="text-muted small">ID: <?php echo $asset['id']; ?></div>
                        </div>
                        <span class="status-badge status-<?php echo $status_class; ?>">
                            <i class="fas fa-circle" style="font-size: 8px;"></i>
                            <?php echo $asset['status']; ?>
                        </span>
                    </div>
                    
                    <div class="mb-3">
                        <div class="fw-bold"><?php echo htmlspecialchars($asset['type']); ?></div>
                        <div class="text-muted">
                            <?php echo htmlspecialchars($asset['brand']); ?> 
                            <?php echo htmlspecialchars($asset['model']) ? ' - ' . htmlspecialchars($asset['model']) : ''; ?>
                        </div>
                    </div>
                    
                    <?php if($asset['processor'] || $asset['ram'] || $asset['storage']): ?>
                    <div class="mb-3">
                        <?php if($asset['processor']): ?>
                            <div class="asset-spec"><i class="fas fa-microchip me-1"></i> <?php echo htmlspecialchars($asset['processor']); ?></div>
                        <?php endif; ?>
                        <?php if($asset['ram']): ?>
                            <div class="asset-spec"><i class="fas fa-memory me-1"></i> <?php echo htmlspecialchars($asset['ram']); ?></div>
                        <?php endif; ?>
                        <?php if($asset['storage']): ?>
                            <div class="asset-spec"><i class="fas fa-hdd me-1"></i> <?php echo htmlspecialchars($asset['storage']); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-muted">
                                <i class="fas fa-map-marker-alt me-1"></i>
                                <?php echo htmlspecialchars($asset['location'] ?: 'No location'); ?>
                            </div>
                            <?php if($asset['purchase_date'] && $asset['purchase_date'] != '0000-00-00'): ?>
                                <div class="small text-muted">
                                    <i class="far fa-calendar-alt me-1"></i>
                                    <?php echo date('M Y', strtotime($asset['purchase_date'])); ?>
                                </div>
                            <?php endif; ?>
                            <?php echo $warranty_badge; ?>
                        </div>
                        <div class="action-buttons">
                            <button class="btn btn-sm btn-view" 
                                    onclick="viewAssetDetails(<?php echo $asset['id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-warning" 
                                    onclick="editAsset(
                                        <?php echo $asset['id']; ?>,
                                        '<?php echo addslashes($asset['asset_code']); ?>',
                                        '<?php echo addslashes($asset['type']); ?>',
                                        '<?php echo addslashes($asset['brand']); ?>',
                                        '<?php echo addslashes($asset['model']); ?>',
                                        '<?php echo addslashes($asset['processor']); ?>',
                                        '<?php echo addslashes($asset['ram']); ?>',
                                        '<?php echo addslashes($asset['storage']); ?>',
                                        '<?php echo addslashes($asset['status']); ?>',
                                        '<?php echo $asset['purchase_date']; ?>',
                                        '<?php echo $asset['warranty_expiry']; ?>',
                                        '<?php echo addslashes($asset['location']); ?>'
                                    )">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="asset_management.php?action=delete&id=<?php echo $asset['id']; ?>" 
                               class="btn btn-sm btn-danger"
                               onclick="return confirmDelete('<?php echo addslashes($asset['asset_code']); ?>')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if(empty($assets)): ?>
            <div class="col-12">
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h4 class="mt-3 mb-2">No Assets Found</h4>
                    <p class="text-muted mb-4">Add your first asset to get started</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAssetModal">
                        <i class="fas fa-plus me-2"></i> Add First Asset
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Table View (Hidden by default) -->
        <div class="table-card d-none" id="tableView">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="assetsTable" class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Asset Code</th>
                                <th>Type</th>
                                <th>Brand/Model</th>
                                <th>Specification</th>
                                <th>Status</th>
                                <th>Location</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($assets as $asset): 
                                $status_class = strtolower($asset['status']);
                            ?>
                            <tr class="asset-item" 
                                data-status="<?php echo $asset['status']; ?>"
                                data-type="<?php echo $asset['type']; ?>">
                                <td>
                                    <strong class="asset-code"><?php echo htmlspecialchars($asset['asset_code']); ?></strong>
                                    <div class="small text-muted">ID: <?php echo $asset['id']; ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($asset['type']); ?></td>
                                <td>
                                    <div><?php echo htmlspecialchars($asset['brand']); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($asset['model']); ?></small>
                                </td>
                                <td>
                                    <?php if($asset['processor']): ?>
                                        <div class="small"><i class="fas fa-microchip me-1"></i> <?php echo htmlspecialchars($asset['processor']); ?></div>
                                    <?php endif; ?>
                                    <?php if($asset['ram']): ?>
                                        <div class="small"><i class="fas fa-memory me-1"></i> <?php echo htmlspecialchars($asset['ram']); ?></div>
                                    <?php endif; ?>
                                    <?php if($asset['storage']): ?>
                                        <div class="small"><i class="fas fa-hdd me-1"></i> <?php echo htmlspecialchars($asset['storage']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $status_class; ?>">
                                        <i class="fas fa-circle" style="font-size: 8px;"></i>
                                        <?php echo $asset['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($asset['location'] ?: '-'); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-view" 
                                                onclick="viewAssetDetails(<?php echo $asset['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning" 
                                                onclick="editAsset(
                                                    <?php echo $asset['id']; ?>,
                                                    '<?php echo addslashes($asset['asset_code']); ?>',
                                                    '<?php echo addslashes($asset['type']); ?>',
                                                    '<?php echo addslashes($asset['brand']); ?>',
                                                    '<?php echo addslashes($asset['model']); ?>',
                                                    '<?php echo addslashes($asset['processor']); ?>',
                                                    '<?php echo addslashes($asset['ram']); ?>',
                                                    '<?php echo addslashes($asset['storage']); ?>',
                                                    '<?php echo addslashes($asset['status']); ?>',
                                                    '<?php echo $asset['purchase_date']; ?>',
                                                    '<?php echo $asset['warranty_expiry']; ?>',
                                                    '<?php echo addslashes($asset['location']); ?>'
                                                )">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="asset_management.php?action=delete&id=<?php echo $asset['id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirmDelete('<?php echo addslashes($asset['asset_code']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Asset Modal -->
    <div class="modal fade" id="addAssetModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="addAssetForm">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i> Add New Asset</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Asset Code *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                                    <input type="text" class="form-control" name="asset_code" required 
                                           pattern="[A-Za-z0-9-_.]+" title="Only letters, numbers, hyphens, dots and underscores"
                                           placeholder="e.g., IT-LAP-001">
                                </div>
                                <small class="form-text text-muted">Unique identifier for the asset</small>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Type *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-laptop"></i></span>
                                    <select class="form-select" name="type" required id="assetType">
                                        <option value="">Select Type</option>
                                        <option value="Laptop">Laptop</option>
                                        <option value="Desktop">Desktop</option>
                                        <option value="Monitor">Monitor</option>
                                        <option value="Printer">Printer</option>
                                        <option value="Projector">Projector</option>
                                        <option value="Tablet">Tablet</option>
                                        <option value="Smartphone">Smartphone</option>
                                        <option value="Server">Server</option>
                                        <option value="Router">Router/Switch</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Status *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-info-circle"></i></span>
                                    <select class="form-select" name="status" required>
                                        <option value="Available">Available</option>
                                        <option value="Loan">On Loan</option>
                                        <option value="Maintenance">Under Maintenance</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Location</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                                    <input type="text" class="form-control" name="location" placeholder="e.g., IT Department, Storage Room">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Brand</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-tag"></i></span>
                                    <input type="text" class="form-control" name="brand" placeholder="e.g., Dell, Lenovo, HP">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Model</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-cube"></i></span>
                                    <input type="text" class="form-control" name="model" placeholder="e.g., Latitude 5420, ThinkPad T14">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Processor</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-microchip"></i></span>
                                    <input type="text" class="form-control" name="processor" placeholder="e.g., Intel Core i5">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">RAM</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-memory"></i></span>
                                    <input type="text" class="form-control" name="ram" placeholder="e.g., 16GB DDR4">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Storage</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-hdd"></i></span>
                                    <input type="text" class="form-control" name="storage" placeholder="e.g., 512GB SSD">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Purchase Date</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="far fa-calendar-alt"></i></span>
                                    <input type="date" class="form-control" name="purchase_date">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Warranty Expiry</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-calendar-check"></i></span>
                                    <input type="date" class="form-control" name="warranty_expiry">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary" name="add_asset">
                            <i class="fas fa-check-circle me-1"></i> Add Asset
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Asset Modal -->
    <div class="modal fade" id="editAssetModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="editAssetForm">
                    <input type="hidden" id="edit_asset_id" name="asset_id">
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title"><i class="fas fa-edit me-2"></i> Edit Asset</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Asset Code *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                                    <input type="text" class="form-control" id="edit_asset_code" name="asset_code" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Type *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-laptop"></i></span>
                                    <select class="form-select" id="edit_type" name="type" required>
                                        <option value="">Select Type</option>
                                        <option value="Laptop">Laptop</option>
                                        <option value="Desktop">Desktop</option>
                                        <option value="Monitor">Monitor</option>
                                        <option value="Printer">Printer</option>
                                        <option value="Projector">Projector</option>
                                        <option value="Tablet">Tablet</option>
                                        <option value="Smartphone">Smartphone</option>
                                        <option value="Server">Server</option>
                                        <option value="Router">Router/Switch</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Status *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-info-circle"></i></span>
                                    <select class="form-select" id="edit_status" name="status" required>
                                        <option value="Available">Available</option>
                                        <option value="Loan">On Loan</option>
                                        <option value="Maintenance">Under Maintenance</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Location</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                                    <input type="text" class="form-control" id="edit_location" name="location">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Brand</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-tag"></i></span>
                                    <input type="text" class="form-control" id="edit_brand" name="brand">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Model</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-cube"></i></span>
                                    <input type="text" class="form-control" id="edit_model" name="model">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Processor</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-microchip"></i></span>
                                    <input type="text" class="form-control" id="edit_processor" name="processor">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">RAM</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-memory"></i></span>
                                    <input type="text" class="form-control" id="edit_ram" name="ram">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Storage</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-hdd"></i></span>
                                    <input type="text" class="form-control" id="edit_storage" name="storage">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Purchase Date</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="far fa-calendar-alt"></i></span>
                                    <input type="date" class="form-control" id="edit_purchase_date" name="purchase_date">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Warranty Expiry</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-calendar-check"></i></span>
                                    <input type="date" class="form-control" id="edit_warranty_expiry" name="warranty_expiry">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-warning" name="edit_asset">
                            <i class="fas fa-check-circle me-1"></i> Update Asset
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Asset Details Modal -->
    <div class="modal fade" id="viewAssetModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-info-circle me-2"></i> Asset Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="assetDetailsContent">
                    <!-- Content will be loaded via JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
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
        
        // View toggle functionality
        const gridViewBtn = document.getElementById('gridViewBtn');
        const tableViewBtn = document.getElementById('tableViewBtn');
        const gridView = document.getElementById('gridView');
        const tableView = document.getElementById('tableView');
        
        gridViewBtn.addEventListener('click', function() {
            gridView.classList.remove('d-none');
            tableView.classList.add('d-none');
            gridViewBtn.classList.remove('btn-outline-secondary');
            gridViewBtn.classList.add('btn-primary');
            tableViewBtn.classList.remove('btn-primary');
            tableViewBtn.classList.add('btn-outline-secondary');
        });
        
        tableViewBtn.addEventListener('click', function() {
            gridView.classList.add('d-none');
            tableView.classList.remove('d-none');
            tableViewBtn.classList.remove('btn-outline-secondary');
            tableViewBtn.classList.add('btn-primary');
            gridViewBtn.classList.remove('btn-primary');
            gridViewBtn.classList.add('btn-outline-secondary');
            
            // Initialize DataTable if not already initialized
            if (!$.fn.DataTable.isDataTable('#assetsTable')) {
                $('#assetsTable').DataTable({
                    pageLength: 25,
                    order: [[0, 'asc']],
                    language: {
                        search: "Search assets:",
                        lengthMenu: "Show _MENU_ assets per page",
                        info: "Showing _START_ to _END_ of _TOTAL_ assets",
                        paginate: {
                            first: "First",
                            last: "Last",
                            next: "Next",
                            previous: "Previous"
                        }
                    }
                });
            }
        });
        
        // Initialize DataTable for table view
        $(document).ready(function() {
            $('#assetsTable').DataTable({
                pageLength: 25,
                order: [[0, 'asc']],
                language: {
                    search: "Search assets:",
                    lengthMenu: "Show _MENU_ assets per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ assets",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                }
            });
        });
        
        // Filter functionality
        function filterAssets(status) {
            const statusFilter = document.getElementById('statusFilter');
            if (statusFilter) {
                statusFilter.value = status === 'all' ? '' : status;
                filterAndSearch();
            }
        }
        
        function showExpiringWarranty() {
            // This would require server-side implementation
            // For now, we'll just show a message
            alert('Showing assets with warranty expiring within 30 days');
        }
        
        function showExpiredWarranty() {
            alert('Showing assets with expired warranty');
        }
        
        // Filter and search functionality
        const searchInput = document.getElementById('searchInput');
        const statusFilter = document.getElementById('statusFilter');
        const typeFilter = document.getElementById('typeFilter');
        const assetItems = document.querySelectorAll('.asset-item');
        
        function filterAndSearch() {
            const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
            const selectedStatus = statusFilter ? statusFilter.value : '';
            const selectedType = typeFilter ? typeFilter.value : '';
            
            let visibleCount = 0;
            
            assetItems.forEach(item => {
                const assetCode = item.querySelector('.asset-code')?.textContent.toLowerCase() || '';
                const assetStatus = item.dataset.status || '';
                const assetType = item.dataset.type || '';
                
                const matchesSearch = assetCode.includes(searchTerm) || 
                                    item.textContent.toLowerCase().includes(searchTerm);
                const matchesStatus = !selectedStatus || assetStatus === selectedStatus;
                const matchesType = !selectedType || assetType === selectedType;
                
                if (matchesSearch && matchesStatus && matchesType) {
                    item.style.display = '';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });
            
            // Update asset count
            const assetCountElement = document.getElementById('assetCount');
            if (assetCountElement) {
                assetCountElement.textContent = visibleCount;
            }
        }
        
        // Add event listeners for filtering
        if (searchInput) {
            searchInput.addEventListener('input', filterAndSearch);
        }
        if (statusFilter) {
            statusFilter.addEventListener('change', filterAndSearch);
        }
        if (typeFilter) {
            typeFilter.addEventListener('change', filterAndSearch);
        }
        
        // Function to populate edit modal
        function editAsset(id, asset_code, type, brand, model, processor, ram, storage, 
                          status, purchase_date, warranty_expiry, location) {
            $('#edit_asset_id').val(id);
            $('#edit_asset_code').val(asset_code);
            $('#edit_type').val(type);
            $('#edit_brand').val(brand);
            $('#edit_model').val(model);
            $('#edit_processor').val(processor);
            $('#edit_ram').val(ram);
            $('#edit_storage').val(storage);
            $('#edit_status').val(status);
            $('#edit_location').val(location);
            
            // Handle empty dates
            $('#edit_purchase_date').val(purchase_date === '0000-00-00' || !purchase_date ? '' : purchase_date);
            $('#edit_warranty_expiry').val(warranty_expiry === '0000-00-00' || !warranty_expiry ? '' : warranty_expiry);
            
            // Show modal
            const editModal = new bootstrap.Modal(document.getElementById('editAssetModal'));
            editModal.show();
        }
        
        // Function to view asset details
        function viewAssetDetails(assetId) {
            // In a real implementation, you would fetch this data via AJAX
            // For now, we'll show a placeholder
            const content = `
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Asset details would be loaded here via AJAX.
                        </div>
                        <p>This would show complete asset information including:</p>
                        <ul>
                            <li>Complete specifications</li>
                            <li>Loan history</li>
                            <li>Maintenance records</li>
                            <li>Warranty information</li>
                            <li>Purchase details</li>
                        </ul>
                    </div>
                </div>
            `;
            
            document.getElementById('assetDetailsContent').innerHTML = content;
            const viewModal = new bootstrap.Modal(document.getElementById('viewAssetModal'));
            viewModal.show();
        }
        
        // Confirm delete function
        function confirmDelete(assetCode) {
            return confirm(`Are you sure you want to delete asset:\n\n"${assetCode}"\n\nThis action cannot be undone!`);
        }
        
        // Form validation
        document.getElementById('addAssetForm')?.addEventListener('submit', function(e) {
            const assetCode = this.querySelector('input[name="asset_code"]').value;
            const type = this.querySelector('select[name="type"]').value;
            const status = this.querySelector('select[name="status"]').value;
            
            if (!assetCode || !type || !status) {
                e.preventDefault();
                alert('Please fill in all required fields (marked with *)');
                return false;
            }
        });
        
        document.getElementById('editAssetForm')?.addEventListener('submit', function(e) {
            const assetCode = document.getElementById('edit_asset_code').value;
            const type = document.getElementById('edit_type').value;
            const status = document.getElementById('edit_status').value;
            
            if (!assetCode || !type || !status) {
                e.preventDefault();
                alert('Please fill in all required fields (marked with *)');
                return false;
            }
        });
        
        // Auto-generate asset code suggestion
        const assetTypeSelect = document.getElementById('assetType');
        if (assetTypeSelect) {
            assetTypeSelect.addEventListener('change', function() {
                const type = this.value;
                const assetCodeInput = document.querySelector('input[name="asset_code"]');
                
                if (type && assetCodeInput && !assetCodeInput.value) {
                    const prefixMap = {
                        'Laptop': 'LAP',
                        'Desktop': 'PC',
                        'Monitor': 'MON',
                        'Printer': 'PRT',
                        'Projector': 'PRO',
                        'Tablet': 'TAB',
                        'Smartphone': 'PHN',
                        'Server': 'SRV',
                        'Router': 'NET',
                        'Other': 'AST'
                    };
                    
                    const prefix = prefixMap[type] || 'IT';
                    const randomNum = Math.floor(Math.random() * 1000) + 1;
                    const suggestedCode = 'IT-' + prefix + '-' + randomNum.toString().padStart(3, '0');
                    
                    assetCodeInput.value = suggestedCode;
                }
            });
        }
        
        // Set today's date as default for date inputs
        // const today = new Date().toISOString().split('T')[0];
        // document.querySelectorAll('input[type="date"]').forEach(input => {
        //     input.setAttribute('max', today);
        // });
        
        // Auto-hide success message after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>