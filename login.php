<?php
session_start();


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli("localhost", "root", "", "bluebook_db");

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND account_status = 'active'");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['profile_picture'] = $user['profile_picture'];
        $_SESSION['account_status'] = $user['account_status'];
        $_SESSION['signup_date'] = $user['signup_date'];
        
        try {
            date_default_timezone_set('Asia/Kuala_Lumpur');
            $user_id = $user['user_id'];
            $login_time = date('Y-m-d H:i:s');

       
            $max_id_result = $conn->query("SELECT MAX(log_id) as max_id FROM log");
            $max_id_row = $max_id_result->fetch_assoc();
            $next_log_id = ($max_id_row && $max_id_row['max_id'] !== null) ? $max_id_row['max_id'] + 1 : 1;

            $stmt_log = $conn->prepare("INSERT INTO log (log_id, user_id, login_time) VALUES (?, ?, ?)");
            if ($stmt_log) {
                $stmt_log->bind_param("iis", $next_log_id, $user_id, $login_time);
                $stmt_log->execute();
                $_SESSION['log_id'] = $next_log_id; 
                $stmt_log->close();
            } else {
                 $_SESSION['log_id'] = null; 
            }
        } catch (Exception $e) {
            
            $_SESSION['log_id'] = null;
        }
        
       
        if ($user['role'] === 'admin') {
            header("Location: admin.php");
        } else {
            header("Location: user.php");
        }
        exit;
    } elseif ($user && $user['account_status'] === 'pending') {
        $error = "Your account is pending approval by admin.";
    } else {
        $error = "Invalid username or password";
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>BlueBook Login</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="left-panel">
      <div class="logo">BlueBook</div>
      <div class="login-box">
        <h2>Login</h2>
        <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
        <form method="POST" action="">
          <label>Username</label>
          <input type="text" name="username" required>
          <label>Password</label>
          <input type="password" name="password" required>
          <button type="submit">Login</button>
        </form>
        <p class="register-link">New here? <a href="register.php">Register</a></p>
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
