<?php
session_start();
include 'includes/db.php';

// Set header to return JSON response
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

// Get JSON data from request
$data = json_decode(file_get_contents('php://input'), true);
$blog_id = isset($data['blog_id']) ? (int)$data['blog_id'] : 0;

// Validate blog_id
if ($blog_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid blog ID']);
    exit;
}

// Verify that the blog belongs to the logged-in user
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT user_id FROM blogs WHERE id = ?");
$stmt->bind_param("i", $blog_id);
$stmt->execute();
$result = $stmt->get_result();
$blog = $result->fetch_assoc();

if (!$blog || $blog['user_id'] != $user_id) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized to delete this blog']);
    exit;
}

// Start transaction
$conn->begin_transaction();

try {
    // Delete associated comments
    $stmt = $conn->prepare("DELETE FROM comments WHERE blog_id = ?");
    $stmt->bind_param("i", $blog_id);
    $stmt->execute();

    // Delete associated likes
    $stmt = $conn->prepare("DELETE FROM blog_likes WHERE blog_id = ?");
    $stmt->bind_param("i", $blog_id);
    $stmt->execute();

    // Delete the blog post itself
    $stmt = $conn->prepare("DELETE FROM blogs WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $blog_id, $user_id);
    $stmt->execute();

    // Check if blog was actually deleted
    if ($stmt->affected_rows > 0) {
        // Commit transaction
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Blog deleted successfully']);
    } else {
        throw new Exception('Blog could not be deleted');
    }
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Error deleting blog: ' . $e->getMessage()]);
}

// Close connection
$conn->close();
?> 