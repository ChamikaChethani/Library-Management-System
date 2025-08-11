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

// Get pagination parameters
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Get filter parameters
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query for total count
$count_query = "SELECT COUNT(*) as total FROM transactions t JOIN books b ON t.book_id = b.book_id WHERE t.user_id = ?";
$count_params = [$user_id];
$count_types = "i";

if ($status_filter) {
    $count_query .= " AND t.status = ?";
    $count_params[] = $status_filter;
    $count_types .= "s";
}

if ($search) {
    $count_query .= " AND (b.title LIKE ? OR b.author LIKE ? OR t.transaction_id LIKE ?)";
    $search_term = "%$search%";
    $count_params = array_merge($count_params, [$search_term, $search_term, $search_term]);
    $count_types .= "sss";
}

$count_stmt = $conn->prepare($count_query);
$count_stmt->bind_param($count_types, ...$count_params);
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// Get borrowing history with pagination
$query = "SELECT t.*, b.title, b.author, b.isbn, b.category,
                 DATEDIFF(COALESCE(t.actual_return_date, NOW()), t.return_date) as days_late
          FROM transactions t 
          JOIN books b ON t.book_id = b.book_id 
          WHERE t.user_id = ?";
$params = [$user_id];
$types = "i";

if ($status_filter) {
    $query .= " AND t.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($search) {
    $query .= " AND (b.title LIKE ? OR b.author LIKE ? OR t.transaction_id LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= "sss";
}

$query .= " ORDER BY t.borrow_date DESC LIMIT ? OFFSET ?";
$params[] = $records_per_page;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$history = $stmt->get_result();

// Get user statistics
$stats_query = $conn->prepare("
    SELECT 
        COUNT(*) as total_borrowed,
        SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as returned_books,
        SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as current_books,
        MIN(borrow_date) as member_since
    FROM transactions 
    WHERE user_id = ?
");
$stats_query->bind_param("i", $user_id);
$stats_query->execute();
$stats = $stats_query->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrowing History - Library Management System</title>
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
                <h3>Member Panel</h3>
                <p><?php echo htmlspecialchars($_SESSION['name']); ?></p>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php">📊 Dashboard</a>
                <a href="browse_books.php">🔍 Browse Books</a>
                <a href="my_books.php">📚 My Books</a>
                <a href="history.php" class="active">📋 Borrowing History</a>
                <a href="profile.php">👤 My Profile</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">Borrowing History</h2>
                <p>Complete record of your library borrowing activity</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 2rem;">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['total_borrowed'] ?: 0; ?></div>
                    <div class="stat-label">Total Books Borrowed</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['returned_books'] ?: 0; ?></div>
                    <div class="stat-label">Books Returned</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['current_books'] ?: 0; ?></div>
                    <div class="stat-label">Currently Borrowed</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">
                        <?php echo $stats['member_since'] ? formatDate($stats['member_since']) : 'N/A'; ?>
                    </div>
                    <div class="stat-label">First Borrowing</div>
                </div>
            </div>

            <!-- Search and Filter -->
            <div class="card">
                <div class="search-container">
                    <form method="GET" action="" class="search-bar">
                        <input type="text" name="search" class="search-input" 
                               placeholder="Search by book title, author, or transaction ID..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <select name="status" class="form-control" style="width: auto;">
                            <option value="">All Status</option>
                            <option value="borrowed" <?php echo $status_filter == 'borrowed' ? 'selected' : ''; ?>>Currently Borrowed</option>
                            <option value="returned" <?php echo $status_filter == 'returned' ? 'selected' : ''; ?>>Returned</option>
                        </select>
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="history.php" class="btn btn-secondary">Clear</a>
                    </form>
                </div>
            </div>

            <!-- History Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Transaction History</h3>
                    <p>Showing <?php echo min($offset + 1, $total_records); ?>-<?php echo min($offset + $records_per_page, $total_records); ?> of <?php echo $total_records; ?> transactions</p>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Book Details</th>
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
                                    <td>
                                        <strong><?php echo htmlspecialchars($record['transaction_id']); ?></strong>
                                    </td>
                                    <td>
                                        <div class="book-info">
                                            <strong><?php echo htmlspecialchars($record['title']); ?></strong><br>
                                            <small>by <?php echo htmlspecialchars($record['author']); ?></small><br>
                                            <span class="category-tag"><?php echo htmlspecialchars($record['category']); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo formatDate($record['borrow_date']); ?></td>
                                    <td><?php echo formatDate($record['return_date']); ?></td>
                                    <td>
                                        <?php if ($record['actual_return_date']): ?>
                                            <?php echo formatDate($record['actual_return_date']); ?>
                                            <?php if ($record['days_late'] > 0): ?>
                                                <br><small style="color: var(--danger);">(<?php echo $record['days_late']; ?> days late)</small>
                                            <?php elseif ($record['days_late'] < 0): ?>
                                                <br><small style="color: var(--success);">(<?php echo abs($record['days_late']); ?> days early)</small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">Not returned</span>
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
                                            <h3>No borrowing history found</h3>
                                            <p>You haven't borrowed any books yet or no records match your search criteria.</p>
                                            <a href="browse_books.php" class="btn btn-primary">Browse Books</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>">&laquo; Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <a href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>" 
                           class="<?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <style>
        .book-info {
            line-height: 1.4;
        }

        .category-tag {
            background: var(--light-blue);
            color: var(--navy-blue);
            padding: 0.2rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .text-muted {
            color: var(--gray-medium);
            font-style: italic;
        }

        .badge {
            padding: 0.35rem 0.7rem;
        }

        .badge-success {
            background: var(--success);
        }

        .badge-warning {
            background: var(--warning);
            color: #333;
        }

        .badge-danger {
            background: var(--danger);
        }

        .badge-secondary {
            background: var(--gray-medium);
        }
    </style>
</body>
</html>