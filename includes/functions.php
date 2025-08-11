<?php
// Common functions for the library management system

function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

function formatDateTime($datetime) {
    return date('M d, Y H:i', strtotime($datetime));
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isMember() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'member';
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: ../index.php");
        exit();
    }
}

function getTotalBooks($conn) {
    $result = $conn->query("SELECT COUNT(*) as total FROM books");
    return $result->fetch_assoc()['total'];
}

function getTotalMembers($conn) {
    $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'member'");
    return $result->fetch_assoc()['total'];
}

function getActiveTransactions($conn) {
    $result = $conn->query("SELECT COUNT(*) as total FROM transactions WHERE status = 'borrowed'");
    return $result->fetch_assoc()['total'];
}

function getOverdueBooks($conn) {
    $result = $conn->query("SELECT COUNT(*) as total FROM transactions WHERE status = 'borrowed' AND return_date < NOW()");
    return $result->fetch_assoc()['total'];
}

function sanitize($data) {
    return htmlspecialchars(trim($data));
}

function generateTransactionId() {
    return 'TXN' . date('Ymd') . sprintf('%04d', rand(1, 9999));
}
?>