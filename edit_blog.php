<?php
session_start();
require 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check if blog ID is provided
if (!isset($_GET['id'])) {
    header('Location: profile.php');
    exit;
}

$blog_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Fetch blog details
$stmt = $conn->prepare("
    SELECT * FROM blogs 
    WHERE id = ? AND user_id = ?
");
$stmt->bind_param("ii", $blog_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$blog = $result->fetch_assoc();

// If blog doesn't exist or doesn't belong to user
if (!$blog) {
    header('Location: view_profile.php');
    exit;
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Blog</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background-color: #f5f5f5;
            color: #333;
        }

        .container {
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
        }

        .edit-form {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .form-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .form-header h1 {
            font-size: 24px;
            color: #333;
        }

        .back-btn {
            text-decoration: none;
            color: #666;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }

        input[type="text"],
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        input[type="text"]:focus,
        textarea:focus {
            outline: none;
            border-color: #4a90e2;
        }

        textarea {
            height: 150px;
            resize: vertical;
        }

        .image-preview {
            margin: 15px 0;
            position: relative;
            max-width: 300px;
        }

        .image-preview img {
            width: 100%;
            height: auto;
            border-radius: 8px;
            display: block;
        }

        .current-image {
            margin: 15px 0;
            width: 100%;
            max-width: 400px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .current-image img {
            width: 100%;
            height: 250px;
            object-fit: cover;
            display: block;
            border-radius: 8px;
        }

        .image-upload-wrapper {
            margin-top: 10px;
        }

        input[type="file"] {
            margin-top: 8px;
            padding: 8px;
            border: 1px dashed #ddd;
            border-radius: 4px;
            width: 100%;
        }

        .buttons {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        .save-btn, .cancel-btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: background-color 0.3s;
        }

        .save-btn {
            background-color: #4a90e2;
            color: white;
        }

        .save-btn:hover {
            background-color: #357abd;
        }

        .cancel-btn {
            background-color: #e0e0e0;
            color: #666;
        }

        .cancel-btn:hover {
            background-color: #d0d0d0;
        }

        .error-message {
            color: #dc3545;
            font-size: 14px;
            margin-top: 5px;
        }

        .success-message {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #4CAF50;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            display: none;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from { transform: translateX(100%); }
            to { transform: translateX(0); }
        }

        @media (max-width: 768px) {
            .container {
                margin: 10px;
                padding: 10px;
            }

            .edit-form {
                padding: 20px;
            }

            .buttons {
                flex-direction: column;
            }

            .save-btn, .cancel-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <form class="edit-form" id="editBlogForm" enctype="multipart/form-data">
            <div class="form-header">
                <h1>Edit Blog</h1>
                <a href="view_profile.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Profile
                </a>
            </div>

            <input type="hidden" name="blog_id" value="<?php echo htmlspecialchars($blog['id']); ?>">

            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($blog['title']); ?>" required>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" required><?php echo htmlspecialchars($blog['description']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="hashtags">Hashtags</label>
                <input type="text" id="hashtags" name="hashtags" value="<?php echo htmlspecialchars($blog['hashtags']); ?>" 
                       placeholder="e.g., #nature, #photography">
            </div>

            <div class="form-group">
                <label for="image">Change Image</label>
                <?php if ($blog['image_url']): ?>
                    <div class="current-image">
                        <img src="<?php echo htmlspecialchars($blog['image_url']); ?>" alt="Current blog image">
                    </div>
                <?php endif; ?>
                <div class="image-upload-wrapper">
                    <input type="file" id="image" name="image" accept="image/*">
                </div>
            </div>

            <div class="buttons">
                <button type="submit" class="save-btn">Save Changes</button>
                <button type="button" class="cancel-btn" onclick="window.location.href='view_profile.php'">Cancel</button>
            </div>
        </form>
    </div>

    <div class="success-message" id="successMessage">Changes saved successfully!</div>

    <script>
        document.getElementById('editBlogForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const submitBtn = document.querySelector('.save-btn');
            const formData = new FormData(this);
            
            try {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Saving...';
                
                const response = await fetch('update_blog.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    // Show success message
                    const successMessage = document.getElementById('successMessage');
                    successMessage.style.display = 'block';
                    
                    // Redirect after delay
                    setTimeout(() => {
                        window.location.href = 'view_profile.php';
                    }, 1500);

                } else {
                    alert(data.message || 'Error updating blog');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred while updating the blog');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Save Changes';
            }
        });

        // Image preview with size validation
        document.getElementById('image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Check file size (limit to 5MB)
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size too large. Please select an image under 5MB.');
                    this.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(e) {
                    const currentImage = document.querySelector('.current-image img');
                    if (currentImage) {
                        currentImage.src = e.target.result;
                    } else {
                        const newImage = document.createElement('div');
                        newImage.className = 'current-image';
                        newImage.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                        document.querySelector('.form-group').appendChild(newImage);
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html> 