<?php
// request_loan.php
require_once 'config.php';

$asset_code = $_GET['asset_code'] ?? '';

// Check if asset exists and is available
$db = getDB();
$stmt = $db->prepare("SELECT * FROM assets WHERE asset_code = ? AND status = 'Available'");
$stmt->execute([$asset_code]);
$asset = $stmt->fetch();

if (!$asset) {
    $_SESSION['error'] = "Asset tidak tersedia atau sudah dipinjam!";
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $wa_number = trim($_POST['wa_number']);
    $expected_return_date = $_POST['expected_return_date'];
    $note = trim($_POST['note']);
    
    // Validation
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = "Nama lengkap wajib diisi";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email valid wajib diisi";
    }
    
    if (empty($wa_number)) {
        $errors[] = "Nomor WhatsApp wajib diisi";
    }
    
    if (empty($expected_return_date)) {
        $errors[] = "Tanggal pengembalian wajib diisi";
    } elseif (strtotime($expected_return_date) <= time()) {
        $errors[] = "Tanggal pengembalian harus setelah hari ini";
    }
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Insert loan request
            $stmt = $db->prepare("
                INSERT INTO loans (asset_code, full_name, email, wa_number, expected_return_date, note)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$asset_code, $full_name, $email, $wa_number, $expected_return_date, $note]);
            
            // Update asset status to Loan (pending approval)
            $stmt = $db->prepare("
                UPDATE assets SET status = 'Loan' WHERE asset_code = ?
            ");
            $stmt->execute([$asset_code]);
            
            $db->commit();
            
            $_SESSION['success'] = "Permintaan peminjaman berhasil dikirim! Menunggu persetujuan admin.";
            header('Location: index.php');
            exit;
            
        } catch(Exception $e) {
            $db->rollBack();
            $error = "Terjadi kesalahan: " . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Peminjaman - <?php echo htmlspecialchars($asset_code); ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📝</text></svg>">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-laptop"></i> IT Asset Loan System
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="bi bi-arrow-left"></i> Kembali ke Daftar Asset
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Asset Info Card -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-info-circle"></i> Informasi Asset
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%" class="fw-bold">Kode Asset:</td>
                                        <td><?php echo htmlspecialchars($asset['asset_code']); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Tipe:</td>
                                        <td><?php echo htmlspecialchars($asset['type']); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Brand:</td>
                                        <td><?php echo htmlspecialchars($asset['brand'] ?: '-'); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Model:</td>
                                        <td><?php echo htmlspecialchars($asset['model'] ?: '-'); ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <?php if($asset['processor']): ?>
                                    <tr>
                                        <td width="40%" class="fw-bold">Processor:</td>
                                        <td><?php echo htmlspecialchars($asset['processor']); ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if($asset['ram']): ?>
                                    <tr>
                                        <td class="fw-bold">RAM:</td>
                                        <td><?php echo htmlspecialchars($asset['ram']); ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if($asset['storage']): ?>
                                    <tr>
                                        <td class="fw-bold">Storage:</td>
                                        <td><?php echo htmlspecialchars($asset['storage']); ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td class="fw-bold">Status:</td>
                                        <td>
                                            <span class="status-badge status-available">
                                                <i class="bi bi-check-circle"></i> Available
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Loan Request Form -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-clipboard-check"></i> Formulir Peminjaman Asset
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(isset($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" class="needs-validation" novalidate>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="asset_code" class="form-label">
                                        <i class="bi bi-tag"></i> Kode Asset
                                    </label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="asset_code" 
                                           value="<?php echo htmlspecialchars($asset_code); ?>" 
                                           readonly>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="full_name" class="form-label">
                                        <i class="bi bi-person"></i> Nama Lengkap *
                                    </label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="full_name" 
                                           name="full_name" 
                                           required
                                           value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                                           placeholder="Masukkan nama lengkap Anda">
                                    <div class="invalid-feedback">
                                        Nama lengkap wajib diisi.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">
                                        <i class="bi bi-envelope"></i> Alamat Email *
                                    </label>
                                    <input type="email" 
                                           class="form-control" 
                                           id="email" 
                                           name="email" 
                                           required
                                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                           placeholder="contoh@email.com">
                                    <div class="invalid-feedback">
                                        Email valid wajib diisi.
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="wa_number" class="form-label">
                                        <i class="bi bi-whatsapp"></i> Nomor WhatsApp *
                                    </label>
                                    <input type="tel" 
                                           class="form-control" 
                                           id="wa_number" 
                                           name="wa_number" 
                                           required
                                           value="<?php echo htmlspecialchars($_POST['wa_number'] ?? ''); ?>"
                                           placeholder="08xxxxxxxxxx">
                                    <div class="invalid-feedback">
                                        Nomor WhatsApp wajib diisi.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="expected_return_date" class="form-label">
                                    <i class="bi bi-calendar-event"></i> Tanggal Pengembalian yang Diharapkan *
                                </label>
                                <input type="date" 
                                       class="form-control" 
                                       id="expected_return_date" 
                                       name="expected_return_date" 
                                       required
                                       value="<?php echo htmlspecialchars($_POST['expected_return_date'] ?? ''); ?>"
                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                                <div class="form-text">
                                    <i class="bi bi-info-circle"></i> 
                                    Pilih tanggal minimal 1 hari dari hari ini
                                </div>
                                <div class="invalid-feedback">
                                    Tanggal pengembalian wajib diisi.
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="note" class="form-label">
                                    <i class="bi bi-chat-text"></i> Catatan (Opsional)
                                </label>
                                <textarea class="form-control" 
                                          id="note" 
                                          name="note" 
                                          rows="4"
                                          placeholder="Tuliskan keperluan atau catatan tambahan..."><?php echo htmlspecialchars($_POST['note'] ?? ''); ?></textarea>
                                <div class="form-text">
                                    <i class="bi bi-lightbulb"></i> 
                                    Jelaskan keperluan peminjaman untuk mempercepat proses persetujuan
                                </div>
                            </div>
                            
                            <!-- Terms and Conditions -->
                            <div class="card bg-light mb-4">
                                <div class="card-body">
                                    <h6 class="card-title">
                                        <i class="bi bi-shield-check"></i> Syarat dan Ketentuan
                                    </h6>
                                    <ul class="small mb-3">
                                        <li>Asset harus dikembalikan dalam kondisi baik</li>
                                        <li>Peminjam bertanggung jawab atas kerusakan atau kehilangan</li>
                                        <li>Keterlambatan pengembalian akan dikenakan sanksi</li>
                                        <li>Admin berhak menolak permintaan tanpa pemberitahuan</li>
                                    </ul>
                                    <div class="form-check">
                                        <input class="form-check-input" 
                                               type="checkbox" 
                                               id="agree_terms" 
                                               required>
                                        <label class="form-check-label" for="agree_terms">
                                            Saya menyetujui syarat dan ketentuan di atas *
                                        </label>
                                        <div class="invalid-feedback">
                                            Anda harus menyetujui syarat dan ketentuan.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-left"></i> Batal
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send"></i> Kirim Permintaan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Help Section -->
                <div class="card mt-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h6 class="mb-2">
                                    <i class="bi bi-question-circle"></i> Butuh Bantuan?
                                </h6>
                                <p class="text-muted small mb-0">
                                    Jika Anda mengalami kesulitan dalam mengisi formulir atau memiliki pertanyaan, 
                                    silakan hubungi administrator sistem.
                                </p>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <a href="mailto:admin@company.com" class="btn btn-outline-info btn-sm">
                                    <i class="bi bi-envelope"></i> Hubungi Admin
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                const forms = document.getElementsByClassName('needs-validation');
                Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                            
                            // Focus on first invalid field
                            const firstInvalidField = form.querySelector(':invalid');
                            if (firstInvalidField) {
                                firstInvalidField.focus();
                                firstInvalidField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();

        // Format WhatsApp number
        document.getElementById('wa_number').addEventListener('input', function() {
            let value = this.value.replace(/\D/g, ''); // Remove non-digits
            
            // Add country code if not present
            if (value.startsWith('8')) {
                value = '0' + value;
            }
            
            this.value = value;
        });

        // Set minimum date for return date
        const today = new Date();
        const tomorrow = new Date(today);
        tomorrow.setDate(tomorrow.getDate() + 1);
        document.getElementById('expected_return_date').min = tomorrow.toISOString().split('T')[0];

        // Auto-focus first input
        document.getElementById('full_name').focus();

        // Add loading state to submit button
        document.querySelector('form').addEventListener('submit', function() {
            if (this.checkValidity()) {
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengirim...';
                submitBtn.disabled = true;
                
                // Reset after 10 seconds as fallback
                setTimeout(function() {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 10000);
            }
        });

        // Real-time validation feedback
        const inputs = document.querySelectorAll('.form-control, .form-check-input');
        inputs.forEach(function(input) {
            input.addEventListener('blur', function() {
                if (this.checkValidity()) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            });

            input.addEventListener('input', function() {
                if (this.classList.contains('is-invalid') && this.checkValidity()) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                }
            });
        });
    </script>
</body>
</html>