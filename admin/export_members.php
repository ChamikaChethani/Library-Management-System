<?php
session_start();
require_once '../includes/db_connection.php';
require_once '../includes/functions.php';

requireAdmin();

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="member_activity_' . date('Y-m-d') . '.csv"');

// Get member activity
$member_activity = $conn->query("
    SELECT u.name, u.email, u.join_date, COUNT(t.trans_id) as total_borrowed,
           SUM(CASE WHEN t.status = 'borrowed' THEN 1 ELSE 0 END) as currently_borrowed,
           MAX(t.borrow_date) as last_borrow
    FROM users u 
    LEFT JOIN transactions t ON u.user_id = t.user_id 
    WHERE u.role = 'member'
    GROUP BY u.user_id 
    ORDER BY total_borrowed DESC
");

// Output CSV headers
$output = fopen('php://output', 'w');
fputcsv($output, ['Name', 'Email', 'Join Date', 'Total Borrowed', 'Currently Borrowed', 'Last Activity']);

// Output data
while ($row = $member_activity->fetch_assoc()) {
    fputcsv($output, [
        $row['name'],
        $row['email'],
        $row['join_date'],
        $row['total_borrowed'],
        $row['currently_borrowed'],
        $row['last_borrow'] ?: 'Never'
    ]);
}

fclose($output);
exit();
?>