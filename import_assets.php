<?php
// import_assets.php
require_once 'config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

$db = getDB();
$message = '';
$import_count = 0;
$error_count = 0;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['import_file'])) {
    $file = $_FILES['import_file'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $file_type = pathinfo($file['name'], PATHINFO_EXTENSION);
        
        if ($file_type === 'csv') {
            $handle = fopen($file['tmp_name'], 'r');
            
            // Skip header
            fgetcsv($handle);
            
            $db->beginTransaction();
            
            while (($data = fgetcsv($handle, 1000, ',')) !== FALSE) {
                if (count($data) >= 8) {
                    $asset_code = trim($data[0]);
                    $type = trim($data[1]);
                    $brand = trim($data[2]);
                    $model = trim($data[3]);
                    $processor = trim($data[4]);
                    $ram = trim($data[5]);
                    $storage = trim($data[6]);
                    $status = trim($data[7]);
                    $location = isset($data[8]) ? trim($data[8]) : null;
                    $notes = isset($data[9]) ? trim($data[9]) : null;
                    
                    // Validate required fields
                    if (empty($asset_code) || empty($type) || empty($status)) {
                        $errors[] = "Row " . ($import_count + $error_count + 1) . ": Missing required fields";
                        $error_count++;
                        continue;
                    }
                    
                    // Validate status
                    if (!in_array($status, ['Available', 'Loan', 'Maintenance'])) {
                        $errors[] = "Row " . ($import_count + $error_count + 1) . ": Invalid status";
                        $error_count++;
                        continue;
                    }
                    
                    try {
                        $stmt = $db->prepare("
                            INSERT INTO assets (asset_code, type, brand, model, processor, ram, storage, status, location, notes)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE
                                type = VALUES(type),
                                brand = VALUES(brand),
                                model = VALUES(model),
                                processor = VALUES(processor),
                                ram = VALUES(ram),
                                storage = VALUES(storage),
                                status = VALUES(status),
                                location = VALUES(location),
                                notes = VALUES(notes)
                        ");
                        
                        $stmt->execute([
                            $asset_code, $type, $brand, $model, $processor, $ram, $storage,
                            $status, $location, $notes
                        ]);
                        
                        $import_count++;
                        
                    } catch (PDOException $e) {
                        $errors[] = "Row " . ($import_count + $error_count + 1) . ": " . $e->getMessage();
                        $error_count++;
                    }
                }
            }
            
            fclose($handle);
            $db->commit();
            
            if ($import_count > 0) {
                $_SESSION['message'] = "Successfully imported $import_count assets";
            }
            if ($error_count > 0) {
                $_SESSION['error'] = "Failed to import $error_count assets";
            }
            
            header('Location: asset_management.php');
            exit;
            
        } else {
            $message = "Please upload a CSV file";
        }
    } else {
        $message = "Error uploading file";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Assets</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5>Import Assets from CSV</h5>
                    </div>
                    <div class="card-body">
                        <?php if($message): ?>
                            <div class="alert alert-danger"><?php echo $message; ?></div>
                        <?php endif; ?>
                        
                        <div class="alert alert-info">
                            <h6>CSV Format Requirements:</h6>
                            <ul class="mb-0">
                                <li>File must be in CSV format</li>
                                <li>First row must be header</li>
                                <li>Required columns: Asset Code, Type, Status</li>
                                <li>Optional columns: Brand, Model, Processor, RAM, Storage, Location, Notes</li>
                                <li>Status must be: Available, Loan, or Maintenance</li>
                            </ul>
                        </div>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="import_file" class="form-label">CSV File</label>
                                <input type="file" class="form-control" id="import_file" name="import_file" accept=".csv" required>
                            </div>
                            
                            <div class="mb-3">
                                <a href="download_template.php" class="btn btn-outline-primary">
                                    <i class="bi bi-download"></i> Download Template
                                </a>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Import Assets</button>
                                <a href="asset_management.php" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>