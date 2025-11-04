<?php
/**
 * Guest Logging System - Database Installer
 * Run this file once to set up the database
 */

// Configuration
$db_host = "localhost";
$db_username = "root";
$db_password = "";
$db_name = "guest_logging_system";

// Default admin credentials
$admin_username = "admin";
$admin_password = "admin123"; // Change this immediately after installation!

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install Guest Logging System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #4CAF50 0%, #2196F3 100%);
            padding: 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 50px rgba(0,0,0,0.3);
            max-width: 800px;
            width: 100%;
        }
        h1 { color: #4CAF50; margin-bottom: 20px; }
        h2 { color: #333; margin: 20px 0 10px; font-size: 18px; }
        .info { background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 20px 0; }
        button {
            background: #4CAF50;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 20px;
        }
        button:hover { background: #45a049; }
        pre { background: #f5f5f5; padding: 15px; border-radius: 5px; overflow-x: auto; margin: 10px 0; }
        .step { margin: 15px 0; padding: 10px; border-left: 3px solid #4CAF50; }
        ul { margin-left: 20px; }
        li { margin: 5px 0; }
        code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Guest Logging System - Installation</h1>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
            try {
                // Create connection
                $conn = new PDO("mysql:host=$db_host", $db_username, $db_password);
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                echo '<div class="success">✓ Database connection successful!</div>';
                
                // Create database
                $conn->exec("CREATE DATABASE IF NOT EXISTS $db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                echo '<div class="success">✓ Database created: ' . $db_name . '</div>';
                
                // Use database
                $conn->exec("USE $db_name");
                
                // Read and execute schema
                $schema = file_get_contents('database/schema.sql');
                
                if ($schema === false) {
                    throw new Exception('Could not read database/schema.sql file. Please ensure the file exists.');
                }
                
                // Split statements and execute
                $statements = array_filter(array_map('trim', explode(';', $schema)));
                
                foreach ($statements as $statement) {
                    if (!empty($statement)) {
                        try {
                            $conn->exec($statement);
                        } catch (PDOException $e) {
                            // Skip if table already exists
                            if (strpos($e->getMessage(), 'already exists') === false) {
                                throw $e;
                            }
                        }
                    }
                }
                
                echo '<div class="success">✓ Database tables created successfully!</div>';
                
                // Check if admin user already exists
                $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
                $stmt->execute([$admin_username]);
                $userExists = $stmt->fetchColumn() > 0;
                
                if (!$userExists) {
                    // Create default admin user
                    $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$admin_username, $hashed_password, 'System Administrator', 'admin@example.com', 'Admin']);
                    
                    echo '<div class="success">✓ Default admin user created!</div>';
                } else {
                    echo '<div class="info">ℹ Admin user already exists.</div>';
                }
                
                // Check if package rates exist
                $stmt = $conn->query("SELECT COUNT(*) FROM package_rates");
                $ratesExist = $stmt->fetchColumn() > 0;
                
                if (!$ratesExist) {
                    // Create default package rates
                    $stmt = $conn->prepare("INSERT INTO package_rates (package_name, rate, description) VALUES (?, ?, ?)");
                    $stmt->execute(['Morning', 75.00, 'Morning package rate']);
                    $stmt->execute(['Overnight', 120.00, 'Overnight package rate']);
                    
                    echo '<div class="success">✓ Default package rates created!</div>';
                } else {
                    echo '<div class="info">ℹ Package rates already exist.</div>';
                }
                
                echo '<div class="success"><h2>🎉 Installation Complete!</h2></div>';
                echo '<div class="warning">
                    <h2>⚠️ Important Security Steps:</h2>
                    <ol>
                        <li><strong>Delete this file:</strong> Remove <code>install.php</code> immediately!</li>
                        <li><strong>Change admin password:</strong> Login and change the default password</li>
                        <li><strong>Update configuration:</strong> Review <code>config/config.php</code></li>
                        <li><strong>Enable HTTPS:</strong> Configure SSL certificate for production</li>
                        <li><strong>Set permissions:</strong> Ensure proper file permissions</li>
                    </ol>
                </div>';
                
                echo '<div class="info">
                    <h2>📝 Login Credentials:</h2>
                    <p><strong>Username:</strong> ' . $admin_username . '</p>
                    <p><strong>Password:</strong> ' . $admin_password . '</p>
                    <p><strong>URL:</strong> <a href="login.php" style="color: #2196F3; font-weight: bold;">Go to Login Page</a></p>
                </div>';
                
            } catch (PDOException $e) {
                echo '<div class="error">❌ Database Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
            } catch (Exception $e) {
                echo '<div class="error">❌ Installation Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        } else {
        ?>
        
        <div class="info">
            <h2>📋 Pre-Installation Checklist:</h2>
            <ul>
                <li>✓ PHP 7.4 or higher installed</li>
                <li>✓ MySQL/MariaDB server running</li>
                <li>✓ PDO and PDO_MySQL extensions enabled</li>
                <li>✓ mod_rewrite enabled (Apache)</li>
                <li>✓ Write permissions for backups/ and uploads/ directories</li>
            </ul>
        </div>
        
        <div class="step">
            <h2>Step 1: Database Configuration</h2>
            <p>Current settings:</p>
            <pre>Host: <?php echo $db_host; ?>
Username: <?php echo $db_username; ?>
Database: <?php echo $db_name; ?></pre>
            <p>To change these settings, edit the configuration at the top of this file.</p>
        </div>
        
        <div class="step">
            <h2>Step 2: Install Dependencies (Optional)</h2>
            <p>If you want to use PDF and Excel export features, run:</p>
            <pre>composer install</pre>
            <p>This will install required packages (DomPDF and PhpSpreadsheet).</p>
        </div>
        
        <div class="step">
            <h2>Step 3: Run Installation</h2>
            <p>Click the button below to create the database and tables:</p>
            <form method="POST">
                <button type="submit" name="install" onclick="return confirm('This will create the database and tables. Continue?')">
                    🚀 Install Database
                </button>
            </form>
        </div>
        
        <div class="warning">
            <h2>⚠️ Important Notes:</h2>
            <ul>
                <li>This installer will create a new database named <code><?php echo $db_name; ?></code></li>
                <li>Default admin credentials will be created (username: <code><?php echo $admin_username; ?></code>)</li>
                <li><strong>Remember to delete this file after installation!</strong></li>
                <li>Change the default admin password immediately after first login</li>
            </ul>
        </div>
        
        <?php } ?>
    </div>
</body>
</html>
