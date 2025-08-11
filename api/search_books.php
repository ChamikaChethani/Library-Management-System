<?php
header('Content-Type: application/json');
require_once '../includes/db_connection.php';

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

if (empty($search)) {
    echo json_encode(['books' => []]);
    exit;
}

$search_term = "%$search%";
$stmt = $conn->prepare("
    SELECT book_id, title, author, category, available, quantity 
    FROM books 
    WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ?
    ORDER BY title 
    LIMIT ?
");
$stmt->bind_param("sssi", $search_term, $search_term, $search_term, $limit);
$stmt->execute();
$result = $stmt->get_result();

$books = [];
while ($row = $result->fetch_assoc()) {
    $books[] = [
        'id' => $row['book_id'],
        'title' => $row['title'],
        'author' => $row['author'],
        'category' => $row['category'],
        'available' => $row['available'],
        'total' => $row['quantity'],
        'status' => $row['available'] > 0 ? 'available' : 'unavailable'
    ];
}

echo json_encode(['books' => $books]);
?>