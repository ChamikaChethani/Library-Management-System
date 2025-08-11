<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireAdmin();

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="popular_books_' . date('Y-m-d') . '.csv"');

// Get popular books
$popular_books = $conn->query("
    SELECT b.title, b.author, b.category, b.isbn, COUNT(t.trans_id) as borrow_count
    FROM books b 
    LEFT JOIN transactions t ON b.book_id = t.book_id 
    GROUP BY b.book_id 
    ORDER BY borrow_count DESC 
    LIMIT 50
");

// Output CSV headers
$output = fopen('php://output', 'w');
fputcsv($output, ['Title', 'Author', 'Category', 'ISBN', 'Times Borrowed']);

// Output data
while ($row = $popular_books->fetch_assoc()) {
    fputcsv($output, [
        $row['title'],
        $row['author'],
        $row['category'],
        $row['isbn'],
        $row['borrow_count']
    ]);
}

fclose($output);
exit();
?>