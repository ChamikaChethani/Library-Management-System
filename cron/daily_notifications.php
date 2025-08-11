<?php
// Daily cron job to send automatic notifications
// Add this to your server's crontab: 0 9 * * * /usr/bin/php /path/to/daily_notifications.php

require_once '../includes/db_connection.php';
require_once '../includes/email_functions.php';

// Send overdue notifications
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

// Send due soon notifications (books due in 2 days)
$due_soon_query = $conn->query("
    SELECT u.email, u.name, b.title, b.author, t.return_date
    FROM transactions t 
    JOIN books b ON t.book_id = b.book_id 
    JOIN users u ON t.user_id = u.user_id 
    WHERE t.status = 'borrowed' 
    AND DATE(t.return_date) = DATE_ADD(CURDATE(), INTERVAL 2 DAY)
    ORDER BY u.user_id, t.return_date
");

$due_notifications_sent = 0;
$current_member = null;
$member_books = [];

while ($row = $due_soon_query->fetch_assoc()) {
    if ($current_member !== $row['email']) {
        // Send notification for previous member
        if ($current_member && !empty($member_books)) {
            sendReturnReminder($current_member, $member_books[0]['member_name'], $member_books);
            $due_notifications_sent++;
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
    $due_notifications_sent++;
}

// Log the results
error_log("Daily notifications completed: $notifications_sent overdue notifications, $due_notifications_sent due soon notifications sent.");

echo "Daily notifications completed successfully.\n";
echo "Overdue notifications sent: $notifications_sent\n";
echo "Due soon notifications sent: $due_notifications_sent\n";
?>