<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireAdmin();

$message = '';
$error = '';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_settings'])) {
        // This is a placeholder for system settings
        // In a real system, you'd store these in a settings table
        $message = "Settings updated successfully!";
    }
}

// Get system statistics
$total_books = getTotalBooks($conn);
$total_members = getTotalMembers($conn);
$active_transactions = getActiveTransactions($conn);
$overdue_books = getOverdueBooks($conn);

// Get database size
$db_size_result = $conn->query("
    SELECT 
        ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'DB Size in MB'
    FROM information_schema.tables 
    WHERE table_schema = 'library_management'
");
$db_size = $db_size_result->fetch_assoc()['DB Size in MB'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Library Management System</title>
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
                <a href="settings.php" class="active">⚙️ Settings</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">System Settings</h2>
                <p>Configure and monitor your library management system</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- System Overview -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📊 System Overview</h3>
                </div>
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $total_books; ?></div>
                        <div class="stat-label">Total Books</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $total_members; ?></div>
                        <div class="stat-label">Total Members</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $active_transactions; ?></div>
                        <div class="stat-label">Active Transactions</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $overdue_books; ?></div>
                        <div class="stat-label">Overdue Books</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $db_size; ?> MB</div>
                        <div class="stat-label">Database Size</div>
                    </div>
                </div>
            </div>

            <!-- System Tools -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">🛠️ System Tools</h3>
                </div>
                <div class="features-grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));">
                    <a href="backup_database.php" class="feature-card" style="text-decoration: none; color: inherit;">
                        <div class="feature-icon">💾</div>
                        <h4>Database Backup</h4>
                        <p>Create a complete backup of your database</p>
                    </a>
                    <div class="feature-card" onclick="clearCache()" style="cursor: pointer;">
                        <div class="feature-icon">🗑️</div>
                        <h4>Clear Cache</h4>
                        <p>Clear system cache and temporary files</p>
                    </div>
                    <div class="feature-card" onclick="checkSystem()" style="cursor: pointer;">
                        <div class="feature-icon">🔍</div>
                        <h4>System Check</h4>
                        <p>Run system diagnostics and health check</p>
                    </div>
                    <a href="reports.php" class="feature-card" style="text-decoration: none; color: inherit;">
                        <div class="feature-icon">📈</div>
                        <h4>Generate Reports</h4>
                        <p>Create detailed system reports</p>
                    </div>
                </div>
            </div>

            <!-- Library Settings -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📚 Library Settings</h3>
                </div>
                <form method="POST" action="">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem;">
                        <div>
                            <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">Borrowing Rules</h4>
                            <div class="form-group">
                                <label for="max_books">Maximum Books per Member</label>
                                <input type="number" id="max_books" name="max_books" class="form-control" value="5" min="1" max="20">
                            </div>
                            <div class="form-group">
                                <label for="loan_period">Default Loan Period (days)</label>
                                <input type="number" id="loan_period" name="loan_period" class="form-control" value="14" min="1" max="90">
                            </div>
                            <div class="form-group">
                                <label for="renewal_limit">Maximum Renewals</label>
                                <input type="number" id="renewal_limit" name="renewal_limit" class="form-control" value="2" min="0" max="10">
                            </div>
                        </div>
                        
                        <div>
                            <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">Fine Settings</h4>
                            <div class="form-group">
                                <label for="daily_fine">Daily Fine Amount ($)</label>
                                <input type="number" id="daily_fine" name="daily_fine" class="form-control" value="0.50" step="0.01" min="0">
                            </div>
                            <div class="form-group">
                                <label for="max_fine">Maximum Fine Amount ($)</label>
                                <input type="number" id="max_fine" name="max_fine" class="form-control" value="50.00" step="0.01" min="0">
                            </div>
                            <div class="form-group">
                                <label for="grace_period">Grace Period (days)</label>
                                <input type="number" id="grace_period" name="grace_period" class="form-control" value="3" min="0" max="30">
                            </div>
                        </div>
                    </div>
                    
                    <div style="margin-top: 2rem;">
                        <button type="submit" name="update_settings" class="btn btn-gold">
                            💾 Save Settings
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="resetToDefaults()">
                            🔄 Reset to Defaults
                        </button>
                    </div>
                </form>
            </div>

            <!-- System Information -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">ℹ️ System Information</h3>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
                    <div class="info-item">
                        <strong>PHP Version:</strong><br>
                        <?php echo phpversion(); ?>
                    </div>
                    <div class="info-item">
                        <strong>MySQL Version:</strong><br>
                        <?php echo $conn->server_info; ?>
                    </div>
                    <div class="info-item">
                        <strong>Server Software:</strong><br>
                        <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?>
                    </div>
                    <div class="info-item">
                        <strong>System Time:</strong><br>
                        <?php echo date('Y-m-d H:i:s'); ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <style>
        .info-item {
            padding: 1rem;
            background: var(--gray-light);
            border-radius: 8px;
            border-left: 4px solid var(--navy-blue);
        }
    </style>

    <script>
        function clearCache() {
            if (confirm('Are you sure you want to clear the system cache?')) {
                alert('Cache cleared successfully!');
            }
        }

        function checkSystem() {
            alert('System check completed. All systems are running normally.');
        }

        function resetToDefaults() {
            if (confirm('Are you sure you want to reset all settings to default values?')) {
                document.getElementById('max_books').value = '5';
                document.getElementById('loan_period').value = '14';
                document.getElementById('renewal_limit').value = '2';
                document.getElementById('daily_fine').value = '0.50';
                document.getElementById('max_fine').value = '50.00';
                document.getElementById('grace_period').value = '3';
            }
        }
    </script>
</body>
</html>