<?php
session_start();
include 'includes/db.php';
include 'includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$blog_id = $data['blog_id'] ?? null;
$comment = $data['comment'] ?? null;

if (!$blog_id || !$comment) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

try {
    // Get blog owner's user_id
    $stmt = $conn->prepare("SELECT user_id FROM blogs WHERE id = ?");
    $stmt->bind_param("i", $blog_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $blog = $result->fetch_assoc();
    
    if (!$blog) {
        echo json_encode(['success' => false, 'message' => 'Blog not found']);
        exit;
    }
    
    $blog_owner_id = $blog['user_id'];
    
    // Add comment
    $stmt = $conn->prepare("INSERT INTO comments (blog_id, user_id, comment_text) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $blog_id, $_SESSION['user_id'], $comment);
    $stmt->execute();
    
    // Create notification for blog owner
    if ($blog_owner_id != $_SESSION['user_id']) {
        $stmt = $conn->prepare("
            INSERT INTO notifications (user_id, type, message, related_id)
            VALUES (?, 'comment', ?, ?)
        ");
        $message = "commented on your blog post";
        $stmt->bind_param("isi", $blog_owner_id, $message, $_SESSION['user_id']);
        $stmt->execute();
    }
    
    // Get updated comment count
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM comments WHERE blog_id = ?");
    $stmt->bind_param("i", $blog_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    
    echo json_encode(['success' => true, 'count' => $count]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error adding comment']);
} 