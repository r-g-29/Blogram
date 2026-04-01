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
$action = $data['action'] ?? null;

if (!$blog_id || !$action) {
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
    
    if ($action === 'like') {
        // Add like
        $stmt = $conn->prepare("INSERT INTO blog_likes (blog_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $blog_id, $_SESSION['user_id']);
        $stmt->execute();
        
        // Create notification for blog owner
        if ($blog_owner_id != $_SESSION['user_id']) {
            $stmt = $conn->prepare("
                INSERT INTO notifications (user_id, type, message, related_id)
                VALUES (?, 'like', ?, ?)
            ");
            $message = "liked your blog post";
            $stmt->bind_param("isi", $blog_owner_id, $message, $_SESSION['user_id']);
            $stmt->execute();
        }
    } else if ($action === 'unlike') {
        // Remove like
        $stmt = $conn->prepare("DELETE FROM blog_likes WHERE blog_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $blog_id, $_SESSION['user_id']);
        $stmt->execute();
        
        // Remove notification for blog owner
        if ($blog_owner_id != $_SESSION['user_id']) {
            $stmt = $conn->prepare("
                DELETE FROM notifications 
                WHERE user_id = ? AND type = 'like' AND related_id = ? AND message LIKE '%liked your blog post%'
            ");
            $stmt->bind_param("ii", $blog_owner_id, $_SESSION['user_id']);
            $stmt->execute();
        }
    }
    
    // Get updated like count
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM blog_likes WHERE blog_id = ?");
    $stmt->bind_param("i", $blog_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    
    echo json_encode(['success' => true, 'count' => $count]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error processing like action']);
}

$conn->close();
?> 