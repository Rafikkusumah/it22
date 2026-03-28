<?php
// index.php
require_once 'config.php';

// Get available assets
$db = getDB();

// Get filter values from GET request
$filter_type = $_GET['type'] ?? '';
$filter_brand = $_GET['brand'] ?? '';
$filter_location = $_GET['location'] ?? '';

// Build query with filters
$sql = "SELECT * FROM assets WHERE status = 'Available'";
$params = [];

if ($filter_type) {
    $sql .= " AND type = ?";
    $params[] = $filter_type;
}

if ($filter_brand) {
    $sql .= " AND brand = ?";
    $params[] = $filter_brand;
}

if ($filter_location) {
    $sql .= " AND location = ?";
    $params[] = $filter_location;
}

$sql .= " ORDER BY type, asset_code";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$assets = $stmt->fetchAll();

// Get unique values for filters
$types = $db->query("SELECT DISTINCT type FROM assets WHERE status = 'Available' ORDER BY type")->fetchAll(PDO::FETCH_COLUMN);
$brands = $db->query("SELECT DISTINCT brand FROM assets WHERE status = 'Available' AND brand IS NOT NULL AND brand != '' ORDER BY brand")->fetchAll(PDO::FETCH_COLUMN);
$locations = $db->query("SELECT DISTINCT location FROM assets WHERE status = 'Available' AND location IS NOT NULL AND location != '' ORDER BY location")->fetchAll(PDO::FETCH_COLUMN);

// Check for success message
$success_message = '';
if (isset($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}

// Check for error message
$error_message = '';
if (isset($_SESSION['error'])) {
    $error_message = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IT Asset Loan System - Available Assets</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.3.0/css/responsive.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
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
            --hover-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: #f5f7fb;
            color: #333;
            padding-top: 0;
            overflow-x: hidden;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 0.8rem 0;
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.3rem;
        }
        
        .navbar-brand i {
            margin-right: 8px;
        }
        
        .nav-link {
            font-weight: 500;
            padding: 0.5rem 1rem !important;
            border-radius: 6px;
            margin: 0 2px;
            transition: var(--transition);
            font-size: 0.9rem;
        }
        
        .nav-link:hover, .nav-link.active {
            background-color: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }
        
        .btn-login {
            background: linear-gradient(to right, #f9c74f, #f8961e);
            border: none;
            color: #fff;
            font-weight: 600;
            padding: 0.4rem 1.2rem;
            border-radius: 8px;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(248, 150, 30, 0.3);
            font-size: 0.9rem;
        }
        
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(248, 150, 30, 0.4);
            color: #fff;
        }
        
        .hero-section {
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.05) 0%, rgba(58, 12, 163, 0.05) 100%);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%234361ee' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            z-index: 0;
        }
        
        .hero-content {
            position: relative;
            z-index: 1;
        }
        
        .stats-card {
            background: white;
            border-radius: 16px;
            padding: 1.2rem;
            text-align: center;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            height: 100%;
            border: 1px solid rgba(0, 0, 0, 0.05);
            margin-bottom: 1rem;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }
        
        .stats-card.primary {
            border-top: 4px solid var(--primary-color);
        }
        
        .stats-card.success {
            border-top: 4px solid var(--success-color);
        }
        
        .stats-card.warning {
            border-top: 4px solid var(--warning-color);
        }
        
        .stats-card i {
            font-size: 2rem;
            margin-bottom: 0.8rem;
        }
        
        .stats-card h3 {
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-size: 1.5rem;
        }
        
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            margin-bottom: 1.5rem;
            overflow: hidden;
            transition: var(--transition);
        }
        
        .card:hover {
            box-shadow: var(--hover-shadow);
        }
        
        .card-header {
            background: white;
            border-bottom: 1px solid rgba(0, 0, 0, 0.08);
            padding: 1.25rem 1.5rem;
            font-weight: 600;
        }
        
        .card-header h5 {
            margin: 0;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .table-responsive {
            border-radius: 12px;
            overflow: hidden;
        }
        
        #assetsTable_wrapper {
            padding: 0;
        }
        
        #assetsTable {
            margin: 0 !important;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        #assetsTable thead th {
            background-color: rgba(67, 97, 238, 0.05);
            border-bottom: 2px solid rgba(67, 97, 238, 0.1);
            padding: 0.8rem;
            font-weight: 600;
            color: var(--dark-color);
            font-size: 0.9rem;
        }
        
        #assetsTable tbody td {
            padding: 0.8rem;
            vertical-align: middle;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        #assetsTable tbody tr {
            transition: var(--transition);
        }
        
        #assetsTable tbody tr:hover {
            background-color: rgba(67, 97, 238, 0.03);
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.4rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-available {
            background-color: rgba(46, 204, 113, 0.15);
            color: #27ae60;
        }
        
        .btn-primary {
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 8px;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            transition: var(--transition);
            font-size: 0.9rem;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
        }
        
        .btn-outline-primary {
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .btn-sm {
            padding: 0.35rem 0.8rem;
            font-size: 0.8rem;
        }
        
        footer {
            background: linear-gradient(135deg, #2c3e50 0%, #1a2530 100%);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 3rem !important;
        }
        
        .how-it-works .step-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-weight: 700;
            font-size: 1.2rem;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }
        
        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--card-shadow);
        }
        
        .filter-card {
            background: rgba(67, 97, 238, 0.03);
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid rgba(67, 97, 238, 0.1);
        }
        
        .filter-header {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 1rem;
            font-size: 1rem;
        }
        
        .form-select, .form-control {
            border-radius: 8px;
            border: 1px solid rgba(0, 0, 0, 0.1);
            padding: 0.5rem 0.75rem;
            font-size: 0.9rem;
        }
        
        .form-select:focus, .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        /* Mobile-first table styling */
        @media (max-width: 768px) {
            .hero-section {
                padding: 1.5rem;
                border-radius: 16px;
                margin-bottom: 1.5rem;
            }
            
            .stats-card {
                margin-bottom: 1rem;
                padding: 1rem;
            }
            
            .stats-card h3 {
                font-size: 1.3rem;
            }
            
            .card-header .d-flex {
                flex-direction: column;
                gap: 0.5rem;
                align-items: flex-start !important;
            }
            
            .card-footer .row {
                flex-direction: column;
                text-align: center;
                gap: 0.5rem;
            }
            
            .how-it-works .col-md-3 {
                margin-bottom: 1.5rem;
            }
            
            .navbar-collapse {
                background: rgba(255, 255, 255, 0.05);
                backdrop-filter: blur(10px);
                border-radius: 12px;
                padding: 1rem;
                margin-top: 0.5rem;
            }
            
            .table-responsive {
                border: 1px solid rgba(0, 0, 0, 0.1);
                border-radius: 12px;
            }
            
            .filter-section {
                padding: 1rem;
            }
            
            .filter-card {
                padding: 1rem;
            }
        }
        
        /* Mobile table styling */
        @media (max-width: 768px) {
            .table thead {
                display: none;
            }
            
            .table, .table tbody, .table tr, .table td {
                display: block;
                width: 100%;
            }
            
            .table tr {
                margin-bottom: 1rem;
                border: 1px solid rgba(0, 0, 0, 0.1);
                border-radius: 12px;
                padding: 1rem;
                background: white;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            }
            
            .table td {
                text-align: left;
                padding-left: 0;
                position: relative;
                border-bottom: 1px solid rgba(0, 0, 0, 0.05);
                padding: 0.5rem 0;
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
            }
            
            .table td:last-child {
                border-bottom: 0;
                justify-content: center;
                padding-top: 1rem;
            }
            
            .table td::before {
                content: attr(data-label);
                font-weight: 600;
                color: var(--primary-color);
                margin-right: 1rem;
                min-width: 120px;
            }
            
            .table td .btn {
                width: 100%;
                margin-top: 0.5rem;
            }
            
            /* Spesifikasi styling for mobile */
            .spec-item {
                display: flex;
                flex-direction: column;
                gap: 0.25rem;
            }
        }
        
        /* Animation for alerts */
        .alert {
            border-radius: 12px;
            border: none;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            animation: slideInDown 0.5s ease;
            font-size: 0.9rem;
        }
        
        @keyframes slideInDown {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        /* Floating action button for mobile */
        .fab-container {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            z-index: 1000;
            display: none;
        }
        
        .fab {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            box-shadow: 0 6px 20px rgba(67, 97, 238, 0.4);
            transition: var(--transition);
            text-decoration: none;
        }
        
        .fab:hover {
            color: white;
            transform: scale(1.1);
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.5);
        }
        
        @media (max-width: 768px) {
            .fab-container {
                display: block;
            }
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(to bottom, var(--primary-color), var(--secondary-color));
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(to bottom, #3a56e4, #2f0d8c);
        }
        
        /* Asset card view for mobile */
        .asset-card {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .asset-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 0.75rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .asset-code {
            font-weight: 700;
            color: var(--primary-color);
            font-size: 1.1rem;
        }
        
        .asset-type {
            background: rgba(108, 117, 125, 0.1);
            color: #6c757d;
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        .asset-details {
            margin-bottom: 0.75rem;
        }
        
        .asset-detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        
        .asset-detail-label {
            font-weight: 600;
            color: #666;
            min-width: 100px;
        }
        
        .spec-list {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            font-size: 0.85rem;
            color: #666;
        }
        
        .spec-list div {
            display: flex;
            gap: 0.5rem;
        }
        
        .spec-label {
            font-weight: 600;
            min-width: 80px;
        }
        
        @media (max-width: 768px) {
            .desktop-table {
                display: none;
            }
            
            .mobile-cards {
                display: block;
            }
        }
        
        @media (min-width: 769px) {
            .mobile-cards {
                display: none;
            }
            
            .desktop-table {
                display: block;
            }
        }
    </style>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>💻</text></svg>">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <i class="bi bi-laptop"></i> IT Asset Loan
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="bi bi-house-door"></i> Beranda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#how-it-works">
                            <i class="bi bi-info-circle"></i> Cara Pinjam
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#available-assets">
                            <i class="bi bi-laptop"></i> Asset Tersedia
                        </a>
                    </li>
                </ul>
                <div class="d-flex">
                    <a href="admin_login.php" class="btn btn-login">
                        <i class="bi bi-shield-lock me-1"></i> Admin Login
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <!-- Success Message -->
        <?php if($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-check-circle-fill me-2 fs-4"></i>
                    <div class="flex-grow-1"><?php echo htmlspecialchars($success_message); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-4"></i>
                    <div class="flex-grow-1"><?php echo htmlspecialchars($error_message); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Hero Section -->
        <div class="hero-section">
            <div class="hero-content">
                <div class="row align-items-center">
                    <div class="col-lg-7 mb-4 mb-lg-0">
                        <h1 class="display-6 fw-bold text-primary mb-3">
                            <i class="bi bi-laptop"></i> IT Asset Loan System
                        </h1>
                        <p class="text-dark mb-4">
                            Sistem peminjaman perangkat IT yang mudah, cepat, dan efisien untuk mendukung produktivitas Anda.
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="#available-assets" class="btn btn-primary px-4">
                                <i class="bi bi-search me-1"></i> Lihat Asset Tersedia
                            </a>
                            <a href="#how-it-works" class="btn btn-outline-primary px-4">
                                <i class="bi bi-play-circle me-1"></i> Cara Meminjam
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="row g-2">
                            <div class="col-6 col-md-3 col-lg-6">
                                <div class="stats-card primary">
                                    <i class="bi bi-laptop text-primary mb-2"></i>
                                    <h3 class="fw-bold"><?php echo count($assets); ?></h3>
                                    <p class="mb-0 text-muted small">Asset Tersedia</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 col-lg-6">
                                <div class="stats-card success">
                                    <i class="bi bi-clock-history text-success mb-2"></i>
                                    <h3 class="fw-bold">24/7</h3>
                                    <p class="mb-0 text-muted small">Layanan Online</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 col-lg-6">
                                <div class="stats-card warning">
                                    <i class="bi bi-lightning-charge text-warning mb-2"></i>
                                    <h3 class="fw-bold">Cepat</h3>
                                    <p class="mb-0 text-muted small">Proses</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 col-lg-6">
                                <div class="stats-card" style="border-top: 4px solid var(--accent-color);">
                                    <i class="bi bi-shield-check text-info mb-2"></i>
                                    <h3 class="fw-bold">Aman</h3>
                                    <p class="mb-0 text-muted small">Terlindungi</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Service Track Section -->
        <div class="card mb-4" style="background: linear-gradient(135deg, rgba(76, 201, 240, 0.1) 0%, rgba(68, 96, 238, 0.1) 100%); border: 1px solid rgba(76, 201, 240, 0.3);">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-lg-8 mb-3 mb-lg-0">
                        <h5 class="mb-2" style="color: var(--primary-color); font-weight: 700;">
                            <i class="bi bi-diagram-3"></i> Service Track
                        </h5>
                        <p class="mb-2 text-muted">
                            Lacak status layanan perbaikan dan pemeliharaan perangkat IT Anda. Pantau setiap tahap dari input data hingga selesai service.
                        </p>
                        <?php if (isset($_SESSION['admin_logged_in'])): ?>
                            <small class="text-success"><i class="bi bi-check-circle"></i> Admin Mode - Anda dapat membuat dan mengelola service tickets</small>
                        <?php else: ?>
                            <small class="text-muted"><i class="bi bi-info-circle"></i> Anda dapat melihat status service, login untuk membuat ticket baru</small>
                        <?php endif; ?>
                    </div>
                    <div class="col-lg-4">
                        <a href="service_management.php" class="btn btn-primary w-100" style="background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);">
                            <i class="bi bi-arrow-right-circle me-2"></i> Buka Service Track
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section" id="available-assets">
            <div class="filter-card">
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="filter-header">Filter Tipe</div>
                        <select class="form-select" id="filterType" name="type">
                            <option value="">Semua Tipe</option>
                            <?php foreach($types as $type): ?>
                                <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $filter_type == $type ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($type); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <div class="filter-header">Filter Brand</div>
                        <select class="form-select" id="filterBrand" name="brand">
                            <option value="">Semua Brand</option>
                            <?php foreach($brands as $brand): ?>
                                <option value="<?php echo htmlspecialchars($brand); ?>" <?php echo $filter_brand == $brand ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($brand); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <div class="filter-header">Filter Lokasi</div>
                        <select class="form-select" id="filterLocation" name="location">
                            <option value="">Semua Lokasi</option>
                            <?php foreach($locations as $location): ?>
                                <option value="<?php echo htmlspecialchars($location); ?>" <?php echo $filter_location == $location ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($location); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <div class="d-flex gap-2 w-100">
                            <button type="button" class="btn btn-primary flex-grow-1" onclick="applyFilters()">
                                <i class="bi bi-funnel"></i> Terapkan Filter
                            </button>
                            <button type="button" class="btn btn-outline-primary" onclick="resetFilters()">
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Available Assets -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <h5 class="mb-2 mb-md-0">
                        <i class="bi bi-box-seam me-2"></i> Asset IT Tersedia
                        <span class="badge bg-primary ms-2"><?php echo count($assets); ?> Items</span>
                    </h5>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="location.reload()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if(empty($assets)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox display-1 text-muted"></i>
                        <h5 class="mt-3 text-muted">Tidak Ada Asset Tersedia</h5>
                        <p class="text-muted mb-4">Saat ini tidak ada asset IT yang tersedia untuk dipinjam.</p>
                        <button class="btn btn-primary" onclick="resetFilters()">
                            <i class="bi bi-arrow-clockwise"></i> Reset Filter
                        </button>
                    </div>
                <?php else: ?>
                    <!-- Desktop Table View -->
                    <div class="desktop-table">
                        <div class="table-responsive">
                            <table id="assetsTable" class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th><i class="bi bi-hash me-1"></i> Kode Asset</th>
                                        <th><i class="bi bi-tag me-1"></i> Tipe</th>
                                        <th><i class="bi bi-building me-1"></i> Brand/Model</th>
                                        <th><i class="bi bi-cpu me-1"></i> Spesifikasi</th>
                                        <th><i class="bi bi-check-circle me-1"></i> Status</th>
                                        <th><i class="bi bi-geo-alt me-1"></i> Lokasi</th>
                                        <th><i class="bi bi-gear me-1"></i> Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($assets as $asset): ?>
                                    <tr>
                                        <td data-label="Kode Asset">
                                            <strong class="text-primary d-block"><?php echo htmlspecialchars($asset['asset_code']); ?></strong>
                                            <small class="text-muted">ID: <?php echo $asset['id']; ?></small>
                                        </td>
                                        <td data-label="Tipe">
                                            <span class="badge bg-secondary py-2 px-3 rounded-pill">
                                                <?php echo htmlspecialchars($asset['type']); ?>
                                            </span>
                                        </td>
                                        <td data-label="Brand/Model">
                                            <div class="fw-bold"><?php echo htmlspecialchars($asset['brand'] ?: '-'); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($asset['model'] ?: '-'); ?></small>
                                        </td>
                                        <td data-label="Spesifikasi" class="spec-item">
                                            <?php if($asset['processor']): ?>
                                                <div><strong>Processor:</strong> <?php echo htmlspecialchars($asset['processor']); ?></div>
                                            <?php endif; ?>
                                            <?php if($asset['ram']): ?>
                                                <div><strong>RAM:</strong> <?php echo htmlspecialchars($asset['ram']); ?></div>
                                            <?php endif; ?>
                                            <?php if($asset['storage']): ?>
                                                <div><strong>Storage:</strong> <?php echo htmlspecialchars($asset['storage']); ?></div>
                                            <?php endif; ?>
                                            <?php if(!$asset['processor'] && !$asset['ram'] && !$asset['storage']): ?>
                                                <small class="text-muted">-</small>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Status">
                                            <span class="status-badge status-available">
                                                <i class="bi bi-check-circle me-1"></i> Available
                                            </span>
                                        </td>
                                        <td data-label="Lokasi">
                                            <?php if($asset['location']): ?>
                                                <div class="d-flex align-items-center">
                                                    <i class="bi bi-geo-alt text-muted me-2"></i> 
                                                    <span><?php echo htmlspecialchars($asset['location']); ?></span>
                                                </div>
                                            <?php else: ?>
                                                <small class="text-muted">-</small>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Aksi">
                                            <a href="request_loan.php?asset_code=<?php echo urlencode($asset['asset_code']); ?>" 
                                               class="btn btn-primary btn-sm d-inline-flex align-items-center">
                                                <i class="bi bi-plus-circle me-1"></i> Pinjam
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Mobile Card View -->
                    <div class="mobile-cards">
                        <div class="container-fluid py-3">
                            <div class="row g-3">
                                <?php foreach($assets as $asset): ?>
                                <div class="col-12">
                                    <div class="asset-card">
                                        <div class="asset-header">
                                            <div>
                                                <div class="asset-code"><?php echo htmlspecialchars($asset['asset_code']); ?></div>
                                                <small class="text-muted">ID: <?php echo $asset['id']; ?></small>
                                            </div>
                                            <span class="asset-type"><?php echo htmlspecialchars($asset['type']); ?></span>
                                        </div>
                                        
                                        <div class="asset-details">
                                            <div class="asset-detail-item">
                                                <span class="asset-detail-label">Brand/Model:</span>
                                                <span><?php echo htmlspecialchars($asset['brand'] ?: '-'); ?> <?php echo htmlspecialchars($asset['model'] ?: ''); ?></span>
                                            </div>
                                            
                                            <div class="asset-detail-item">
                                                <span class="asset-detail-label">Spesifikasi:</span>
                                                <div class="spec-list">
                                                    <?php if($asset['processor']): ?>
                                                        <div>
                                                            <span class="spec-label">Processor:</span>
                                                            <span><?php echo htmlspecialchars($asset['processor']); ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if($asset['ram']): ?>
                                                        <div>
                                                            <span class="spec-label">RAM:</span>
                                                            <span><?php echo htmlspecialchars($asset['ram']); ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if($asset['storage']): ?>
                                                        <div>
                                                            <span class="spec-label">Storage:</span>
                                                            <span><?php echo htmlspecialchars($asset['storage']); ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if(!$asset['processor'] && !$asset['ram'] && !$asset['storage']): ?>
                                                        <span>-</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <div class="asset-detail-item">
                                                <span class="asset-detail-label">Status:</span>
                                                <span class="status-badge status-available">
                                                    <i class="bi bi-check-circle me-1"></i> Available
                                                </span>
                                            </div>
                                            
                                            <div class="asset-detail-item">
                                                <span class="asset-detail-label">Lokasi:</span>
                                                <span><?php echo htmlspecialchars($asset['location'] ?: '-'); ?></span>
                                            </div>
                                        </div>
                                        
                                        <div class="text-center mt-3">
                                            <a href="request_loan.php?asset_code=<?php echo urlencode($asset['asset_code']); ?>" 
                                               class="btn btn-primary w-100">
                                                <i class="bi bi-plus-circle me-1"></i> Pinjam Asset Ini
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-footer text-muted">
                <div class="row align-items-center">
                    <div class="col-md-6 mb-2 mb-md-0">
                        <small>
                            <i class="bi bi-info-circle me-1"></i> 
                            Data terakhir diperbarui: <?php echo date('d F Y H:i:s'); ?>
                        </small>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <small>
                            <i class="bi bi-question-circle me-1"></i> 
                            Butuh bantuan? Hubungi admin IT di ext. 1234
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- How It Works Section -->
        <div class="card" id="how-it-works">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-question-circle me-2"></i> Cara Meminjam Asset
                </h5>
            </div>
            <div class="card-body">
                <div class="row how-it-works">
                    <div class="col-md-3 text-center mb-4">
                        <div class="step-icon" style="background: linear-gradient(135deg, var(--primary-color), #5a7bf0);">
                            <span class="text-white">1</span>
                        </div>
                        <h6 class="mt-3 fw-bold">Pilih Asset</h6>
                        <p class="text-muted small">Pilih asset yang ingin dipinjam dari daftar di atas</p>
                    </div>
                    <div class="col-md-3 text-center mb-4">
                        <div class="step-icon" style="background: linear-gradient(135deg, var(--success-color), #4cd97c);">
                            <span class="text-white">2</span>
                        </div>
                        <h6 class="mt-3 fw-bold">Isi Formulir</h6>
                        <p class="text-muted small">Lengkapi formulir peminjaman dengan data yang valid</p>
                    </div>
                    <div class="col-md-3 text-center mb-4">
                        <div class="step-icon" style="background: linear-gradient(135deg, var(--warning-color), #f5b342);">
                            <span class="text-white">3</span>
                        </div>
                        <h6 class="mt-3 fw-bold">Tunggu Persetujuan</h6>
                        <p class="text-muted small">Admin akan meninjau dan menyetujui permintaan Anda</p>
                    </div>
                    <div class="col-md-3 text-center mb-4">
                        <div class="step-icon" style="background: linear-gradient(135deg, #9b59b6, #8e44ad);">
                            <span class="text-white">4</span>
                        </div>
                        <h6 class="mt-3 fw-bold">Ambil Asset</h6>
                        <p class="text-muted small">Asset siap diambil setelah disetujui admin</p>
                    </div>
                </div>
                <div class="text-center mt-4">
                    <p class="text-muted mb-0">
                        <i class="bi bi-clock-history me-1"></i> 
                        Proses persetujuan biasanya memakan waktu 1-2 jam kerja
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating Action Button for Mobile -->
    <div class="fab-container">
        <a href="admin_login.php" class="fab">
            <i class="bi bi-shield-lock"></i>
        </a>
    </div>

    <!-- Footer -->
    <footer class="mt-5 py-4">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-4 mb-4 mb-lg-0">
                    <h6 class="fw-bold d-flex align-items-center">
                        <i class="bi bi-laptop me-2"></i> IT Asset Loan System
                    </h6>
                    <p class="text-muted small mb-0">
                        Sistem manajemen peminjaman asset IT yang modern dan efisien untuk mendukung produktivitas organisasi.
                    </p>
                </div>
                <div class="col-lg-4 mb-4 mb-lg-0 text-center">
                    <div class="d-flex justify-content-center gap-3">
                        <a href="index.php" class="text-light text-decoration-none">
                            <i class="bi bi-house fs-5"></i>
                        </a>
                        <a href="#available-assets" class="text-light text-decoration-none">
                            <i class="bi bi-laptop fs-5"></i>
                        </a>
                        <a href="#how-it-works" class="text-light text-decoration-none">
                            <i class="bi bi-info-circle fs-5"></i>
                        </a>
                        <a href="admin_login.php" class="text-light text-decoration-none">
                            <i class="bi bi-shield-lock fs-5"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <p class="text-muted small mb-0">
                        © <?php echo date('Y'); ?> IT Department. All rights reserved.<br>
                        <small>v2.1.0</small>
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize DataTable for desktop view
            if ($('#assetsTable').length) {
                $('#assetsTable').DataTable({
                    responsive: true,
                    pageLength: 10,
                    language: {
                        search: "Cari:",
                        lengthMenu: "Tampilkan _MENU_ item",
                        info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ asset",
                        paginate: {
                            first: "Pertama",
                            last: "Terakhir",
                            next: "Berikutnya",
                            previous: "Sebelumnya"
                        }
                    },
                    order: [[0, 'asc']],
                    dom: '<"row"<"col-md-6"l><"col-md-6"f>>rt<"row"<"col-md-6"i><"col-md-6"p>>'
                });
            }
            
            // Smooth scrolling for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const targetId = this.getAttribute('href');
                    if(targetId === '#') return;
                    
                    const targetElement = document.querySelector(targetId);
                    if(targetElement) {
                        window.scrollTo({
                            top: targetElement.offsetTop - 80,
                            behavior: 'smooth'
                        });
                    }
                });
            });
            
            // Add data-labels for mobile table view
            if(window.innerWidth <= 768) {
                const headers = [];
                $('#assetsTable thead th').each(function() {
                    headers.push($(this).text());
                });
                
                $('#assetsTable tbody tr').each(function() {
                    $(this).find('td').each(function(i) {
                        $(this).attr('data-label', headers[i].replace(/<[^>]*>/g, ''));
                    });
                });
            }
        });
        
        // Filter functions
        function applyFilters() {
            const type = document.getElementById('filterType').value;
            const brand = document.getElementById('filterBrand').value;
            const location = document.getElementById('filterLocation').value;
            
            let url = 'index.php?';
            const params = [];
            
            if (type) params.push(`type=${encodeURIComponent(type)}`);
            if (brand) params.push(`brand=${encodeURIComponent(brand)}`);
            if (location) params.push(`location=${encodeURIComponent(location)}`);
            
            if (params.length > 0) {
                url += params.join('&');
            } else {
                url = 'index.php';
            }
            
            window.location.href = url;
        }
        
        function resetFilters() {
            window.location.href = 'index.php';
        }
        
        // Auto-submit filter on change (optional)
        document.getElementById('filterType').addEventListener('change', applyFilters);
        document.getElementById('filterBrand').addEventListener('change', applyFilters);
        document.getElementById('filterLocation').addEventListener('change', applyFilters);
    </script>
</body>
</html>