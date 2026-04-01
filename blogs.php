<?php
session_start();
include 'includes/db.php';
include 'includes/auth.php';

// Modify the main query to include like status for logged-in user
$current_user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

$stmt = $conn->prepare("
    SELECT b.id, b.title, b.description, b.created_at, b.image_url, b.hashtags, 
           u.username, u.name, u.profile_picture, u.user_id,
           (SELECT COUNT(*) FROM comments WHERE blog_id = b.id) as comment_count,
           (SELECT COUNT(*) FROM blog_likes WHERE blog_id = b.id) as like_count,
           (SELECT COUNT(*) > 0 FROM blog_likes 
            WHERE blog_id = b.id AND user_id = ?) as is_liked
    FROM blogs b 
    JOIN users u ON b.user_id = u.user_id 
    ORDER BY b.created_at DESC
");
$stmt->bind_param("i", $current_user_id);
$stmt->execute();
$result = $stmt->get_result();

// Add this function at the top of the file
function getUserProfilePicture($conn, $userId) {
    $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if ($user && $user['profile_picture']) {
        return 'uploads/profile_pictures/' . htmlspecialchars($user['profile_picture']);
    }
    return 'assets/default-avatar.png';
}

// Get user's profile picture only if logged in
$profilePicture = isLoggedIn() ? getUserProfilePicture($conn, $_SESSION['user_id']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blogram - Blogs</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            /* Modern Color Palette */
            --primary-dark: #1E1E2E;      /* Dark background */
            --primary-light: #2A2A3C;     /* Lighter background for nav */
            --accent: #7C3AED;            /* Purple accent for buttons */
            --accent-hover: #6D28D9;      /* Darker purple for hover */
            --text-primary: #F8FAFC;      /* Bright text */
            --text-secondary: #CBD5E1;    /* Muted text */
        }

        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-dark) 0%, #252538 100%);
            color: var(--text-primary);
        }

        .navbar {
            background: rgba(42, 42, 60, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Navigation Buttons */
        .create-blog-btn {
            background: var(--accent);
            color: var(--text-primary);
            padding: 10px 24px;
            border-radius: 25px;
            border: none;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(124, 58, 237, 0.2);
        }

        .create-blog-btn:hover {
            background: var(--accent-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.3);
        }

        .nav-button {
            padding: 10px 24px;
            border-radius: 25px;
            transition: all 0.3s ease;
        }

        .nav-button:not(.signup) {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .nav-button.signup {
            background: var(--accent);
            color: var(--text-primary);
            border: none;
            box-shadow: 0 2px 10px rgba(124, 58, 237, 0.2);
        }

        .nav-button:not(.signup):hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .nav-button.signup:hover {
            background: var(--accent-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.3);
        }

        /* Profile Dropdown */
        .profile-dropdown .profile-img {
            border: 2px solid rgba(124, 58, 237, 0.5);
            transition: all 0.3s ease;
        }

        .profile-dropdown .profile-img:hover {
            border-color: var(--accent);
            transform: scale(1.05);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--primary-dark);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--accent);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--accent-hover);
        }

        /* Page Title */
        h1 {
            color: var(--text-primary);
            font-family: 'Poppins';
            text-align: center;
            margin: 2rem 0;
            font-size: 2.5rem;
            font-weight: 600;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        /* Container Spacing */
        .blogs-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            padding: 20px;
            max-width: 1400px;
            margin: 20px auto;
        }

        /* Loading Animation */
        .blog-post {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.5s ease forwards;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Stagger the animation for each card */
        .blog-post:nth-child(1) { animation-delay: 0.1s; }
        .blog-post:nth-child(2) { animation-delay: 0.2s; }
        .blog-post:nth-child(3) { animation-delay: 0.3s; }
        .blog-post:nth-child(4) { animation-delay: 0.4s; }
        .blog-post:nth-child(5) { animation-delay: 0.5s; }
        .blog-post:nth-child(6) { animation-delay: 0.6s; }

        /* Add hover effect for blog cards */
        .blog-post {
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .blog-post:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            border-color: rgba(255, 255, 255, 0.2);
        }

        /* Improve responsive layout */
        @media (max-width: 1200px) {
            .blogs-container {
                grid-template-columns: repeat(2, 1fr);
                max-width: 900px;
            }
        }

        @media (max-width: 768px) {
            .blogs-container {
                grid-template-columns: 1fr;
                max-width: 500px;
            }
        }

        .blog-post {
            background: #ffffff;
            border-radius: 15px;
            padding: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border: 1px solid #eee;
            transition: transform 0.3s ease;
            display: flex;
            flex-direction: column;
            height: 100%;
            position: relative;
            min-height: 500px;
        }

        .blog-header {
            padding: 15px;
            border-bottom: 1px solid #eee;
            margin-bottom: 10px;
            background: #ffffff;
        }

        .blog-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            margin-top: auto;
        }

        .blog-author {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #000000;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .blog-author img {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #4a90e2;
        }

        .blog-date {
            color: #000000;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
            font-weight: 500;
        }

        .blog-date i {
            font-size: 0.8rem;
            color: #4a90e2;
        }

        /* Add hover effects */
        .blog-author:hover {
            color: #4a90e2;
            transition: color 0.3s ease;
        }

        .blog-author img:hover {
            border-color: #357abd;
            transition: border-color 0.3s ease;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .blog-meta {
                padding: 12px 15px;
            }
            
            .blog-author {
                font-size: 0.85rem;
            }
            
            .blog-date {
                font-size: 0.8rem;
            }
        }

        .blog-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin: 10px 0;
            padding: 0 15px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.4;
        }

        .blog-content {
            max-height: 120px;
            overflow-y: auto;
            padding-right: 10px;
            margin-bottom: 15px;
            line-height: 1.6;
            color: #444;
            font-size: 0.95rem;
            position: relative;
        }

        /* Custom scrollbar styles */
        .blog-content::-webkit-scrollbar {
            width: 6px;
        }

        .blog-content::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .blog-content::-webkit-scrollbar-thumb {
            background: #ccc;
            border-radius: 3px;
            transition: background 0.3s ease;
        }

        .blog-content::-webkit-scrollbar-thumb:hover {
            background: #999;
        }

        /* Firefox scrollbar */
        .blog-content {
            scrollbar-width: thin;
            scrollbar-color: #ccc #f1f1f1;
        }

        /* Add subtle gradient fade at the bottom */
        .blog-content::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 20px;
            background: linear-gradient(transparent, #fff);
            pointer-events: none;
        }

        /* Improve text readability */
        .blog-content p {
            margin-bottom: 10px;
            text-align: justify;
        }

        .blog-hashtags {
            margin: 10px 15px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .hashtag {
            background: #f0f2f5;
            color: var(--accent);
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 12px;
        }

        .blog-actions {
            padding: 15px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 20px;
            margin-top: auto;
        }

        .action-button {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #666;
            cursor: pointer;
            transition: all 0.2s ease;
            padding: 6px 12px;
            border-radius: 20px;
        }

        .action-button:hover {
            background: #f5f5f5;
            color: #333;
        }

        .like-active {
            color: #ff4d4d;
        }

        .like-active i {
            animation: likeEffect 0.4s ease;
        }

        @keyframes likeEffect {
            0% { transform: scale(1); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }

        .comment-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .comment-dialog {
            background: white;
            width: 90%;
            max-width: 500px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
        }

        .comment-header h3 {
            margin: 0;
            color: #333;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
        }

        .comments-container {
            max-height: 300px;
            overflow-y: auto;
            padding: 20px;
        }

        .comment-item {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .comment-user {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 5px;
        }

        .comment-user img {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
        }

        .comment-user .name {
            font-weight: bold;
            color: #333;
        }

        .comment-text {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
        }

        .comment-date {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }

        .comment-form {
            padding: 20px;
            border-top: 1px solid #eee;
        }

        .comment-form textarea {
            width: 100%;
            height: 80px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            resize: none;
            margin-bottom: 10px;
            font-family: inherit;
        }

        .comment-form button {
            background: #4a90e2;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 20px;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .comment-form button:hover {
            background: #357abd;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 30px;
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-logo a {
            display: flex;
            align-items: center;
            text-decoration: none;
            gap: 10px;
        }

        .logo-img {
            height: 40px;
            width: auto;
        }

        .logo-text {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            letter-spacing: -0.5px;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .auth-buttons {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .nav-button {
            padding: 8px 20px;
            border-radius: 20px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .nav-button:not(.signup) {
            color: #333;
            background: transparent;
            border: 1px solid #ddd;
        }

        .nav-button:not(.signup):hover {
            background: #f5f5f5;
            border-color: #999;
        }

        .nav-button.signup {
            background: #4a90e2;
            color: white;
            border: none;
        }

        .nav-button.signup:hover {
            background: #357abd;
            transform: translateY(-1px);
        }

        .profile-dropdown {
            position: relative;
        }

        .profile-img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            object-fit: cover;
            border: 2px solid #eee;
            transition: all 0.3s ease;
        }

        .profile-img:hover {
            border-color: #4a90e2;
            transform: scale(1.05);
        }

        /* Add error handling for broken images */
        .profile-img:error {
            content: url('assets/default-avatar.png');
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 120%;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            min-width: 200px;
            padding: 10px 0;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from { transform: translateY(-10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .dropdown-menu.active {
            display: block;
        }

        .dropdown-menu a {
            display: block;
            padding: 10px 20px;
            color: #333;
            text-decoration: none;
            transition: background 0.3s ease;
        }

        .dropdown-menu a:hover {
            background: #f5f5f5;
        }

        .dropdown-divider {
            height: 1px;
            background: #eee;
            margin: 8px 0;
        }

        .dropdown-header {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .dropdown-profile-img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .dropdown-user-info {
            display: flex;
            flex-direction: column;
        }

        .dropdown-user-name {
            font-weight: 600;
            color: #333;
            font-size: 1.1rem;
        }

        @media (max-width: 768px) {
            .navbar {
                padding: 15px;
            }

            .logo-text {
                display: none;
            }

            .auth-buttons {
                gap: 10px;
            }

            .nav-button {
                padding: 6px 15px;
                font-size: 13px;
            }
        }

        .create-blog-btn {
            padding: 8px 20px;
            background: #4a90e2;
            color: white;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .create-blog-btn:hover {
            background: #357abd;
            transform: translateY(-1px);
        }

        .create-blog-btn i {
            font-size: 14px;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            position: relative;
            background: white;
            width: 90%;
            max-width: 600px;
            margin: 50px auto;
            border-radius: 15px;
            padding: 20px;
            animation: slideUp 0.3s ease;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h2 {
            margin: 0;
            color: #333;
        }

        .close-modal {
            font-size: 28px;
            color: #666;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .close-modal:hover {
            color: #333;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }

        .form-group input[type="text"],
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }

        .form-group textarea {
            height: 150px;
            resize: vertical;
        }

        #imagePreview {
            margin-top: 10px;
            max-width: 100%;
            height: 200px;
            border-radius: 8px;
            overflow: hidden;
            display: none;
        }

        #imagePreview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 20px;
        }

        .cancel-btn,
        .submit-btn {
            padding: 8px 20px;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .cancel-btn {
            background: #f5f5f5;
            border: 1px solid #ddd;
            color: #666;
        }

        .submit-btn {
            background: #4a90e2;
            border: none;
            color: white;
        }

        .cancel-btn:hover {
            background: #eee;
        }

        .submit-btn:hover {
            background: #357abd;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @media (max-width: 768px) {
            .create-blog-btn span {
                display: none;
            }
            
            .create-blog-btn {
                padding: 8px;
            }
        }

        .upload-label {
            cursor: pointer;
            display: block;
        }

        .upload-button {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            border: 2px dashed #4a90e2;
            border-radius: 8px;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }

        .upload-button:hover {
            background: #e8f0fe;
            border-color: #357abd;
        }

        .upload-button i {
            font-size: 24px;
            color: #4a90e2;
        }

        #imagePreview {
            margin-top: 15px;
            position: relative;
        }

        #imagePreview .remove-image {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0, 0, 0, 0.5);
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s ease;
        }

        #imagePreview .remove-image:hover {
            background: rgba(0, 0, 0, 0.7);
        }

        .loading-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid #ffffff;
            border-top: 2px solid transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .submit-btn.loading .btn-text {
            display: none;
        }

        .submit-btn.loading .loading-spinner {
            display: inline-block;
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            transform: translateX(120%);
            transition: transform 0.3s ease;
            z-index: 2000;
        }

        .notification.show {
            transform: translateX(0);
        }

        .notification.success {
            background: #4CAF50;
        }

        .notification.error {
            background: #f44336;
        }

        .comment-item.new-comment {
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s ease;
        }

        .comment-item.new-comment.show {
            opacity: 1;
            transform: translateY(0);
        }

        .comment-form button:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        /* Blog options menu */
        .blog-options {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 10;
        }

        .options-menu {
            position: relative;
        }

        .options-menu i {
            padding: 8px;
            cursor: pointer;
            color: #666;
            transition: color 0.3s ease;
        }

        .options-menu i:hover {
            color: #333;
        }

        .options-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            min-width: 150px;
            z-index: 1000;
        }

        .options-dropdown.active {
            display: block;
            animation: fadeIn 0.2s ease;
        }

        .option-item {
            padding: 10px 15px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: background 0.3s ease;
            color: #000000;
        }

        .option-item:hover {
            background: #f5f5f5;
        }

        .option-item i {
            font-size: 14px;
            color: #666;
        }

        /* Report Dialog */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
        }

        .modal-content {
            background: white;
            width: 90%;
            max-width: 500px;
            margin: 50px auto;
            border-radius: 10px;
            padding: 20px;
            animation: slideUp 0.3s ease;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h3 {
            margin: 0;
            color: #333;
        }

        .close-modal {
            font-size: 24px;
            color: #666;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
        }

        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            resize: vertical;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        /* Image Dialog Styles */
        .image-dialog {
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .image-dialog.show {
            opacity: 1;
        }

        .image-dialog-content {
            position: relative;
            max-width: 90%;
            max-height: 90vh;
            margin: 20px;
            background: transparent;
        }

        .image-dialog-content img {
            max-width: 100%;
            max-height: 90vh;
            object-fit: contain;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }

        .image-dialog .close-modal {
            position: absolute;
            top: -40px;
            right: -40px;
            color: white;
            font-size: 36px;
            cursor: pointer;
            padding: 10px;
            z-index: 1002;
        }

        /* Make blog images clickable */
        .blog-image {
            cursor: pointer;
            transition: opacity 0.3s ease;
        }

        .blog-image:hover {
            opacity: 0.9;
        }

        /* Profile Dialog Styles */
        .profile-dialog {
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .profile-dialog.show {
            opacity: 1;
        }

        .profile-dialog-content {
            position: relative;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }

        .author-profile-header {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
        }

        .author-profile-image img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #fff;
            box-shadow: 0 3px 6px rgba(0,0,0,0.1);
        }

        .author-profile-info h2 {
            margin: 0 0 5px 0;
            color: #333;
        }

        .author-profile-info .username {
            color: #666;
            margin: 0 0 10px 0;
        }

        .author-profile-info .bio {
            color: #444;
            line-height: 1.5;
        }

        .author-interests {
            margin: 20px 0;
        }

        .interests-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .interest-tag {
            background: #f0f2f5;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 14px;
            color: #444;
        }

        .author-blogs h3 {
            margin: 30px 0 20px;
            color: #333;
        }

        .author-blogs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }

        .author-blog-card {
            border: 1px solid #eee;
            border-radius: 8px;
            overflow: hidden;
            transition: transform 0.2s ease;
        }

        .author-blog-card:hover {
            transform: translateY(-2px);
        }

        .blog-thumbnail img {
            width: 100%;
            height: 150px;
            object-fit: cover;
        }

        .blog-info {
            padding: 15px;
        }

        .blog-info h4 {
            margin: 0 0 10px 0;
            color: #333;
        }

        .blog-info p {
            color: #666;
            font-size: 14px;
            margin: 0 0 10px 0;
        }

        .blog-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: rgba(0, 0, 0, 0);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: auto;
        }

        .blog-author {
            display: flex;
            align-items: center;
            gap: 8px;
            color:rgb(0, 0, 0);
            font-size: 0.9rem;
        }

        .blog-author img {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.1);
        }

        .blog-date {
            color: #808080;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .blog-date i {
            font-size: 0.8rem;
        }

        /* Add hover effects */
        .blog-author:hover {
            color: #ffffff;
            transition: color 0.3s ease;
        }

        .blog-author img:hover {
            border-color: rgba(255, 255, 255, 0.3);
            transition: border-color 0.3s ease;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .blog-meta {
                padding: 12px 15px;
            }
            
            .blog-author {
                font-size: 0.85rem;
            }
            
            .blog-date {
                font-size: 0.8rem;
            }
        }

        .protected-image {
            pointer-events: none;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }

        /* Disable text selection for the entire blog image container */
        .blog-image {
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }

        /* Add this to your existing image dialog styles */
        .image-dialog img {
            pointer-events: none;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }

        .profile-img,
        .dropdown-profile-img,
        .author-avatar {
            pointer-events: auto; /* Keep click events working */
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }

        /* Ensure profile images can still be clicked but not downloaded */
        .profile-dropdown img,
        .blog-author img,
        .comment-user img {
            pointer-events: auto;
            -webkit-user-drag: none;
            -khtml-user-drag: none;
            -moz-user-drag: none;
            -o-user-drag: none;
            user-drag: none;
        }

        /* Profile dialog specific protections */
        .profile-dialog img {
            pointer-events: none;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
            -webkit-user-drag: none;
            -khtml-user-drag: none;
            -moz-user-drag: none;
            -o-user-drag: none;
        }

        .author-profile-image img {
            pointer-events: none;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }

        .author-blogs-grid img {
            pointer-events: none;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }

        /* Comment dialog image protection */
        .comment-user img {
            pointer-events: none;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
            -webkit-user-drag: none;
            -khtml-user-drag: none;
            -moz-user-drag: none;
            -o-user-drag: none;
        }

        /* Ensure clickable elements still work */
        .comment-user {
            pointer-events: auto;
        }

        /* Additional protection for comment modal images */
        .comment-modal img {
            pointer-events: none;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }

        /* Maintain avatar styling */
        .comment-user img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        /* Search and Filter Styles */
        .search-filter-section {
            max-width: 1200px;
            margin: 0 auto 30px;
            padding: 25px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .search-container {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .search-box {
            flex: 1;
            position: relative;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 15px 20px;
            transition: all 0.3s ease;
        }

        .search-box:focus-within {
            background: rgba(255, 255, 255, 0.1);
            box-shadow: 0 0 0 2px rgba(124, 58, 237, 0.3);
        }

        .search-box i {
            position: absolute;
            left: 25px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.2rem;
        }

        .search-box input {
            width: 100%;
            padding: 12px 20px 12px 50px;
            background: transparent;
            border: none;
            color: #fff;
            font-size: 1rem;
            outline: none;
        }

        .search-box input::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .search-tags {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .search-tag {
            background: rgba(124, 58, 237, 0.2);
            color: rgba(255, 255, 255, 0.8);
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            border: 1px solid rgba(124, 58, 237, 0.3);
        }

        .sort-option select {
            padding: 12px 25px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: #fff;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .back-to-top {
                bottom: 20px;
                right: 20px;
                width: 45px;
                height: 45px;
                font-size: 18px;
            }
        }

        .blog-image {
            width: 100%;
            height: 200px;
            margin: 10px 0;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
            transition: opacity 0.3s ease;
        }

        .blog-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .blog-image:hover img {
            transform: scale(1.05);
            opacity: 0.9;
        }

        /* Responsive adjustments for blog images */
        @media (max-width: 768px) {
            .blog-image {
                height: 180px;
            }
        }

        @media (max-width: 480px) {
            .blog-image {
                height: 160px;
            }
        }

        /* Modern Search Section Styles */
        .search-filter-section {
            max-width: 1200px;
            margin: 0 auto 30px;
            padding: 25px;
            position: relative;
        }

        .search-container {
            display: flex;
            gap: 20px;
            align-items: center;
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 20px;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .search-container:focus-within {
            box-shadow: 0 8px 32px rgba(124, 58, 237, 0.2);
            border-color: rgba(124, 58, 237, 0.3);
            transform: translateY(-2px);
        }

        .search-box {
            flex: 1;
            display: flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            padding: 15px 20px;
            transition: all 0.3s ease;
        }

        .search-icon {
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.2rem;
            margin-right: 15px;
            transition: all 0.3s ease;
        }

        .search-box:focus-within .search-icon {
            color: var(--accent);
        }

        .search-box input {
            flex: 1;
            background: transparent;
            border: none;
            color: #fff;
            font-size: 1.1rem;
            outline: none;
            padding: 0;
        }

        .search-box input::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .search-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .clear-search {
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: all 0.3s ease;
            display: none;
        }

        .clear-search:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.1);
        }

        .clear-search.visible {
            display: block;
        }

        .sort-container select {
            padding: 15px 25px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            color: #fff;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 150px;
        }

        .sort-container select:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(124, 58, 237, 0.3);
        }

        .sort-container select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 2px rgba(124, 58, 237, 0.2);
        }

        .sort-container select option {
            background: #1E1E2E;
            color: #fff;
        }

        .search-suggestions {
            position: absolute;
            top: 100%;
            left: 25px;
            right: 25px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            margin-top: 10px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: none;
            z-index: 1000;
            max-height: 300px;
            overflow-y: auto;
        }

        .search-suggestions.visible {
            display: block;
            animation: slideDown 0.3s ease;
        }

        .suggestion-item {
            padding: 15px 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .suggestion-item:last-child {
            border-bottom: none;
        }

        .suggestion-item:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .suggestion-item img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .suggestion-content {
            flex: 1;
        }

        .suggestion-title {
            color: #fff;
            font-weight: 500;
            margin-bottom: 5px;
        }

        .suggestion-author {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .search-container {
                flex-direction: column;
                padding: 15px;
            }
            
            .search-box {
                width: 100%;
            }
            
            .sort-container select {
                width: 100%;
            }
            
            .search-suggestions {
                left: 15px;
                right: 15px;
            }
        }

        /* Add this to your existing styles */
        .notification-bell {
            position: relative;
            cursor: pointer;
            padding: 10px;
            border-radius: 50%;
            transition: all 0.3s ease;
            background: rgba(124, 58, 237, 0.2);
            margin: 0 10px;
            border: 2px solid rgba(124, 58, 237, 0.3);
        }

        .notification-bell:hover {
            background: rgba(124, 58, 237, 0.3);
            transform: scale(1.05);
            border-color: rgba(124, 58, 237, 0.5);
        }

        .notification-bell i {
            font-size: 1.3rem;
            color: #7C3AED;
            transition: all 0.3s ease;
        }

        .notification-bell:hover i {
            color: #6D28D9;
        }

        .notification-badge {
            position: absolute;
            top: 5px;
            right: 5px;
            background: #ff4d4d;
            color: white;
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 10px;
            min-width: 18px;
            text-align: center;
            display: none;
            animation: pulse 2s infinite;
            border: 2px solid white;
            box-shadow: 0 0 10px rgba(255, 77, 77, 0.3);
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
                box-shadow: 0 0 10px rgba(255, 77, 77, 0.3);
            }
            50% {
                transform: scale(1.1);
                box-shadow: 0 0 15px rgba(255, 77, 77, 0.5);
            }
            100% {
                transform: scale(1);
                box-shadow: 0 0 10px rgba(255, 77, 77, 0.3);
            }
        }

        .notification-badge.show {
            display: block;
        }

        .notifications-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 120%;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            min-width: 300px;
            max-width: 400px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            animation: slideDown 0.3s ease;
        }

        .notifications-dropdown.active {
            display: block;
        }

        .notifications-header {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--accent);
            color: white;
            border-radius: 10px 10px 0 0;
        }

        .notifications-header h3 {
            margin: 0;
            font-size: 1rem;
        }

        .mark-all-read {
            color: rgba(255, 255, 255, 0.8);
            cursor: pointer;
            font-size: 0.9rem;
            transition: color 0.3s ease;
        }

        .mark-all-read:hover {
            color: white;
        }

        .notification-item {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .notification-item:hover {
            background: #f8f9fa;
        }

        .notification-item.unread {
            background: #f0f7ff;
        }

        .notification-content {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .notification-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--accent);
        }

        .notification-text {
            flex: 1;
        }

        .notification-text p {
            margin: 0;
            color: #333;
            font-size: 0.9rem;
            line-height: 1.4;
        }

        .notification-time {
            font-size: 0.8rem;
            color: #666;
            margin-top: 4px;
        }

        .no-notifications {
            padding: 20px;
            text-align: center;
            color: #666;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Add these styles to your existing CSS */
        .alert {
            position: fixed;
            top: 80px; /* Position below navbar */
            right: 20px;
            padding: 15px 25px;
            border-radius: 12px;
            color: white;
            font-weight: 500;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            animation: slideIn 0.3s ease-out;
            opacity: 1;
            transition: opacity 0.3s ease-out;
            max-width: 400px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert.hide {
            opacity: 0;
        }

        .alert-success {
            background: linear-gradient(45deg, #22c55e, #16a34a);
            border-left: 4px solid #16a34a;
        }

        .alert-error {
            background: linear-gradient(45deg, #ef4444, #dc2626);
            border-left: 4px solid #dc2626;
        }

        .alert-info {
            background: linear-gradient(45deg, #3b82f6, #2563eb);
            border-left: 4px solid #2563eb;
        }

        .message-timer {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: rgba(255, 255, 255, 0.5);
            width: 100%;
            transform-origin: left;
            animation: timer 5s linear;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes timer {
            from {
                transform: scaleX(1);
            }
            to {
                transform: scaleX(0);
            }
        }

        /* Add responsive styles for alerts */
        @media (max-width: 768px) {
            .alert {
                top: 70px;
                right: 10px;
                left: 10px;
                max-width: none;
            }
        }
    </style>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    let currentBlogId = null;

    async function handleComment(element, blogId) {
        // Check if user is logged in
        const isLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;
        
        if (!isLoggedIn) {
            window.location.href = 'login.php';
            return;
        }
        
        currentBlogId = blogId;
        const modal = document.getElementById('commentModal');
        const commentsContainer = modal.querySelector('.comments-container');
        
        // Show modal
        modal.style.display = 'flex';
        
        // Load comments
        try {
            const response = await fetch(`get_comments.php?blog_id=${blogId}`);
            const comments = await response.json();
            
            commentsContainer.innerHTML = comments.map(comment => `
                <div class="comment-item">
                    <div class="comment-user">
                        <img src="${comment.profile_picture || 'assets/default-avatar.png'}" 
                             alt="User avatar"
                             oncontextmenu="return false;" 
                             ondragstart="return false;"
                             onselectstart="return false;"
                             class="protected-image">
                        <span class="name">${comment.username}</span>
                    </div>
                    <div class="comment-text">${comment.comment_text}</div>
                    <div class="comment-date">${formatDate(comment.created_at)}</div>
                </div>
            `).join('') || '<p>No comments yet. Be the first to comment!</p>';
        } catch (error) {
            console.error('Error loading comments:', error);
        }
    }

    async function handleLike(element, blogId) {
        // Check if user is logged in
        const isLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;
        
        if (!isLoggedIn) {
            window.location.href = 'login.php';
            return;
        }
        
        if (!element) return;
        
        const likeIcon = element.querySelector('i');
        const likeCount = element.querySelector('.like-count');
        const isLiked = likeIcon.classList.contains('fas');
        
        try {
            const response = await fetch('handle_like.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    blog_id: blogId,
                    action: isLiked ? 'unlike' : 'like'
                })
            });

            const data = await response.json();
            
            if (data.success) {
                // Update like status and count without page refresh
                if (isLiked) {
                    likeIcon.classList.remove('fas', 'like-active');
                    likeIcon.classList.add('far');
                    likeCount.textContent = parseInt(likeCount.textContent) - 1;
                    // Store unlike status in localStorage
                    localStorage.removeItem(`blog_${blogId}_liked`);
                } else {
                    likeIcon.classList.remove('far');
                    likeIcon.classList.add('fas', 'like-active');
                    likeCount.textContent = parseInt(likeCount.textContent) + 1;
                    // Store like status in localStorage
                    localStorage.setItem(`blog_${blogId}_liked`, 'true');
                }
                
                // Store the current like count
                localStorage.setItem(`blog_${blogId}_count`, likeCount.textContent);
            }
        } catch (error) {
            console.error('Error:', error);
        }
    }

    // Close modal when clicking outside
    document.querySelector('.comment-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeCommentModal();
        }
    });

    // Close button functionality
    document.querySelector('.close-btn').addEventListener('click', function() {
        closeCommentModal();
    });

    // Function to close comment modal
    function closeCommentModal() {
        const modal = document.getElementById('commentModal');
        const commentText = document.getElementById('commentText');
        
        // Clear any entered text
        commentText.value = '';
        
        // Hide modal
        modal.style.display = 'none';
        
        // Reset currentBlogId
        currentBlogId = null;
    }

    // Submit comment
    document.getElementById('submitComment').addEventListener('click', async function() {
        const commentText = document.getElementById('commentText').value.trim();
        if (!commentText) return;

        try {
            const response = await fetch('add_comment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    blog_id: currentBlogId,
                    comment: commentText
                })
            });

            const data = await response.json();
            
            if (data.success) {
                // Reload comments
                handleComment(null, currentBlogId);
                
                // Update comment count
                const blogPost = document.querySelector(`[data-blog-id="${currentBlogId}"]`);
                const commentCount = blogPost.querySelector('.comment-count');
                commentCount.textContent = parseInt(commentCount.textContent) + 1;
                
                // Clear textarea
                document.getElementById('commentText').value = '';
            }
        } catch (error) {
            console.error('Error posting comment:', error);
        }
    });

    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    // Initialize like counts and states on page load
    document.addEventListener('DOMContentLoaded', async function() {
        const posts = document.querySelectorAll('.blog-post');
        
        for (const post of posts) {
            const blogId = post.dataset.blogId;
            const likeIcon = post.querySelector('.likes i');
            const likeCount = post.querySelector('.like-count');
            
            try {
                // First check localStorage for like status and count
                const isLiked = localStorage.getItem(`blog_${blogId}_liked`) === 'true';
                const storedCount = localStorage.getItem(`blog_${blogId}_count`);
                
                if (isLiked) {
                    likeIcon.classList.remove('far');
                    likeIcon.classList.add('fas', 'like-active');
                }
                
                if (storedCount) {
                    likeCount.textContent = storedCount;
                } else {
                    // If no stored count, fetch from server
                    const response = await fetch(`get_interaction_counts.php?blog_id=${blogId}`);
                    const data = await response.json();
                    
                    likeCount.textContent = data.likes;
                    localStorage.setItem(`blog_${blogId}_count`, data.likes);
                    
                    if (data.user_liked) {
                        likeIcon.classList.remove('far');
                        likeIcon.classList.add('fas', 'like-active');
                        localStorage.setItem(`blog_${blogId}_liked`, 'true');
                    }
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }
    });

    // Clear like data on logout
    function handleLogout() {
        // Clear all blog-related data from localStorage
        for (let i = 0; i < localStorage.length; i++) {
            const key = localStorage.key(i);
            if (key.startsWith('blog_')) {
                localStorage.removeItem(key);
            }
        }
        window.location.href = 'logout.php';
    }

    // Add session check before any authenticated actions
    function checkAuth(action) {
        const isLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;
        if (!isLoggedIn) {
            window.location.href = 'login.php';
            return false;
        }
        return true;
    }

    // Update dropdown toggle to check auth
    function toggleDropdown() {
        if (!checkAuth('dropdown')) return;
        
        const dropdown = document.getElementById('profileDropdown');
        dropdown.classList.toggle('active');

        // Close dropdown when clicking outside
        document.addEventListener('click', function closeDropdown(e) {
            const profile = document.querySelector('.profile-dropdown');
            if (!profile.contains(e.target)) {
                dropdown.classList.remove('active');
                document.removeEventListener('click', closeDropdown);
            }
        });
    }

    // Close dropdown when pressing escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const dropdown = document.getElementById('profileDropdown');
            dropdown.classList.remove('active');
        }
    });

    // Add error handling for broken images
    document.addEventListener('DOMContentLoaded', function() {
        const profileImages = document.querySelectorAll('.profile-img, .dropdown-profile-img');
        profileImages.forEach(img => {
            img.onerror = function() {
                this.src = 'assets/default-avatar.png';
            };
        });
    });

    function openCreateBlogModal() {
        if (!checkAuth('create_blog')) return;
        document.getElementById('createBlogModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    function closeCreateBlogModal() {
        document.getElementById('createBlogModal').style.display = 'none';
        document.body.style.overflow = 'auto';
        document.getElementById('createBlogForm').reset();
        document.getElementById('imagePreview').style.display = 'none';
    }

    // Update the image preview functionality
    document.getElementById('blogImage').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            const preview = document.getElementById('imagePreview');
            
            reader.onload = function(e) {
                preview.innerHTML = `
                    <div class="preview-container">
                        <img src="${e.target.result}" alt="Preview">
                        <button type="button" class="remove-image" onclick="removeImage()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>`;
                preview.style.display = 'block';
            }
            
            reader.readAsDataURL(file);
        }
    });

    function removeImage() {
        document.getElementById('blogImage').value = '';
        document.getElementById('imagePreview').innerHTML = '';
        document.getElementById('imagePreview').style.display = 'none';
    }

    // Update form submission with page refresh
    document.getElementById('createBlogForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const submitBtn = this.querySelector('.submit-btn');
        submitBtn.classList.add('loading');
        
        const formData = new FormData(this);
        
        try {
            console.log('Submitting form...'); // Debug log
            
            const response = await fetch('create_blog.php', {
                method: 'POST',
                body: formData
            });
            
            console.log('Response received'); // Debug log
            
            const data = await response.json();
            console.log('Response data:', data); // Debug log
            
            if (data.success) {
                showNotification('Blog posted successfully!', 'success');
                
                // Close modal and refresh page
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else {
                console.error('Error data:', data); // Debug log
                showNotification(data.message || 'Error creating blog post', 'error');
            }
        } catch (error) {
            console.error('Submission error:', error);
            showNotification('Error creating blog post', 'error');
        } finally {
            submitBtn.classList.remove('loading');
        }
    });

    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.textContent = message;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.classList.add('show');
        }, 100);
    }

    // Make sure the blogs container exists in your HTML
    document.addEventListener('DOMContentLoaded', function() {
        if (!document.querySelector('.blogs-container')) {
            const mainContent = document.querySelector('main') || document.body;
            const blogsContainer = document.createElement('div');
            blogsContainer.className = 'blogs-container';
            mainContent.appendChild(blogsContainer);
        }
    });

    async function postComment() {
        if (!currentBlogId) {
            console.error('No blog ID selected');
            return;
        }

        const commentText = document.getElementById('commentText').value.trim();
        const submitBtn = document.getElementById('postCommentBtn');

        if (!commentText) {
            return;
        }

        try {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Posting...';

            const formData = new FormData();
            formData.append('blog_id', currentBlogId);
            formData.append('comment_text', commentText);

            const response = await fetch('post_comment.php', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                // Clear the input
                document.getElementById('commentText').value = '';
                
                // Add the new comment to the container
                const container = document.getElementById('commentsContainer');
                const newCommentHtml = `
                    <div class="comment-item">
                        <div class="comment-user-avatar">
                            <img src="${data.comment.profile_picture || 'assets/default-avatar.png'}" 
                                 alt="${data.comment.username}" 
                                 onerror="this.src='assets/default-avatar.png'">
                        </div>
                        <div class="comment-content">
                            <div class="comment-header">
                                <div class="comment-user-info">
                                    <span class="comment-username">${data.comment.username}</span>
                                    <span class="comment-time">Just now</span>
                                </div>
                            </div>
                            <div class="comment-text">${data.comment.comment_text}</div>
                        </div>
                    </div>
                `;

                // If no comments exist yet, clear the "no comments" message
                if (container.querySelector('.no-comments')) {
                    container.innerHTML = '';
                }

                // Add new comment at the top
                container.insertAdjacentHTML('afterbegin', newCommentHtml);
                
                // Update comment count
                const blogCard = document.querySelector(`[data-blog-id="${currentBlogId}"]`);
                const countElement = blogCard.querySelector('.comment-count');
                if (countElement) {
                    const currentCount = parseInt(countElement.textContent) || 0;
                    countElement.textContent = currentCount + 1;
                }

                // Show success notification
                showSuccessNotification();
            } else {
                throw new Error(data.message || 'Failed to post comment');
            }
        } catch (error) {
            console.error('Error posting comment:', error);
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Post Comment';
        }
    }

    function showSuccessNotification() {
        showNotification('Comment posted successfully!', 'success');
    }

    function toggleOptionsMenu(element) {
        const dropdown = element.nextElementSibling;
        dropdown.classList.toggle('active');

        // Close when clicking outside
        document.addEventListener('click', function closeMenu(e) {
            if (!element.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.remove('active');
                document.removeEventListener('click', closeMenu);
            }
        });
    }

    function showReportDialog(blogId) {
        document.getElementById('reportBlogId').value = blogId;
        document.getElementById('reportDialog').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    function closeReportDialog() {
        document.getElementById('reportDialog').style.display = 'none';
        document.getElementById('reportForm').reset();
        document.body.style.overflow = 'auto';
    }

    async function submitReport(event) {
        event.preventDefault();
        
        const form = event.target;
        const blogId = document.getElementById('reportBlogId').value;
        const reason = document.getElementById('reportReason').value;
        
        try {
            const response = await fetch('handle_report.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    blog_id: blogId,
                    reason: reason
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification('Report submitted successfully', 'success');
                closeReportDialog();
            } else {
                showNotification(data.message || 'Error submitting report', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showNotification('Error submitting report', 'error');
        }
    }

    // Add click handler for blog images
    function showImageDialog(imgSrc) {
        const dialog = document.createElement('div');
        dialog.className = 'image-dialog modal';
        dialog.innerHTML = `
            <div class="image-dialog-content">
                <span class="close-modal" onclick="closeImageDialog(this)">&times;</span>
                <img src="${imgSrc}" alt="Blog image full size"
                     oncontextmenu="return false;" 
                     ondragstart="return false;"
                     onselectstart="return false;"
                     class="protected-image">
            </div>
        `;
        
        document.body.appendChild(dialog);
        document.body.style.overflow = 'hidden';
        
        // Show dialog with animation
        setTimeout(() => dialog.classList.add('show'), 10);
        
        // Close on click outside image
        dialog.addEventListener('click', function(e) {
            if (e.target === dialog) {
                closeImageDialog(dialog.querySelector('.close-modal'));
            }
        });
        
        // Close on escape key
        document.addEventListener('keydown', function closeOnEscape(e) {
            if (e.key === 'Escape') {
                closeImageDialog(dialog.querySelector('.close-modal'));
                document.removeEventListener('keydown', closeOnEscape);
            }
        });
    }

    function closeImageDialog(closeButton) {
        const dialog = closeButton.closest('.image-dialog');
        dialog.classList.remove('show');
        
        setTimeout(() => {
            dialog.remove();
            document.body.style.overflow = 'auto';
        }, 300);
    }

    async function showAuthorProfile(userId) {
        try {
            const response = await fetch(`get_author_profile.php?user_id=${userId}`);
            const authorData = await response.json();
            
            if (!authorData.success) {
                throw new Error(authorData.message);
            }

            // Get profile picture URL
            const profilePicUrl = authorData.profile_picture 
                ? `uploads/profile_pictures/${authorData.profile_picture}` 
                : 'assets/images/default-avatar.png';

            const dialog = document.createElement('div');
            dialog.className = 'profile-dialog modal';
            dialog.innerHTML = `
                <div class="profile-dialog-content">
                    <span class="close-modal" onclick="closeProfileDialog(this)">&times;</span>
                    
                    <div class="author-profile-header">
                        <div class="author-profile-image">
                            <img src="${profilePicUrl}" 
                                 alt="${authorData.name}'s profile picture"
                                 onerror="this.src='assets/images/default-avatar.png'"
                                 oncontextmenu="return false;" 
                                 ondragstart="return false;"
                                 onselectstart="return false;"
                                 class="protected-image">
                        </div>
                        <div class="author-profile-info">
                            <h2>${authorData.name}</h2>
                            <p class="username">@${authorData.username}</p>
                            ${authorData.bio ? `<p class="bio">${authorData.bio}</p>` : ''}
                        </div>
                    </div>

                    ${authorData.interests ? `
                        <div class="author-interests">
                            <h3>Interests</h3>
                            <div class="interests-tags">
                                ${authorData.interests.map(interest => 
                                    `<span class="interest-tag">${interest}</span>`
                                ).join('')}
                            </div>
                        </div>
                    ` : ''}

                    <div class="author-blogs">
                        <h3>Blogs by ${authorData.name}</h3>
                        <div class="author-blogs-grid">
                            ${authorData.blogs.map(blog => `
                                <div class="author-blog-card">
                                    ${blog.image_url ? `
                                        <div class="blog-thumbnail">
                                            <img src="${blog.image_url}" 
                                                 alt="${blog.title}"
                                                 oncontextmenu="return false;" 
                                                 ondragstart="return false;"
                                                 onselectstart="return false;"
                                                 class="protected-image">
                                        </div>
                                    ` : ''}
                                    <div class="blog-info">
                                        <h4>${blog.title}</h4>
                                        <p>${blog.description.substring(0, 100)}...</p>
                                        <div class="blog-meta">
                                            <span><i class="far fa-calendar"></i> ${formatDate(blog.created_at)}</span>
                                            <span><i class="far fa-thumbs-up"></i> ${blog.like_count}</span>
                                            <span><i class="far fa-comments"></i> ${blog.comment_count}</span>
                                        </div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                </div>
            `;

            document.body.appendChild(dialog);
            document.body.style.overflow = 'hidden';
            
            // Show dialog with animation
            setTimeout(() => dialog.classList.add('show'), 10);
            
            // Close on click outside
            dialog.addEventListener('click', function(e) {
                if (e.target === dialog) {
                    closeProfileDialog(dialog.querySelector('.close-modal'));
                }
            });
            
            // Close on escape key
            document.addEventListener('keydown', function closeOnEscape(e) {
                if (e.key === 'Escape') {
                    closeProfileDialog(dialog.querySelector('.close-modal'));
                    document.removeEventListener('keydown', closeOnEscape);
                }
            });

        } catch (error) {
            console.error('Error loading author profile:', error);
            showNotification('Error loading profile', 'error');
        }
    }

    function closeProfileDialog(closeButton) {
        const dialog = closeButton.closest('.profile-dialog');
        dialog.classList.remove('show');
        
        setTimeout(() => {
            dialog.remove();
            document.body.style.overflow = 'auto';
        }, 300);
    }

    document.addEventListener('keydown', function(e) {
        // Prevent Ctrl+S, Ctrl+U, F12
        if (
            (e.ctrlKey && (e.key === 's' || e.key === 'S' || e.key === 'u' || e.key === 'U')) ||
            e.key === 'F12'
        ) {
            e.preventDefault();
            return false;
        }
    });

    // Disable right-click on the entire document
    document.addEventListener('contextmenu', function(e) {
        e.preventDefault();
        return false;
    });

    // Prevent right-click on comment dialog images
    document.querySelector('.comment-modal').addEventListener('contextmenu', function(e) {
        if (e.target.tagName === 'IMG') {
            e.preventDefault();
            return false;
        }
    });

    // Prevent drag on comment dialog images
    document.querySelector('.comment-modal').addEventListener('dragstart', function(e) {
        if (e.target.tagName === 'IMG') {
            e.preventDefault();
            return false;
        }
    });

    // Add this to your existing JavaScript
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        const sortBy = document.getElementById('sortBy');
        const filterBy = document.getElementById('filterBy');
        
        // Debounce function to limit API calls
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
        
        // Search functionality
        const handleSearch = debounce(function() {
            const searchTerm = searchInput.value.toLowerCase();
            const blogPosts = document.querySelectorAll('.blog-post');
            
            blogPosts.forEach(post => {
                const title = post.querySelector('.blog-title').textContent.toLowerCase();
                const content = post.querySelector('.blog-content').textContent.toLowerCase();
                const author = post.querySelector('.author-name').textContent.toLowerCase();
                
                if (title.includes(searchTerm) || content.includes(searchTerm) || author.includes(searchTerm)) {
                    post.style.display = 'block';
                } else {
                    post.style.display = 'none';
                }
            });
        }, 300);
        
        // Sort functionality
        function handleSort() {
            const sortValue = sortBy.value;
            const container = document.querySelector('.blogs-container');
            const posts = Array.from(document.querySelectorAll('.blog-post'));
            
            posts.sort((a, b) => {
                const dateA = new Date(a.querySelector('.blog-date').textContent);
                const dateB = new Date(b.querySelector('.blog-date').textContent);
                
                switch(sortValue) {
                    case 'newest':
                        return dateB - dateA;
                    case 'oldest':
                        return dateA - dateB;
                    case 'popular':
                        const likesA = parseInt(a.querySelector('.like-count').textContent);
                        const likesB = parseInt(b.querySelector('.like-count').textContent);
                        return likesB - likesA;
                    default:
                        return 0;
                }
            });
            
            posts.forEach(post => container.appendChild(post));
        }
        
        // Filter functionality
        function handleFilter() {
            const filterValue = filterBy.value;
            const blogPosts = document.querySelectorAll('.blog-post');
            
            blogPosts.forEach(post => {
                const hashtags = Array.from(post.querySelectorAll('.hashtag'))
                    .map(tag => tag.textContent.toLowerCase());
                
                if (filterValue === 'all' || hashtags.includes(filterValue)) {
                    post.style.display = 'block';
                } else {
                    post.style.display = 'none';
                }
            });
        }
        
        // Event listeners
        searchInput.addEventListener('input', handleSearch);
        sortBy.addEventListener('change', handleSort);
        filterBy.addEventListener('change', handleFilter);
    });

    // Add this to your existing JavaScript
    document.addEventListener('DOMContentLoaded', function() {
        const backToTopButton = document.getElementById('backToTop');
        
        // Show/hide button based on scroll position
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                backToTopButton.classList.add('visible');
            } else {
                backToTopButton.classList.remove('visible');
            }
        });
        
        // Smooth scroll to top when clicked
        backToTopButton.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    });

    // Enhanced search functionality
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        const clearSearch = document.getElementById('clearSearch');
        const searchSuggestions = document.getElementById('searchSuggestions');
        const sortBy = document.getElementById('sortBy');
        
        // Debounce function
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
        
        // Show/hide clear button
        searchInput.addEventListener('input', function() {
            clearSearch.classList.toggle('visible', this.value.length > 0);
        });
        
        // Clear search
        clearSearch.addEventListener('click', function() {
            searchInput.value = '';
            clearSearch.classList.remove('visible');
            searchSuggestions.classList.remove('visible');
            handleSearch();
        });
        
        // Enhanced search functionality
        const handleSearch = debounce(function() {
            const searchTerm = searchInput.value.toLowerCase();
            const blogPosts = document.querySelectorAll('.blog-post');
            let hasVisiblePosts = false;
            
            // Update suggestions
            if (searchTerm.length > 0) {
                const suggestions = [];
                blogPosts.forEach(post => {
                    const title = post.querySelector('.blog-title').textContent;
                    const author = post.querySelector('.author-name').textContent;
                    const authorImg = post.querySelector('.author-avatar').src;
                    
                    if (title.toLowerCase().includes(searchTerm) || 
                        author.toLowerCase().includes(searchTerm)) {
                        suggestions.push({
                            title: title,
                            author: author,
                            authorImg: authorImg,
                            element: post
                        });
                        hasVisiblePosts = true;
                        post.style.display = 'block';
                    } else {
                        post.style.display = 'none';
                    }
                });
                
                // Show suggestions
                if (suggestions.length > 0) {
                    searchSuggestions.innerHTML = suggestions.map(suggestion => `
                        <div class="suggestion-item" onclick="scrollToPost('${suggestion.element.dataset.blogId}')">
                            <img src="${suggestion.authorImg}" alt="${suggestion.author}">
                            <div class="suggestion-content">
                                <div class="suggestion-title">${suggestion.title}</div>
                                <div class="suggestion-author">By ${suggestion.author}</div>
                            </div>
                        </div>
                    `).join('');
                    searchSuggestions.classList.add('visible');
                } else {
                    searchSuggestions.classList.remove('visible');
                }
            } else {
                blogPosts.forEach(post => post.style.display = 'block');
                searchSuggestions.classList.remove('visible');
            }
        }, 300);
        
        // Sort functionality
        function handleSort() {
            const sortValue = sortBy.value;
            const container = document.querySelector('.blogs-container');
            const posts = Array.from(document.querySelectorAll('.blog-post:not([style*="display: none"])'));
            
            posts.sort((a, b) => {
                const dateA = new Date(a.querySelector('.blog-date').textContent);
                const dateB = new Date(b.querySelector('.blog-date').textContent);
                
                switch(sortValue) {
                    case 'newest':
                        return dateB - dateA;
                    case 'oldest':
                        return dateA - dateB;
                    case 'popular':
                        const likesA = parseInt(a.querySelector('.like-count').textContent);
                        const likesB = parseInt(b.querySelector('.like-count').textContent);
                        return likesB - likesA;
                    default:
                        return 0;
                }
            });
            
            posts.forEach(post => container.appendChild(post));
        }
        
        // Event listeners
        searchInput.addEventListener('input', handleSearch);
        sortBy.addEventListener('change', handleSort);
        
        // Close suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !searchSuggestions.contains(e.target)) {
                searchSuggestions.classList.remove('visible');
            }
        });
    });

    // Function to scroll to a specific blog post
    function scrollToPost(blogId) {
        const post = document.querySelector(`[data-blog-id="${blogId}"]`);
        if (post) {
            post.scrollIntoView({ behavior: 'smooth', block: 'center' });
            document.getElementById('searchSuggestions').classList.remove('visible');
        }
    }

    // Add these new functions for notifications
    function toggleNotifications() {
        const dropdown = document.getElementById('notificationsDropdown');
        dropdown.classList.toggle('active');
        
        // Load notifications when opening dropdown
        if (dropdown.classList.contains('active')) {
            loadNotifications();
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function closeDropdown(e) {
            const notificationBell = document.querySelector('.notification-bell');
            if (!notificationBell.contains(e.target)) {
                dropdown.classList.remove('active');
                document.removeEventListener('click', closeDropdown);
            }
        });
    }

    async function loadNotifications() {
        try {
            const response = await fetch('get_notifications.php');
            const data = await response.json();
            
            if (data.success) {
                const notificationsList = document.getElementById('notificationsList');
                const badge = document.getElementById('notificationBadge');
                
                // Update badge count
                const unreadCount = data.notifications.filter(n => !n.is_read).length;
                badge.textContent = unreadCount;
                badge.classList.toggle('show', unreadCount > 0);
                
                // Display notifications
                if (data.notifications.length === 0) {
                    notificationsList.innerHTML = '<div class="no-notifications">No notifications yet</div>';
                    return;
                }
                
                notificationsList.innerHTML = data.notifications.map(notification => `
                    <div class="notification-item ${notification.is_read ? '' : 'unread'}" 
                         onclick="handleNotificationClick(${notification.id})">
                        <div class="notification-content">
                            <img src="${notification.user_avatar || 'assets/images/default-avatar.png'}" 
                                 alt="${notification.username}" 
                                 class="notification-avatar"
                                 onerror="this.src='assets/images/default-avatar.png'">
                            <div class="notification-text">
                                <p>${notification.message}</p>
                                <span class="notification-time">${formatNotificationTime(notification.created_at)}</span>
                            </div>
                        </div>
                    </div>
                `).join('');
            }
        } catch (error) {
            console.error('Error loading notifications:', error);
        }
    }

    async function markAllAsRead() {
        try {
            const response = await fetch('mark_notifications_read.php', {
                method: 'POST'
            });
            const data = await response.json();
            
            if (data.success) {
                loadNotifications();
            }
        } catch (error) {
            console.error('Error marking notifications as read:', error);
        }
    }

    async function handleNotificationClick(notificationId) {
        try {
            const response = await fetch('mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ notification_id: notificationId })
            });
            
            const data = await response.json();
            if (data.success) {
                loadNotifications();
            }
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
    }

    function formatNotificationTime(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diff = now - date;
        
        // Less than 1 minute
        if (diff < 60000) {
            return 'Just now';
        }
        // Less than 1 hour
        if (diff < 3600000) {
            const minutes = Math.floor(diff / 60000);
            return `${minutes}m ago`;
        }
        // Less than 24 hours
        if (diff < 86400000) {
            const hours = Math.floor(diff / 3600000);
            return `${hours}h ago`;
        }
        // Less than 7 days
        if (diff < 604800000) {
            const days = Math.floor(diff / 86400000);
            return `${days}d ago`;
        }
        // Otherwise, show the date
        return date.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });
    }

    // Load notifications when page loads
    document.addEventListener('DOMContentLoaded', function() {
        loadNotifications();
    });

    // Add this to your existing JavaScript
    let notificationCheckInterval;

    function startNotificationCheck() {
        // Check for new notifications every 30 seconds
        notificationCheckInterval = setInterval(checkNewNotifications, 30000);
    }

    function stopNotificationCheck() {
        if (notificationCheckInterval) {
            clearInterval(notificationCheckInterval);
        }
    }

    async function checkNewNotifications() {
        try {
            const response = await fetch('get_notifications.php');
            const data = await response.json();
            
            if (data.success) {
                const unreadCount = data.notifications.filter(n => !n.is_read).length;
                const badge = document.getElementById('notificationBadge');
                
                // Update badge count
                badge.textContent = unreadCount;
                badge.classList.toggle('show', unreadCount > 0);
                
                // If notifications dropdown is open, update the list
                const dropdown = document.getElementById('notificationsDropdown');
                if (dropdown.classList.contains('active')) {
                    updateNotificationsList(data.notifications);
                }
            }
        } catch (error) {
            console.error('Error checking notifications:', error);
        }
    }

    function updateNotificationsList(notifications) {
        const notificationsList = document.getElementById('notificationsList');
        
        if (notifications.length === 0) {
            notificationsList.innerHTML = '<div class="no-notifications">No notifications yet</div>';
            return;
        }
        
        notificationsList.innerHTML = notifications.map(notification => `
            <div class="notification-item ${notification.is_read ? '' : 'unread'}" 
                 onclick="handleNotificationClick(${notification.id})">
                <div class="notification-content">
                    <img src="${notification.user_avatar || 'assets/images/default-avatar.png'}" 
                         alt="${notification.username}" 
                         class="notification-avatar"
                         onerror="this.src='assets/images/default-avatar.png'">
                    <div class="notification-text">
                        <p>${notification.message}</p>
                        <span class="notification-time">${formatNotificationTime(notification.created_at)}</span>
                    </div>
                </div>
            </div>
        `).join('');
    }

    function toggleNotifications() {
        const dropdown = document.getElementById('notificationsDropdown');
        dropdown.classList.toggle('active');
        
        // Load notifications when opening dropdown
        if (dropdown.classList.contains('active')) {
            loadNotifications();
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function closeDropdown(e) {
            const notificationBell = document.querySelector('.notification-bell');
            if (!notificationBell.contains(e.target)) {
                dropdown.classList.remove('active');
                document.removeEventListener('click', closeDropdown);
            }
        });
    }

    async function loadNotifications() {
        try {
            const response = await fetch('get_notifications.php');
            const data = await response.json();
            
            if (data.success) {
                const notificationsList = document.getElementById('notificationsList');
                const badge = document.getElementById('notificationBadge');
                
                // Update badge count
                const unreadCount = data.notifications.filter(n => !n.is_read).length;
                badge.textContent = unreadCount;
                badge.classList.toggle('show', unreadCount > 0);
                
                // Display notifications
                if (data.notifications.length === 0) {
                    notificationsList.innerHTML = '<div class="no-notifications">No notifications yet</div>';
                    return;
                }
                
                updateNotificationsList(data.notifications);
            }
        } catch (error) {
            console.error('Error loading notifications:', error);
        }
    }

    async function markAllAsRead() {
        try {
            const response = await fetch('mark_notifications_read.php', {
                method: 'POST'
            });
            const data = await response.json();
            
            if (data.success) {
                loadNotifications();
            }
        } catch (error) {
            console.error('Error marking notifications as read:', error);
        }
    }

    async function handleNotificationClick(notificationId) {
        try {
            const response = await fetch('mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ notification_id: notificationId })
            });
            
            const data = await response.json();
            if (data.success) {
                loadNotifications();
            }
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
    }

    function formatNotificationTime(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diff = now - date;
        
        // Less than 1 minute
        if (diff < 60000) {
            return 'Just now';
        }
        // Less than 1 hour
        if (diff < 3600000) {
            const minutes = Math.floor(diff / 60000);
            return `${minutes}m ago`;
        }
        // Less than 24 hours
        if (diff < 86400000) {
            const hours = Math.floor(diff / 3600000);
            return `${hours}h ago`;
        }
        // Less than 7 days
        if (diff < 604800000) {
            const days = Math.floor(diff / 86400000);
            return `${days}d ago`;
        }
        // Otherwise, show the date
        return date.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });
    }

    // Start checking for notifications when page loads
    document.addEventListener('DOMContentLoaded', function() {
        loadNotifications();
        startNotificationCheck();
    });

    // Stop checking when page is hidden
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            stopNotificationCheck();
        } else {
            startNotificationCheck();
        }
    });

    function showAlert(message, type = 'info') {
        const alert = document.createElement('div');
        alert.className = `alert alert-${type}`;
        alert.innerHTML = `
            <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i>
            ${message}
            <div class="message-timer"></div>
        `;
        document.body.appendChild(alert);

        setTimeout(() => {
            alert.classList.add('hide');
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    }

    // Update your existing notification functions to use the new showAlert
    function showNotification(message) {
        showAlert(message, 'info');
    }

    function showSuccess(message) {
        showAlert(message, 'success');
    }

    function showError(message) {
        showAlert(message, 'error');
    }
    </script>

    <!-- Update your existing PHP alerts to use the new system -->
    <?php if (isset($_SESSION['success'])): ?>
        <script>
            showSuccess('<?php echo htmlspecialchars($_SESSION['success']); ?>');
        </script>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <script>
            showError('<?php echo htmlspecialchars($_SESSION['error']); ?>');
        </script>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['notification'])): ?>
        <script>
            showNotification('<?php echo htmlspecialchars($_SESSION['notification']); ?>');
        </script>
        <?php unset($_SESSION['notification']); ?>
    <?php endif; ?>
</head>
<body>
    <nav class="navbar">
        <div class="nav-logo">
            <a href="index.php">
                <img src="images/Blogram-1-2-2025.png" alt="Blogram Logo" class="logo-img">
                <span class="logo-text"></span>
            </a>
        </div>
        
        <div class="nav-right">
            <?php if (isLoggedIn()): ?>
                <a href="create_blog_page.php" class="create-blog-btn">
                    <i class="fas fa-plus"></i>
                    <span>Create Blog</span>
                </a>

                <div class="notification-bell" onclick="toggleNotifications()">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge" id="notificationBadge">0</span>
                    <div class="notifications-dropdown" id="notificationsDropdown">
                        <div class="notifications-header">
                            <h3>Notifications</h3>
                            <span class="mark-all-read" onclick="markAllAsRead()">Mark all as read</span>
                        </div>
                        <div class="notifications-list" id="notificationsList">
                            <!-- Notifications will be loaded here dynamically -->
                        </div>
                    </div>
                </div>

                <div class="profile-dropdown">
                    <img src="<?php echo $profilePicture; ?>" 
                        alt="Profile" 
                        class="profile-img"
                        onclick="toggleDropdown()"
                        oncontextmenu="return false;" 
                        ondragstart="return false;"
                        onselectstart="return false;">
                    <div class="dropdown-menu" id="profileDropdown">
                        <div class="dropdown-header">
                            <img src="<?php echo $profilePicture; ?>" 
                                alt="Profile" 
                                class="dropdown-profile-img"
                                oncontextmenu="return false;" 
                                ondragstart="return false;"
                                onselectstart="return false;">
                            <div class="dropdown-user-info">
                                <span class="dropdown-user-name">Hi, <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'User'; ?></span>
                            </div>
                        </div>
                        <a href="view_profile.php?user_id=<?php echo $_SESSION['user_id']; ?>">My Profile</a>
                        <div class="dropdown-divider"></div>
                        <a href="javascript:void(0);" onclick="handleLogout()">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="auth-buttons">
                    <a href="login.php" class="nav-button">Login</a>
                    <a href="register.php" class="nav-button signup">Register</a>
                </div>
            <?php endif; ?>
        </div>
    </nav>

    <h1>Blogs</h1>
    
    <!-- Search and Filter Section -->
    <div class="search-filter-section">
        <div class="search-container">
            <div class="search-box">
                <div class="search-icon">
                    <i class="fas fa-search"></i>
                </div>
                <input type="text" id="searchInput" placeholder="Search blogs by title, author, or username...">
                <div class="search-actions">
                    <button class="clear-search" id="clearSearch">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="sort-container">
                <select id="sortBy">
                    <option value="newest">Newest First</option>
                    <option value="oldest">Oldest First</option>
                    <option value="popular">Most Popular</option>
                </select>
            </div>
        </div>
        <div class="search-suggestions" id="searchSuggestions"></div>
    </div>

    <div class="blogs-container">
        <?php while ($blog = $result->fetch_assoc()): ?>
        <article class="blog-post" data-blog-id="<?php echo htmlspecialchars($blog['id']); ?>">
            <div class="blog-options">
                <div class="options-menu">
                    <i class="fas fa-ellipsis-v" onclick="toggleOptionsMenu(this)"></i>
                    <div class="options-dropdown">
                        <div class="option-item" onclick="showReportDialog(<?php echo htmlspecialchars($blog['id']); ?>)">
                            <i class="fas fa-flag"></i>
                            Report
                        </div>
                    </div>
                </div>
            </div>
            <header class="blog-header">
                <div class="blog-meta">
                    <div class="blog-author" onclick="showAuthorProfile(<?php echo htmlspecialchars($blog['user_id']); ?>)">
                        <img class="author-avatar" 
                             src="<?php echo !empty($blog['profile_picture']) ? 'uploads/profile_pictures/' . htmlspecialchars($blog['profile_picture']) : 'assets/images/default-avatar.png'; ?>" 
                             alt="<?php echo htmlspecialchars($blog['name']); ?>'s avatar"
                             onerror="this.src='assets/images/default-avatar.png'"
                             oncontextmenu="return false;" 
                             ondragstart="return false;"
                             onselectstart="return false;"/>
                        <div class="author-info">
                            <span class="author-name"><?php echo htmlspecialchars($blog['name']); ?></span>
                            <span class="blog-date"><?php echo date('M d, Y', strtotime($blog['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
            </header>

            <?php if (!empty($blog['image_url'])): ?>
            <div class="blog-image" onclick="showImageDialog('<?php echo htmlspecialchars($blog['image_url']); ?>')">
                <img src="<?php echo htmlspecialchars($blog['image_url']); ?>" 
                     alt="Blog image"
                     oncontextmenu="return false;" 
                     ondragstart="return false;"
                     onselectstart="return false;"
                     class="protected-image">
            </div>
            <?php endif; ?>

            <div class="blog-title">
                <?php echo htmlspecialchars($blog['title']); ?>
            </div>

            <div class="blog-content">
                <?php echo htmlspecialchars($blog['description']); ?>
            </div>

            <?php if (!empty($blog['hashtags'])): ?>
                <div class="blog-hashtags">
                    <?php 
                    $hashtags = json_decode($blog['hashtags']);
                    if ($hashtags && is_array($hashtags)):
                        foreach ($hashtags as $hashtag): 
                    ?>
                        <span class="hashtag">#<?php echo htmlspecialchars($hashtag); ?></span>
                    <?php 
                        endforeach;
                    endif; 
                    ?>
                </div>
            <?php endif; ?>

            <div class="blog-actions">
                <div class="action-button comments" onclick="handleComment(this, <?php echo htmlspecialchars($blog['id']); ?>)">
                    <i class="far fa-comments"></i>
                    <span class="comment-count" data-blog-id="<?php echo htmlspecialchars($blog['id']); ?>">
                        <?php echo htmlspecialchars($blog['comment_count']); ?>
                    </span>
                </div>
                <div class="action-button likes" onclick="handleLike(this, <?php echo htmlspecialchars($blog['id']); ?>)">
                    <i class="far fa-thumbs-up"></i>
                    <span class="like-count" data-blog-id="<?php echo htmlspecialchars($blog['id']); ?>">
                        <?php echo htmlspecialchars($blog['like_count']); ?>
                    </span>
                </div>
            </div>
        </article>
        <?php endwhile; ?>
    </div>

    <!-- Back to Top Button -->
    <button id="backToTop" class="back-to-top">
        <i class="fas fa-arrow-up"></i>
    </button>

    <div id="commentModal" class="comment-modal">
        <div class="comment-dialog">
            <div class="comment-header">
                <h3>Comments</h3>
                <button class="close-btn" onclick="closeCommentModal()">&times;</button>
            </div>
            <div class="comments-container" id="commentsContainer">
                <!-- Comments will be loaded here dynamically -->
            </div>
            <div class="comment-form">
                <textarea id="commentText" placeholder="Write your comment..."></textarea>
                <button onclick="postComment()" id="postCommentBtn">Post Comment</button>
            </div>
        </div>
    </div>

    <!-- Report Dialog -->
    <div id="reportDialog" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Report Blog Post</h3>
                <span class="close-modal" onclick="closeReportDialog()">&times;</span>
            </div>
            <form id="reportForm" onsubmit="submitReport(event)">
                <input type="hidden" id="reportBlogId" name="blog_id">
                <div class="form-group">
                    <label for="reportReason">Reason for reporting:</label>
                    <textarea id="reportReason" name="reason" required 
                        placeholder="Please explain why you're reporting this blog post..."
                        rows="4"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="cancel-btn" onclick="closeReportDialog()">Cancel</button>
                    <button type="submit" class="submit-btn">Submit Report</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>