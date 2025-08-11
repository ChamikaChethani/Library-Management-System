<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireLogin();

if (!isMember()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

$message = '';
$error = '';

// Handle book request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_book'])) {
    $book_id = (int)$_POST['book_id'];
    $user_id = $_SESSION['user_id'];
    
    // Check if book is available
    $stmt = $conn->prepare("SELECT available, title FROM books WHERE book_id = ?");
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $book = $stmt->get_result()->fetch_assoc();
    
    if ($book && $book['available'] > 0) {
        // Check if user already has this book
        $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM transactions WHERE user_id = ? AND book_id = ? AND status = 'borrowed'");
        $check_stmt->bind_param("ii", $user_id, $book_id);
        $check_stmt->execute();
        $existing = $check_stmt->get_result()->fetch_assoc();
        
        if ($existing['count'] == 0) {
            $message = "Book request submitted! Please visit the library to complete the borrowing process for: " . htmlspecialchars($book['title']);
        } else {
            $error = "You already have this book borrowed.";
        }
    } else {
        $error = "This book is currently not available.";
    }
}

// Get search parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$availability_filter = isset($_GET['availability']) ? sanitize($_GET['availability']) : '';

// Build query
$query = "SELECT * FROM books WHERE 1=1";
$params = [];
$types = "";

if ($search) {
    $query .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= "sss";
}

if ($category_filter) {
    $query .= " AND category = ?";
    $params[] = $category_filter;
    $types .= "s";
}

if ($availability_filter == 'available') {
    $query .= " AND available > 0";
} elseif ($availability_filter == 'unavailable') {
    $query .= " AND available = 0";
}

$query .= " ORDER BY title";

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$books = $stmt->get_result();

// Get categories for filter
$categories = $conn->query("SELECT DISTINCT category FROM books ORDER BY category");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Books - Library Management System</title>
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
                <a href="browse_books.php" class="active">🔍 Browse Books</a>
                <a href="my_books.php">📚 My Books</a>
                <a href="history.php">📋 Borrowing History</a>
                <a href="profile.php">👤 My Profile</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">Browse Books</h2>
                <p>Discover and search through our extensive book collection</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Search and Filter -->
            <div class="card">
                <div class="search-container">
                    <form method="GET" action="" class="search-bar">
                        <input type="text" name="search" class="search-input" 
                               placeholder="Search by title, author, or ISBN..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <select name="category" class="form-control" style="width: auto;">
                            <option value="">All Categories</option>
                            <?php while ($cat = $categories->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                        <?php echo $category_filter == $cat['category'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['category']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <select name="availability" class="form-control" style="width: auto;">
                            <option value="">All Books</option>
                            <option value="available" <?php echo $availability_filter == 'available' ? 'selected' : ''; ?>>Available</option>
                            <option value="unavailable" <?php echo $availability_filter == 'unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                        </select>
                        <button type="submit" class="btn btn-primary">Search</button>
                        <a href="browse_books.php" class="btn btn-secondary">Clear</a>
                    </form>
                </div>
            </div>

            <!-- Books Grid -->
            <div class="books-grid">
                <?php if ($books->num_rows > 0): ?>
                    <?php while ($book = $books->fetch_assoc()): ?>
                        <div class="book-card">
                            <div class="book-info">
                                <h3 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h3>
                                <p class="book-author">by <?php echo htmlspecialchars($book['author']); ?></p>
                                <div class="book-details">
                                    <span class="book-category"><?php echo htmlspecialchars($book['category']); ?></span>
                                    <span class="book-isbn">ISBN: <?php echo htmlspecialchars($book['isbn']); ?></span>
                                </div>
                                <div class="book-availability">
                                    <?php if ($book['available'] > 0): ?>
                                        <span class="availability-badge available">
                                            ✅ Available (<?php echo $book['available']; ?>/<?php echo $book['quantity']; ?>)
                                        </span>
                                    <?php else: ?>
                                        <span class="availability-badge unavailable">
                                            ❌ Currently Unavailable
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="book-actions">
                                <?php if ($book['available'] > 0): ?>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="book_id" value="<?php echo $book['book_id']; ?>">
                                        <button type="submit" name="request_book" class="btn btn-gold">
                                            Request Book
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn btn-secondary" disabled>
                                        Not Available
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-results">
                        <div class="no-results-icon">📚</div>
                        <h3>No books found</h3>
                        <p>Try adjusting your search criteria or browse all books.</p>
                        <a href="browse_books.php" class="btn btn-primary">View All Books</a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <style>
        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }

        .book-card {
            background: var(--white);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-left: 4px solid var(--navy-blue);
        }

        .book-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .book-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--navy-blue);
            margin-bottom: 0.5rem;
            line-height: 1.4;
        }

        .book-author {
            color: var(--gray-medium);
            font-style: italic;
            margin-bottom: 1rem;
        }

        .book-details {
            margin-bottom: 1rem;
        }

        .book-category {
            background: var(--light-blue);
            color: var(--navy-blue);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            margin-right: 0.5rem;
        }

        .book-isbn {
            color: var(--gray-medium);
            font-size: 0.875rem;
        }

        .book-availability {
            margin-bottom: 1.5rem;
        }

        .availability-badge {
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .availability-badge.available {
            background: #d4edda;
            color: #155724;
        }

        .availability-badge.unavailable {
            background: #f8d7da;
            color: #721c24;
        }

        .book-actions {
            text-align: center;
        }

        .no-results {
            grid-column: 1 / -1;
            text-align: center;
            padding: 3rem;
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .no-results-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        .no-results h3 {
            color: var(--navy-blue);
            margin-bottom: 1rem;
        }

        .no-results p {
            color: var(--gray-medium);
            margin-bottom: 2rem;
        }

        @media (max-width: 768px) {
            .books-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>