<?php
// service_form.php - Form Input Service Ticket oleh Admin
require_once 'config.php';

// REDIRECT KE LOGIN JIKA BUKAN ADMIN
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

$db = getDB();
$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $user_name = sanitize($_POST['user_name'] ?? '');
        $division = sanitize($_POST['division'] ?? '');
        $inventory_code = sanitize($_POST['inventory_code'] ?? '');
        $item_type = sanitize($_POST['item_type'] ?? '');
        $serial_number = sanitize($_POST['serial_number'] ?? '');
        $complaint = sanitize($_POST['complaint'] ?? '');
        
        // Validate required fields
        if (empty($user_name) || empty($division) || empty($inventory_code) || 
            empty($item_type) || empty($complaint)) {
            $error_message = "Semua field harus diisi!";
        } else {
            // Generate ticket number
            $ticket_number = "SVC-" . date('YmdHis') . "-" . rand(1000, 9999);
            
            // Insert into database
            $stmt = $db->prepare("
                INSERT INTO service_tickets 
                (ticket_number, user_name, division, inventory_code, item_type, serial_number, complaint, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $ticket_number,
                $user_name,
                $division,
                $inventory_code,
                $item_type,
                $serial_number,
                $complaint,
                $_SESSION['admin_id'] ?? 1
            ]);
            
            $service_id = $db->lastInsertId();
            
            // Create initial log entry
            $log_stmt = $db->prepare("
                INSERT INTO service_logs 
                (service_ticket_id, stage, stage_name, completed_date, updated_by)
                VALUES (?, ?, ?, NOW(), ?)
            ");
            
            $log_stmt->execute([
                $service_id,
                'Input Data',
                'Data Diinput',
                $_SESSION['admin_id'] ?? 1
            ]);
            
            $success_message = "Service ticket berhasil dibuat! Nomor Ticket: " . $ticket_number;
            
            // Clear form
            $_POST = [];
        }
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Get divisions and item types from assets table for reference
$divisions = $db->query("
    SELECT DISTINCT 
        CASE 
            WHEN current_user LIKE '%PT%' THEN 'PT'
            WHEN current_user LIKE '%IT%' THEN 'IT'
            WHEN current_user LIKE '%HR%' THEN 'HR'
            ELSE 'Other'
        END as division
    FROM assets 
    WHERE current_user IS NOT NULL 
    ORDER BY division
")->fetchAll(PDO::FETCH_COLUMN);

$item_types = $db->query("
    SELECT DISTINCT type FROM assets ORDER BY type
")->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Input Service Ticket</title>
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
            letter-spacing: 0.5px;
        }

        .form-container {
            max-width: 700px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            margin-bottom: 30px;
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            border-radius: 15px 15px 0 0;
            padding: 25px;
            font-weight: 600;
        }

        .card-body {
            padding: 30px;
        }

        .form-label {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 10px 15px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.15);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            color: white;
            font-weight: 600;
            padding: 12px 40px;
            border-radius: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
            width: 100%;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
            color: white;
        }

        .btn-back {
            background: #6c757d;
            border: none;
            color: white;
            font-weight: 600;
            padding: 12px 40px;
            border-radius: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
            width: 100%;
            margin-bottom: 10px;
        }

        .btn-back:hover {
            background: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            color: white;
            text-decoration: none;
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

        .required {
            color: var(--danger-color);
        }

        .form-text {
            font-size: 0.85rem;
            color: #6c757d;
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
                <span class="nav-link text-white">Admin: <?php echo $_SESSION['admin_name'] ?? 'Admin'; ?></span>
                <a class="nav-link text-white" href="admin_logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="form-container">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-plus-circle"></i> Form Input Service Ticket
            </div>
            <div class="card-body">
                <?php if ($error_message): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success_message): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="bi bi-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <!-- Nama User -->
                    <div class="form-group">
                        <label for="user_name" class="form-label">
                            Nama User <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="user_name" 
                            name="user_name" 
                            value="<?php echo $_POST['user_name'] ?? ''; ?>"
                            placeholder="Contoh: John Doe"
                            required
                        >
                    </div>

                    <!-- Divisi -->
                    <div class="form-group">
                        <label for="division" class="form-label">
                            Divisi <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="division" 
                            name="division" 
                            value="<?php echo $_POST['division'] ?? ''; ?>"
                            placeholder="Contoh: IT, HR, Finance"
                            required
                        >
                    </div>

                    <!-- Kode Inventory -->
                    <div class="form-group">
                        <label for="inventory_code" class="form-label">
                            Kode Inventory <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="inventory_code" 
                            name="inventory_code" 
                            value="<?php echo $_POST['inventory_code'] ?? ''; ?>"
                            placeholder="Contoh: LT-2024-001"
                            required
                        >
                    </div>

                    <!-- Jenis Barang -->
                    <div class="form-group">
                        <label for="item_type" class="form-label">
                            Jenis Barang <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="item_type" 
                            name="item_type" 
                            value="<?php echo $_POST['item_type'] ?? ''; ?>"
                            placeholder="Contoh: Laptop, Monitor, Printer"
                            required
                        >
                    </div>

                    <!-- Serial Number -->
                    <div class="form-group">
                        <label for="serial_number" class="form-label">
                            Serial Number (SN)
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="serial_number" 
                            name="serial_number" 
                            value="<?php echo $_POST['serial_number'] ?? ''; ?>"
                            placeholder="Contoh: SN123456789"
                        >
                        <small class="form-text">Opsional - jika ada</small>
                    </div>

                    <!-- Keluhan -->
                    <div class="form-group">
                        <label for="complaint" class="form-label">
                            Keluhan <span class="required">*</span>
                        </label>
                        <textarea 
                            class="form-control" 
                            id="complaint" 
                            name="complaint" 
                            rows="5"
                            placeholder="Deskripsikan keluhan/masalah dengan detail..."
                            required><?php echo $_POST['complaint'] ?? ''; ?></textarea>
                    </div>

                    <!-- Button -->
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-submit btn-primary">
                            <i class="bi bi-check-lg"></i> Buat Service Ticket
                        </button>
                        <a href="service_management.php" class="btn btn-back">
                            <i class="bi bi-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
