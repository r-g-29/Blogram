<?php
session_start();
require 'includes/db.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to continue']);
    exit;
}

// Validate input
if (!isset($_POST['blog_id']) || !isset($_POST['title']) || !isset($_POST['description'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$blog_id = intval($_POST['blog_id']);
$user_id = $_SESSION['user_id'];
$title = trim($_POST['title']);
$description = trim($_POST['description']);
$hashtags = isset($_POST['hashtags']) ? trim($_POST['hashtags']) : '';

// Validate ownership
$check_stmt = $conn->prepare("SELECT user_id FROM blogs WHERE id = ?");
$check_stmt->bind_param("i", $blog_id);
$check_stmt->execute();
$result = $check_stmt->get_result();
$blog = $result->fetch_assoc();

if (!$blog || $blog['user_id'] !== $user_id) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

try {
    $conn->begin_transaction();

    // Handle image upload if new image is provided
    $image_url = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        
        if (!in_array($file['type'], $allowed_types)) {
            throw new Exception('Invalid file type. Only JPG, PNG and GIF are allowed.');
        }

        // Generate unique filename
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        $upload_path = 'uploads/blog_images/' . $filename;

        // Create directory if it doesn't exist
        if (!file_exists('uploads/blog_images')) {
            mkdir('uploads/blog_images', 0777, true);
        }

        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $upload_path)) {
            $image_url = $upload_path;

            // Delete old image if exists
            $old_image_stmt = $conn->prepare("SELECT image_url FROM blogs WHERE id = ?");
            $old_image_stmt->bind_param("i", $blog_id);
            $old_image_stmt->execute();
            $old_image = $old_image_stmt->get_result()->fetch_assoc();
            
            if ($old_image && $old_image['image_url'] && file_exists($old_image['image_url'])) {
                unlink($old_image['image_url']);
            }
        } else {
            throw new Exception('Failed to upload image');
        }
    }

    // Update blog
    if ($image_url) {
        $stmt = $conn->prepare("
            UPDATE blogs 
            SET title = ?, description = ?, hashtags = ?, image_url = ?, updated_at = CURRENT_TIMESTAMP 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->bind_param("ssssii", $title, $description, $hashtags, $image_url, $blog_id, $user_id);
    } else {
        $stmt = $conn->prepare("
            UPDATE blogs 
            SET title = ?, description = ?, hashtags = ?, updated_at = CURRENT_TIMESTAMP 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->bind_param("sssii", $title, $description, $hashtags, $blog_id, $user_id);
    }

    if (!$stmt->execute()) {
        throw new Exception('Failed to update blog');
    }

    $conn->commit();
    echo json_encode([
        'success' => true,
        'message' => 'Blog updated successfully'
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?> 