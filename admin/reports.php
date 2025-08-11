<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireAdmin();

// Get overdue books
$overdue_books = $conn->query("
    SELECT t.*, b.title, b.author, u.name as member_name, u.email,
           DATEDIFF(NOW(), t.return_date) as days_overdue
    FROM transactions t 
    JOIN books b ON t.book_id = b.book_id 
    JOIN users u ON t.user_id = u.user_id 
    WHERE t.status = 'borrowed' AND t.return_date < NOW()
    ORDER BY days_overdue DESC
");

// Get popular books
$popular_books = $conn->query("
    SELECT b.title, b.author, b.category, COUNT(t.trans_id) as borrow_count
    FROM books b 
    LEFT JOIN transactions t ON b.book_id = t.book_id 
    GROUP BY b.book_id 
    ORDER BY borrow_count DESC 
    LIMIT 10
");

// Get member activity
$member_activity = $conn->query("
    SELECT u.name, u.email, COUNT(t.trans_id) as total_borrowed,
           SUM(CASE WHEN t.status = 'borrowed' THEN 1 ELSE 0 END) as currently_borrowed,
           MAX(t.borrow_date) as last_borrow
    FROM users u 
    LEFT JOIN transactions t ON u.user_id = t.user_id 
    WHERE u.role = 'member'
    GROUP BY u.user_id 
    ORDER BY total_borrowed DESC 
    LIMIT 10
");

// Get monthly statistics
$monthly_stats = $conn->query("
    SELECT DATE_FORMAT(borrow_date, '%Y-%m') as month,
           COUNT(*) as books_borrowed
    FROM transactions 
    WHERE borrow_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(borrow_date, '%Y-%m')
    ORDER BY month DESC
");

// Get category statistics
$category_stats = $conn->query("
    SELECT b.category, COUNT(t.trans_id) as borrow_count
    FROM books b 
    LEFT JOIN transactions t ON b.book_id = t.book_id 
    GROUP BY b.category 
    ORDER BY borrow_count DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Library Management System</title>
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
                <a href="reports.php" class="active">📈 Reports</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">Library Reports</h2>
                <p>Comprehensive analytics and insights for your library</p>
            </div>

            <!-- Overdue Books Report -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">⚠️ Overdue Books</h3>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Member</th>
                                <th>Due Date</th>
                                <th>Days Overdue</th>
                                <th>Contact</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($overdue_books->num_rows > 0): ?>
                                <?php while ($book = $overdue_books->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($book['title']); ?></strong><br>
                                        <small>by <?php echo htmlspecialchars($book['author']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($book['member_name']); ?></td>
                                    <td><?php echo formatDate($book['return_date']); ?></td>
                                    <td>
                                        <span class="badge badge-danger">
                                            <?php echo $book['days_overdue']; ?> days
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($book['email']); ?></td>
                                    <td>
                                        <a href="mailto:<?php echo htmlspecialchars($book['email']); ?>?subject=Overdue Book Reminder" 
                                           class="btn btn-primary" style="padding: 0.25rem 0.5rem;">
                                            Send Reminder
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">No overdue books! 🎉</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Popular Books Report -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📈 Most Popular Books</h3>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Category</th>
                                <th>Times Borrowed</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $rank = 1;
                            while ($book = $popular_books->fetch_assoc()): 
                            ?>
                            <tr>
                                <td><?php echo $rank++; ?></td>
                                <td><?php echo htmlspecialchars($book['title']); ?></td>
                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                <td><?php echo htmlspecialchars($book['category']); ?></td>
                                <td>
                                    <span class="badge badge-success">
                                        <?php echo $book['borrow_count']; ?> times
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Member Activity Report -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">👥 Most Active Members</h3>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Email</th>
                                <th>Total Borrowed</th>
                                <th>Currently Borrowed</th>
                                <th>Last Activity</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($member = $member_activity->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($member['name']); ?></td>
                                <td><?php echo htmlspecialchars($member['email']); ?></td>
                                <td><?php echo $member['total_borrowed']; ?></td>
                                <td><?php echo $member['currently_borrowed']; ?></td>
                                <td>
                                    <?php echo $member['last_borrow'] ? formatDate($member['last_borrow']) : 'Never'; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                <!-- Monthly Borrowing Trends -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">📅 Monthly Borrowing Trends</h3>
                    </div>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Books Borrowed</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($stat = $monthly_stats->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('F Y', strtotime($stat['month'] . '-01')); ?></td>
                                    <td><?php echo $stat['books_borrowed']; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Category Statistics -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">📚 Category Popularity</h3>
                    </div>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Category</th>
                                    <th>Total Borrowed</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($stat = $category_stats->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($stat['category']); ?></td>
                                    <td><?php echo $stat['borrow_count']; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Export Options -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📊 Export Reports</h3>
                </div>
                <div class="features-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <a href="#" onclick="window.print(); return false;" class="feature-card" style="text-decoration: none; color: inherit;">
                        <div class="feature-icon">🖨️</div>
                        <h4>Print Report</h4>
                        <p>Print current page</p>
                    </a>
                    <a href="export_overdue.php" class="feature-card" style="text-decoration: none; color: inherit;">
                        <div class="feature-icon">📄</div>
                        <h4>Overdue List</h4>
                        <p>Export overdue books</p>
                    </a>
                    <a href="export_popular.php" class="feature-card" style="text-decoration: none; color: inherit;">
                        <div class="feature-icon">📈</div>
                        <h4>Popular Books</h4>
                        <p>Export popular books list</p>
                    </a>
                    <a href="export_members.php" class="feature-card" style="text-decoration: none; color: inherit;">
                        <div class="feature-icon">👥</div>
                        <h4>Member Activity</h4>
                        <p>Export member statistics</p>
                    </a>
                </div>
            </div>
        </main>
    </div>

    <style>
        @media print {
            .navbar, .sidebar, .nav-links {
                display: none !important;
            }
            
            .dashboard {
                display: block !important;
            }
            
            .main-content {
                margin-left: 0 !important;
            }
        }
    </style>
</body>
</html>