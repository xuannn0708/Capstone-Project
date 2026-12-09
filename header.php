<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlueBook</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <header class="header">
        <div class="header-container">
            <div class="header-logo-row">
                <h1>BlueBook</h1>
                <p>Presented by Group I</p>
            </div>
            <nav>
                <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                    <!-- Admin Navigation -->
                    <a href='admin.php'>Home</a>
                    <a href='logout.php'>Logout</a>
                    
                <?php elseif(isset($_SESSION['role']) && $_SESSION['role'] == 'user'): ?>
                    <!-- User Navigation -->
                    <a href='user.php'>Dashboard</a>
                    <a href='browse.php'>Browse Sessions</a>
                    <a href='create.php'>Create Sessions</a>
                    <a href='my-session.php'>My Sessions</a>
                    <a href='text.php'>Message</a>
                    <a href='profile.php'>My Profile</a>
                    <a href='logout.php'>Logout</a>
                <?php else: ?>
                    <!-- Guest Navigation -->
                    <a href='login.php'>Login</a>
                    <a href='register.php'>Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
</body>
</html>