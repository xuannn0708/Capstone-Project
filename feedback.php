<?php
include 'header.php';
?>
<link rel="stylesheet" href="css/styles.css">
<link rel="stylesheet" href="feedback.css">
<?php

// Add CSS link if not present
// (Assume header.php already links CSS)

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    echo '<div class="page-wrapper"><div class="main-content">';
    echo '<div class="feedback-container">';
    echo '<div class="info-card">';
    echo '<h2 class="info-title">User Not Found</h2>';
    echo '<p class="info-message">Please log in to continue.</p>';
    echo '<a href="login.php" class="info-btn">Go to Login</a>';
    echo '</div></div></div>';
    include 'footer.php';
    echo '</div>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = new mysqli('localhost', 'root', '', 'bluebook_db');
    if ($conn->connect_error) {
        die('Connection failed: ' . $conn->connect_error);
    }

    $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : NULL;
    $from_user_id = $_SESSION['user_id'];
    $session_id = NULL;
    // Get all admin user_ids
    $admin_query = $conn->query("SELECT user_id FROM users WHERE role = 'admin'");
    $admin_ids = [];
    if ($admin_query) {
        while ($row = $admin_query->fetch_assoc()) {
            $admin_ids[] = $row['user_id'];
        }
    }
    $allowed_types = ['Host', 'System'];
    $type = (isset($_POST['type']) && in_array($_POST['type'], $allowed_types)) ? $_POST['type'] : 'Host';

    // Check if user_id exists in users table
    $user_check = $conn->prepare('SELECT user_id FROM users WHERE user_id = ?');
    $user_check->bind_param('i', $from_user_id);
    $user_check->execute();
    $user_check->store_result();
    if ($user_check->num_rows === 0) {
        echo '<div class="page-wrapper"><div class="main-content">';
        echo '<div class="feedback-container">';
        echo '<div class="info-card">';
        echo '<h2 class="info-title">User Not Found</h2>';
        echo '<p class="info-message">Please log in to continue.</p>';
        echo '<a href="login.php" class="info-btn">Go to Login</a>';
        echo '</div></div></div>';
        $user_check->close();
        $conn->close();
        include 'footer.php';
        echo '</div>';
        exit;
    }
    $user_check->close();

    if ($comment && $rating) {
        $success = true;
        $stmt = $conn->prepare('INSERT INTO feedback (session_id, from_user_id, to_user_id, type, comment, rating) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($admin_ids as $to_user_id) {
            $stmt->bind_param('iisssi', $session_id, $from_user_id, $to_user_id, $type, $comment, $rating);
            if (!$stmt->execute()) {
                $success = false;
                break;
            }
        }
        if ($success) {
            echo '<div class="page-wrapper"><div class="main-content">';
            echo '<div class="feedback-container">';
            echo '<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;">';
            echo '<span style="color:green;font-size:2em;font-weight:bold;text-align:center;display:block;margin:2em 0 1em 0;">Thank you for your feedback!</span>';
            echo '<a href="user.php" class="btn" style="margin-top:1.5em;min-width:200px;text-align:center;">Return to Main Page</a>';
            echo '</div>';
            echo '</div></div>';
            include 'footer.php';
            echo '</div>';
        } else {
            echo '<div class="page-wrapper"><div class="main-content">';
            echo '<div class="feedback-container">';
            echo '<p style="color:red;text-align:center;">Error saving feedback: ' . $conn->error . '</p>';
            echo '<div style="text-align:center;"><a href="user.php" class="btn" style="margin-top:1.5em;min-width:200px;">Return to Main Page</a></div>';
            echo '</div></div>';
            include 'footer.php';
            echo '</div>';
        }
        $stmt->close();
        $conn->close();
        exit;
    } else {
        echo '<div class="page-wrapper"><div class="main-content">';
        echo '<div class="feedback-container">';
        echo '<p style="color:red;text-align:center;">Please make sure all fields are filled out.</p>';
        echo '<p style="text-align:center;"><a href="feedback.php">Back to Feedback Form</a></p>';
        echo '</div></div>';
        include 'footer.php';
        echo '</div>';
        $conn->close();
        exit;
    }
}
?>
<main class="main-content">
  <div class="content-container">
    <div class="feedback-container">
      <form action="feedback.php" method="POST">
        <h2 class="title">Feedback</h2>
        <div class="star-rating">
          <input type="radio" name="rating" id="star1" value="1"><label for="star1" data-value="1">★</label>
          <input type="radio" name="rating" id="star2" value="2"><label for="star2" data-value="2">★</label>
          <input type="radio" name="rating" id="star3" value="3"><label for="star3" data-value="3">★</label>
          <input type="radio" name="rating" id="star4" value="4"><label for="star4" data-value="4">★</label>
          <input type="radio" name="rating" id="star5" value="5"><label for="star5" data-value="5">★</label>
        </div>
        <script>
        // Left-to-right star rating highlight
        const starLabels = document.querySelectorAll('.star-rating label');
        const starInputs = document.querySelectorAll('.star-rating input[type="radio"]');

        function highlightStars(value) {
          starLabels.forEach(label => {
            if (parseInt(label.getAttribute('data-value')) <= value) {
              label.style.color = '#1e90ff';
            } else {
              label.style.color = '#ccc';
            }
          });
        }

        starLabels.forEach(label => {
          label.addEventListener('mouseenter', function() {
            highlightStars(parseInt(this.getAttribute('data-value')));
          });
          label.addEventListener('mouseleave', function() {
            const checked = document.querySelector('.star-rating input[type="radio"]:checked');
            highlightStars(checked ? parseInt(checked.value) : 0);
          });
          label.addEventListener('click', function() {
            highlightStars(parseInt(this.getAttribute('data-value')));
          });
        });

        // On page load, highlight selected
        window.addEventListener('DOMContentLoaded', function() {
          const checked = document.querySelector('.star-rating input[type="radio"]:checked');
          highlightStars(checked ? parseInt(checked.value) : 0);
        });
        </script>
        <label for="type" class="comment-label">Type of Feedback</label><br>
        <select name="type" id="type" required style="width:100%;margin-bottom:1em;padding:0.5em;border-radius:5px;border:1px solid #1e90ff;">
          <option value="Host">Host</option>
          <option value="System">System</option>
        </select>
        <label for="comment" class="comment-label">Your comment</label><br>
        <textarea name="comment" id="comment" required></textarea><br>
        <div class="buttons">
          <button type="button" onclick="history.back()">Back</button>
          <button type="submit">Submit</button>
        </div>
      </form>
    </div>
  </div>
</main>
<?php include 'footer.php'; ?>
