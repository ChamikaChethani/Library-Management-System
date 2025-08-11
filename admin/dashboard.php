<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireAdmin();

// Get statistics
$total_books = getTotalBooks($conn);
$total_members = getTotalMembers($conn);
$active_transactions = getActiveTransactions($conn);
$overdue_books = getOverdueBooks($conn);

// Get recent transactions
$recent_transactions = $conn->query("
    SELECT t.*, b.title, u.name as member_name 
    FROM transactions t 
    JOIN books b ON t.book_id = b.book_id 
    JOIN users u ON t.user_id = u.user_id 
    ORDER BY t.borrow_date DESC 
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Library Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="../css/components.css">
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

    <div class="dashboard admin-dashboard">
        <aside class="sidebar admin-sidebar">
            <div class="sidebar-header">
                <h3>Admin Panel</h3>
                <p><?php echo htmlspecialchars($_SESSION['name']); ?></p>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="active">📊 Dashboard</a>
                <a href="books.php">📚 Manage Books</a>
                <a href="members.php">👥 Manage Members</a>
                <a href="transactions.php">📝 Transactions</a>
                <a href="reports.php">📈 Reports</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">Dashboard Overview</h2>
                <p>Library management system statistics and recent activity</p>
            </div>

            <div class="admin-stats-grid">
                <div class="admin-stat-card">
                    <div class="admin-stat-number"><?php echo $total_books; ?></div>
                    <div class="admin-stat-label">Total Books</div>
                </div>
                <div class="admin-stat-card">
                    <div class="admin-stat-number"><?php echo $total_members; ?></div>
                    <div class="admin-stat-label">Active Members</div>
                </div>
                <div class="admin-stat-card">
                    <div class="admin-stat-number"><?php echo $active_transactions; ?></div>
                    <div class="admin-stat-label">Books Borrowed</div>
                </div>
                <div class="admin-stat-card">
                    <div class="admin-stat-number"><?php echo $overdue_books; ?></div>
                    <div class="admin-stat-label">Overdue Books</div>
                </div>
            </div>

            <div class="admin-card">
                <div class="card-header">
                    <h3 class="card-title">Recent Transactions</h3>
                </div>
                <div class="table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Book</th>
                                <th>Member</th>
                                <th>Borrow Date</th>
                                <th>Return Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $recent_transactions->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['transaction_id']); ?></td>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo htmlspecialchars($row['member_name']); ?></td>
                                <td><?php echo formatDate($row['borrow_date']); ?></td>
                                <td><?php echo $row['return_date'] ? formatDate($row['return_date']) : 'Not returned'; ?></td>
                                <td>
                                    <span class="badge <?php echo $row['status'] == 'returned' ? 'badge-success' : 'badge-warning'; ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="admin-card">
                <div class="card-header">
                    <h3 class="card-title">Quick Actions</h3>
                </div>
                <div class="admin-features-grid">
                    <a href="books.php?action=add" class="admin-feature-card" style="text-decoration: none; color: inherit;">
                        <div class="admin-feature-icon">📖</div>
                        <h4>Add New Book</h4>
                        <p>Add books to library inventory</p>
                    </a>
                    <a href="members.php" class="admin-feature-card" style="text-decoration: none; color: inherit;">
                        <div class="admin-feature-icon">👤</div>
                        <h4>Manage Members</h4>
                        <p>View and manage member accounts</p>
                    </a>
                    <a href="transactions.php" class="admin-feature-card" style="text-decoration: none; color: inherit;">
                        <div class="admin-feature-icon">📋</div>
                        <h4>Issue Book</h4>
                        <p>Process book borrowing requests</p>
                    </a>
                    <a href="reports.php" class="admin-feature-card" style="text-decoration: none; color: inherit;">
                        <div class="admin-feature-icon">📊</div>
                        <h4>Generate Reports</h4>
                        <p>View detailed library reports</p>
                    </a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>