<?php
// get_loan_details.php - PERBAIKAN: Sesuaikan dengan struktur database
require_once 'config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

if (!isset($_GET['id'])) {
    header('HTTP/1.1 400 Bad Request');
    exit;
}

$db = getDB();
$loan_id = intval($_GET['id']);

$sql = "
    SELECT 
        l.*,
        a.type as asset_type,
        a.brand as asset_brand,
        a.model as asset_model,
        a.processor as asset_processor,
        a.ram as asset_ram,
        a.storage as asset_storage,
        a.location as asset_location,
        u.username as approved_by_name
    FROM loans l
    JOIN assets a ON l.asset_code = a.asset_code
    LEFT JOIN users u ON l.approved_by = u.id
    WHERE l.id = ?
";

$stmt = $db->prepare($sql);
$stmt->execute([$loan_id]);
$loan = $stmt->fetch();

if (!$loan) {
    echo '<div class="alert alert-danger">Data peminjaman tidak ditemukan!</div>';
    exit;
}

$status_class = strtolower($loan['status']);
$is_overdue = ($loan['status'] == 'Approved' && 
               strtotime($loan['expected_return_date']) < time());
?>

<div class="container-fluid">
    <div class="row">
        <!-- Left Column: Loan Info -->
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i> Informasi Peminjaman</h6>
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">ID Peminjaman:</div>
                        <div class="col-sm-8">#<?php echo $loan['id']; ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Tanggal Request:</div>
                        <div class="col-sm-8">
                            <?php echo date('d M Y H:i', strtotime($loan['request_date'])); ?>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Status:</div>
                        <div class="col-sm-8">
                            <span class="status-badge status-<?php echo $status_class; ?>">
                                <i class="fas fa-circle" style="font-size: 8px;"></i>
                                <?php echo $loan['status']; ?>
                            </span>
                            <?php if($is_overdue): ?>
                                <span class="badge bg-danger ms-2">Terlambat</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if($loan['approved_at']): ?>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Disetujui Pada:</div>
                        <div class="col-sm-8">
                            <?php echo date('d M Y H:i', strtotime($loan['approved_at'])); ?>
                        </div>
                    </div>
                    <?php if($loan['approved_by_name']): ?>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Disetujui Oleh:</div>
                        <div class="col-sm-8">
                            <?php echo htmlspecialchars($loan['approved_by_name']); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                    <?php if($loan['actual_return_date']): ?>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Dikembalikan Pada:</div>
                        <div class="col-sm-8">
                            <?php echo date('d M Y', strtotime($loan['actual_return_date'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-user me-2"></i> Informasi Peminjam</h6>
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Nama Lengkap:</div>
                        <div class="col-sm-8"><?php echo htmlspecialchars($loan['full_name']); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Email:</div>
                        <div class="col-sm-8"><?php echo htmlspecialchars($loan['email']); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Nomor WhatsApp:</div>
                        <div class="col-sm-8"><?php echo htmlspecialchars($loan['wa_number']); ?></div>
                    </div>
                    <?php if($loan['note']): ?>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Catatan:</div>
                        <div class="col-sm-8">
                            <div class="alert alert-light">
                                <?php echo nl2br(htmlspecialchars($loan['note'])); ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Right Column: Asset Info -->
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-laptop me-2"></i> Informasi Asset</h6>
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Kode Asset:</div>
                        <div class="col-sm-8"><?php echo htmlspecialchars($loan['asset_code']); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Jenis:</div>
                        <div class="col-sm-8"><?php echo htmlspecialchars($loan['asset_type']); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Brand/Model:</div>
                        <div class="col-sm-8">
                            <?php echo htmlspecialchars($loan['asset_brand']); ?> 
                            <?php echo htmlspecialchars($loan['asset_model']); ?>
                        </div>
                    </div>
                    <?php if($loan['asset_processor']): ?>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Processor:</div>
                        <div class="col-sm-8"><?php echo htmlspecialchars($loan['asset_processor']); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if($loan['asset_ram']): ?>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">RAM:</div>
                        <div class="col-sm-8"><?php echo htmlspecialchars($loan['asset_ram']); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if($loan['asset_storage']): ?>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Storage:</div>
                        <div class="col-sm-8"><?php echo htmlspecialchars($loan['asset_storage']); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if($loan['asset_location']): ?>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Lokasi:</div>
                        <div class="col-sm-8"><?php echo htmlspecialchars($loan['asset_location']); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-calendar-alt me-2"></i> Jadwal Peminjaman</h6>
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Tanggal Pinjam:</div>
                        <div class="col-sm-8">
                            <?php echo date('d M Y', strtotime($loan['request_date'])); ?>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Harus Kembali:</div>
                        <div class="col-sm-8">
                            <?php echo date('d M Y', strtotime($loan['expected_return_date'])); ?>
                            <?php if($is_overdue): ?>
                                <span class="badge bg-danger ms-2">
                                    Terlambat <?php echo floor((time() - strtotime($loan['expected_return_date'])) / (60*60*24)); ?> hari
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if($loan['actual_return_date']): ?>
                    <div class="row mb-2">
                        <div class="col-sm-4 fw-bold">Dikembalikan:</div>
                        <div class="col-sm-8">
                            <?php echo date('d M Y', strtotime($loan['actual_return_date'])); ?>
                            <?php 
                            if (strtotime($loan['actual_return_date']) > strtotime($loan['expected_return_date'])) {
                                $days_late = floor((strtotime($loan['actual_return_date']) - strtotime($loan['expected_return_date'])) / (60*60*24));
                                echo '<span class="badge bg-warning ms-2">Terlambat ' . $days_late . ' hari</span>';
                            }
                            ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>