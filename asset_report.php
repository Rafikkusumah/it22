<?php
// asset_report.php
require_once 'config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

$asset_id = $_GET['asset_id'] ?? 0;
$db = getDB();

// Get asset details
$stmt = $db->prepare("SELECT * FROM assets WHERE id = ?");
$stmt->execute([$asset_id]);
$asset = $stmt->fetch();

if (!$asset) {
    header('Location: asset_management.php');
    exit;
}

// Get complete loan history
$stmt = $db->prepare("
    SELECT * FROM loans 
    WHERE asset_code = ? 
    ORDER BY request_date DESC
");
$stmt->execute([$asset['asset_code']]);
$loan_history = $stmt->fetchAll();

// Get maintenance history
$stmt = $db->prepare("
    SELECT * FROM maintenance_logs 
    WHERE asset_code = ? 
    ORDER BY maintenance_date DESC
");
$stmt->execute([$asset['asset_code']]);
$maintenance_history = $stmt->fetchAll();

// Calculate statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_loans,
        SUM(CASE WHEN status = 'Returned' THEN 1 ELSE 0 END) as returned_loans,
        SUM(CASE WHEN status = 'Approved' AND expected_return_date < CURDATE() THEN 1 ELSE 0 END) as overdue_loans
    FROM loans 
    WHERE asset_code = ?
");
$stmt->execute([$asset['asset_code']]);
$stats = $stmt->fetch();

// Generate PDF report if requested
if (isset($_GET['export']) && $_GET['export'] == 'pdf') {
    require_once 'tcpdf/tcpdf.php';
    
    // Create PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator('IT Loan System');
    $pdf->SetAuthor('IT Department');
    $pdf->SetTitle('Asset Report - ' . $asset['asset_code']);
    $pdf->SetSubject('Asset Management Report');
    
    // Add a page
    $pdf->AddPage();
    
    // Set font
    $pdf->SetFont('helvetica', '', 10);
    
    // Content
    $html = '<h1>Asset Report: ' . $asset['asset_code'] . '</h1>';
    $html .= '<h3>' . $asset['brand'] . ' ' . $asset['model'] . '</h3>';
    $html .= '<hr>';
    
    $html .= '<h4>Asset Details</h4>';
    $html .= '<table border="1" cellpadding="5">';
    $html .= '<tr><td width="30%"><strong>Asset Code:</strong></td><td>' . $asset['asset_code'] . '</td></tr>';
    $html .= '<tr><td><strong>Type:</strong></td><td>' . $asset['type'] . '</td></tr>';
    $html .= '<tr><td><strong>Brand/Model:</strong></td><td>' . $asset['brand'] . ' ' . $asset['model'] . '</td></tr>';
    $html .= '<tr><td><strong>Status:</strong></td><td>' . $asset['status'] . '</td></tr>';
    $html .= '<tr><td><strong>Condition:</strong></td><td>' . $asset['condition'] . '</td></tr>';
    $html .= '<tr><td><strong>Location:</strong></td><td>' . $asset['location'] . '</td></tr>';
    $html .= '</table>';
    
    if ($loan_history) {
        $html .= '<h4>Loan History</h4>';
        $html .= '<table border="1" cellpadding="5">';
        $html .= '<tr><th>Date</th><th>Borrower</th><th>Status</th><th>Expected Return</th><th>Actual Return</th></tr>';
        
        foreach ($loan_history as $loan) {
            $html .= '<tr>';
            $html .= '<td>' . date('d M Y', strtotime($loan['request_date'])) . '</td>';
            $html .= '<td>' . $loan['full_name'] . '</td>';
            $html .= '<td>' . $loan['status'] . '</td>';
            $html .= '<td>' . ($loan['expected_return_date'] ? date('d M Y', strtotime($loan['expected_return_date'])) : '-') . '</td>';
            $html .= '<td>' . ($loan['actual_return_date'] ? date('d M Y', strtotime($loan['actual_return_date'])) : '-') . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</table>';
    }
    
    // Output PDF
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output('asset_report_' . $asset['asset_code'] . '.pdf', 'D');
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asset Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">IT Loan System</a>
            <div class="navbar-nav">
                <a href="asset_management.php" class="btn btn-outline-light btn-sm">Back to Assets</a>
            </div>
        </div>
    </nav>
    
    <div class="container mt-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Asset Report: <?php echo htmlspecialchars($asset['asset_code']); ?></h4>
                <div>
                    <a href="asset_report.php?asset_id=<?php echo $asset_id; ?>&export=pdf" 
                       class="btn btn-danger">
                        <i class="bi bi-file-earmark-pdf"></i> Export PDF
                    </a>
                </div>
            </div>
            <div class="card-body">
                <!-- Asset Details -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h5>Basic Information</h5>
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">Asset Code:</th>
                                <td><?php echo htmlspecialchars($asset['asset_code']); ?></td>
                            </tr>
                            <tr>
                                <th>Type:</th>
                                <td><?php echo htmlspecialchars($asset['type']); ?></td>
                            </tr>
                            <tr>
                                <th>Brand:</th>
                                <td><?php echo htmlspecialchars($asset['brand']); ?></td>
                            </tr>
                            <tr>
                                <th>Model:</th>
                                <td><?php echo htmlspecialchars($asset['model']); ?></td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td>
                                    <?php 
                                    $status_class = strtolower($asset['status']);
                                    echo "<span class='badge bg-" . ($status_class == 'available' ? 'success' : ($status_class == 'loan' ? 'warning' : 'danger')) . "'>" . $asset['status'] . "</span>";
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Current User:</th>
                                <td><?php echo htmlspecialchars($asset['current_user'] ?: '-'); ?></td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="col-md-6">
                        <h5>Specifications & Dates</h5>
                        <table class="table table-bordered">
                            <?php if($asset['processor']): ?>
                            <tr>
                                <th width="30%">Processor:</th>
                                <td><?php echo htmlspecialchars($asset['processor']); ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if($asset['ram']): ?>
                            <tr>
                                <th>RAM:</th>
                                <td><?php echo htmlspecialchars($asset['ram']); ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if($asset['storage']): ?>
                            <tr>
                                <th>Storage:</th>
                                <td><?php echo htmlspecialchars($asset['storage']); ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <th>Purchase Date:</th>
                                <td><?php echo $asset['purchase_date'] ? date('d M Y', strtotime($asset['purchase_date'])) : '-'; ?></td>
                            </tr>
                            <tr>
                                <th>Warranty Expiry:</th>
                                <td class="<?php echo (strtotime($asset['warranty_expiry']) < time() ? 'text-danger' : ''); ?>">
                                    <?php echo $asset['warranty_expiry'] ? date('d M Y', strtotime($asset['warranty_expiry'])) : '-'; ?>
                                    <?php if($asset['warranty_expiry'] && strtotime($asset['warranty_expiry']) < time()): ?>
                                        <span class="badge bg-danger ms-2">Expired</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h5>Usage Statistics</h5>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="card bg-primary text-white">
                                    <div class="card-body text-center">
                                        <h6 class="card-title">Total Loans</h6>
                                        <h3><?php echo $stats['total_loans'] ?? 0; ?></h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-success text-white">
                                    <div class="card-body text-center">
                                        <h6 class="card-title">Returned Loans</h6>
                                        <h3><?php echo $stats['returned_loans'] ?? 0; ?></h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-warning text-dark">
                                    <div class="card-body text-center">
                                        <h6 class="card-title">Current Loans</h6>
                                        <h3><?php echo ($stats['total_loans'] ?? 0) - ($stats['returned_loans'] ?? 0); ?></h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-danger text-white">
                                    <div class="card-body text-center">
                                        <h6 class="card-title">Overdue Loans</h6>
                                        <h3><?php echo $stats['overdue_loans'] ?? 0; ?></h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Loan History -->
                <?php if($loan_history): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <h5>Loan History</h5>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Request Date</th>
                                        <th>Borrower</th>
                                        <th>Email</th>
                                        <th>Status</th>
                                        <th>Expected Return</th>
                                        <th>Actual Return</th>
                                        <th>Approved By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($loan_history as $index => $loan): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo date('d M Y H:i', strtotime($loan['request_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($loan['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($loan['email']); ?></td>
                                        <td>
                                            <?php 
                                            $status_class = strtolower($loan['status']);
                                            echo "<span class='badge bg-" . ($status_class == 'approved' ? 'success' : ($status_class == 'pending' ? 'warning' : 'secondary')) . "'>" . ucfirst($loan['status']) . "</span>";
                                            ?>
                                        </td>
                                        <td><?php echo date('d M Y', strtotime($loan['expected_return_date'])); ?></td>
                                        <td>
                                            <?php if($loan['actual_return_date']): ?>
                                                <?php echo date('d M Y', strtotime($loan['actual_return_date'])); ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($loan['approved_by']): 
                                                $stmt = $db->prepare("SELECT username FROM users WHERE id = ?");
                                                $stmt->execute([$loan['approved_by']]);
                                                $admin = $stmt->fetch();
                                                echo $admin['username'] ?? '-';
                                            else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Maintenance History -->
                <?php if($maintenance_history): ?>
                <div class="row">
                    <div class="col-12">
                        <h5>Maintenance History</h5>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Description</th>
                                        <th>Cost</th>
                                        <th>Technician</th>
                                        <th>Next Maintenance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($maintenance_history as $index => $maintenance): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo date('d M Y', strtotime($maintenance['maintenance_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($maintenance['maintenance_type']); ?></td>
                                        <td><?php echo htmlspecialchars($maintenance['description']); ?></td>
                                        <td>$<?php echo number_format($maintenance['cost'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($maintenance['technician']); ?></td>
                                        <td>
                                            <?php if($maintenance['next_maintenance_date']): ?>
                                                <?php echo date('d M Y', strtotime($maintenance['next_maintenance_date'])); ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Notes -->
                <?php if($asset['notes']): ?>
                <div class="row mt-4">
                    <div class="col-12">
                        <h5>Additional Notes</h5>
                        <div class="card">
                            <div class="card-body">
                                <?php echo nl2br(htmlspecialchars($asset['notes'])); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="card-footer text-center">
                <small class="text-muted">Report generated on <?php echo date('d F Y H:i:s'); ?></small>
            </div>
        </div>
    </div>
</body>
</html>