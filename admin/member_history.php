<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireAdmin();

if (!isset($_GET['id'])) {
    header("Location: members.php");
    exit();
}

$member_id = (int)$_GET['id'];

// Get member information
$member_stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ? AND role = 'member'");
$member_stmt->bind_param("i", $member_id);
$member_stmt->execute();
$member = $member_stmt->get_result()->fetch_assoc();

if (!$member) {
    header("Location: members.php");
    exit();
}

// Get member's borrowing history
$history = $conn->prepare("
    SELECT t.*, b.title, b.author, b.isbn, b.category
    FROM transactions t 
    JOIN books b ON t.book_id = b.book_id 
    WHERE t.user_id = ? 
    ORDER BY t.borrow_date DESC
");
$history->bind_param("i", $member_id);
$history->execute();
$history = $history->get_result();

// Get member statistics
$stats = $conn->prepare("
    SELECT 
        COUNT(*) as total_borrowed,
        SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as current_borrowed,
        SUM(CASE WHEN status = 'returned' AND actual_return_date > return_date THEN 1 ELSE 0 END) as late_returns,
        MIN(borrow_date) as first_borrow
    FROM transactions 
    WHERE user_id = ?
");
$stats->bind_param("i", $member_id);
$stats->execute();
$stats = $stats->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member History - <?php echo htmlspecialchars($member['name']); ?></title>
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
                <a href="members.php" class="active">👥 Manage Members</a>
                <a href="transactions.php">📝 Transactions</a>
                <a href="reports.php">📈 Reports</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">Member History: <?php echo htmlspecialchars($member['name']); ?></h2>
                <p>Complete borrowing history and account details</p>
                <a href="members.php" class="btn btn-secondary">← Back to Members</a>
            </div>

            <!-- Member Information -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">👤 Member Information</h3>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
                    <div class="info-group">
                        <label>Name:</label>
                        <strong><?php echo htmlspecialchars($member['name']); ?></strong>
                    </div>
                    <div class="info-group">
                        <label>Email:</label>
                        <strong><?php echo htmlspecialchars($member['email']); ?></strong>
                    </div>
                    <div class="info-group">
                        <label>Phone:</label>
                        <strong><?php echo htmlspecialchars($member['phone'] ?? 'Not provided'); ?></strong>
                    </div>
                    <div class="info-group">
                        <label>Member Since:</label>
                        <strong><?php echo formatDate($member['join_date']); ?></strong>
                    </div>
                </div>
                
                <?php if ($member['address']): ?>
                    <div style="margin-top: 1rem;">
                        <label>Address:</label><br>
                        <strong><?php echo nl2br(htmlspecialchars($member['address'])); ?></strong>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['total_borrowed'] ?: 0; ?></div>
                    <div class="stat-label">Total Books Borrowed</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['current_borrowed'] ?: 0; ?></div>
                    <div class="stat-label">Currently Borrowed</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['late_returns'] ?: 0; ?></div>
                    <div class="stat-label">Late Returns</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">
                        <?php echo $stats['first_borrow'] ? formatDate($stats['first_borrow']) : 'Never'; ?>
                    </div>
                    <div class="stat-label">First Borrowing</div>
                </div>
            </div>

            <!-- Borrowing History -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📋 Borrowing History</h3>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Book</th>
                                <th>Borrow Date</th>
                                <th>Due Date</th>
                                <th>Return Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($history->num_rows > 0): ?>
                                <?php while ($record = $history->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($record['transaction_id']); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($record['title']); ?></strong><br>
                                        <small>by <?php echo htmlspecialchars($record['author']); ?></small><br>
                                        <span class="category-badge"><?php echo htmlspecialchars($record['category']); ?></span>
                                    </td>
                                    <td><?php echo formatDate($record['borrow_date']); ?></td>
                                    <td><?php echo formatDate($record['return_date']); ?></td>
                                    <td>
                                        <?php if ($record['actual_return_date']): ?>
                                            <?php echo formatDate($record['actual_return_date']); ?>
                                            <?php if (strtotime($record['actual_return_date']) > strtotime($record['return_date'])): ?>
                                                <br><small style="color: var(--danger);">(Late return)</small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color: var(--gray-medium);">Not returned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $status_class = 'badge-secondary';
                                        $status_text = ucfirst($record['status']);
                                        
                                        if ($record['status'] == 'returned') {
                                            $status_class = 'badge-success';
                                        } elseif ($record['status'] == 'borrowed') {
                                            if (strtotime($record['return_date']) < time()) {
                                                $status_class = 'badge-danger';
                                                $status_text = 'Overdue';
                                            } else {
                                                $status_class = 'badge-warning';
                                            }
                                        }
                                        ?>
                                        <span class="badge <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">
                                        <div style="padding: 2rem;">
                                            <div style="font-size: 3rem; margin-bottom: 1rem;">📚</div>
                                            <h3>No Borrowing History</h3>
                                            <p>This member has not borrowed any books yet.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <style>
        .info-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .info-group label {
            color: var(--gray-medium);
            font-size: 0.875rem;
            font-weight: 600;
        }

        .category-badge {
            background: var(--light-blue);
            color: var(--navy-blue);
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
    </style>
</body>
</html>