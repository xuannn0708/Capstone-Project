<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10; // Reduced for better demonstration
$offset = ($page - 1) * $perPage;


$conn = new mysqli('localhost', 'root', '', 'bluebook_db');
if ($conn->connect_error) die('Connection failed: ' . $conn->connect_error);

$countResult = $conn->query("SELECT COUNT(*) as total FROM `log`");
$total = $countResult->fetch_assoc()['total'];
$pages = ceil($total / $perPage);

$sql = "SELECT l.log_id, u.username, l.login_time, l.logout_time 
        FROM `log` l
        JOIN users u ON l.user_id = u.user_id
        ORDER BY l.login_time DESC
        LIMIT $offset, $perPage";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Login Logs - BlueBook</title>
  <link rel="stylesheet" href="css/styles.css">
  <style>
    /* Layout Fixes */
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
      overflow-x: auto; /* For horizontal scrolling if needed */
    }
    
    /* Table Styling */
    .log-table {
      width: 100%;
      min-width: 800px; /* Minimum table width */
      border-collapse: separate;
      border-spacing: 0;
      margin: 20px 0;
    }
    
    .log-table th {
      background-color: #1e90ff;
      color: white;
      padding: 12px 15px;
      text-align: left;
      position: sticky;
      top: 120px; /* Matches body padding-top */
    }
    
    .log-table td {
      padding: 12px 15px;
      border-bottom: 1px solid #eaeaea;
      vertical-align: top;
    }
    
    .log-table tr:nth-child(even) {
      background-color: #f8fafc;
    }
    
    .log-table tr:hover {
      background-color: #f0f7ff;
    }
    
    /* Status Indicators */
    .status-badge {
      display: inline-block;
      padding: 4px 8px;
      border-radius: 12px;
      font-size: 0.85em;
      font-weight: 500;
    }
    
    .online {
      background-color: #e6f7ee;
      color: #28a745;
    }
    
    .offline {
      background-color: #f8f9fa;
      color: #6c757d;
    }
    
    /* Controls */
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
    
    .pagination {
      display: flex;
      justify-content: center;
      margin-top: 30px;
      gap: 5px;
    }
    
    .pagination a {
      padding: 8px 15px;
      background-color: white;
      border: 1px solid #dee2e6;
      color: #1e90ff;
      text-decoration: none;
      border-radius: 4px;
      transition: all 0.2s;
    }
    
    .pagination a.active {
      background-color: #1e90ff;
      color: white;
      border-color: #1e90ff;
    }
    
    .pagination a:hover:not(.active) {
      background-color: #f8f9fa;
    }
    
    /* Responsive Adjustments */
    @media (max-width: 992px) {
      body {
        padding-top: 100px;
      }
      
      .log-table th {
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
    }
  </style>
</head>
<body>
  <div class="main-container">
    <div class="content-box">
      <div class="page-header">
        <h1>User Login/Logout Logs</h1>
        <a href="admin.php" class="back-button">
          ← Back to Admin Panel
        </a>
      </div>
      
      <?php if ($result->num_rows > 0): ?>
        <div class="table-container">
          <table class="log-table">
            <thead>
              <tr>
                <th>Username</th>
                <th>Login Time</th>
                <th>Logout Time</th>
                <th>Status</th>
                <th>Duration</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                  <td><?= htmlspecialchars($row['username']) ?></td>
                  <td><?= date('Y-m-d H:i:s', strtotime($row['login_time'])) ?></td>
                  <td><?= $row['logout_time'] ? date('Y-m-d H:i:s', strtotime($row['logout_time'])) : 'Still logged in' ?></td>
                  <td>
                    <span class="status-badge <?= $row['logout_time'] === null ? 'online' : 'offline' ?>">
                      <?= $row['logout_time'] === null ? 'Online' : 'Offline' ?>
                    </span>
                  </td>
                  <td>
                    <?php if ($row['logout_time'] !== null): 
                      $login = new DateTime($row['login_time']);
                      $logout = new DateTime($row['logout_time']);
                      $interval = $login->diff($logout);
                      echo $interval->format('%h hours %i minutes %s seconds');
                    else:
                      echo 'Session active';
                    endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
        
        <?php if ($pages > 1): ?>
          <div class="pagination">
            <?php if ($page > 1): ?>
              <a href="?page=<?= $page - 1 ?>">Previous</a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $pages; $i++): ?>
              <a href="?page=<?= $i ?>" <?= $i == $page ? 'class="active"' : '' ?>>
                <?= $i ?>
              </a>
            <?php endfor; ?>
            
            <?php if ($page < $pages): ?>
              <a href="?page=<?= $page + 1 ?>">Next</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        
      <?php else: ?>
        <p class="no-records">No login/logout records found.</p>
      <?php endif; ?>
    </div>
  </div>
  
  <?php include 'footer.php'; ?>
  <?php $conn->close(); ?>
</body>
</html>