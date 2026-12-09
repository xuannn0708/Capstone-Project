<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli("localhost", "root", "", "bluebook_db");

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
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
            $role = 'user'; 
            $account_status = 'active'; 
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
                header("Location: login.php");
                exit;
            } else {
                $error = "Failed to register.";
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
  <title>Register - BlueBook</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="left-panel">
      <div class="logo">BlueBook</div>
      <div class="register-box">
        <h2>Register</h2>
        <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
        <form method="POST" action="" enctype="multipart/form-data">
          <label>Username:</label>
          <input type="text" name="username" required>
          <label>Email:</label>
          <input type="email" name="email" required>
          <label>Password:</label>
          <input type="password" name="password" required>
          <label>Confirm Password:</label>
          <input type="password" name="confirm_password" required>
          <label>Profile Picture (optional):</label>
          <input type="file" name="profile_picture" accept="image/*">
          <button type="submit">Register</button>
        </form>
        <p class="register-link"><a href="login.php">Back to login</a></p>
      </div>
    </div>
    <div class="right-panel">
      <div class="quote-box">
        <span id="quote-text"></span>
      </div>
    </div>
  </div>
  <script>
    const quotes = [
      "Education is the most powerful weapon which you can use to change the world.",
      "The beautiful thing about learning is that nobody can take it away from you.",
      "Success is the sum of small efforts, repeated day in and day out.",
      "Alone we can do so little; together we can do so much.",
      "Great minds discuss ideas; average minds discuss events; small minds discuss people.",
      "Two heads are better than one.",
      "The important thing is not to stop questioning. Curiosity has its own reason for existing.",
      "Think for yourself and let others enjoy the privilege of doing so too.",
      "Discussion is an exchange of knowledge; argument an exchange of ignorance.",
      "The art of conversation is the art of hearing as well as of being heard.",
      "We rise by lifting others.",
      "Every student can learn, just not on the same day or in the same way."
    ];
    let quoteIndex = 0;
    const quoteText = document.getElementById('quote-text');
    function showQuote() {
      quoteText.textContent = quotes[quoteIndex];
      quoteIndex = (quoteIndex + 1) % quotes.length;
    }
    showQuote();
    setInterval(showQuote, 10000);
  </script>
</body>
</html>
