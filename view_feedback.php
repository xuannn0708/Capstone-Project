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
  <title>View Feedback - BlueBook</title>
  <link rel="stylesheet" href="css/styles.css">
  <style>
    /* Consistent Layout with User Log Page */
    body {
      padding-top: 120px;
      margin: 0;
      background-color: #f8f9fa;
      font-family: Arial, sans-serif;
    }
    
    .main-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 20px;
    }
    
    .content-box {
      background: white;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
      padding: 25px;
      overflow-x: auto;
    }
    
    /* Table Styling */
    .feedback-table {
      width: 100%;
      min-width: 900px;
      border-collapse: separate;
      border-spacing: 0;
      margin: 20px 0;
    }
    
    .feedback-table th {
      background-color: #1e90ff;
      color: white;
      padding: 12px 15px;
      text-align: left;
      position: sticky;
      top: 120px;
    }
    
    .feedback-table td {
      padding: 12px 15px;
      border-bottom: 1px solid #eaeaea;
      vertical-align: top;
    }
    
    .feedback-table tr:nth-child(even) {
      background-color: #f8fafc;
    }
    
    .feedback-table tr:hover {
      background-color: #f0f7ff;
    }
    
    /* Rating Stars */
    .rating-stars {
      color: gold;
      font-size: 1.2em;
      display: inline-block;
      min-width: 80px;
    }
    
    /* Filter Form */
    .filter-form {
      background: #f0f8ff;
      padding: 20px;
      border-radius: 5px;
      margin-bottom: 25px;
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
      align-items: center;
    }
    
    .filter-group {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .filter-form label {
      font-weight: bold;
      white-space: nowrap;
    }
    
    .filter-form select {
      padding: 8px 12px;
      border-radius: 4px;
      border: 1px solid #ccc;
      min-width: 150px;
    }
    
    .filter-form button {
      padding: 8px 16px;
      border-radius: 4px;
      border: none;
      cursor: pointer;
      transition: all 0.2s;
    }
    
    .filter-form button[type="submit"] {
      background-color: #1e90ff;
      color: white;
    }
    
    .filter-form button[type="button"] {
      background-color: #6c757d;
      color: white;
    }
    
    .filter-form button:hover {
      opacity: 0.9;
      transform: translateY(-1px);
    }
    
    /* Page Header */
    .page-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }
    
    .back-button {
      display: inline-flex;
      align-items: center;
      padding: 8px 15px;
      background-color: #1e90ff;
      color: white;
      text-decoration: none;
      border-radius: 4px;
      transition: all 0.2s;
    }
    
    .back-button:hover {
      background-color: #187bcd;
      transform: translateY(-1px);
    }
    
    /* Responsive Adjustments */
    @media (max-width: 992px) {
      body {
        padding-top: 100px;
      }
      
      .feedback-table th {
        top: 100px;
      }
      
      .content-box {
        padding: 15px;
      }
    }
    
    @media (max-width: 768px) {
      .main-container {
        padding: 10px;
      }
      
      .page-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
      }
      
      .filter-form {
        flex-direction: column;
        align-items: stretch;
        gap: 15px;
      }
      
      .filter-group {
        flex-direction: column;
        align-items: stretch;
      }
    }
  </style>
</head>
<body>
  <div class="main-container">
    <div class="content-box">
      <div class="page-header">
        <h1>Feedback Records</h1>
        <a href="admin.php" class="back-button">
          ← Back to Admin Panel
        </a>
      </div>
      
      <form method="GET" class="filter-form">
        <div class="filter-group">
          <label for="type">Filter by Type:</label>
          <select name="type" id="type">
            <option value="">All Types</option>
            <option value="Host" <?= (isset($_GET['type']) && $_GET['type'] == 'Host') ? 'selected' : '' ?>>Host</option>
            <option value="System" <?= (isset($_GET['type']) && $_GET['type'] == 'System') ? 'selected' : '' ?>>System</option>
          </select>
        </div>
        
        <div class="filter-group">
          <label for="min_rating">Minimum Rating:</label>
          <select name="min_rating" id="min_rating">
            <option value="0">Any Rating</option>
            <option value="1" <?= (isset($_GET['min_rating']) && $_GET['min_rating'] == '1') ? 'selected' : '' ?>>1+ Stars</option>
            <option value="2" <?= (isset($_GET['min_rating']) && $_GET['min_rating'] == '2') ? 'selected' : '' ?>>2+ Stars</option>
            <option value="3" <?= (isset($_GET['min_rating']) && $_GET['min_rating'] == '3') ? 'selected' : '' ?>>3+ Stars</option>
            <option value="4" <?= (isset($_GET['min_rating']) && $_GET['min_rating'] == '4') ? 'selected' : '' ?>>4+ Stars</option>
            <option value="5" <?= (isset($_GET['min_rating']) && $_GET['min_rating'] == '5') ? 'selected' : '' ?>>5 Stars</option>
          </select>
        </div>
        
        <div class="filter-group">
          <button type="submit">Apply Filters</button>
          <button type="button" onclick="resetFilters()">Reset</button>
        </div>
      </form>
      
      <?php
      $conn = new mysqli('localhost', 'root', '', 'bluebook_db');
      if ($conn->connect_error) {
          die('Connection failed: ' . $conn->connect_error);
      }
      
      // Build the query with filters - only show feedback sent to current admin
      $sql = "SELECT f.*, u1.username as from_username, u2.username as to_username 
              FROM feedback f
              JOIN users u1 ON f.from_user_id = u1.user_id
              JOIN users u2 ON f.to_user_id = u2.user_id
              WHERE f.to_user_id = ?";
      
      $params = [$_SESSION['user_id']];
      $types = 'i';
      
      if (isset($_GET['type']) && !empty($_GET['type'])) {
          $sql .= " AND f.type = ?";
          $params[] = $_GET['type'];
          $types .= 's';
      }
      
      if (isset($_GET['min_rating']) && is_numeric($_GET['min_rating']) && $_GET['min_rating'] > 0) {
          $sql .= " AND f.rating >= ?";
          $params[] = (int)$_GET['min_rating'];
          $types .= 'i';
      }
      
      $sql .= " ORDER BY f.feedback_id DESC"; 
      
      $stmt = $conn->prepare($sql);
      
      if (!empty($params)) {
          $stmt->bind_param($types, ...$params);
      }
      
      $stmt->execute();
      $result = $stmt->get_result();
      
      if ($result->num_rows > 0) {
          echo '<div class="table-container">';
          echo '<table class="feedback-table">';
          echo '<thead>
                  <tr>
                    <th>From User</th>
                    <th>To User</th>
                    <th>Type</th>
                    <th>Rating</th>
                    <th>Comment</th>
                  </tr>
                </thead>
                <tbody>';
          
          while ($row = $result->fetch_assoc()) {
              echo '<tr>';
              echo '<td>' . htmlspecialchars($row['from_username']) . '</td>';
              echo '<td>' . htmlspecialchars($row['to_username']) . '</td>';
              echo '<td>' . htmlspecialchars($row['type']) . '</td>';
              echo '<td><span class="rating-stars">' . str_repeat('★', $row['rating']) . '</span> (' . $row['rating'] . ')</td>';
              echo '<td>' . nl2br(htmlspecialchars($row['comment'])) . '</td>';
              echo '</tr>';
          }
          
          echo '</tbody></table></div>';
      } else {
          echo '<p class="no-records">No feedback records found.</p>';
      }
      
      $stmt->close();
      $conn->close();
      ?>
    </div>
  </div>
  
  <?php include 'footer.php'; ?>
  
  <script>
    function resetFilters() {
      // Reset the form
      document.getElementById('type').value = '';
      document.getElementById('min_rating').value = '0';
      
      // Redirect to the page without any GET parameters
      window.location.href = 'view_feedback.php';
    }
  </script>
</body>
</html>