<?php
session_start();
include 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Fetch existing user data
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT username, bio, interests, name, profile_picture FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $bio = trim($_POST['bio']);
    $interests = trim($_POST['interests']);
    $update_successful = false;
    $error_message = '';
    
    try {
        // Start transaction
        $conn->begin_transaction();

        // Handle profile picture upload
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['profile_picture']['name'];
            $filetype = pathinfo($filename, PATHINFO_EXTENSION);
            
            if (!in_array(strtolower($filetype), $allowed)) {
                throw new Exception("Invalid file type. Only JPG, JPEG, PNG & GIF files are allowed.");
            }

            $new_filename = uniqid() . '.' . $filetype;
            $upload_path = 'uploads/profile_pictures/' . $new_filename;
            
            if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                throw new Exception("Failed to upload image.");
            }

            // Delete old profile picture if exists
            if ($user_data['profile_picture']) {
                $old_file = 'uploads/profile_pictures/' . $user_data['profile_picture'];
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }

            // Update with new profile picture
            $stmt = $conn->prepare("UPDATE users SET name = ?, bio = ?, interests = ?, profile_picture = ? WHERE user_id = ?");
            $stmt->bind_param("ssssi", $name, $bio, $interests, $new_filename, $user_id);
        } else {
            // Update without changing profile picture
            $stmt = $conn->prepare("UPDATE users SET name = ?, bio = ?, interests = ? WHERE user_id = ?");
            $stmt->bind_param("sssi", $name, $bio, $interests, $user_id);
        }
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to update profile.");
        }

        $stmt->close();
        
        // Commit transaction
        $conn->commit();
        $update_successful = true;

        // Redirect on success
        header('Location: view_profile.php');
        exit;

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $error_message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #7C3AED;
            --secondary-color: #4F46E5;
            --accent-color: #EC4899;
            --background-dark: #1E1E2E;
            --text-light: #F8FAFC;
            --text-muted: #CBD5E1;
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: var(--background-dark);
            color: var(--text-light);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 20%, rgba(124, 58, 237, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(236, 72, 153, 0.15) 0%, transparent 50%);
            z-index: -1;
        }

        .profile-container {
            max-width: 600px;
            width: 90%;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            padding: 40px;
            border-radius: 24px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transform: translateY(0);
            transition: all 0.3s ease;
        }

        .profile-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
        }

        .header-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .back-button {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-light);
            text-decoration: none;
            font-size: 16px;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .back-button:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(-5px);
            border-color: var(--primary-color);
        }

        .back-button i {
            font-size: 18px;
            transition: transform 0.3s ease;
        }

        .back-button:hover i {
            transform: translateX(-3px);
        }

        h1 {
            color: var(--text-light);
            margin: 0;
            font-size: 28px;
            font-weight: 600;
            background: linear-gradient(45deg, var(--primary-color), var(--accent-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .profile-preview {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
        }

        .profile-picture {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid rgba(124, 58, 237, 0.3);
            box-shadow: 0 8px 32px rgba(124, 58, 237, 0.2);
            transition: all 0.3s ease;
            position: relative;
        }

        .profile-picture:hover {
            transform: scale(1.05);
            border-color: var(--accent-color);
            box-shadow: 0 12px 40px rgba(236, 72, 153, 0.3);
        }

        .picture-upload {
            position: relative;
            display: inline-block;
        }

        .upload-button {
            position: absolute;
            bottom: 25px;
            right: 0;
            background: var(--primary-color);
            border-radius: 50%;
            padding: 12px;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.3);
            transition: all 0.3s ease;
            border: 3px solid var(--background-dark);
        }

        .upload-button:hover {
            background: var(--accent-color);
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(236, 72, 153, 0.4);
        }

        .upload-button i {
            color: white;
            font-size: 18px;
        }

        .username {
            color: var(--text-light);
            font-size: 20px;
            margin-top: 15px;
            font-weight: 500;
            opacity: 0.9;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        label {
            display: block;
            color: var(--text-muted);
            margin-bottom: 10px;
            font-size: 14px;
            font-weight: 500;
        }

        input[type="text"],
        textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-light);
            font-size: 15px;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }

        input[type="text"]:focus,
        textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.2);
        }

        textarea {
            height: 120px;
            resize: vertical;
            line-height: 1.6;
        }

        .submit-btn {
            background: linear-gradient(45deg, var(--primary-color), var(--accent-color));
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(
                90deg,
                transparent,
                rgba(255, 255, 255, 0.2),
                transparent
            );
            transition: 0.5s;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(124, 58, 237, 0.3);
        }

        .submit-btn:hover::before {
            left: 100%;
        }

        .word-count {
            color: var(--text-muted);
            font-size: 13px;
            text-align: right;
            margin-top: 8px;
        }

        .error-message {
            background: rgba(236, 72, 153, 0.1);
            color: #ff4444;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 25px;
            text-align: center;
            border: 1px solid rgba(236, 72, 153, 0.2);
            position: relative;
            animation: slideIn 0.3s ease-out;
            opacity: 1;
            transition: opacity 0.3s ease-out;
        }

        .error-message.hide {
            opacity: 0;
        }

        .success-message {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 25px;
            text-align: center;
            border: 1px solid rgba(34, 197, 94, 0.2);
            position: relative;
            animation: slideIn 0.3s ease-out;
            opacity: 1;
            transition: opacity 0.3s ease-out;
        }

        .success-message.hide {
            opacity: 0;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .message-timer {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: currentColor;
            width: 100%;
            transform-origin: left;
            animation: timer 5s linear;
        }

        @keyframes timer {
            from {
                transform: scaleX(1);
            }
            to {
                transform: scaleX(0);
            }
        }

        .loader {
            width: 24px;
            height: 24px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s linear infinite;
            display: inline-block;
            margin-left: 10px;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .submit-btn.loading .btn-text {
            display: none;
        }

        .submit-btn.loading .loader {
            display: inline-block;
        }

        /* Add floating animation to profile picture */
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }

        .profile-picture {
            animation: float 6s ease-in-out infinite;
        }

        /* Add glass morphism effect to form inputs */
        .form-group input[type="text"],
        .form-group textarea {
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        /* Add subtle hover effect to form groups */
        .form-group:hover label {
            color: var(--primary-color);
        }

        /* Add responsive design */
        @media (max-width: 768px) {
            .profile-container {
                width: 95%;
                padding: 30px 20px;
            }

            .profile-picture {
                width: 150px;
                height: 150px;
            }

            h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <div class="header-container">
            <a href="view_profile.php" class="back-button">
                <i class="fas fa-arrow-left"></i>
                Back to Profile
            </a>
            <h1>Edit Profile</h1>
        </div>

        <form method="POST" action="" enctype="multipart/form-data" id="profileForm">
            <?php if (isset($error_message)): ?>
            <div class="error-message" id="errorMessage">
                <div class="message-timer"></div>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
            <?php endif; ?>

            <?php if (isset($update_successful) && $update_successful): ?>
            <div class="success-message" id="successMessage">
                <div class="message-timer"></div>
                Profile updated successfully!
            </div>
            <?php endif; ?>

            <div class="profile-preview">
                <div class="picture-upload">
                    <img src="<?php echo $user_data['profile_picture'] ? 'uploads/profile_pictures/' . htmlspecialchars($user_data['profile_picture']) : 'assets/default-avatar.png'; ?>" 
                         alt="Profile Picture" 
                         class="profile-picture" 
                         id="profilePicture">
                    <label for="profile_picture" class="upload-button">
                        <i class="fas fa-camera"></i>
                    </label>
                    <input type="file" 
                           id="profile_picture" 
                           name="profile_picture" 
                           accept="image/*" 
                           style="display: none;"
                           onchange="previewImage(this)">
                </div>
                <div class="username"><?php echo htmlspecialchars($user_data['username']); ?></div>
            </div>

            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" 
                       id="name" 
                       name="name" 
                       value="<?php echo htmlspecialchars($user_data['name']); ?>" 
                       required>
            </div>

            <div class="form-group">
                <label for="bio">Bio</label>
                <textarea id="bio" 
                         name="bio" 
                         required><?php echo htmlspecialchars($user_data['bio']); ?></textarea>
                <div class="word-count" id="bioWordCount">0/100 words</div>
            </div>

            <div class="form-group">
                <label for="interests">Interests</label>
                <textarea id="interests" 
                         name="interests"><?php echo htmlspecialchars($user_data['interests']); ?></textarea>
                <div class="word-count" id="interestsWordCount">0/100 words</div>
            </div>

            <button type="submit" class="submit-btn" id="submitBtn">
                <span class="btn-text">Save Changes</span>
                <span class="loader" id="submitLoader" style="display: none;"></span>
            </button>
        </form>
    </div>

    <script>
        function setupAutoDismiss() {
            const messages = document.querySelectorAll('.error-message, .success-message');
            messages.forEach(message => {
                setTimeout(() => {
                    message.classList.add('hide');
                    setTimeout(() => {
                        message.remove();
                    }, 300);
                }, 5000); // Message will be visible for 5 seconds
            });
        }

        document.addEventListener('DOMContentLoaded', setupAutoDismiss);

        let formChanged = false;
        const originalFormData = {
            name: document.getElementById('name').value,
            bio: document.getElementById('bio').value,
            interests: document.getElementById('interests').value,
            profilePicture: document.getElementById('profilePicture').src
        };

        document.getElementById('profileForm').addEventListener('change', function() {
            formChanged = true;
        });

        document.querySelector('.back-button').addEventListener('click', function(e) {
            if (formChanged) {
                e.preventDefault();
                if (confirm('You have unsaved changes. Are you sure you want to leave?')) {
                    window.location.href = 'view_profile.php';
                }
            }
        });

        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profilePicture').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function countWords(str) {
            return str.trim().split(/\s+/).filter(word => word.length > 0).length;
        }

        function updateWordCount(field, countElement) {
            const words = countWords(field.value);
            countElement.textContent = `${words}/100 words`;
        }

        document.getElementById('bio').addEventListener('input', function() {
            updateWordCount(this, document.getElementById('bioWordCount'));
        });

        document.getElementById('interests').addEventListener('input', function() {
            updateWordCount(this, document.getElementById('interestsWordCount'));
        });

        updateWordCount(document.getElementById('bio'), document.getElementById('bioWordCount'));
        updateWordCount(document.getElementById('interests'), document.getElementById('interestsWordCount'));

        document.getElementById('profileForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const loader = document.getElementById('submitLoader');
            
            submitBtn.classList.add('loading');
            loader.style.display = 'block';
        });
    </script>
</body>
</html> 