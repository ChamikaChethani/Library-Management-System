<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireLogin();

if (!isMember()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get member statistics
$total_borrowed = $conn->prepare("SELECT COUNT(*) as total FROM transactions WHERE user_id = ?");
$total_borrowed->bind_param("i", $user_id);
$total_borrowed->execute();
$total_borrowed = $total_borrowed->get_result()->fetch_assoc()['total'];

$currently_borrowed = $conn->prepare("SELECT COUNT(*) as total FROM transactions WHERE user_id = ? AND status = 'borrowed'");
$currently_borrowed->bind_param("i", $user_id);
$currently_borrowed->execute();
$currently_borrowed = $currently_borrowed->get_result()->fetch_assoc()['total'];

$overdue_books = $conn->prepare("SELECT COUNT(*) as total FROM transactions WHERE user_id = ? AND status = 'borrowed' AND return_date < NOW()");
$overdue_books->bind_param("i", $user_id);
$overdue_books->execute();
$overdue_books = $overdue_books->get_result()->fetch_assoc()['total'];

// Get current borrowings
$current_borrowings = $conn->prepare("
    SELECT t.*, b.title, b.author, b.isbn,
           DATEDIFF(t.return_date, NOW()) as days_remaining
    FROM transactions t 
    JOIN books b ON t.book_id = b.book_id 
    WHERE t.user_id = ? AND t.status = 'borrowed'
    ORDER BY t.return_date ASC
");
$current_borrowings->bind_param("i", $user_id);
$current_borrowings->execute();
$current_borrowings = $current_borrowings->get_result();

// Get recent activity
$recent_activity = $conn->prepare("
    SELECT t.*, b.title, b.author 
    FROM transactions t 
    JOIN books b ON t.book_id = b.book_id 
    WHERE t.user_id = ? 
    ORDER BY t.borrow_date DESC 
    LIMIT 5
");
$recent_activity->bind_param("i", $user_id);
$recent_activity->execute();
$recent_activity = $recent_activity->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard - Library Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/member.css">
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

    <div class="dashboard member-dashboard">
        <aside class="sidebar member-sidebar">
            <div class="sidebar-header">
                <h3>Member Panel</h3>
                <p><?php echo htmlspecialchars($_SESSION['name']); ?></p>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="active">📊 Dashboard</a>
                <a href="browse_books.php">🔍 Browse Books</a>
                <a href="my_books.php">📚 My Books</a>
                <a href="history.php">📋 Borrowing History</a>
                <a href="profile.php">👤 My Profile</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">Member Dashboard</h2>
                <p>Welcome back! Here's your library activity overview</p>
            </div>

            <?php if ($overdue_books > 0): ?>
                <div class="member-alert member-alert-warning">
                    <strong>⚠️ Attention:</strong> You have <?php echo $overdue_books; ?> overdue book(s). 
                    Please return them as soon as possible to avoid late fees.
                    <a href="my_books.php" style="color: #856404; font-weight: bold;">View overdue books</a>
                </div>
            <?php endif; ?>

            <div class="member-stats-grid">
                <div class="member-stat-item">
                    <div class="member-stat-number"><?php echo $total_borrowed; ?></div>
                    <div class="member-stat-label">Total Books Borrowed</div>
                </div>
                <div class="member-stat-item">
                    <div class="member-stat-number"><?php echo $currently_borrowed; ?></div>
                    <div class="member-stat-label">Currently Borrowed</div>
                </div>
                <div class="member-stat-item">
                    <div class="member-stat-number"><?php echo $overdue_books; ?></div>
                    <div class="member-stat-label">Overdue Books</div>
                </div>
                <div class="member-stat-item">
                    <div class="member-stat-number"><?php echo getTotalBooks($conn); ?></div>
                    <div class="member-stat-label">Books Available</div>
                </div>
            </div>

            <!-- Current Borrowings -->
            <div class="member-card">
                <div class="card-header">
                    <h3 class="card-title">📚 My Current Books</h3>
                </div>
                <div class="table-container">
                    <table class="member-table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Author</th>
                                <th>Borrowed Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($current_borrowings->num_rows > 0): ?>
                                <?php while ($book = $current_borrowings->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($book['title']); ?></strong><br>
                                        <small>ISBN: <?php echo htmlspecialchars($book['isbn']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($book['author']); ?></td>
                                    <td><?php echo formatDate($book['borrow_date']); ?></td>
                                    <td><?php echo formatDate($book['return_date']); ?></td>
                                    <td>
                                        <?php if ($book['days_remaining'] < 0): ?>
                                            <span class="member-badge member-badge-danger">
                                                Overdue (<?php echo abs($book['days_remaining']); ?> days)
                                            </span>
                                        <?php elseif ($book['days_remaining'] <= 3): ?>
                                            <span class="member-badge member-badge-warning">
                                                Due in <?php echo $book['days_remaining']; ?> day(s)
                                            </span>
                                        <?php else: ?>
                                            <span class="member-badge member-badge-success">
                                                <?php echo $book['days_remaining']; ?> days remaining
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">
                                        No books currently borrowed. 
                                        <a href="browse_books.php" style="color: var(--navy-blue); font-weight: 600;">Browse our collection</a>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="member-card">
                <div class="card-header">
                    <h3 class="card-title">📋 Recent Activity</h3>
                </div>
                <div class="table-container">
                    <table class="member-table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Author</th>
                                <th>Borrowed Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_activity->num_rows > 0): ?>
                                <?php while ($activity = $recent_activity->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($activity['title']); ?></td>
                                    <td><?php echo htmlspecialchars($activity['author']); ?></td>
                                    <td><?php echo formatDate($activity['borrow_date']); ?></td>
                                    <td>
                                        <span class="member-badge <?php echo $activity['status'] == 'returned' ? 'member-badge-success' : 'member-badge-warning'; ?>">
                                            <?php echo ucfirst($activity['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">No borrowing history yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="member-card">
                <div class="card-header">
                    <h3 class="card-title">🚀 Quick Actions</h3>
                </div>
                <div class="member-quick-actions">
                    <a href="browse_books.php" class="quick-action-btn">
                        <span class="action-icon">🔍</span>
                        Browse Books
                    </a>
                    <a href="my_books.php" class="quick-action-btn">
                        <span class="action-icon">📚</span>
                        My Books
                    </a>
                    <a href="history.php" class="quick-action-btn">
                        <span class="action-icon">📋</span>
                        History
                    </a>
                    <a href="profile.php" class="quick-action-btn">
                        <span class="action-icon">👤</span>
                        Profile
                    </a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>