<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireAdmin();

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $title = sanitize($_POST['title']);
                $author = sanitize($_POST['author']);
                $isbn = sanitize($_POST['isbn']);
                $category = sanitize($_POST['category']);
                $quantity = (int)$_POST['quantity'];
                
                $stmt = $conn->prepare("INSERT INTO books (title, author, isbn, category, quantity, available) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssii", $title, $author, $isbn, $category, $quantity, $quantity);
                
                if ($stmt->execute()) {
                    $message = "Book added successfully!";
                } else {
                    $error = "Error adding book. Please try again.";
                }
                break;
                
            case 'edit':
                $book_id = (int)$_POST['book_id'];
                $title = sanitize($_POST['title']);
                $author = sanitize($_POST['author']);
                $isbn = sanitize($_POST['isbn']);
                $category = sanitize($_POST['category']);
                $quantity = (int)$_POST['quantity'];
                
                $stmt = $conn->prepare("UPDATE books SET title = ?, author = ?, isbn = ?, category = ?, quantity = ? WHERE book_id = ?");
                $stmt->bind_param("ssssii", $title, $author, $isbn, $category, $quantity, $book_id);
                
                if ($stmt->execute()) {
                    $message = "Book updated successfully!";
                } else {
                    $error = "Error updating book. Please try again.";
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $book_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM books WHERE book_id = ?");
    $stmt->bind_param("i", $book_id);
    
    if ($stmt->execute()) {
        $message = "Book deleted successfully!";
    } else {
        $error = "Error deleting book. It may be currently borrowed.";
    }
}

// Get books
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? sanitize($_GET['category']) : '';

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

$query .= " ORDER BY title";

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$books = $stmt->get_result();

// Get categories for filter
$categories = $conn->query("SELECT DISTINCT category FROM books ORDER BY category");

// Get book for editing if requested
$edit_book = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM books WHERE book_id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_book = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Books - Library Management System</title>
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
                <a href="books.php" class="active">📚 Manage Books</a>
                <a href="members.php">👥 Manage Members</a>
                <a href="transactions.php">📝 Transactions</a>
                <a href="reports.php">📈 Reports</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">Manage Books</h2>
                <p>Add, edit, and manage your library's book collection</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Add/Edit Book Form -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <?php echo $edit_book ? 'Edit Book' : 'Add New Book'; ?>
                    </h3>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="<?php echo $edit_book ? 'edit' : 'add'; ?>">
                    <?php if ($edit_book): ?>
                        <input type="hidden" name="book_id" value="<?php echo $edit_book['book_id']; ?>">
                    <?php endif; ?>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                        <div class="form-group">
                            <label for="title">Book Title</label>
                            <input type="text" id="title" name="title" class="form-control" required
                                   value="<?php echo $edit_book ? htmlspecialchars($edit_book['title']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label for="author">Author</label>
                            <input type="text" id="author" name="author" class="form-control" required
                                   value="<?php echo $edit_book ? htmlspecialchars($edit_book['author']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label for="isbn">ISBN</label>
                            <input type="text" id="isbn" name="isbn" class="form-control" required
                                   value="<?php echo $edit_book ? htmlspecialchars($edit_book['isbn']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label for="category">Category</label>
                            <select id="category" name="category" class="form-control" required>
                                <option value="">Select Category</option>
                                <option value="Fiction" <?php echo ($edit_book && $edit_book['category'] == 'Fiction') ? 'selected' : ''; ?>>Fiction</option>
                                <option value="Non-Fiction" <?php echo ($edit_book && $edit_book['category'] == 'Non-Fiction') ? 'selected' : ''; ?>>Non-Fiction</option>
                                <option value="Science" <?php echo ($edit_book && $edit_book['category'] == 'Science') ? 'selected' : ''; ?>>Science</option>
                                <option value="Technology" <?php echo ($edit_book && $edit_book['category'] == 'Technology') ? 'selected' : ''; ?>>Technology</option>
                                <option value="History" <?php echo ($edit_book && $edit_book['category'] == 'History') ? 'selected' : ''; ?>>History</option>
                                <option value="Biography" <?php echo ($edit_book && $edit_book['category'] == 'Biography') ? 'selected' : ''; ?>>Biography</option>
                                <option value="Education" <?php echo ($edit_book && $edit_book['category'] == 'Education') ? 'selected' : ''; ?>>Education</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="quantity">Quantity</label>
                            <input type="number" id="quantity" name="quantity" class="form-control" min="1" required
                                   value="<?php echo $edit_book ? $edit_book['quantity'] : '1'; ?>">
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                        <button type="submit" class="btn btn-gold">
                            <?php echo $edit_book ? 'Update Book' : 'Add Book'; ?>
                        </button>
                        <?php if ($edit_book): ?>
                            <a href="books.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Search and Filter -->
            <div class="card">
                <div class="search-container">
                    <form method="GET" action="" class="search-bar">
                        <input type="text" name="search" class="search-input" placeholder="Search books by title, author, or ISBN..." 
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
                        <button type="submit" class="btn btn-primary">Search</button>
                        <a href="books.php" class="btn btn-secondary">Clear</a>
                    </form>
                </div>
            </div>

            <!-- Books List -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Books Inventory</h3>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Author</th>
                                <th>ISBN</th>
                                <th>Category</th>
                                <th>Total</th>
                                <th>Available</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($book = $books->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($book['title']); ?></td>
                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                <td><?php echo htmlspecialchars($book['isbn']); ?></td>
                                <td><?php echo htmlspecialchars($book['category']); ?></td>
                                <td><?php echo $book['quantity']; ?></td>
                                <td><?php echo $book['available']; ?></td>
                                <td>
                                    <a href="books.php?edit=<?php echo $book['book_id']; ?>" class="btn btn-primary" style="padding: 0.25rem 0.5rem; margin-right: 0.5rem;">Edit</a>
                                    <a href="books.php?delete=<?php echo $book['book_id']; ?>" 
                                       class="btn btn-danger" style="padding: 0.25rem 0.5rem;" 
                                       onclick="return confirm('Are you sure you want to delete this book?')">Delete</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>