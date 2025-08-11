<?php
// Email notification functions for the library management system

function sendOverdueNotification($member_email, $member_name, $overdue_books) {
    $subject = "Library Overdue Books Notification";
    
    $message = "Dear " . $member_name . ",\n\n";
    $message .= "This is a reminder that you have overdue books that need to be returned to the library.\n\n";
    $message .= "Overdue Books:\n";
    
    foreach ($overdue_books as $book) {
        $message .= "- " . $book['title'] . " by " . $book['author'] . " (Due: " . $book['return_date'] . ")\n";
    }
    
    $message .= "\nPlease return these books as soon as possible to avoid additional late fees.\n\n";
    $message .= "Thank you,\nLibrary Management System";
    
    $headers = "From: library@example.com\r\n";
    $headers .= "Reply-To: library@example.com\r\n";
    
    // In a real system, you would use a proper email service
    // For demo purposes, we'll just log the email
    error_log("Email sent to: $member_email - Subject: $subject");
    
    return true; // Simulate successful email sending
}

function sendWelcomeEmail($member_email, $member_name) {
    $subject = "Welcome to Our Library!";
    
    $message = "Dear " . $member_name . ",\n\n";
    $message .= "Welcome to our library management system! Your account has been successfully created.\n\n";
    $message .= "You can now:\n";
    $message .= "- Browse our extensive book collection\n";
    $message .= "- Borrow books online\n";
    $message .= "- Track your borrowing history\n";
    $message .= "- Manage your profile\n\n";
    $message .= "Visit our website to get started: " . $_SERVER['HTTP_HOST'] . "\n\n";
    $message .= "Happy reading!\nLibrary Management System";
    
    $headers = "From: library@example.com\r\n";
    $headers .= "Reply-To: library@example.com\r\n";
    
    error_log("Welcome email sent to: $member_email");
    
    return true;
}

function sendReturnReminder($member_email, $member_name, $due_books) {
    $subject = "Library Books Due Soon";
    
    $message = "Dear " . $member_name . ",\n\n";
    $message .= "This is a friendly reminder that you have books due for return soon.\n\n";
    $message .= "Books Due Soon:\n";
    
    foreach ($due_books as $book) {
        $message .= "- " . $book['title'] . " by " . $book['author'] . " (Due: " . $book['return_date'] . ")\n";
    }
    
    $message .= "\nPlease return these books by the due date to avoid late fees.\n\n";
    $message .= "Thank you,\nLibrary Management System";
    
    $headers = "From: library@example.com\r\n";
    $headers .= "Reply-To: library@example.com\r\n";
    
    error_log("Return reminder sent to: $member_email");
    
    return true;
}
?>