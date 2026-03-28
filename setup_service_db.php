<?php
// setup_service_db.php - Setup Database untuk Service Tracking
// AKSES FILE INI SEKALI SAJA DI: http://your-domain.com/setup_service_db.php

require_once 'config.php';

if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Service Database Setup</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
        <style>
            body {
                background: linear-gradient(135deg, rgba(67, 97, 238, 0.1) 0%, rgba(58, 12, 163, 0.1) 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                font-family: 'Poppins', sans-serif;
            }
            .setup-card {
                background: white;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
                max-width: 600px;
                width: 100%;
            }
            .header-icon {
                font-size: 3rem;
                color: #4361ee;
                margin-bottom: 20px;
            }
            .btn-setup {
                background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
                color: white;
                border: none;
                padding: 12px 30px;
                border-radius: 8px;
                font-weight: 600;
                transition: all 0.3s ease;
            }
            .btn-setup:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
                color: white;
            }
            .tables-list {
                background: #f8f9fa;
                border-radius: 8px;
                padding: 15px;
                margin-bottom: 20px;
            }
            .table-item {
                display: flex;
                align-items: center;
                padding: 8px 0;
                border-bottom: 1px solid #dee2e6;
            }
            .table-item:last-child {
                border-bottom: none;
            }
            .table-item i {
                color: #4361ee;
                margin-right: 10px;
                font-size: 1.2rem;
            }
        </style>
    </head>
    <body>
        <div class="setup-card">
            <div class="text-center">
                <div class="header-icon">
                    <i class="bi bi-database"></i>
                </div>
                <h1 class="mb-3" style="color: #212529; font-weight: 700;">Service Database Setup</h1>
                <p class="text-muted mb-4">Buat tabel-tabel yang diperlukan untuk fitur Service Tracking</p>
            </div>

            <div class="tables-list">
                <h5 class="mb-3" style="color: #212529; font-weight: 600;">Tabel yang akan dibuat:</h5>
                <div class="table-item">
                    <i class="bi bi-table"></i>
                    <span><strong>service_tickets</strong> - Menyimpan data service tickets</span>
                </div>
                <div class="table-item">
                    <i class="bi bi-table"></i>
                    <span><strong>service_logs</strong> - Menyimpan history/timeline service</span>
                </div>
            </div>

            <div class="alert alert-info" role="alert">
                <i class="bi bi-info-circle me-2"></i>
                <strong>Informasi:</strong> Proses ini akan membuat tabel baru jika belum ada. Jika tabel sudah ada, tidak akan ada perubahan.
            </div>

            <div class="text-center">
                <a href="?confirm=yes" class="btn btn-setup">
                    <i class="bi bi-check-circle me-2"></i> Setup Database
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Jalankan setup
$db = getDB();
$errors = [];
$success = [];

try {
    // Buat tabel service_tickets
    $db->exec("
        CREATE TABLE IF NOT EXISTS service_tickets (
            id INT PRIMARY KEY AUTO_INCREMENT,
            ticket_number VARCHAR(50) UNIQUE NOT NULL,
            user_name VARCHAR(100) NOT NULL,
            division VARCHAR(100) NOT NULL,
            inventory_code VARCHAR(50) NOT NULL,
            item_type VARCHAR(100) NOT NULL,
            serial_number VARCHAR(100),
            complaint TEXT NOT NULL,
            status ENUM(
                'Input Data',
                'Waiting TISA',
                'Waiting ITRF',
                'Waiting Courier Pickup',
                'In Service',
                'Closed'
            ) DEFAULT 'Input Data',
            vendor_name VARCHAR(100),
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            closed_at TIMESTAMP NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    $success[] = "Tabel service_tickets berhasil dibuat/diverifikasi";

    // Buat tabel service_logs
    $db->exec("
        CREATE TABLE IF NOT EXISTS service_logs (
            id INT PRIMARY KEY AUTO_INCREMENT,
            service_ticket_id INT NOT NULL,
            stage VARCHAR(50) NOT NULL,
            stage_name VARCHAR(100) NOT NULL,
            completed_date TIMESTAMP NULL,
            notes TEXT,
            updated_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (service_ticket_id) REFERENCES service_tickets(id) ON DELETE CASCADE,
            INDEX idx_ticket (service_ticket_id),
            INDEX idx_stage (stage)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    $success[] = "Tabel service_logs berhasil dibuat/diverifikasi";

} catch (Exception $e) {
    $errors[] = "Error: " . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Result</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.1) 0%, rgba(58, 12, 163, 0.1) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Poppins', sans-serif;
        }
        .result-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
            max-width: 600px;
            width: 100%;
        }
        .success-icon {
            font-size: 3rem;
            color: #2ecc71;
            margin-bottom: 20px;
        }
        .error-icon {
            font-size: 3rem;
            color: #e74c3c;
            margin-bottom: 20px;
        }
        .message-list {
            margin-bottom: 20px;
        }
        .message-item {
            padding: 10px 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            border-left: 4px solid #2ecc71;
            background-color: #d4edda;
            color: #155724;
        }
        .message-item.error {
            border-left-color: #e74c3c;
            background-color: #f8d7da;
            color: #721c24;
        }
        .btn-back {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
            color: white;
        }
    </style>
</head>
<body>
    <div class="result-card text-center">
        <?php if (empty($errors)): ?>
            <div class="success-icon">
                <i class="bi bi-check-circle"></i>
            </div>
            <h1 style="color: #2ecc71; margin-bottom: 20px;">Setup Berhasil!</h1>
        <?php else: ?>
            <div class="error-icon">
                <i class="bi bi-x-circle"></i>
            </div>
            <h1 style="color: #e74c3c; margin-bottom: 20px;">Setup Gagal</h1>
        <?php endif; ?>

        <div class="message-list text-start">
            <?php foreach ($success as $msg): ?>
                <div class="message-item">
                    <i class="bi bi-check-circle me-2"></i> <?php echo htmlspecialchars($msg); ?>
                </div>
            <?php endforeach; ?>

            <?php foreach ($errors as $msg): ?>
                <div class="message-item error">
                    <i class="bi bi-exclamation-circle me-2"></i> <?php echo htmlspecialchars($msg); ?>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="text-muted mb-4">
            Database siap untuk fitur Service Tracking. Anda sekarang bisa mengakses:
            <br><strong>Dashboard Admin > Service Track</strong>
        </p>

        <a href="admin_dashboard.php" class="btn btn-back">
            <i class="bi bi-arrow-left me-2"></i> Kembali ke Dashboard
        </a>
    </div>

    <script>
        // Auto redirect after 3 seconds if successful
        <?php if (empty($errors)): ?>
        setTimeout(function() {
            window.location.href = 'admin_dashboard.php';
        }, 3000);
        <?php endif; ?>
    </script>
</body>
</html>
