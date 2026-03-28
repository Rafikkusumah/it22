// create_admin.php
require_once 'config.php';
$hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
$db = getDB();
$stmt = $db->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, 'admin')");
$stmt->execute(['admin', $hashed_password, 'admin@example.com']);
echo "Admin created!";