<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$host = "localhost";
$username = "root";
$password = "";
$database = "bluebook_db";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$message = "";
$messageType = "";

// Get current user data
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT user_id, username, email, profile_picture, account_status, role, signup_date FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: login.php");
    exit();
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    $errors = [];
    
    if (empty($username)) {
        $errors[] = "Username is required.";
    } elseif (strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters long.";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    
    // Check if username or email already exists (excluding current user)
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id != ?");
    $stmt->execute([$username, $email, $user_id]);
    if ($stmt->rowCount() > 0) {
        $errors[] = "Username or email already exists.";
    }
    
    // Password change validation
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors[] = "Current password is required to change password.";
        } else {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $current_user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!password_verify($current_password, $current_user['password'])) {
                $errors[] = "Current password is incorrect.";
            }
        }
        
        if (strlen($new_password) < 6) {
            $errors[] = "New password must be at least 6 characters long.";
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = "New passwords do not match.";
        }
    }
    
    // Handle profile picture upload
    $profile_picture = $user['profile_picture']; // Keep existing if no new upload
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['profile_picture']['type'];
        
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "Only JPG, PNG, and GIF files are allowed.";
        }
        
        $file_size = $_FILES['profile_picture']['size'];
        if ($file_size > 5 * 1024 * 1024) { // 5MB limit
            $errors[] = "Profile picture must be less than 5MB.";
        }
        
        if (empty($errors)) {
            $upload_dir = 'uploads/profile_pictures/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
            $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                $profile_picture = $upload_path;
            } else {
                $errors[] = "Failed to upload profile picture.";
            }
        }
    }
    
    // Update profile if no errors
    if (empty($errors)) {
        try {
            if (!empty($new_password)) {
                // Update with new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, password = ?, profile_picture = ? WHERE user_id = ?");
                $stmt->execute([$username, $email, $hashed_password, $profile_picture, $user_id]);
            } else {
                // Update without password change
                $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, profile_picture = ? WHERE user_id = ?");
                $stmt->execute([$username, $email, $profile_picture, $user_id]);
            }
            
            $message = "Profile updated successfully!";
            $messageType = "success";
            
            // Refresh user data
            $stmt = $pdo->prepare("SELECT user_id, username, email, profile_picture, account_status, role, signup_date FROM users WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch(PDOException $e) {
            $message = "Error updating profile: " . $e->getMessage();
            $messageType = "error";
        }
    } else {
        $message = implode("<br>", $errors);
        $messageType = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlueBook - My Profile</title>
    <link rel="stylesheet" href="css/styles.css"/>
</head>
<body>
    <?php include('header.php'); ?>
    
    <main class="main-content">
        <div class="content-container">
            <a href="user.php" class="back-button">← Back to Dashboard</a>
            
            <h1>My Profile</h1>
            
            <?php if (!empty($message)): ?>
                <div class="message <?= $messageType ?>">
                    <?= $message ?>
                </div>
            <?php endif; ?>
            
            <!-- Profile Display -->
            <div class="profile-container">
                <div class="profile-header">
                    <div class="profile-picture-container">
                        <img src="<?= !empty($user['profile_picture']) ? htmlspecialchars($user['profile_picture']) : 'public/atom.webp' ?>" 
                             alt="Profile Picture" class="profile-picture" id="profilePicture">
                    </div>
                    <h2><?= htmlspecialchars($user['username']) ?></h2>
                    <button type="button" class="btn" onclick="toggleEditForm()" id="editButton">Edit Profile</button>
                </div>
                
                <div class="profile-info">
                    <div class="info-group">
                        <span class="info-label">Username:</span>
                        <span class="info-value"><?= htmlspecialchars($user['username']) ?></span>
                    </div>
                    
                    <div class="info-group">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?= htmlspecialchars($user['email']) ?></span>
                    </div>
                    
                    <div class="info-group">
                        <span class="info-label">Account Status:</span>
                        <span class="info-value">
                            <span class="account-status status-<?= $user['account_status'] ?>">
                                <?= ucfirst($user['account_status']) ?>
                            </span>
                        </span>
                    </div>
                    
                    <div class="info-group">
                        <span class="info-label">Role:</span>
                        <span class="info-value">
                            <span class="role-badge"><?= ucfirst($user['role']) ?></span>
                        </span>
                    </div>
                    
                    <div class="info-group">
                        <span class="info-label">Member Since:</span>
                        <span class="info-value"><?= date('M j, Y', strtotime($user['signup_date'])) ?></span>
                    </div>
                    
                    <!-- Feedback Button -->
                    <div class="info-group" style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
                        <a href="feedback.php" class="btn btn-feedback">
                            📝 Send Feedback
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Profile Edit Form (Hidden by default) -->
            <div class="form-container" id="editForm" style="display: none;">
                <h2>Edit Profile</h2>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="username" class="form-label">Username:</label>
                        <input type="text" id="username" name="username" required class="form-input" 
                               value="<?= htmlspecialchars($user['username']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">Email:</label>
                        <input type="email" id="email" name="email" required class="form-input" 
                               value="<?= htmlspecialchars($user['email']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="profile_picture" class="form-label">Profile Picture:</label>
                        <input type="file" id="profile_picture" name="profile_picture" accept="image/*" class="form-input">
                        <small>Max size: 5MB. Allowed formats: JPG, PNG, GIF</small>
                    </div>
                    
                    <div class="password-section">
                        <h3>Change Password (Optional)</h3>
                        <div class="form-group">
                            <label for="current_password" class="form-label">Current Password:</label>
                            <input type="password" id="current_password" name="current_password" class="form-input">
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password" class="form-label">New Password:</label>
                            <input type="password" id="new_password" name="new_password" class="form-input">
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password" class="form-label">Confirm New Password:</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-input">
                        </div>
                    </div>
                    
                    <div style="text-align: center;">
                        <button type="submit" name="update_profile" class="btn">Update Profile</button>
                        <button type="button" class="btn btn-warning" onclick="toggleEditForm()">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
    
    <?php include('footer.php'); ?>
    
    <script>
        // Preview profile picture before upload
        document.getElementById('profile_picture').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profilePicture').src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });

        // Toggle edit form visibility
        function toggleEditForm() {
            const editForm = document.getElementById('editForm');
            const editButton = document.getElementById('editButton');
            
            if (editForm.style.display === 'none') {
                editForm.style.display = 'block';
                editButton.textContent = 'Cancel';
                editButton.classList.add('btn-warning');
                editButton.classList.remove('btn');
            } else {
                editForm.style.display = 'none';
                editButton.textContent = 'Edit Profile';
                editButton.classList.remove('btn-warning');
                editButton.classList.add('btn');
            }
        }
    </script>
</body>
</html>
