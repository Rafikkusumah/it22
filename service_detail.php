<?php
// service_detail.php - Detail Service Ticket
require_once 'config.php';

// Check if admin is logged in (tapi tidak wajib - bisa view)
$is_admin_logged_in = isset($_SESSION['admin_logged_in']);

$db = getDB();

// Get ticket ID from URL
$ticket_id = $_GET['id'] ?? null;
if (!$ticket_id) {
    header('Location: service_management.php');
    exit;
}

// Fetch ticket details
$stmt = $db->prepare("SELECT * FROM service_tickets WHERE id = ?");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    header('Location: service_management.php');
    exit;
}

// Fetch ticket logs
$log_stmt = $db->prepare("
    SELECT * FROM service_logs 
    WHERE service_ticket_id = ? 
    ORDER BY created_at ASC
");
$log_stmt->execute([$ticket_id]);
$logs = $log_stmt->fetchAll();

$error_message = '';
$success_message = '';

// Handle status updates - hanya jika admin login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if (!$is_admin_logged_in) {
        header('Location: admin_login.php');
        exit;
    }
    try {
        $action = sanitize($_POST['action']);
        $vendor_name = sanitize($_POST['vendor_name'] ?? '');
        
        switch ($action) {
            case 'tisa_completed':
                $db->prepare("UPDATE service_tickets SET status = 'Waiting ITRF', updated_at = NOW() WHERE id = ?")->execute([$ticket_id]);
                $log_stmt = $db->prepare("INSERT INTO service_logs (service_ticket_id, stage, stage_name, completed_date, updated_by) VALUES (?, ?, ?, NOW(), ?)");
                $log_stmt->execute([$ticket_id, 'TISA Completed', 'TISA Selesai', $_SESSION['admin_id'] ?? 1]);
                $success_message = "Status updated: TISA selesai";
                break;
                
            case 'itrf_completed':
                $db->prepare("UPDATE service_tickets SET status = 'Waiting Courier Pickup', updated_at = NOW() WHERE id = ?")->execute([$ticket_id]);
                $log_stmt = $db->prepare("INSERT INTO service_logs (service_ticket_id, stage, stage_name, completed_date, updated_by) VALUES (?, ?, ?, NOW(), ?)");
                $log_stmt->execute([$ticket_id, 'ITRF Completed', 'ITRF Selesai', $_SESSION['admin_id'] ?? 1]);
                $success_message = "Status updated: ITRF selesai";
                break;
                
            case 'courier_pickup':
                $db->prepare("UPDATE service_tickets SET status = 'In Service', updated_at = NOW() WHERE id = ?")->execute([$ticket_id]);
                $log_stmt = $db->prepare("INSERT INTO service_logs (service_ticket_id, stage, stage_name, completed_date, updated_by) VALUES (?, ?, ?, NOW(), ?)");
                $log_stmt->execute([$ticket_id, 'Courier Pickup', 'Kurir Pickup', $_SESSION['admin_id'] ?? 1]);
                $success_message = "Status updated: Kurir telah pickup";
                break;
                
            case 'service_started':
                if (empty($vendor_name)) {
                    $error_message = "Nama vendor harus diisi!";
                } else {
                    $db->prepare("UPDATE service_tickets SET status = 'In Service', vendor_name = ?, updated_at = NOW() WHERE id = ?")->execute([$vendor_name, $ticket_id]);
                    $log_stmt = $db->prepare("INSERT INTO service_logs (service_ticket_id, stage, stage_name, completed_date, notes, updated_by) VALUES (?, ?, ?, NOW(), ?, ?)");
                    $log_stmt->execute([$ticket_id, 'Vendor Service Started', 'Service dimulai oleh vendor', "Vendor: $vendor_name", $_SESSION['admin_id'] ?? 1]);
                    $success_message = "Status updated: Service dimulai oleh vendor $vendor_name";
                }
                break;
                
            case 'service_completed':
                $db->prepare("UPDATE service_tickets SET status = 'Closed', closed_at = NOW(), updated_at = NOW() WHERE id = ?")->execute([$ticket_id]);
                $log_stmt = $db->prepare("INSERT INTO service_logs (service_ticket_id, stage, stage_name, completed_date, updated_by) VALUES (?, ?, ?, NOW(), ?)");
                $log_stmt->execute([$ticket_id, 'Service Completed', 'Service Selesai', $_SESSION['admin_id'] ?? 1]);
                
                // Final log for ticket closed
                $log_stmt = $db->prepare("INSERT INTO service_logs (service_ticket_id, stage, stage_name, completed_date, updated_by) VALUES (?, ?, ?, NOW(), ?)");
                $log_stmt->execute([$ticket_id, 'Ticket Closed', 'Tiket Ditutup', $_SESSION['admin_id'] ?? 1]);
                $success_message = "Service selesai dan tiket ditutup";
                break;
        }
        
        // Refresh ticket data
        $stmt = $db->prepare("SELECT * FROM service_tickets WHERE id = ?");
        $stmt->execute([$ticket_id]);
        $ticket = $stmt->fetch();
        
        // Refresh logs
        $log_stmt = $db->prepare("SELECT * FROM service_logs WHERE service_ticket_id = ? ORDER BY created_at ASC");
        $log_stmt->execute([$ticket_id]);
        $logs = $log_stmt->fetchAll();
        
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Status workflow logic
$next_actions = [];
$current_status = $ticket['status'];

switch ($current_status) {
    case 'Input Data':
        $next_actions[] = ['action' => 'tisa_completed', 'label' => 'Mark: TISA Completed', 'color' => 'info'];
        break;
    case 'Waiting TISA':
        $next_actions[] = ['action' => 'tisa_completed', 'label' => 'Mark: TISA Completed', 'color' => 'info'];
        break;
    case 'Waiting ITRF':
        $next_actions[] = ['action' => 'itrf_completed', 'label' => 'Mark: ITRF Completed', 'color' => 'warning'];
        break;
    case 'Waiting Courier Pickup':
        $next_actions[] = ['action' => 'courier_pickup', 'label' => 'Mark: Courier Pickup', 'color' => 'primary'];
        break;
    case 'In Service':
        $next_actions[] = ['action' => 'service_completed', 'label' => 'Mark: Service Completed', 'color' => 'success'];
        break;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Ticket Detail</title>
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
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header h1 {
            font-weight: 700;
            color: var(--dark-color);
            margin: 0;
            font-size: 1.8rem;
        }

        .btn-back {
            background: #6c757d;
            border: none;
            color: white;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .btn-back:hover {
            background: #5a6268;
            color: white;
            text-decoration: none;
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

        .detail-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .detail-item {
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid var(--primary-color);
        }

        .detail-label {
            font-weight: 600;
            color: #6c757d;
            font-size: 0.85rem;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .detail-value {
            font-size: 1.1rem;
            color: var(--dark-color);
            font-weight: 500;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
        }

        .status-badge.input {
            background-color: #e2e3e5;
            color: #383d41;
        }

        .status-badge.waiting {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        .status-badge.courier {
            background-color: #cfe2ff;
            color: #084298;
        }

        .status-badge.service {
            background-color: #fff3cd;
            color: #664d03;
        }

        .status-badge.closed {
            background-color: #d1e7dd;
            color: #0a3622;
        }

        .timeline {
            position: relative;
            padding: 20px 0;
        }

        .timeline-item {
            position: relative;
            padding-left: 40px;
            margin-bottom: 25px;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 5px;
            width: 14px;
            height: 14px;
            background-color: var(--primary-color);
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 0 0 2px var(--primary-color);
        }

        .timeline-item:not(:last-child)::after {
            content: '';
            position: absolute;
            left: 16px;
            top: 25px;
            width: 2px;
            height: calc(100% + 25px);
            background-color: #dee2e6;
        }

        .timeline-stage {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 5px;
        }

        .timeline-date {
            font-size: 0.9rem;
            color: #6c757d;
        }

        .timeline-notes {
            margin-top: 8px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 6px;
            font-size: 0.9rem;
            color: #495057;
        }

        .actions-section {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
        }

        .actions-section h5 {
            font-weight: 600;
            margin-bottom: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control {
            border: 2px solid #dee2e6;
            border-radius: 8px;
            padding: 10px 15px;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.15);
        }

        .btn-action {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            color: white;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .alert {
            border-radius: 8px;
            border: none;
            margin-bottom: 20px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }

        .status-info {
            padding: 15px;
            background-color: #cfe2ff;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-color);
        }

        .status-info strong {
            color: var(--primary-color);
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
            <h1>
                <i class="bi bi-info-circle"></i> Service Ticket Detail
            </h1>
            <a href="service_management.php" class="btn btn-back">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        <?php if ($error_message): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-circle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <!-- Ticket Information -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-ticket-detailed"></i> Informasi Ticket
            </div>
            <div class="card-body">
                <div class="status-info">
                    <strong>Status Saat Ini:</strong>
                    <?php 
                        $status = $ticket['status'];
                        $status_class = strtolower(str_replace(' ', '', $status));
                        if (strpos($status, 'Waiting') !== false) {
                            $status_class = 'waiting';
                        } elseif (strpos($status, 'Courier') !== false) {
                            $status_class = 'courier';
                        } elseif ($status === 'In Service') {
                            $status_class = 'service';
                        } elseif ($status === 'Closed') {
                            $status_class = 'closed';
                        } else {
                            $status_class = 'input';
                        }
                    ?>
                    <span class="status-badge <?php echo $status_class; ?>">
                        <?php echo htmlspecialchars($status); ?>
                    </span>
                </div>

                <div class="detail-row">
                    <div class="detail-item">
                        <div class="detail-label">Nomor Ticket</div>
                        <div class="detail-value"><?php echo htmlspecialchars($ticket['ticket_number']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Nama User</div>
                        <div class="detail-value"><?php echo htmlspecialchars($ticket['user_name']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Divisi</div>
                        <div class="detail-value"><?php echo htmlspecialchars($ticket['division']); ?></div>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="detail-item">
                        <div class="detail-label">Kode Inventory</div>
                        <div class="detail-value"><?php echo htmlspecialchars($ticket['inventory_code']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Jenis Barang</div>
                        <div class="detail-value"><?php echo htmlspecialchars($ticket['item_type']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Serial Number</div>
                        <div class="detail-value"><?php echo htmlspecialchars($ticket['serial_number'] ?? '-'); ?></div>
                    </div>
                </div>

                <div class="detail-item" style="grid-column: 1 / -1;">
                    <div class="detail-label">Keluhan</div>
                    <div class="detail-value" style="margin-top: 10px; line-height: 1.6;">
                        <?php echo nl2br(htmlspecialchars($ticket['complaint'])); ?>
                    </div>
                </div>

                <?php if ($ticket['vendor_name']): ?>
                    <div class="detail-item" style="grid-column: 1 / -1; border-left-color: var(--warning-color); background-color: #fff8e1;">
                        <div class="detail-label">Vendor Service</div>
                        <div class="detail-value"><?php echo htmlspecialchars($ticket['vendor_name']); ?></div>
                    </div>
                <?php endif; ?>

                <hr style="margin: 20px 0;">

                <div class="detail-row">
                    <div class="detail-item">
                        <div class="detail-label">Dibuat Pada</div>
                        <div class="detail-value"><?php echo date('d/m/Y H:i', strtotime($ticket['created_at'])); ?></div>
                    </div>
                    <?php if ($ticket['closed_at']): ?>
                        <div class="detail-item">
                            <div class="detail-label">Ditutup Pada</div>
                            <div class="detail-value"><?php echo date('d/m/Y H:i', strtotime($ticket['closed_at'])); ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Timeline -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-diagram-2"></i> Timeline & History
            </div>
            <div class="card-body">
                <?php if (empty($logs)): ?>
                    <p style="color: #999; text-align: center;">Belum ada history</p>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($logs as $log): ?>
                            <div class="timeline-item">
                                <div class="timeline-stage">
                                    <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($log['stage_name']); ?>
                                </div>
                                <div class="timeline-date">
                                    <?php if ($log['completed_date']): ?>
                                        <?php echo date('d/m/Y H:i', strtotime($log['completed_date'])); ?>
                                    <?php else: ?>
                                        <em>Menunggu</em>
                                    <?php endif; ?>
                                </div>
                                <?php if ($log['notes']): ?>
                                    <div class="timeline-notes">
                                        <?php echo htmlspecialchars($log['notes']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Actions -->
        <?php if ($current_status !== 'Closed'): ?>
            <?php if ($is_admin_logged_in): ?>
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-lightning"></i> Aksi Berikutnya
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="actions-section">
                                <h5>Update Status</h5>
                            
                            <?php if ($current_status === 'Input Data' || $current_status === 'Waiting TISA'): ?>
                                <button type="submit" name="action" value="tisa_completed" class="btn btn-action bg-info" onclick="return confirm('Konfirmasi: TISA telah selesai?')">
                                    <i class="bi bi-check2-square"></i> Mark: TISA Completed
                                </button>
                            <?php endif; ?>

                            <?php if ($current_status === 'Waiting ITRF'): ?>
                                <button type="submit" name="action" value="itrf_completed" class="btn btn-action bg-warning" onclick="return confirm('Konfirmasi: ITRF telah selesai?')">
                                    <i class="bi bi-check2-square"></i> Mark: ITRF Completed
                                </button>
                            <?php endif; ?>

                            <?php if ($current_status === 'Waiting Courier Pickup'): ?>
                                <button type="submit" name="action" value="courier_pickup" class="btn btn-action bg-primary" onclick="return confirm('Konfirmasi: Kurir telah pickup?')">
                                    <i class="bi bi-truck"></i> Mark: Courier Pickup
                                </button>
                            <?php endif; ?>

                            <?php if ($current_status === 'Waiting Courier Pickup'): ?>
                                <div class="form-group" style="margin-top: 15px;">
                                    <label for="vendor_name" class="form-label">Atau, Masukkan Nama Vendor untuk Service</label>
                                    <div style="display: flex; gap: 10px;">
                                        <input 
                                            type="text" 
                                            class="form-control" 
                                            id="vendor_name" 
                                            name="vendor_name" 
                                            placeholder="Contoh: PT Service Indonesia"
                                        >
                                        <button type="submit" name="action" value="service_started" class="btn btn-action bg-warning" style="white-space: nowrap;">
                                            <i class="bi bi-tools"></i> Start Service
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($current_status === 'In Service'): ?>
                                <button type="submit" name="action" value="service_completed" class="btn btn-action bg-success" onclick="return confirm('Konfirmasi: Service selesai dan tiket akan ditutup?')">
                                    <i class="bi bi-check-circle"></i> Mark: Service Completed & Close Ticket
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-header bg-warning">
                        <i class="bi bi-lock"></i> Update Aksi Tidak Tersedia
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info" role="alert">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Login Diperlukan</strong> - Anda harus login sebagai admin untuk update status service ticket.
                        </div>
                        <p class="mb-0">
                            <a href="admin_login.php" class="btn btn-primary">
                                <i class="bi bi-shield-lock"></i> Login Admin
                            </a>
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="card">
                <div class="card-header bg-success">
                    <i class="bi bi-check-circle"></i> Ticket Closed
                </div>
                <div class="card-body">
                    <p style="color: #155724; text-align: center; margin: 0;">
                        This service ticket has been closed on <?php echo date('d/m/Y H:i', strtotime($ticket['closed_at'])); ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
