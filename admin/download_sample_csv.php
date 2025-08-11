<?php
session_start();
require_once '../includes/functions.php';

requireAdmin();

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="sample_books_import.csv"');

// Sample CSV content
$sample_data = [
    ['Title', 'Author', 'ISBN', 'Category', 'Quantity'],
    ['The Great Gatsby', 'F. Scott Fitzgerald', '978-0-7432-7356-5', 'Fiction', '3'],
    ['To Kill a Mockingbird', 'Harper Lee', '978-0-06-112008-4', 'Fiction', '2'],
    ['Introduction to Algorithms', 'Thomas H. Cormen', '978-0-262-03384-8', 'Technology', '1'],
    ['Clean Code', 'Robert C. Martin', '978-0-13-235088-4', 'Technology', '2'],
    ['A Brief History of Time', 'Stephen Hawking', '978-0-553-38016-3', 'Science', '1'],
    ['The Art of War', 'Sun Tzu', '978-1-59030-963-7', 'History', '2'],
    ['Steve Jobs', 'Walter Isaacson', '978-1-4516-4853-9', 'Biography', '1'],
    ['Educated', 'Tara Westover', '978-0-399-59050-4', 'Education', '3']
];

// Output CSV
$output = fopen('php://output', 'w');
foreach ($sample_data as $row) {
    fputcsv($output, $row);
}
fclose($output);
exit();
?>