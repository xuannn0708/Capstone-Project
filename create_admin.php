<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

date_default_timezone_set('Asia/Kuala_Lumpur');
$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli("localhost", "root", "", "bluebook_db");

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];

    // Validate role
    if (!in_array($role, ['user', 'admin'])) {
        $error = "Invalid role selected.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        $check = $conn->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
        $check->bind_param("ss", $email, $username);
        $check->execute();
        $checkResult = $check->get_result();

        if ($checkResult->num_rows > 0) {
            $error = "Username or Email already registered.";
        } else {
            $password_hashed = password_hash($password, PASSWORD_DEFAULT);
            $account_status = 'active'; // Admin-created accounts are active by default
            $signup_date = date('Y-m-d H:i:s');
            $profile_picture = NULL;
            
            // Handle profile picture upload if provided
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                $target_dir = 'uploads/profile_pictures/';
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                $file_name = uniqid() . '_' . basename($_FILES['profile_picture']['name']);
                $target_file = $target_dir . $file_name;
                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file)) {
                    $profile_picture = $target_file;
                }
            }

            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, account_status, signup_date, profile_picture) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $username, $email, $password_hashed, $role, $account_status, $signup_date, $profile_picture);
            if ($stmt->execute()) {
                $success = ucfirst($role) . " account created successfully!";
                // Clear form data
                $username = $email = $password = $confirm_password = "";
                $role = 'user';
            } else {
                $error = "Failed to create account.";
            }
            $stmt->close();
        }
        $check->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Create Account - BlueBook Admin</title>
<link rel="stylesheet" href="css/styles.css">

</head>
<body>
  <div class="dashboard-container">
    <div class="header">
      <h1>Create New Account</h1>
      <p>Admin Panel - <?php echo $_SESSION['username']; ?></p>
    </div>

    <div class="form-container">
      <h2>Create New User/Admin Account</h2>
      
      <?php if (!empty($error)) echo "<div class='error'>$error</div>"; ?>
      <?php if (!empty($success)) echo "<div class='success'>$success</div>"; ?>
      
      <form method="POST" action="" enctype="multipart/form-data">
        <div class="form-group">
          <label for="username">Username:</label>
          <input type="text" id="username" name="username" value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>" required>
        </div>
        
        <div class="form-group">
          <label for="email">Email:</label>
          <input type="email" id="email" name="email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
        </div>
        
        <div class="form-group">
          <label for="password">Password:</label>
          <input type="password" id="password" name="password" required>
        </div>
        
        <div class="form-group">
          <label for="confirm_password">Confirm Password:</label>
          <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
        
        <div class="form-group">
          <label for="role">Role:</label>
          <select id="role" name="role" required>
            <option value="user" <?php echo (isset($role) && $role === 'user') ? 'selected' : ''; ?>>User</option>
            <option value="admin" <?php echo (isset($role) && $role === 'admin') ? 'selected' : ''; ?>>Admin</option>
          </select>
        </div>
        
        <div class="form-group">
          <label for="profile_picture">Profile Picture (optional):</label>
          <input type="file" id="profile_picture" name="profile_picture" accept="image/*">
        </div>
        
        <button type="submit" class="btn">Create Account</button>
      </form>
      
      <div class="back-link">
        <a href="admin.php">← Back to Dashboard</a>
      </div>
    </div>
  </div>
</body>
</html> 