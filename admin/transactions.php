<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireAdmin();

$message = '';
$error = '';

// Handle new transaction
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'issue_book') {
        $book_id = (int)$_POST['book_id'];
        $user_id = (int)$_POST['user_id'];
        $return_date = $_POST['return_date'];
        
        // Check book availability
        $stmt = $conn->prepare("SELECT available FROM books WHERE book_id = ?");
        $stmt->bind_param("i", $book_id);
        $stmt->execute();
        $book = $stmt->get_result()->fetch_assoc();
        
        if ($book && $book['available'] > 0) {
            // Create transaction
            $transaction_id = generateTransactionId();
            $stmt = $conn->prepare("INSERT INTO transactions (transaction_id, book_id, user_id, borrow_date, return_date, status) VALUES (?, ?, ?, NOW(), ?, 'borrowed')");
            $stmt->bind_param("siis", $transaction_id, $book_id, $user_id, $return_date);
            
            if ($stmt->execute()) {
                // Update book availability
                $conn->query("UPDATE books SET available = available - 1 WHERE book_id = $book_id");
                $message = "Book issued successfully! Transaction ID: $transaction_id";
            } else {
                $error = "Error issuing book.";
            }
        } else {
            $error = "Book is not available for borrowing.";
        }
    } elseif ($_POST['action'] == 'return_book') {
        $transaction_id = (int)$_POST['transaction_id'];
        
        // Get transaction details
        $stmt = $conn->prepare("SELECT book_id FROM transactions WHERE trans_id = ? AND status = 'borrowed'");
        $stmt->bind_param("i", $transaction_id);
        $stmt->execute();
        $transaction = $stmt->get_result()->fetch_assoc();
        
        if ($transaction) {
            // Update transaction
            $stmt = $conn->prepare("UPDATE transactions SET status = 'returned', actual_return_date = NOW() WHERE trans_id = ?");
            $stmt->bind_param("i", $transaction_id);
            
            if ($stmt->execute()) {
                // Update book availability
                $conn->query("UPDATE books SET available = available + 1 WHERE book_id = " . $transaction['book_id']);
                $message = "Book returned successfully!";
            } else {
                $error = "Error processing return.";
            }
        } else {
            $error = "Transaction not found or already processed.";
        }
    }
}

// Get transactions
$filter = isset($_GET['filter']) ? sanitize($_GET['filter']) : 'all';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

$query = "SELECT t.*, b.title, b.author, u.name as member_name, u.email 
          FROM transactions t 
          JOIN books b ON t.book_id = b.book_id 
          JOIN users u ON t.user_id = u.user_id 
          WHERE 1=1";
$params = [];
$types = "";

if ($filter == 'borrowed') {
    $query .= " AND t.status = 'borrowed'";
} elseif ($filter == 'returned') {
    $query .= " AND t.status = 'returned'";
} elseif ($filter == 'overdue') {
    $query .= " AND t.status = 'borrowed' AND t.return_date < NOW()";
}

if ($search) {
    $query .= " AND (b.title LIKE ? OR u.name LIKE ? OR t.transaction_id LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= "sss";
}

$query .= " ORDER BY t.borrow_date DESC";

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$transactions = $stmt->get_result();

// Get available books for issuing
$available_books = $conn->query("SELECT book_id, title, author FROM books WHERE available > 0 ORDER BY title");

// Get members for issuing
$members = $conn->query("SELECT user_id, name, email FROM users WHERE role = 'member' ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Transactions - Library Management System</title>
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
                <a href="transactions.php" class="active">📝 Transactions</a>
                <a href="reports.php">📈 Reports</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">Manage Transactions</h2>
                <p>Issue books, process returns, and track borrowing activities</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Issue Book Form -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Issue New Book</h3>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="issue_book">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                        <div class="form-group">
                            <label for="book_id">Select Book</label>
                            <select id="book_id" name="book_id" class="form-control" required>
                                <option value="">Choose a book...</option>
                                <?php while ($book = $available_books->fetch_assoc()): ?>
                                    <option value="<?php echo $book['book_id']; ?>">
                                        <?php echo htmlspecialchars($book['title'] . ' by ' . $book['author']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="user_id">Select Member</label>
                            <select id="user_id" name="user_id" class="form-control" required>
                                <option value="">Choose a member...</option>
                                <?php while ($member = $members->fetch_assoc()): ?>
                                    <option value="<?php echo $member['user_id']; ?>">
                                        <?php echo htmlspecialchars($member['name'] . ' (' . $member['email'] . ')'); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="return_date">Return Date</label>
                            <input type="date" id="return_date" name="return_date" class="form-control" required
                                   min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                   value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>">
                        </div>
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-gold" style="width: 100%;">Issue Book</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Return Book Form -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Return Book</h3>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="return_book">
                    <div style="display: flex; gap: 1rem; align-items: end;">
                        <div class="form-group" style="flex: 1;">
                            <label for="transaction_id">Transaction ID</label>
                            <input type="number" id="transaction_id" name="transaction_id" class="form-control" 
                                   placeholder="Enter transaction ID" required>
                        </div>
                        <button type="submit" class="btn btn-success">Process Return</button>
                    </div>
                </form>
            </div>

            <!-- Filter and Search -->
            <div class="card">
                <div class="search-container">
                    <form method="GET" action="" class="search-bar">
                        <input type="text" name="search" class="search-input" 
                               placeholder="Search by book title, member name, or transaction ID..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <select name="filter" class="form-control" style="width: auto;">
                            <option value="all" <?php echo $filter == 'all' ? 'selected' : ''; ?>>All Transactions</option>
                            <option value="borrowed" <?php echo $filter == 'borrowed' ? 'selected' : ''; ?>>Currently Borrowed</option>
                            <option value="returned" <?php echo $filter == 'returned' ? 'selected' : ''; ?>>Returned</option>
                            <option value="overdue" <?php echo $filter == 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                        </select>
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="transactions.php" class="btn btn-secondary">Clear</a>
                    </form>
                </div>
            </div>

            <!-- Transactions List -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Transaction History</h3>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Book</th>
                                <th>Member</th>
                                <th>Borrow Date</th>
                                <th>Return Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($transaction = $transactions->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($transaction['transaction_id']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($transaction['title']); ?></strong><br>
                                    <small>by <?php echo htmlspecialchars($transaction['author']); ?></small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($transaction['member_name']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($transaction['email']); ?></small>
                                </td>
                                <td><?php echo formatDate($transaction['borrow_date']); ?></td>
                                <td><?php echo formatDate($transaction['return_date']); ?></td>
                                <td>
                                    <?php
                                    $status_class = 'badge-secondary';
                                    if ($transaction['status'] == 'returned') {
                                        $status_class = 'badge-success';
                                    } elseif ($transaction['status'] == 'borrowed' && strtotime($transaction['return_date']) < time()) {
                                        $status_class = 'badge-danger';
                                    } elseif ($transaction['status'] == 'borrowed') {
                                        $status_class = 'badge-warning';
                                    }
                                    ?>
                                    <span class="badge <?php echo $status_class; ?>">
                                        <?php 
                                        if ($transaction['status'] == 'borrowed' && strtotime($transaction['return_date']) < time()) {
                                            echo 'Overdue';
                                        } else {
                                            echo ucfirst($transaction['status']);
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($transaction['status'] == 'borrowed'): ?>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="action" value="return_book">
                                            <input type="hidden" name="transaction_id" value="<?php echo $transaction['trans_id']; ?>">
                                            <button type="submit" class="btn btn-success" style="padding: 0.25rem 0.5rem;"
                                                    onclick="return confirm('Process return for this book?')">
                                                Return
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <style>
        .badge-danger {
            background: var(--danger);
            color: var(--white);
        }
        
        .text-muted {
            color: var(--gray-medium);
        }
    </style>
</body>
</html>