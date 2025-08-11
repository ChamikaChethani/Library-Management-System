<?php
header('Content-Type: application/json');
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireLogin();

$user_id = $_SESSION['user_id'];

// Get member statistics
$stats_query = $conn->prepare("
    SELECT 
        COUNT(*) as total_borrowed,
        SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as current_borrowed,
        SUM(CASE WHEN status = 'returned' AND actual_return_date > return_date THEN 1 ELSE 0 END) as late_returns,
        SUM(CASE WHEN status = 'borrowed' AND return_date < NOW() THEN 1 ELSE 0 END) as overdue_books
    FROM transactions 
    WHERE user_id = ?
");
$stats_query->bind_param("i", $user_id);
$stats_query->execute();
$stats = $stats_query->get_result()->fetch_assoc();

// Get recent activity
$recent_query = $conn->prepare("
    SELECT b.title, t.borrow_date, t.status
    FROM transactions t 
    JOIN books b ON t.book_id = b.book_id 
    WHERE t.user_id = ? 
    ORDER BY t.borrow_date DESC 
    LIMIT 5
");
$recent_query->bind_param("i", $user_id);
$recent_query->execute();
$recent_result = $recent_query->get_result();

$recent_activity = [];
while ($row = $recent_result->fetch_assoc()) {
    $recent_activity[] = [
        'title' => $row['title'],
        'date' => $row['borrow_date'],
        'status' => $row['status']
    ];
}

echo json_encode([
    'stats' => [
        'total_borrowed' => (int)$stats['total_borrowed'],
        'current_borrowed' => (int)$stats['current_borrowed'],
        'late_returns' => (int)$stats['late_returns'],
        'overdue_books' => (int)$stats['overdue_books']
    ],
    'recent_activity' => $recent_activity
]);
?>