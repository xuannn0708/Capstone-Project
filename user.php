<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlueBook - Dashboard</title>
    <link rel="stylesheet" href="css/styles.css"/>
</head>
<body>
    <?php include('header.php'); ?>
    
    <main class="main-content">
        <div class="content-container">
            <div class="card">
                <h1>Welcome, <?= htmlspecialchars($_SESSION['username']) ?>!</h1>
                <hr style="border: 1px solid #ddd; margin: 20px 0;">
                <p>Welcome to BlueBook - Your Study Session Platform</p>
                
                <div class="guide-section">
                    <h3>Quick Guide to BlueBook Features:</h3>
                    
                    <div class="feature-item">
                        <h4>📚 Browse Study Sessions</h4>
                        <p>Search for study sessions on any subject of your interest. Filter by subject, location, date, or session ID.</p>
                        <a href="browse.php" class="btn">Browse Sessions</a>
                    </div>
                    
                    <div class="feature-item">
                        <h4>➕ Create Your Own Session</h4>
                        <p>Create your very own study session to find people to study with you on your favorite subject.</p>
                        <a href="create.php" class="btn">Create Session</a>
                    </div>
                    
                    <div class="feature-item">
                        <h4>💬 Connect with Others</h4>
                        <p>Send messages to other users on the platform to coordinate study sessions or discuss topics.</p>
                        <a href="text.php" class="btn">Message</a>
                    </div>
                    
                    <div class="feature-item">
                        <h4>📋 My Sessions</h4>
                        <p>View all the sessions you've joined or created, and manage your participation.</p>
                        <a href="my-sessions.php" class="btn">My Sessions</a>
                    </div>
                    
                    <div class="feature-item">
                        <h4>👤 Manage Your Profile</h4>
                        <p>View and edit your profile information, change your password, or update your profile picture.</p>
                        <a href="profile.php" class="btn">My Profile</a>
                    </div>
                </div>
                
                <hr style="border: 1px solid #ddd; margin: 20px 0;">
                <p style="text-align: center; color: var(--text-light);">
                    Ready to start studying together? Choose an option above to get started!
                </p>
            </div>
        </div>
    </main>
    
    <?php include('footer.php'); ?>
</body>
</html>