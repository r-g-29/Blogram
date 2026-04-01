<?php
session_start();
include 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Fetch user profile data
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT user_id, username, email, profile_picture, bio, created_at, interests, name FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Fetch user's blogs
$stmt = $conn->prepare("
    SELECT 
        b.*,
        (SELECT COUNT(*) FROM comments WHERE blog_id = b.id) as comment_count,
        (SELECT COUNT(*) FROM blog_likes WHERE blog_id = b.id) as like_count
    FROM blogs b 
    WHERE b.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$blogs = [];
while ($row = $result->fetch_assoc()) {
    $blogs[] = [
        'id' => $row['id'],
        'title' => $row['title'],
        'description' => $row['description'],
        'image_url' => $row['image_url'],
        'comment_count' => $row['comment_count'],
        'like_count' => $row['like_count'],
        'created_at' => $row['created_at']
    ];
}
$totalBlogs = count($blogs);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: linear-gradient(135deg, #1E1E2E 0%, #2D2D44 100%);
            /* Alternative gradients you might like (uncomment to try):
            background: linear-gradient(135deg, #1A1A2E 0%, #16213E 100%);
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
            background: linear-gradient(135deg, #1F1F3A 0%, #2E2E5A 100%);
            */
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
        }

        @keyframes gradient {
            0% {
                background-position: 0% 50%;
            }
            50% {
                background-position: 100% 50%;
            }
            100% {
                background-position: 0% 50%;
            }
        }

        .profile-container {
            max-width: 800px;
            width: 85%;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
            margin: 20px auto;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            margin-bottom: 30px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .profile {
            display: flex;
            align-items: flex-start;
            gap: 30px;
            margin-bottom: 30px;
        }

        .profile-left {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
        }

        .profile-right {
            flex-grow: 1;
        }

        .profile img {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s ease;
        }

        .profile img:hover {
            transform: scale(1.05);
        }

        .profile-info {
            text-align: center;
            color: white;
            width: 100%;
        }

        .username {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .name {
            font-size: 24px;
            font-weight: 600;
            color: white;
            text-align: center;
            margin-top: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .bio-section {
            margin-bottom: 20px;
        }

        .bio-label {
            font-size: 16px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 8px;
        }

        .bio-content {
            font-size: 18px;
            line-height: 1.6;
            color: white;
        }

        .interests-section {
            margin-top: 20px;
        }

        .interests-label {
            font-size: 16px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 8px;
        }

        .interests-content {
            font-size: 18px;
            line-height: 1.6;
            color: white;
        }

        .blogs {
            margin-top: 30px;
        }

        .total-blogs {
            color: white;
            font-size: 20px;
            margin-bottom: 20px;
        }

        .blog-container {
            width: 100%;
            padding: 20px;
            box-sizing: border-box;
        }

        .blog-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            padding: 20px 0;
        }

        .post {
            position: relative;
            display: flex;
            flex-direction: column;
            min-height: 200px;
            margin-bottom: 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            overflow: hidden;
        }

        .post-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 20px;
        }

        .blog-actions {
            margin-top: auto;
            display: flex;
            justify-content: flex-end;
            gap: 20px;
            padding: 15px 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.2);
        }

        .action-button {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: rgba(255, 255, 255, 0.8);
        }

        .action-button:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .action-button i {
            font-size: 1.1rem;
        }

        /* Ensure content doesn't push buttons out */
        .post-description {
            margin-bottom: 20px;
        }

        .blog-hashtags {
            margin-bottom: 20px;
        }

        .post-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .post-user {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .username {
            color: white;
            font-weight: 500;
            font-size: 1rem;
            line-height: 1.2;
        }

        .post-date {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.75rem;
            margin-top: 2px;
        }

        .post-user img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .post-header .title {
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
        }

        .post-image {
            margin-bottom: 15px;
            border-radius: 10px;
            overflow: hidden;
        }

        .post-image img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .post:hover .post-image img {
            transform: scale(1.05);
        }

        .post-footer {
            margin-top: auto; /* Push footer to bottom */
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.05);
        }

        .comments, .likes {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            border-radius: 20px;
            color: rgba(255, 255, 255, 0.8);
            transition: all 0.3s ease;
        }

        .comments {
            cursor: pointer;
        }

        .comments:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .likes {
            cursor: default;
        }

        .comments i, .likes i {
            font-size: 1.1rem;
        }

        .nav-actions {
            display: flex;
            align-items: center;
        }

        .edit-profile-btn {
            background: linear-gradient(45deg, #2196F3 0%, #1976D2 50%, #1565C0 100%);
            color: white;
            padding: 8px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .edit-profile-btn:hover {
            background: linear-gradient(45deg, #1E88E5 0%, #1565C0 50%, #0D47A1 100%);
            transform: translateY(-2px);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .blog-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .blog-grid {
                grid-template-columns: 1fr;
                padding: 10px;
            }
            .post-user .username {
                font-size: 0.9rem;
            }
            
            .post-user img {
                width: 35px;
                height: 35px;
            }
            
            .blog-options-toggle {
                width: 25px;
                height: 25px;
            }
            .post-date {
                font-size: 0.7rem;
            }
        }

        .section-divider {
            width: 100%;
            margin: 30px 0;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .divider-line {
            height: 1px;
            background: linear-gradient(
                to right,
                rgba(255, 255, 255, 0),
                rgba(255, 255, 255, 0.5),
                rgba(255, 255, 255, 0)
            );
            flex-grow: 1;
        }

        .section-title {
            color: white;
            font-size: 20px;
            font-weight: 600;
            margin: 0 20px;
            padding: 0 20px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(5px);
            border-radius: 20px;
            padding: 8px 25px;
            text-transform: uppercase;
            letter-spacing: 2px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .section-title:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .blog-stats {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-bottom: 20px;
        }

        .stat-item {
            text-align: center;
            color: white;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(5px);
            padding: 10px 25px;
            border-radius: 15px;
            transition: all 0.3s ease;
        }

        .stat-item:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.2);
        }

        .stat-number {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            opacity: 0.8;
        }

        .dropdown-menu {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }

        .dropdown-toggle {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
        }

        .dropdown-toggle:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .dropdown-toggle span {
            font-size: 16px;
            font-weight: 500;
        }

        .dropdown-content {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 10px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            min-width: 200px;
            display: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .dropdown-content.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        .dropdown-item {
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
        }

        .dropdown-item:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .dropdown-item i {
            width: 20px;
            text-align: center;
        }

        .dropdown-divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.1);
            margin: 5px 0;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .comment-dialog {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .comment-dialog-content {
            background: white;
            width: 90%;
            max-width: 400px;
            max-height: 80vh;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            display: flex;
            flex-direction: column;
        }

        .comment-header {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .comment-header h3 {
            margin: 0;
            font-size: 16px;
            color: #333;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: #666;
            padding: 4px 8px;
        }

        .comments-container {
            flex-grow: 1;
            overflow-y: auto;
            padding: 0;
            max-height: calc(80vh - 60px);
        }

        .comment-item {
            display: flex;
            gap: 8px;
            padding: 8px 12px;
            border-bottom: 1px solid #eee;
        }

        .comment-user-avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            overflow: hidden;
            flex-shrink: 0;
        }

        .comment-user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .comment-content {
            flex-grow: 1;
        }

        .comment-user-info {
            display: flex;
            align-items: baseline;
            gap: 6px;
        }

        .comment-username {
            font-weight: 600;
            font-size: 12px;
            color: #333;
        }

        .comment-time {
            font-size: 10px;
            color: #888;
        }

        .comment-text {
            font-size: 12px;
            line-height: 1.3;
            color: #444;
            margin-top: 2px;
        }

        .loading, .no-comments, .error {
            text-align: center;
            padding: 20px;
            color: #666;
            font-size: 13px;
        }

        .error {
            color: #f44336;
        }

        .comments-container::-webkit-scrollbar {
            width: 4px;
        }

        .comments-container::-webkit-scrollbar-track {
            background: #f5f5f5;
        }

        .comments-container::-webkit-scrollbar-thumb {
            background: #ddd;
            border-radius: 2px;
        }

        /* Blog Options Menu Styling */
        .blog-options {
            position: relative;
        }

        .blog-options-toggle {
            cursor: pointer;
            padding: 5px;
            color: #666;
        }

        .blog-options-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            min-width: 150px;
            display: none;
            z-index: 100;
        }

        .blog-options-menu.show {
            display: block;
            animation: fadeIn 0.2s ease;
        }

        .blog-option-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 15px;
            color: #333;
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.2s;
        }

        .blog-option-item:hover {
            background-color: #f5f5f5;
        }

        .blog-option-item.delete-option {
            color: #dc3545;
        }

        .blog-option-divider {
            height: 1px;
            background: #eee;
            margin: 5px 0;
        }

        /* Delete Confirmation Dialog */
        .delete-confirm-dialog {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .delete-dialog-content {
            background: white;
            padding: 20px;
            border-radius: 12px;
            width: 90%;
            max-width: 400px;
            text-align: center;
        }

        .delete-dialog-content h3 {
            margin: 0 0 15px 0;
            color: #dc3545;
        }

        .delete-dialog-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .delete-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 5px;
            cursor: pointer;
        }

        .cancel-btn {
            background: #6c757d;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 5px;
            cursor: pointer;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <div class="header">
            <div class="username"><?php echo htmlspecialchars($user['username']); ?></div>
            <div class="nav-actions">
                <a href="edit_profile.php" class="edit-profile-btn">
                    <i class="fas fa-edit"></i> Edit Profile
                </a>
            </div>
        </div>
        
        <div class="profile">
            <div class="profile-left">
                <img src="<?php echo $user['profile_picture'] ? 'uploads/profile_pictures/' . htmlspecialchars($user['profile_picture']) : 'assets/default-avatar.png'; ?>" 
                     alt="Profile picture of <?php echo htmlspecialchars($user['name']); ?>"/>
                <div class="name"><?php echo htmlspecialchars($user['name']); ?></div>
            </div>
            
            <div class="profile-right">
                <div class="bio-section">
                    <div class="bio-label">Bio</div>
                    <div class="bio-content">
                        <?php echo htmlspecialchars($user['bio']); ?>
                    </div>
                </div>
                
                <?php if (!empty($user['interests'])): ?>
                <div class="interests-section">
                    <div class="interests-label">Interests</div>
                    <div class="interests-content">
                        <?php echo htmlspecialchars($user['interests']); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- New section divider -->
        <div class="section-divider">
            <div class="divider-line"></div>
            <div class="section-title">My Blogs</div>
            <div class="divider-line"></div>
        </div>

        <!-- Blog statistics -->
        <div class="blog-stats">
            <div class="stat-item">
                <div class="stat-number"><?php echo count($blogs); ?></div>
                <div class="stat-label">Posts</div>
            </div>
            <div class="stat-item">
                <?php
                $total_likes = 0;
                $stmt = $conn->prepare("SELECT COUNT(*) as total FROM blog_likes WHERE blog_id IN (SELECT id FROM blogs WHERE user_id = ?)");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $total_likes = $row['total'];
                }
                ?>
                <div class="stat-number"><?php echo $total_likes; ?></div>
                <div class="stat-label">Total Likes</div>
            </div>
            <div class="stat-item">
                <?php
                $total_comments = 0;
                $stmt = $conn->prepare("SELECT COUNT(*) as total FROM comments WHERE blog_id IN (SELECT id FROM blogs WHERE user_id = ?)");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $total_comments = $row['total'];
                }
                ?>
                <div class="stat-number"><?php echo $total_comments; ?></div>
                <div class="stat-label">Total Comments</div>
            </div>
        </div>

        <div class="blog-container">
            <div class="blog-grid">
                <?php 
                shuffle($blogs);
                foreach ($blogs as $blog): 
                ?>
                <div class="post" data-blog-id="<?php echo htmlspecialchars($blog['id']); ?>">
                    <div class="post-header">
                        <div class="post-user">
                            <img src="<?php echo isset($user['profile_picture']) ? 'uploads/profile_pictures/' . htmlspecialchars($user['profile_picture']) : 'assets/default-avatar.png'; ?>" 
                                 alt="Profile Picture">
                            <div class="user-info">
                                <span class="username"><?php echo htmlspecialchars($user['username']); ?></span>
                                <span class="post-date"><?php echo date('F j, Y', strtotime($blog['created_at'])); ?></span>
                            </div>
                        </div>
                        <div class="blog-options">
                            <div class="blog-options-toggle" onclick="toggleBlogOptions(<?php echo htmlspecialchars($blog['id']); ?>)">
                                <i class="fas fa-ellipsis-v"></i>
                            </div>
                            <div class="blog-options-menu" id="blogOptions<?php echo htmlspecialchars($blog['id']); ?>">
                                <a href="#" onclick="editBlog(<?php echo htmlspecialchars($blog['id']); ?>); return false;" class="blog-option-item">
                                    <i class="fas fa-edit"></i> Edit Blog
                                </a>
                                <div class="blog-option-divider"></div>
                                <a href="#" onclick="showDeleteConfirmation(<?php echo htmlspecialchars($blog['id']); ?>); return false;" 
                                   class="blog-option-item delete-option">
                                    <i class="fas fa-trash-alt"></i> Delete Blog
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="post-content">
                        <?php if ($blog['image_url']): ?>
                            <div class="post-image">
                                <img src="<?php echo htmlspecialchars($blog['image_url']); ?>" alt="Blog image">
                            </div>
                        <?php endif; ?>
                        
                        <div class="post-details" style="color: white;">
                            <div class="post-title">
                                <label>Title:</label>
                                <span><?php echo htmlspecialchars($blog['title']); ?></span>
                            </div>
                            <div class="post-description">
                                <label>Description:</label>
                                <span><?php echo htmlspecialchars($blog['description']); ?></span>
                            </div>  
                            <?php if (!empty($blog['hashtags'])): ?>
                                <div class="post-hashtags">
                                    <?php
                                    $hashtags = explode(',', $blog['hashtags']);
                                    foreach ($hashtags as $hashtag) {
                                        echo '<span class="hashtag">' . htmlspecialchars(trim($hashtag)) . '</span>';
                                    }
                                    ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="post-footer">
                        <div class="comments" onclick="viewComments(<?php echo htmlspecialchars($blog['id']); ?>)">
                            <i class="far fa-comments"></i>
                            <span class="comment-count"><?php echo isset($blog['comment_count']) ? (int)$blog['comment_count'] : 0; ?></span>
                            <span>Comments</span>
                        </div>
                        <div class="likes">
                            <i class="far fa-thumbs-up"></i>
                            <span class="like-count"><?php echo isset($blog['like_count']) ? (int)$blog['like_count'] : 0; ?></span>
                            <span>Likes</span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="dropdown-menu">
        <div class="dropdown-toggle" onclick="toggleDropdown()">
            <?php
            // Check if session exists and username is set
            $displayText = 'Menu';
            if (isset($_SESSION['user_id']) && isset($_SESSION['username'])) {
                $displayText = htmlspecialchars($_SESSION['username']);
            }
            ?>
            <span><?php echo $displayText; ?></span>
            <i class="fas fa-chevron-down"></i>
        </div>
        
        <div class="dropdown-content" id="dropdownContent">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="blogs.php" class="dropdown-item">
                    <i class="fas fa-blog"></i>
                    Blogs
                </a>
                <a href="create_blog_page.php" class="dropdown-item">
                    <i class="fas fa-plus-circle"></i>
                    Create Blog
                </a>
                <div class="dropdown-divider"></div>
                <a href="logout.php" class="dropdown-item">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            <?php else: ?>
                <a href="login.php" class="dropdown-item">
                    <i class="fas fa-sign-in-alt"></i>
                    Login
                </a>
                <a href="register.php" class="dropdown-item">
                    <i class="fas fa-user-plus"></i>
                    Register
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add this dialog box HTML after your main content -->
    <div id="commentDialog" class="comment-dialog">
        <div class="comment-dialog-content">
            <div class="comment-header">
                <h3>Comments</h3>
                <button class="close-btn" onclick="closeCommentDialog()">×</button>
            </div>
            <div class="comments-container" id="commentsContainer">
                <!-- Comments will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Dialog -->
    <div id="deleteConfirmDialog" class="delete-confirm-dialog">
        <div class="delete-dialog-content">
            <h3>Delete Blog</h3>
            <p>Are you sure you want to delete this blog?</p>
            <p style="color: #dc3545; font-size: 14px;">This action cannot be undone.</p>
            <div class="delete-dialog-buttons">
                <button class="delete-btn" onclick="deleteBlog()">Delete</button>
                <button class="cancel-btn" onclick="closeDeleteDialog()">Cancel</button>
            </div>
        </div>
    </div>

    <script>
    function toggleDropdown() {
        const dropdownContent = document.getElementById('dropdownContent');
        dropdownContent.classList.toggle('show');

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const isClickInside = event.target.closest('.dropdown-menu');
            if (!isClickInside && dropdownContent.classList.contains('show')) {
                dropdownContent.classList.remove('show');
            }
        });
    }

    // Close dropdown when pressing escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            const dropdownContent = document.getElementById('dropdownContent');
            if (dropdownContent.classList.contains('show')) {
                dropdownContent.classList.remove('show');
            }
        }
    });

    // Add this function to handle comment button click
    function viewComments(blogId) {
        currentBlogId = blogId;
        const dialog = document.getElementById('commentDialog');
        const container = document.getElementById('commentsContainer');
        
        // Show dialog
        dialog.style.display = 'flex';
        
        // Show loading state
        container.innerHTML = '<div class="loading">Loading comments...</div>';
        
        // Fetch comments
        fetch(`get_comments.php?blog_id=${blogId}`)
            .then(response => response.json())
            .then(comments => {
                container.innerHTML = '';
                
                if (comments.length === 0) {
                    container.innerHTML = '<div class="no-comments">No comments yet. Be the first to comment!</div>';
                    return;
                }

                comments.forEach(comment => {
                    container.innerHTML += `
                        <div class="comment-item">
                            <div class="comment-user-avatar">
                                <img src="${comment.profile_picture || 'assets/default-avatar.png'}" 
                                     alt="${comment.username}" 
                                     onerror="this.src='assets/default-avatar.png'">
                            </div>
                            <div class="comment-content">
                                <div class="comment-header">
                                    <div class="comment-user-info">
                                        <span class="comment-username">${comment.username}</span>
                                        <span class="comment-time">${comment.created_at}</span>
                                    </div>
                                </div>
                                <div class="comment-text">${comment.comment_text}</div>
                            </div>
                        </div>
                    `;
                });
            })
            .catch(error => {
                container.innerHTML = '<div class="error">Error loading comments. Please try again.</div>';
                console.error('Error:', error);
            });
    }

    // Add close dialog function
    function closeCommentDialog() {
        const dialog = document.getElementById('commentDialog');
        dialog.style.display = 'none';
        currentBlogId = null;
    }

    // Add event listeners for dialog
    document.addEventListener('DOMContentLoaded', function() {
        // Close dialog when clicking outside
        document.getElementById('commentDialog').addEventListener('click', function(e) {
            if (e.target === this) {
                closeCommentDialog();
            }
        });

        // Close dialog with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeCommentDialog();
            }
        });
    });

    // Global variable to store blog ID for deletion
    let blogToDelete = null;

    // Toggle blog options menu
    function toggleBlogOptions(blogId) {
        const menu = document.getElementById(`blogOptions${blogId}`);
        const allMenus = document.querySelectorAll('.blog-options-menu');
        
        // Close all other open menus
        allMenus.forEach(m => {
            if (m.id !== `blogOptions${blogId}`) {
                m.classList.remove('show');
            }
        });
        
        menu.classList.toggle('show');

        // Close menu when clicking outside
        document.addEventListener('click', function closeMenu(e) {
            if (!e.target.closest('.blog-options')) {
                menu.classList.remove('show');
                document.removeEventListener('click', closeMenu);
            }
        });
    }

    // Edit blog function
    function editBlog(blogId) {
        // Redirect to edit page with blog ID
        window.location.href = `edit_blog.php?id=${blogId}`;
    }

    // Delete blog functions
    function showDeleteConfirmation(blogId) {
        blogToDelete = blogId;
        const dialog = document.getElementById('deleteConfirmDialog');
        dialog.style.display = 'flex';
        
        // Close the options menu
        document.getElementById(`blogOptions${blogId}`).classList.remove('show');
    }

    function closeDeleteDialog() {
        document.getElementById('deleteConfirmDialog').style.display = 'none';
        blogToDelete = null;
    }

    function deleteBlog() {
        if (!blogToDelete) return;

        fetch('delete_blog.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                blog_id: blogToDelete
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Remove the blog post from the DOM with animation
                const blogPost = document.querySelector(`[data-blog-id="${blogToDelete}"]`);
                blogPost.style.animation = 'fadeOut 0.3s ease';
                setTimeout(() => {
                    blogPost.remove();
                    // Update blog count
                    updateBlogCount();
                }, 300);
                closeDeleteDialog();
            } else {
                alert('Failed to delete blog: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while deleting the blog');
        });
    }

    // Update blog count function
    function updateBlogCount() {
        const totalBlogs = document.querySelectorAll('.post').length;
        const blogCountElement = document.querySelector('.stat-number');
        if (blogCountElement) {
            blogCountElement.textContent = totalBlogs;
        }
    }

    // Close all menus when pressing Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.blog-options-menu').forEach(menu => {
                menu.classList.remove('show');
            });
            closeDeleteDialog();
        }
    });
    </script>
</body>
</html>
