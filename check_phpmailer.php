<?php
// check_phpmailer.php - Cek status instalasi PHPMailer
echo "<h1>PHPMailer Installation Check</h1>";

$paths = [
    'composer' => __DIR__ . '/vendor/autoload.php',
    'phpmailer_src' => __DIR__ . '/PHPMailer/src/PHPMailer.php',
    'phpmailer_old' => __DIR__ . '/PHPMailer/PHPMailer.php'
];

echo "<h3>Checking PHPMailer Files:</h3>";
echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>
        <tr><th>Location</th><th>Status</th></tr>";

$found = false;
foreach ($paths as $type => $path) {
    if (file_exists($path)) {
        echo "<tr style='background-color:#d4edda;'>
                <td>$type</td>
                <td><span style='color:green;'>✓ Found</span> ($path)</td>
              </tr>";
        $found = true;
        
        // Try to load it
        if ($type === 'composer') {
            require_once $path;
            echo "<tr><td colspan='2'>Composer autoload loaded successfully</td></tr>";
        } elseif ($type === 'phpmailer_src') {
            echo "<tr><td colspan='2'>PHPMailer found in src/ folder</td></tr>";
        }
    } else {
        echo "<tr style='background-color:#f8d7da;'>
                <td>$type</td>
                <td><span style='color:red;'>✗ Not found</span></td>
              </tr>";
    }
}

echo "</table>";

if (!$found) {
    echo "<h3 style='color:red;'>PHPMailer NOT INSTALLED!</h3>";
    echo "<p>Please install PHPMailer using one of these methods:</p>";
    echo "<ol>";
    echo "<li><a href='install_phpmailer.php'>Use the installer</a></li>";
    echo "<li>Download manually from: <a href='https://github.com/PHPMailer/PHPMailer' target='_blank'>GitHub</a></li>";
    echo "<li>Run: <code>composer require phpmailer/phpmailer</code></li>";
    echo "</ol>";
} else {
    echo "<h3 style='color:green;'>✓ PHPMailer is available!</h3>";
    
    // Test loading PHPMailer
    echo "<h4>Testing PHPMailer Class:</h4>";
    try {
        if (file_exists($paths['composer'])) {
            require_once $paths['composer'];
        } elseif (file_exists($paths['phpmailer_src'])) {
            require_once $paths['phpmailer_src'];
            require_once __DIR__ . '/PHPMailer/src/SMTP.php';
            require_once __DIR__ . '/PHPMailer/src/Exception.php';
        }
        
        // Test if class exists
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            echo "<p style='color:green;'>✓ PHPMailer class loaded successfully!</p>";
            
            // Create instance
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            echo "<p>✓ PHPMailer instance created</p>";
            
            echo "<p><a href='test_simple_email.php' style='color:blue;'>Click here to test email sending</a></p>";
        } else {
            echo "<p style='color:red;'>✗ PHPMailer class not found after loading</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color:red;'>✗ Error: " . $e->getMessage() . "</p>";
    }
}

echo "<hr>";
echo "<h3>Quick Fix:</h3>";
echo "<p>If you want a quick solution, I can modify the code to use PHP's built-in mail() function instead:</p>";
echo "<p><a href='use_php_mail.php'>Use PHP mail() function instead</a></p>";
?>