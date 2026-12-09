<?php
session_start();

// Check if a user is logged in, if not redirect to login page.
// Also checks if the user's role is 'user'.
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>User Page - BlueBook</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="dashboard-container">
    <div class="header">
      <h1>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
      <p>This is your user page.</p>
      <a href="logout.php" class="btn logout">Logout</a>
    </div>

    <div class="user-section">
      <h2>Your Profile Information</h2>
      <div class="user-info">
        <div class="info-card">
          <h3>Account Details</h3>
          <p><strong>Username:</strong> <?php echo htmlspecialchars($_SESSION['username']); ?></p>
          <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['email']); ?></p>
          <p><strong>Role:</strong> <span class="role-user"><?php echo ucfirst(htmlspecialchars($_SESSION['role'])); ?></span></p>
          <p><strong>Account Status:</strong> <span class="status-active"><?php echo ucfirst(htmlspecialchars($_SESSION['account_status'])); ?></span></p>
          <p><strong>Member Since:</strong> <?php echo date('F j, Y', strtotime($_SESSION['signup_date'])); ?></p>
        </div>
        
        <div class="info-card">
          <h3>Profile Picture</h3>
          <?php if (!empty($_SESSION['profile_picture']) && file_exists($_SESSION['profile_picture'])): ?>
            <img src="<?php echo htmlspecialchars($_SESSION['profile_picture']); ?>" alt="Profile Picture" class="profile-picture">
          <?php else: ?>
            <div style="width: 100px; height: 100px; background-color: #eee; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #666; font-size: 14px; text-align: center;">
              No Image Found
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="user-section">
      <h2>User Page Content</h2>
      <p>This is a test page for regular users. You can add more user-specific content here.</p>
    </div>
  </div>
</body>
</html> 