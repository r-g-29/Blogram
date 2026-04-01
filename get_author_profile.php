<?php
session_start();
include 'includes/db.php';

header('Content-Type: application/json');

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

try {
    // Get user profile data
    $profile_stmt = $conn->prepare("
        SELECT user_id, username, name, bio, profile_picture, interests
        FROM users 
        WHERE user_id = ?
    ");
    $profile_stmt->bind_param("i", $user_id);
    $profile_stmt->execute();
    $profile_result = $profile_stmt->get_result();
    $profile_data = $profile_result->fetch_assoc();

    if (!$profile_data) {
        throw new Exception('User not found');
    }

    // Get user's blogs
    $blogs_stmt = $conn->prepare("
        SELECT b.*, 
               (SELECT COUNT(*) FROM blog_likes WHERE blog_id = b.id) as like_count,
               (SELECT COUNT(*) FROM comments WHERE blog_id = b.id) as comment_count
        FROM blogs b 
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
    ");
    $blogs_stmt->bind_param("i", $user_id);
    $blogs_stmt->execute();
    $blogs_result = $blogs_stmt->get_result();
    
    $blogs = [];
    while ($blog = $blogs_result->fetch_assoc()) {
        $blogs[] = $blog;
    }

    // Prepare response
    $response = [
        'success' => true,
        'user_id' => $profile_data['user_id'],
        'username' => $profile_data['username'],
        'name' => $profile_data['name'],
        'bio' => $profile_data['bio'],
        'profile_picture' => $profile_data['profile_picture'] ?? null,
        'interests' => json_decode($profile_data['interests'] ?? '[]'),
        'blogs' => array_map(function($blog) {
            // Add profile picture path for each blog if needed
            if (isset($blog['profile_picture'])) {
                $blog['profile_picture_url'] = 'uploads/profile_pictures/' . $blog['profile_picture'];
            }
            return $blog;
        }, $blogs)
    ];

    echo json_encode($response);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?> 