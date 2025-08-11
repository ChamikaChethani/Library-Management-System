<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireAdmin();

$message = '';
$error = '';
$import_results = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $file_path = $file['tmp_name'];
        
        if (($handle = fopen($file_path, "r")) !== FALSE) {
            $row_count = 0;
            $success_count = 0;
            $error_count = 0;
            
            // Skip header row
            fgetcsv($handle);
            
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                $row_count++;
                
                if (count($data) >= 5) {
                    $title = sanitize($data[0]);
                    $author = sanitize($data[1]);
                    $isbn = sanitize($data[2]);
                    $category = sanitize($data[3]);
                    $quantity = (int)$data[4];
                    
                    if (!empty($title) && !empty($author) && !empty($isbn) && $quantity > 0) {
                        // Check if ISBN already exists
                        $check_stmt = $conn->prepare("SELECT book_id FROM books WHERE isbn = ?");
                        $check_stmt->bind_param("s", $isbn);
                        $check_stmt->execute();
                        
                        if ($check_stmt->get_result()->num_rows == 0) {
                            // Insert new book
                            $stmt = $conn->prepare("INSERT INTO books (title, author, isbn, category, quantity, available) VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt->bind_param("ssssii", $title, $author, $isbn, $category, $quantity, $quantity);
                            
                            if ($stmt->execute()) {
                                $success_count++;
                                $import_results[] = "✅ Row $row_count: Successfully imported '$title'";
                            } else {
                                $error_count++;
                                $import_results[] = "❌ Row $row_count: Database error for '$title'";
                            }
                        } else {
                            $error_count++;
                            $import_results[] = "⚠️ Row $row_count: ISBN '$isbn' already exists for '$title'";
                        }
                    } else {
                        $error_count++;
                        $import_results[] = "❌ Row $row_count: Missing required fields";
                    }
                } else {
                    $error_count++;
                    $import_results[] = "❌ Row $row_count: Insufficient columns";
                }
            }
            
            fclose($handle);
            $message = "Import completed: $success_count books imported successfully, $error_count errors.";
        } else {
            $error = "Could not read the uploaded file.";
        }
    } else {
        $error = "File upload error. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Import Books - Library Management System</title>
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
                <h2 class="card-title">Bulk Import Books</h2>
                <p>Import multiple books from a CSV file</p>
                <a href="books.php" class="btn btn-secondary">← Back to Books</a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Upload Form -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📁 Upload CSV File</h3>
                </div>
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="csv_file">Select CSV File</label>
                        <input type="file" id="csv_file" name="csv_file" class="form-control" accept=".csv" required>
                        <small style="color: var(--gray-medium); margin-top: 0.5rem; display: block;">
                            File must be in CSV format with columns: Title, Author, ISBN, Category, Quantity
                        </small>
                    </div>
                    
                    <button type="submit" class="btn btn-gold">
                        📤 Import Books
                    </button>
                </form>
            </div>

            <!-- CSV Format Instructions -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📋 CSV Format Requirements</h3>
                </div>
                <div>
                    <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">Required Columns (in order):</h4>
                    <ol style="margin-bottom: 2rem; line-height: 1.8;">
                        <li><strong>Title</strong> - Book title (required)</li>
                        <li><strong>Author</strong> - Author name (required)</li>
                        <li><strong>ISBN</strong> - ISBN number (required, must be unique)</li>
                        <li><strong>Category</strong> - Book category (required)</li>
                        <li><strong>Quantity</strong> - Number of copies (required, must be > 0)</li>
                    </ol>
                    
                    <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">Sample CSV Content:</h4>
                    <div style="background: var(--gray-light); padding: 1rem; border-radius: 8px; font-family: monospace; margin-bottom: 2rem;">
                        Title,Author,ISBN,Category,Quantity<br>
                        "The Great Gatsby","F. Scott Fitzgerald","978-0-7432-7356-5","Fiction",3<br>
                        "Clean Code","Robert C. Martin","978-0-13-235088-4","Technology",2<br>
                        "A Brief History of Time","Stephen Hawking","978-0-553-38016-3","Science",1
                    </div>
                    
                    <div class="features-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                        <div class="feature-card">
                            <div class="feature-icon">✅</div>
                            <h4>Valid Categories</h4>
                            <p>Fiction, Non-Fiction, Science, Technology, History, Biography, Education</p>
                        </div>
                        <div class="feature-card">
                            <div class="feature-icon">📝</div>
                            <h4>Important Notes</h4>
                            <p>ISBN must be unique. Duplicate ISBNs will be skipped during import.</p>
                        </div>
                        <div class="feature-card">
                            <div class="feature-icon">🔢</div>
                            <h4>Quantity Rules</h4>
                            <p>Quantity must be a positive integer. Available copies will equal quantity.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Import Results -->
            <?php if (!empty($import_results)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">📊 Import Results</h3>
                    </div>
                    <div style="max-height: 400px; overflow-y: auto; background: var(--gray-light); padding: 1rem; border-radius: 8px;">
                        <?php foreach ($import_results as $result): ?>
                            <div style="margin-bottom: 0.5rem; font-family: monospace; font-size: 0.9rem;">
                                <?php echo htmlspecialchars($result); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Download Sample CSV -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📥 Download Sample CSV</h3>
                </div>
                <div style="text-align: center; padding: 2rem;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">📄</div>
                    <h4>Need a template?</h4>
                    <p style="color: var(--gray-medium); margin-bottom: 2rem;">
                        Download a sample CSV file with the correct format and example data.
                    </p>
                    <a href="download_sample_csv.php" class="btn btn-primary">
                        📥 Download Sample CSV
                    </a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>