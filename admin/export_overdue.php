<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireAdmin();

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="overdue_books_' . date('Y-m-d') . '.csv"');

// Get overdue books
$overdue_books = $conn->query("
    SELECT t.transaction_id, b.title, b.author, u.name as member_name, u.email,
           t.borrow_date, t.return_date, DATEDIFF(NOW(), t.return_date) as days_overdue
    FROM transactions t 
    JOIN books b ON t.book_id = b.book_id 
    JOIN users u ON t.user_id = u.user_id 
    WHERE t.status = 'borrowed' AND t.return_date < NOW()
    ORDER BY days_overdue DESC
");

// Output CSV headers
$output = fopen('php://output', 'w');
fputcsv($output, ['Transaction ID', 'Book Title', 'Author', 'Member Name', 'Email', 'Borrow Date', 'Due Date', 'Days Overdue']);

// Output data
while ($row = $overdue_books->fetch_assoc()) {
    fputcsv($output, [
        $row['transaction_id'],
        $row['title'],
        $row['author'],
        $row['member_name'],
        $row['email'],
        $row['borrow_date'],
        $row['return_date'],
        $row['days_overdue']
    ]);
}

fclose($output);
exit();
?>