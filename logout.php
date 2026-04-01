<?php
session_start();
include 'includes/db.php';

// If user is logged in, delete their remember me token
if (isset($_SESSION['user_id'])) {
    // Delete remember me token from database
    $stmt = $conn->prepare("DELETE FROM remember_tokens WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $stmt->close();
}

// Clear remember me cookie
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Destroy session
session_destroy();

// Redirect to home page
header('Location: index.php');
exit;
?>