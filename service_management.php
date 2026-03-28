<?php
// service_management.php - Dashboard Service Tracking
require_once 'config.php';

// Check if admin is logged in (tapi tidak wajib - bisa view tanpa login, tapi tidak bisa edit)
$is_admin_logged_in = isset($_SESSION['admin_logged_in']);

$db = getDB();
$filter_status = $_GET['status'] ?? '';
$search_query = $_GET['search'] ?? '';

// Build query with filters
$sql = "SELECT * FROM service_tickets WHERE 1=1";
$params = [];

if ($filter_status) {
    $sql .= " AND status = ?";
    $params[] = $filter_status;
}

if ($search_query) {
    $sql .= " AND (ticket_number LIKE ? OR user_name LIKE ? OR inventory_code LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$service_tickets = $stmt->fetchAll();

// Get status summary
$status_summary = $db->query("
    SELECT 
        status,
        COUNT(*) as count
    FROM service_tickets
    GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

// Get total statistics
$stats = $db->query("
    SELECT 
        COUNT(*) as total_tickets,
        SUM(CASE WHEN status = 'Closed' THEN 1 ELSE 0 END) as closed_tickets,
        SUM(CASE WHEN status != 'Closed' THEN 1 ELSE 0 END) as active_tickets
    FROM service_tickets
")->fetch();

// Map status to badge colors
$status_colors = [
    'Input Data' => 'secondary',
    'Waiting TISA' => 'info',
    'Waiting ITRF' => 'warning',
    'Waiting Courier Pickup' => 'primary',
    'In Service' => 'warning',
    'Closed' => 'success'
];

$status_icons = [
    'Input Data' => 'bi-pencil-square',
    'Waiting TISA' => 'bi-hourglass-split',
    'Waiting ITRF' => 'bi-hourglass-split',
    'Waiting Courier Pickup' => 'bi-truck',
    'In Service' => 'bi-tools',
    'Closed' => 'bi-check-circle'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Management Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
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

        .btn-new-ticket {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            color: white;
            font-weight: 600;
            padding: 10px 25px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .btn-new-ticket:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
            color: white;
            text-decoration: none;
        }

        .stats-container {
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

        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .stat-card .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
            margin-top: 5px;
        }

        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: var(--card-shadow);
        }

        .filter-section h5 {
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--dark-color);
        }

        .table-container {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--card-shadow);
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
        }

        table td {
            padding: 15px;
            vertical-align: middle;
            border-bottom: 1px solid #dee2e6;
        }

        .ticket-number {
            font-weight: 600;
            color: var(--primary-color);
        }

        .badge {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .btn-action {
            padding: 6px 12px;
            font-size: 0.85rem;
            border-radius: 6px;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-view {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-view:hover {
            background-color: var(--secondary-color);
            color: white;
            text-decoration: none;
            transform: translateY(-2px);
        }

        .btn-status-filter {
            padding: 8px 15px;
            border-radius: 6px;
            border: 2px solid #dee2e6;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .btn-status-filter:hover {
            border-color: var(--primary-color);
            background-color: var(--light-color);
        }

        .btn-status-filter.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            padding-left: 38px;
            border-radius: 8px;
            border: 2px solid #dee2e6;
        }

        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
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
            <h1><i class="bi bi-diagram-3"></i> Service Tracking Management</h1>
            <?php if ($is_admin_logged_in): ?>
                <a href="service_form.php" class="btn btn-new-ticket">
                    <i class="bi bi-plus-circle"></i> Buat Service Ticket
                </a>
            <?php else: ?>
                <a href="admin_login.php" class="btn btn-new-ticket">
                    <i class="bi bi-shield-lock"></i> Login untuk Buat Ticket
                </a>
            <?php endif; ?>
        </div>

        <!-- Stats -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['total_tickets'] ?? 0; ?></div>
                <div class="stat-label">Total Tickets</div>
            </div>
            <div class="stat-card" style="border-left-color: var(--warning-color);">
                <div class="stat-value" style="color: var(--warning-color);"><?php echo $stats['active_tickets'] ?? 0; ?></div>
                <div class="stat-label">Active Tickets</div>
            </div>
            <div class="stat-card" style="border-left-color: var(--success-color);">
                <div class="stat-value" style="color: var(--success-color);"><?php echo $stats['closed_tickets'] ?? 0; ?></div>
                <div class="stat-label">Closed Tickets</div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <h5><i class="bi bi-funnel"></i> Filter & Search</h5>
            <form method="GET" class="row g-3">
                <!-- Search Box -->
                <div class="col-md-6">
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input 
                            type="text" 
                            class="form-control" 
                            name="search" 
                            placeholder="Cari Ticket, Nama User, atau Inventory Code..."
                            value="<?php echo htmlspecialchars($search_query); ?>"
                        >
                    </div>
                </div>

                <!-- Status Filter -->
                <div class="col-md-6">
                    <select class="form-select" name="status" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="Input Data" <?php echo $filter_status === 'Input Data' ? 'selected' : ''; ?>>Input Data</option>
                        <option value="Waiting TISA" <?php echo $filter_status === 'Waiting TISA' ? 'selected' : ''; ?>>Waiting TISA</option>
                        <option value="Waiting ITRF" <?php echo $filter_status === 'Waiting ITRF' ? 'selected' : ''; ?>>Waiting ITRF</option>
                        <option value="Waiting Courier Pickup" <?php echo $filter_status === 'Waiting Courier Pickup' ? 'selected' : ''; ?>>Waiting Courier Pickup</option>
                        <option value="In Service" <?php echo $filter_status === 'In Service' ? 'selected' : ''; ?>>In Service</option>
                        <option value="Closed" <?php echo $filter_status === 'Closed' ? 'selected' : ''; ?>>Closed</option>
                    </select>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Cari
                    </button>
                    <a href="service_management.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-clockwise"></i> Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="table-container">
            <?php if (empty($service_tickets)): ?>
                <div class="no-data">
                    <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                    <p style="margin-top: 15px;">Tidak ada service ticket ditemukan</p>
                </div>
            <?php else: ?>
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Ticket Number</th>
                            <th>User</th>
                            <th>Inventory Code</th>
                            <th>Item Type</th>
                            <th>Status</th>
                            <th>Tanggal Input</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($service_tickets as $ticket): ?>
                            <tr>
                                <td>
                                    <span class="ticket-number"><?php echo htmlspecialchars($ticket['ticket_number']); ?></span>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($ticket['user_name']); ?></strong>
                                    <br>
                                    <small style="color: #999;"><?php echo htmlspecialchars($ticket['division']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($ticket['inventory_code']); ?></td>
                                <td><?php echo htmlspecialchars($ticket['item_type']); ?></td>
                                <td>
                                    <?php 
                                        $status = $ticket['status'];
                                        $color = $status_colors[$status] ?? 'secondary';
                                        $icon = $status_icons[$status] ?? 'bi-circle';
                                    ?>
                                    <span class="badge bg-<?php echo $color; ?>">
                                        <i class="bi <?php echo $icon; ?>"></i>
                                        <?php echo htmlspecialchars($status); ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?php echo date('d/m/Y H:i', strtotime($ticket['created_at'])); ?></small>
                                </td>
                                <td>
                                    <a href="service_detail.php?id=<?php echo $ticket['id']; ?>" class="btn btn-action btn-view btn-sm">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
</body>
</html>
