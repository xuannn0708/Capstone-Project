<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

// Handle user management actions
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $conn = new mysqli("localhost", "root", "", "bluebook_db");
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    if ($_POST['action'] === 'approve_user' && $_SESSION['role'] === 'admin') {
        $user_id = $_POST['user_id'];
        $stmt = $conn->prepare("UPDATE users SET account_status = 'active' WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
    } elseif ($_POST['action'] === 'delete_user' && $_SESSION['role'] === 'admin') {
        $user_id = $_POST['user_id'];
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
    }
    
    $conn->close();
    header("Location: dashboard.php");
    exit;
}

// Get users list for admin
$users = [];
if ($_SESSION['role'] === 'admin') {
    $conn = new mysqli("localhost", "root", "", "bluebook_db");
    if (!$conn->connect_error) {
        $result = $conn->query("SELECT user_id, username, email, role, account_status, signup_date FROM users ORDER BY signup_date DESC");
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Dashboard - BlueBook</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      margin: 0;
      padding: 20px;
      background-color: #f0f8ff;
    }
    .header {
    background-color: #1e90ff;
    color: white;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    }

    .admin-section {
      background-color: white;
      padding: 20px;
      border-radius: 8px;
      margin-bottom: 20px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    .admin-section h2 {
      color: #1e90ff;
      margin-top: 0;
    }
    .btn {
      background-color: #1e90ff;
      color: white;
      padding: 10px 20px;
      text-decoration: none;
      border-radius: 4px;
      display: inline-block;
      margin: 5px;
      border: none;
      cursor: pointer;
    }
    .btn:hover {
      background-color: #187bcd;
    }
    .btn-danger {
      background-color: #dc3545;
    }
    .btn-danger:hover {
      background-color: #c82333;
    }
    .btn-success {
      background-color: #28a745;
    }
    .btn-success:hover {
      background-color: #218838;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
    }
    th, td {
      padding: 12px;
      text-align: left;
      border-bottom: 1px solid #ddd;
    }
    th {
      background-color: #f8f9fa;
      font-weight: bold;
    }
    .status-pending {
      color: #ffc107;
      font-weight: bold;
    }
    .status-active {
      color: #28a745;
      font-weight: bold;
    }
    .role-admin {
      color: #dc3545;
      font-weight: bold;
    }
    .role-user {
      color: #1e90ff;
      font-weight: bold;
    }
    .logout {
      float: right;
    }
  </style>
</head>
<body>
  <div class="header">
  <div>
    <h1>Welcome, <?php echo $_SESSION['username']; ?>!</h1>
    <p>Your role: <span class="role-<?php echo $_SESSION['role']; ?>"><?php echo ucfirst($_SESSION['role']); ?></span></p>
  </div>
  <a href="logout.php" class="btn logout">Logout</a>
</div>


  <?php if ($_SESSION['role'] === 'admin'): ?>
  <div class="admin-section">
    <h2>Admin Actions</h2>
    <a href="create_admin.php" class="btn">Create New User/Admin Account</a>
    <a href="admin.php" class="btn">Admin Main Menu</a>

  </div>

  <div class="admin-section">
    <h2>User Management</h2>
    <table>
      <thead>
        <tr>
          <th>Username</th>
          <th>Email</th>
          <th>Role</th>
          <th>Status</th>
          <th>Signup Date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $user): ?>
        <tr>
          <td><?php echo htmlspecialchars($user['username']); ?></td>
          <td><?php echo htmlspecialchars($user['email']); ?></td>
          <td><span class="role-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span></td>
          <td><span class="status-<?php echo $user['account_status']; ?>"><?php echo ucfirst($user['account_status']); ?></span></td>
          <td><?php echo date('M d, Y H:i', strtotime($user['signup_date'])); ?></td>
          <td>
            <?php if ($user['account_status'] === 'pending'): ?>
            <form method="POST" style="display: inline;">
              <input type="hidden" name="action" value="approve_user">
              <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
              <button type="submit" class="btn btn-success">Approve</button>
            </form>
            <?php endif; ?>
            <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user?');">
              <input type="hidden" name="action" value="delete_user">
              <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
              <button type="submit" class="btn btn-danger">Delete</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <div class="admin-section">
    <h2>User Dashboard</h2>
    <p>Welcome to your dashboard! As a regular user, you can access the basic features of BlueBook.</p>
    <!-- Add user-specific features here -->
  </div>
  <?php endif; ?>
</body>
</html>
