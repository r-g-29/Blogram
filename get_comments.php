<?php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

if (!isset($_GET['blog_id'])) {
    echo json_encode(['error' => 'Blog ID not provided']);
    exit;
}

$blog_id = $_GET['blog_id'];

$stmt = $conn->prepare("
    SELECT c.*, u.username, u.profile_picture 
    FROM comments c 
    JOIN users u ON c.user_id = u.user_id 
    WHERE c.blog_id = ? 
    ORDER BY c.created_at DESC
");
$stmt->bind_param("i", $blog_id);
$stmt->execute();
$result = $stmt->get_result();

$comments = [];
while ($row = $result->fetch_assoc()) {
    // Format the date
    $row['created_at'] = date('M d, Y h:i A', strtotime($row['created_at']));
    // Ensure profile picture path is complete
    $row['profile_picture'] = $row['profile_picture'] ? 'uploads/profile_pictures/' . $row['profile_picture'] : 'assets/default-avatar.png';
    $comments[] = $row;
}

echo json_encode($comments);

$stmt->close();
$conn->close();
?> 