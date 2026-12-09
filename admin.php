<?php
session_start();

// Redirect if not logged in or not an admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard - BlueBook</title>
  <link rel="stylesheet" href="css/styles.css">
  <style>
    body {
      padding-top: 140px; 
      margin: 0;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      background-color: #f5f5f5;
    }
    
    .admin-panel {
      max-width: 900px;
      margin: 20px auto 40px; 
      padding: 40px;
      background-color: #fff;
      border-radius: 12px;
      box-shadow: 0 0 12px rgba(0, 0, 0, 0.1);
      flex: 1;
    }
    
    .admin-panel h1 {
      text-align: center;
      color: #1e90ff;
      margin-bottom: 30px;
    }
    
    .admin-options {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
      justify-content: center;
    }
    
    .option-card {
      flex: 1 1 250px;
      background-color: #f0f8ff;
      padding: 20px;
      border-radius: 8px;
      text-align: center;
      box-shadow: 0 2px 8px rgba(0,0,0,0.08);
      transition: transform 0.3s ease;
    }
    
    .option-card:hover {
      transform: translateY(-5px);
    }
    
    .option-card h3 {
      margin-top: 0;
      color: #333;
    }
    
    .option-card a {
      text-decoration: none;
      color: #fff;
      background-color: #1e90ff;
      padding: 10px 20px;
      border-radius: 6px;
      display: inline-block;
      margin-top: 10px;
      transition: background-color 0.3s ease;
    }
    
    .option-card a:hover {
      background-color: #187bcd;
    }
    
    .logout-btn {
      display: block;
      margin-top: 30px;
      text-align: center;
    }
    
    .logout-btn a {
      color: #fff;
      background-color: #dc3545;
      padding: 10px 20px;
      border-radius: 6px;
      text-decoration: none;
      transition: background-color 0.3s ease;
    }
    
    .logout-btn a:hover {
      background-color: #c82333;
    }
    
    @media (max-width: 768px) {
      body {
        padding-top: 160px;
      }
      
      .admin-panel {
        padding: 20px;
        margin: 15px;
      }
      
      .option-card {
        flex: 1 1 100%;
      }
    }
  </style>
</head>
<body>
    <?php include 'header.php'; ?>

  <main class="main-content">
    <div class="admin-panel">
      <h1>Welcome Admin: <?php echo htmlspecialchars($_SESSION['username']); ?></h1>

      <div class="admin-options">
        <div class="option-card">
          <h3>User Management</h3>
          <a href="dashboard.php">View & Manage Users</a>
        </div>

        <div class="option-card">
          <h3>User Log</h3>
          <a href="userlog.php">View User Log</a>
        </div>
        <div class="option-card">
          <h3>Create New Account</h3>
          <a href="create_admin.php">Create User/Admin</a>
        </div>
        
        <div class="option-card">
          <h3>View Feedback</h3>
          <a href="view_feedback.php">View All Feedback</a>
        </div>
      </div>
    </div>
  </main>

  <?php include 'footer.php'; ?>
</body>
</html>
