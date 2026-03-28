<?php
// get_asset_details.php
require_once 'config.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    echo '<div class="alert alert-danger">Unauthorized access</div>';
    exit;
}

$asset_id = $_GET['id'] ?? 0;
$db = getDB();

// Get asset details
$stmt = $db->prepare("SELECT * FROM assets WHERE id = ?");
$stmt->execute([$asset_id]);
$asset = $stmt->fetch();

if (!$asset) {
    echo '<div class="alert alert-danger">Asset not found</div>';
    exit;
}

// Get loan history for this asset
$stmt = $db->prepare("
    SELECT * FROM loans 
    WHERE asset_code = ? 
    ORDER BY request_date DESC 
    LIMIT 10
");
$stmt->execute([$asset['asset_code']]);
$loan_history = $stmt->fetchAll();

// Get maintenance history
$stmt = $db->query("
    SELECT * FROM maintenance_logs 
    WHERE asset_code = ? 
    ORDER BY maintenance_date DESC 
    LIMIT 5
");
$stmt->execute([$asset['asset_code']]);
$maintenance_history = $stmt->fetchAll();
?>

<div class="row">
    <div class="col-md-6">
        <h5>Basic Information</h5>
        <table class="table table-sm">
            <tr>
                <th width="40%">Asset Code:</th>
                <td><?php echo htmlspecialchars($asset['asset_code']); ?></td>
            </tr>
            <tr>
                <th>Type:</th>
                <td><?php echo htmlspecialchars($asset['type']); ?></td>
            </tr>
            <tr>
                <th>Brand/Model:</th>
                <td><?php echo htmlspecialchars($asset['brand'] . ' ' . $asset['model']); ?></td>
            </tr>
            <tr>
                <th>Status:</th>
                <td>
                    <?php 
                    $status_class = strtolower($asset['status']);
                    echo "<span class='status-badge status-$status_class'>{$asset['status']}</span>";
                    ?>
                </td>
            </tr>
            <tr>
                <th>Current User:</th>
                <td><?php echo htmlspecialchars($asset['current_user'] ?: '-'); ?></td>
            </tr>
            <tr>
                <th>Location:</th>
                <td><?php echo htmlspecialchars($asset['location'] ?: '-'); ?></td>
            </tr>
            <tr>
                <th>Condition:</th>
                <td>
                    <?php if($asset['condition']): 
                        $condition_class = strtolower($asset['condition']);
                        echo "<span class='condition-badge condition-$condition_class'>{$asset['condition']}</span>";
                    endif; ?>
                </td>
            </tr>
        </table>
    </div>
    
    <div class="col-md-6">
        <h5>Specifications</h5>
        <table class="table table-sm">
            <?php if($asset['processor']): ?>
            <tr>
                <th width="40%">Processor:</th>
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
            <?php if($asset['last_maintenance']): ?>
            <tr>
                <th>Last Maintenance:</th>
                <td><?php echo date('d M Y', strtotime($asset['last_maintenance'])); ?></td>
            </tr>
            <?php endif; ?>
            <?php if($asset['next_maintenance']): ?>
            <tr>
                <th>Next Maintenance:</th>
                <td><?php echo date('d M Y', strtotime($asset['next_maintenance'])); ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<div class="row mt-3">
    <div class="col-12">
        <h5>Notes</h5>
        <div class="card">
            <div class="card-body">
                <?php echo nl2br(htmlspecialchars($asset['notes'] ?: 'No notes available')); ?>
            </div>
        </div>
    </div>
</div>

<?php if(!empty($loan_history)): ?>
<div class="row mt-4">
    <div class="col-12">
        <h5>Recent Loan History</h5>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Borrower</th>
                        <th>Status</th>
                        <th>Return Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($loan_history as $loan): ?>
                    <tr>
                        <td><?php echo date('d M Y', strtotime($loan['request_date'])); ?></td>
                        <td><?php echo htmlspecialchars($loan['full_name']); ?></td>
                        <td>
                            <?php 
                            $status_class = strtolower($loan['status']);
                            echo "<span class='badge bg-" . ($status_class == 'approved' ? 'success' : ($status_class == 'pending' ? 'warning' : 'secondary')) . "'>" . ucfirst($loan['status']) . "</span>";
                            ?>
                        </td>
                        <td>
                            <?php echo $loan['expected_return_date'] ? date('d M Y', strtotime($loan['expected_return_date'])) : '-'; ?>
                            <?php if($loan['actual_return_date']): ?>
                                <br><small class="text-muted">Actual: <?php echo date('d M Y', strtotime($loan['actual_return_date'])); ?></small>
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

<div class="mt-3">
    <a href="asset_report.php?asset_id=<?php echo $asset['id']; ?>" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-file-earmark-text"></i> Generate Full Report
    </a>
    <a href="maintenance_log.php?asset_code=<?php echo urlencode($asset['asset_code']); ?>" class="btn btn-sm btn-outline-warning">
        <i class="bi bi-tools"></i> Log Maintenance
    </a>
</div>