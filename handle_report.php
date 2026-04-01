<?php
session_start();
include 'includes/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$blog_id = isset($data['blog_id']) ? (int)$data['blog_id'] : 0;
$reason = isset($data['reason']) ? trim($data['reason']) : '';
$user_id = $_SESSION['user_id'];

if (empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Please provide a reason']);
    exit;
}

try {
    // Check if user has already reported this blog
    $check_stmt = $conn->prepare("SELECT id FROM blog_reports WHERE blog_id = ? AND user_id = ?");
    $check_stmt->bind_param("ii", $blog_id, $user_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'You have already reported this blog']);
        exit;
    }

    // Insert new report
    $stmt = $conn->prepare("INSERT INTO blog_reports (blog_id, user_id, reason) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $blog_id, $user_id, $reason);
    $stmt->execute();

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error processing report']);
}

$conn->close();
?> 