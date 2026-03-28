<?php
// download_template.php
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="asset_import_template.csv"');

$output = fopen('php://output', 'w');

// Header row
fputcsv($output, [
    'Asset Code', 
    'Type', 
    'Brand', 
    'Model', 
    'Processor', 
    'RAM', 
    'Storage', 
    'Status', 
    'Location', 
    'Notes'
]);

// Sample data
fputcsv($output, [
    'IT-LAP-100',
    'Laptop',
    'Dell',
    'Latitude 5430',
    'Intel Core i5-1235U',
    '16GB DDR5',
    '512GB SSD',
    'Available',
    'IT Department',
    'Sample laptop'
]);

fclose($output);
exit;