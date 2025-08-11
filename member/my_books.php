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

// Get current borrowings
$current_borrowings = $conn->prepare("
    SELECT t.*, b.title, b.author, b.isbn, b.category,
           DATEDIFF(t.return_date, NOW()) as days_remaining,
           DATEDIFF(NOW(), t.return_date) as days_overdue
    FROM transactions t 
    JOIN books b ON t.book_id = b.book_id 
    WHERE t.user_id = ? AND t.status = 'borrowed'
    ORDER BY t.return_date ASC
");
$current_borrowings->bind_param("i", $user_id);
$current_borrowings->execute();
$current_borrowings = $current_borrowings->get_result();

// Get overdue books count
$overdue_count = $conn->prepare("SELECT COUNT(*) as count FROM transactions WHERE user_id = ? AND status = 'borrowed' AND return_date < NOW()");
$overdue_count->bind_param("i", $user_id);
$overdue_count->execute();
$overdue_count = $overdue_count->get_result()->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Books - Library Management System</title>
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
                <a href="my_books.php" class="active">📚 My Books</a>
                <a href="history.php">📋 Borrowing History</a>
                <a href="profile.php">👤 My Profile</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">My Current Books</h2>
                <p>Manage your currently borrowed books and due dates</p>
            </div>

            <?php if ($overdue_count > 0): ?>
                <div class="alert alert-warning">
                    <strong>⚠️ Overdue Alert:</strong> You have <?php echo $overdue_count; ?> overdue book(s). 
                    Please return them immediately to avoid late fees.
                </div>
            <?php endif; ?>

            <!-- Current Borrowings -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Currently Borrowed Books</h3>
                </div>
                
                <?php if ($current_borrowings->num_rows > 0): ?>
                    <div class="borrowed-books-grid">
                        <?php while ($book = $current_borrowings->fetch_assoc()): ?>
                            <div class="borrowed-book-card <?php echo ($book['days_remaining'] < 0) ? 'overdue' : (($book['days_remaining'] <= 3) ? 'due-soon' : ''); ?>">
                                <div class="book-status-indicator">
                                    <?php if ($book['days_remaining'] < 0): ?>
                                        <span class="status-badge overdue">⚠️ Overdue</span>
                                    <?php elseif ($book['days_remaining'] <= 3): ?>
                                        <span class="status-badge due-soon">⏰ Due Soon</span>
                                    <?php else: ?>
                                        <span class="status-badge good">✅ Good</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="book-details">
                                    <h4 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h4>
                                    <p class="book-author">by <?php echo htmlspecialchars($book['author']); ?></p>
                                    <p class="book-category"><?php echo htmlspecialchars($book['category']); ?></p>
                                    <p class="book-isbn">ISBN: <?php echo htmlspecialchars($book['isbn']); ?></p>
                                </div>
                                
                                <div class="borrowing-info">
                                    <div class="info-row">
                                        <span class="label">Borrowed:</span>
                                        <span class="value"><?php echo formatDate($book['borrow_date']); ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="label">Due Date:</span>
                                        <span class="value"><?php echo formatDate($book['return_date']); ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="label">Status:</span>
                                        <span class="value">
                                            <?php if ($book['days_remaining'] < 0): ?>
                                                <strong style="color: var(--danger);">
                                                    <?php echo abs($book['days_overdue']); ?> days overdue
                                                </strong>
                                            <?php elseif ($book['days_remaining'] == 0): ?>
                                                <strong style="color: var(--warning);">Due today</strong>
                                            <?php else: ?>
                                                <strong style="color: var(--success);">
                                                    <?php echo $book['days_remaining']; ?> days remaining
                                                </strong>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="book-actions">
                                    <div class="transaction-id">
                                        Transaction ID: <?php echo htmlspecialchars($book['transaction_id']); ?>
                                    </div>
                                    <p class="return-note">
                                        📍 Please visit the library to return this book
                                    </p>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="no-books">
                        <div class="no-books-icon">📚</div>
                        <h3>No Books Currently Borrowed</h3>
                        <p>You don't have any books borrowed at the moment.</p>
                        <a href="browse_books.php" class="btn btn-primary">Browse Books</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Return Instructions -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📋 Return Instructions</h3>
                </div>
                <div class="instructions">
                    <div class="instruction-item">
                        <div class="instruction-icon">🏢</div>
                        <div class="instruction-content">
                            <h4>Visit the Library</h4>
                            <p>Come to the library during operating hours to return your books.</p>
                        </div>
                    </div>
                    <div class="instruction-item">
                        <div class="instruction-icon">🆔</div>
                        <div class="instruction-content">
                            <h4>Bring Your ID</h4>
                            <p>Bring your library card or a valid ID for verification.</p>
                        </div>
                    </div>
                    <div class="instruction-item">
                        <div class="instruction-icon">⏰</div>
                        <div class="instruction-content">
                            <h4>Return on Time</h4>
                            <p>Return books by the due date to avoid late fees.</p>
                        </div>
                    </div>
                    <div class="instruction-item">
                        <div class="instruction-icon">💰</div>
                        <div class="instruction-content">
                            <h4>Late Fees</h4>
                            <p>Overdue books incur daily late fees. Return promptly to avoid charges.</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <style>
        .borrowed-books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }

        .borrowed-book-card {
            background: var(--white);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-left: 4px solid var(--navy-blue);
            transition: transform 0.3s ease;
        }

        .borrowed-book-card:hover {
            transform: translateY(-3px);
        }

        .borrowed-book-card.overdue {
            border-left-color: var(--danger);
            background: #fff5f5;
        }

        .borrowed-book-card.due-soon {
            border-left-color: var(--warning);
            background: #fffbf0;
        }

        .book-status-indicator {
            margin-bottom: 1rem;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .status-badge.overdue {
            background: var(--danger);
            color: var(--white);
        }

        .status-badge.due-soon {
            background: var(--warning);
            color: #333;
        }

        .status-badge.good {
            background: var(--success);
            color: var(--white);
        }

        .book-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--navy-blue);
            margin-bottom: 0.5rem;
        }

        .book-author {
            color: var(--gray-medium);
            font-style: italic;
            margin-bottom: 0.5rem;
        }

        .book-category {
            background: var(--light-blue);
            color: var(--navy-blue);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 0.5rem;
        }

        .book-isbn {
            color: var(--gray-medium);
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }

        .borrowing-info {
            border-top: 1px solid #eee;
            padding-top: 1rem;
            margin-bottom: 1rem;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .info-row .label {
            font-weight: 600;
            color: var(--navy-blue);
        }

        .transaction-id {
            font-size: 0.875rem;
            color: var(--gray-medium);
            margin-bottom: 0.5rem;
        }

        .return-note {
            font-size: 0.875rem;
            color: var(--navy-blue);
            font-style: italic;
            margin: 0;
        }

        .no-books {
            text-align: center;
            padding: 3rem;
        }

        .no-books-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        .no-books h3 {
            color: var(--navy-blue);
            margin-bottom: 1rem;
        }

        .no-books p {
            color: var(--gray-medium);
            margin-bottom: 2rem;
        }

        .instructions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .instruction-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }

        .instruction-icon {
            font-size: 2rem;
            flex-shrink: 0;
        }

        .instruction-content h4 {
            color: var(--navy-blue);
            margin-bottom: 0.5rem;
        }

        .instruction-content p {
            color: var(--gray-medium);
            margin: 0;
        }

        @media (max-width: 768px) {
            .borrowed-books-grid {
                grid-template-columns: 1fr;
            }
            
            .instructions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>