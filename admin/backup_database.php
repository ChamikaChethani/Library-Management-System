<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireAdmin();

// Database backup functionality
function backupDatabase($conn) {
    $backup = "-- Library Management System Database Backup\n";
    $backup .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n\n";
    
    $tables = ['books', 'users', 'transactions'];
    
    foreach ($tables as $table) {
        $backup .= "-- Table structure for table `$table`\n";
        $backup .= "DROP TABLE IF EXISTS `$table`;\n";
        
        // Get table structure
        $result = $conn->query("SHOW CREATE TABLE `$table`");
        $row = $result->fetch_assoc();
        $backup .= $row['Create Table'] . ";\n\n";
        
        // Get table data
        $backup .= "-- Dumping data for table `$table`\n";
        $result = $conn->query("SELECT * FROM `$table`");
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $backup .= "INSERT INTO `$table` VALUES (";
                $values = array_map(function($value) use ($conn) {
                    return $value === null ? 'NULL' : "'" . $conn->real_escape_string($value) . "'";
                }, array_values($row));
                $backup .= implode(', ', $values);
                $backup .= ");\n";
            }
        }
        $backup .= "\n";
    }
    
    return $backup;
}

if (isset($_POST['backup'])) {
    $backup_content = backupDatabase($conn);
    
    // Set headers for download
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="library_backup_' . date('Y-m-d_H-i-s') . '.sql"');
    header('Content-Length: ' . strlen($backup_content));
    
    echo $backup_content;
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Backup - Library Management System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="../index.php" class="logo">📚 LibraryMS</a>
            <div class="nav-links">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
                <a href="../logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
    </nav>

    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3>Admin Panel</h3>
                <p><?php echo htmlspecialchars($_SESSION['name']); ?></p>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php">📊 Dashboard</a>
                <a href="books.php">📚 Manage Books</a>
                <a href="members.php">👥 Manage Members</a>
                <a href="transactions.php">📝 Transactions</a>
                <a href="reports.php">📈 Reports</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">Database Backup</h2>
                <p>Create a backup of your library database</p>
                <a href="reports.php" class="btn btn-secondary">← Back to Reports</a>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">💾 Create Database Backup</h3>
                </div>
                <div style="text-align: center; padding: 2rem;">
                    <div style="font-size: 4rem; margin-bottom: 1rem;">🗄️</div>
                    <h3>Backup Your Database</h3>
                    <p style="margin-bottom: 2rem; color: var(--gray-medium);">
                        Create a complete backup of your library database including all books, members, and transactions.
                    </p>
                    
                    <form method="POST" action="">
                        <button type="submit" name="backup" class="btn btn-gold btn-large">
                            📥 Download Database Backup
                        </button>
                    </form>
                    
                    <div style="margin-top: 2rem; padding: 1rem; background: var(--gray-light); border-radius: 8px; text-align: left;">
                        <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">📋 Backup Information:</h4>
                        <ul style="color: var(--gray-medium); line-height: 1.6;">
                            <li>Includes all books, members, and transaction data</li>
                            <li>Generated as SQL file for easy restoration</li>
                            <li>File name includes current date and time</li>
                            <li>Can be imported using phpMyAdmin or MySQL command line</li>
                        </ul>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>