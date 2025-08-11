<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';
require_once '../includes/email_functions.php';

requireAdmin();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['send_overdue_notifications'])) {
        // Get overdue books with member details
        $overdue_query = $conn->query("
            SELECT u.email, u.name, b.title, b.author, t.return_date
            FROM transactions t 
            JOIN books b ON t.book_id = b.book_id 
            JOIN users u ON t.user_id = u.user_id 
            WHERE t.status = 'borrowed' AND t.return_date < NOW()
            ORDER BY u.user_id, t.return_date
        ");
        
        $notifications_sent = 0;
        $current_member = null;
        $member_books = [];
        
        while ($row = $overdue_query->fetch_assoc()) {
            if ($current_member !== $row['email']) {
                // Send notification for previous member
                if ($current_member && !empty($member_books)) {
                    sendOverdueNotification($current_member, $member_books[0]['member_name'], $member_books);
                    $notifications_sent++;
                }
                
                // Start new member
                $current_member = $row['email'];
                $member_books = [];
            }
            
            $member_books[] = [
                'member_name' => $row['name'],
                'title' => $row['title'],
                'author' => $row['author'],
                'return_date' => $row['return_date']
            ];
        }
        
        // Send notification for last member
        if ($current_member && !empty($member_books)) {
            sendOverdueNotification($current_member, $member_books[0]['member_name'], $member_books);
            $notifications_sent++;
        }
        
        $message = "Overdue notifications sent to $notifications_sent members.";
    }
    
    if (isset($_POST['send_due_soon_notifications'])) {
        // Get books due in next 3 days
        $due_soon_query = $conn->query("
            SELECT u.email, u.name, b.title, b.author, t.return_date
            FROM transactions t 
            JOIN books b ON t.book_id = b.book_id 
            JOIN users u ON t.user_id = u.user_id 
            WHERE t.status = 'borrowed' 
            AND t.return_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 3 DAY)
            ORDER BY u.user_id, t.return_date
        ");
        
        $notifications_sent = 0;
        $current_member = null;
        $member_books = [];
        
        while ($row = $due_soon_query->fetch_assoc()) {
            if ($current_member !== $row['email']) {
                // Send notification for previous member
                if ($current_member && !empty($member_books)) {
                    sendReturnReminder($current_member, $member_books[0]['member_name'], $member_books);
                    $notifications_sent++;
                }
                
                // Start new member
                $current_member = $row['email'];
                $member_books = [];
            }
            
            $member_books[] = [
                'member_name' => $row['name'],
                'title' => $row['title'],
                'author' => $row['author'],
                'return_date' => $row['return_date']
            ];
        }
        
        // Send notification for last member
        if ($current_member && !empty($member_books)) {
            sendReturnReminder($current_member, $member_books[0]['member_name'], $member_books);
            $notifications_sent++;
        }
        
        $message = "Due soon notifications sent to $notifications_sent members.";
    }
}

// Get notification statistics
$overdue_count = $conn->query("
    SELECT COUNT(DISTINCT t.user_id) as count 
    FROM transactions t 
    WHERE t.status = 'borrowed' AND t.return_date < NOW()
")->fetch_assoc()['count'];

$due_soon_count = $conn->query("
    SELECT COUNT(DISTINCT t.user_id) as count 
    FROM transactions t 
    WHERE t.status = 'borrowed' 
    AND t.return_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 3 DAY)
")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Notifications - Library Management System</title>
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
                <a href="reports.php">📈 Reports</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="card-header">
                <h2 class="card-title">Send Notifications</h2>
                <p>Send email notifications to library members</p>
                <a href="reports.php" class="btn btn-secondary">← Back to Reports</a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Notification Options -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem;">
                <!-- Overdue Notifications -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">⚠️ Overdue Book Notifications</h3>
                    </div>
                    <div style="text-align: center; padding: 2rem;">
                        <div style="font-size: 3rem; margin-bottom: 1rem;">📧</div>
                        <h4>Send Overdue Reminders</h4>
                        <p style="color: var(--gray-medium); margin-bottom: 1.5rem;">
                            Notify members with overdue books to return them immediately.
                        </p>
                        <div style="background: var(--gray-light); padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                            <strong style="font-size: 1.5rem; color: var(--danger);"><?php echo $overdue_count; ?></strong><br>
                            <span style="color: var(--gray-medium);">Members with overdue books</span>
                        </div>
                        <form method="POST" action="">
                            <button type="submit" name="send_overdue_notifications" class="btn btn-danger" 
                                    <?php echo $overdue_count == 0 ? 'disabled' : ''; ?>>
                                📤 Send Overdue Notifications
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Due Soon Notifications -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">⏰ Due Soon Notifications</h3>
                    </div>
                    <div style="text-align: center; padding: 2rem;">
                        <div style="font-size: 3rem; margin-bottom: 1rem;">📬</div>
                        <h4>Send Due Soon Reminders</h4>
                        <p style="color: var(--gray-medium); margin-bottom: 1.5rem;">
                            Notify members with books due in the next 3 days.
                        </p>
                        <div style="background: var(--gray-light); padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                            <strong style="font-size: 1.5rem; color: var(--warning);"><?php echo $due_soon_count; ?></strong><br>
                            <span style="color: var(--gray-medium);">Members with books due soon</span>
                        </div>
                        <form method="POST" action="">
                            <button type="submit" name="send_due_soon_notifications" class="btn btn-warning" 
                                    <?php echo $due_soon_count == 0 ? 'disabled' : ''; ?>>
                                📤 Send Due Soon Notifications
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Email Templates -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📝 Email Templates</h3>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem;">
                    <div>
                        <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">Overdue Notification Template</h4>
                        <div style="background: var(--gray-light); padding: 1rem; border-radius: 8px; font-family: monospace; font-size: 0.875rem;">
                            Dear [Member Name],<br><br>
                            This is a reminder that you have overdue books that need to be returned to the library.<br><br>
                            Overdue Books:<br>
                            - [Book Title] by [Author] (Due: [Date])<br><br>
                            Please return these books as soon as possible to avoid additional late fees.<br><br>
                            Thank you,<br>
                            Library Management System
                        </div>
                    </div>
                    
                    <div>
                        <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">Due Soon Reminder Template</h4>
                        <div style="background: var(--gray-light); padding: 1rem; border-radius: 8px; font-family: monospace; font-size: 0.875rem;">
                            Dear [Member Name],<br><br>
                            This is a friendly reminder that you have books due for return soon.<br><br>
                            Books Due Soon:<br>
                            - [Book Title] by [Author] (Due: [Date])<br><br>
                            Please return these books by the due date to avoid late fees.<br><br>
                            Thank you,<br>
                            Library Management System
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notification History -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📊 Notification Statistics</h3>
                </div>
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $overdue_count; ?></div>
                        <div class="stat-label">Overdue Members</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $due_soon_count; ?></div>
                        <div class="stat-label">Due Soon Members</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo date('Y-m-d'); ?></div>
                        <div class="stat-label">Last Check Date</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">Active</div>
                        <div class="stat-label">Notification System</div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <style>
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
    </style>
</body>
</html>