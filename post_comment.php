<?php
session_start();
require 'includes/db.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to comment']);
    exit;
}

// Validate input data
if (!isset($_POST['blog_id']) || !isset($_POST['comment_text'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$blog_id = intval($_POST['blog_id']);
$user_id = $_SESSION['user_id'];
$comment_text = trim($_POST['comment_text']);

// Validate comment text
if (empty($comment_text)) {
    echo json_encode(['success' => false, 'message' => 'Comment cannot be empty']);
    exit;
}

try {
    // Begin transaction
    $conn->begin_transaction();

    // Insert comment
    $stmt = $conn->prepare("INSERT INTO comments (blog_id, user_id, comment_text) VALUES (?, ?, ?)");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("iis", $blog_id, $user_id, $comment_text);
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $comment_id = $conn->insert_id;

    // Get the newly created comment with user details
    $get_comment = $conn->prepare("
        SELECT 
            c.*, 
            u.username, 
            u.profile_picture 
        FROM comments c 
        JOIN users u ON c.user_id = u.user_id 
        WHERE c.comment_id = ?
    ");
    
    if (!$get_comment) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $get_comment->bind_param("i", $comment_id);
    
    if (!$get_comment->execute()) {
        throw new Exception("Execute failed: " . $get_comment->error);
    }
    
    $result = $get_comment->get_result();
    $new_comment = $result->fetch_assoc();

    if (!$new_comment) {
        throw new Exception("Failed to retrieve the new comment");
    }

    // Format the comment data
    $new_comment['created_at'] = date('M d, Y h:i A', strtotime($new_comment['created_at']));
    $new_comment['profile_picture'] = $new_comment['profile_picture'] 
        ? 'uploads/profile_pictures/' . $new_comment['profile_picture'] 
        : 'assets/default-avatar.png';

    // Commit transaction
    $conn->commit();

    echo json_encode([
        'success' => true,
        'comment' => $new_comment,
        'message' => 'Comment posted successfully'
    ]);

} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    error_log("Comment posting error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error posting comment: ' . $e->getMessage()
    ]);
}

// Close statements
if (isset($stmt)) $stmt->close();
if (isset($get_comment)) $get_comment->close();
$conn->close();
?> 