<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$host = "localhost";
$username = "root";
$password = "";
$database = "bluebook_db";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$message = "";
$messageType = "";

// Handle session actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    
    if (isset($_POST['leave_session'])) {
        $session_id = (int)$_POST['session_id'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM participants WHERE user_id = ? AND session_id = ?");
            $stmt->execute([$user_id, $session_id]);
            
            if ($stmt->rowCount() > 0) {
                $message = "Successfully left the session.";
                $messageType = "success";
            } else {
                $message = "You are not registered for this session.";
                $messageType = "error";
            }
        } catch(PDOException $e) {
            $message = "Error leaving session: " . $e->getMessage();
            $messageType = "error";
        }
    }
    
    if (isset($_POST['delete_session'])) {
        $session_id = (int)$_POST['session_id'];
        
        try {
            // Check if user is the host of this session
            $stmt = $pdo->prepare("SELECT host_id FROM sessions WHERE session_id = ?");
            $stmt->execute([$session_id]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($session && $session['host_id'] == $user_id) {
                // Delete all participants first
                $stmt = $pdo->prepare("DELETE FROM participants WHERE session_id = ?");
                $stmt->execute([$session_id]);
                
                // Delete the session
                $stmt = $pdo->prepare("DELETE FROM sessions WHERE session_id = ?");
                $stmt->execute([$session_id]);
                
                $message = "Session deleted successfully.";
                $messageType = "success";
            } else {
                $message = "You can only delete sessions you created.";
                $messageType = "error";
            }
        } catch(PDOException $e) {
            $message = "Error deleting session: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

// Get joined sessions (sessions where user is a participant but not the host)
$stmt = $pdo->prepare("
    SELECT s.*, u.username as host_name,
           (SELECT COUNT(*) FROM participants WHERE session_id = s.session_id) as current_participants
    FROM sessions s
    JOIN users u ON s.host_id = u.user_id
    JOIN participants part ON s.session_id = part.session_id
    WHERE part.user_id = ? AND s.host_id != ?
    ORDER BY s.date ASC, s.time ASC
");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$joined_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get created sessions (sessions where user is the host)
$stmt = $pdo->prepare("
    SELECT s.*, u.username as host_name,
           (SELECT COUNT(*) FROM participants WHERE session_id = s.session_id) as current_participants
    FROM sessions s
    JOIN users u ON s.host_id = u.user_id
    WHERE s.host_id = ?
    ORDER BY s.date ASC, s.time ASC
");
$stmt->execute([$_SESSION['user_id']]);
$created_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to determine session status
function getSessionStatus($session_date, $session_time) {
    $session_datetime = strtotime($session_date . ' ' . $session_time);
    $current_datetime = time();
    
    if ($session_datetime < $current_datetime) {
        return 'past';
    } elseif (date('Y-m-d', $session_datetime) === date('Y-m-d', $current_datetime)) {
        return 'today';
    } else {
        return 'upcoming';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlueBook - My Sessions</title>
    <link rel="stylesheet" href="css/styles.css"/>
</head>
<body>
    <?php include('header.php'); ?>
    
    <main class="main-content">
        <div class="content-container">
            <a href="user.php" class="back-button">← Back to Dashboard</a>
            
            <h1>My Sessions</h1>
            
            <?php if (!empty($message)): ?>
                <div class="message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>
            
            <div class="tabs">
                <button class="tab active" onclick="showTab('joined')">Joined Sessions (<?= count($joined_sessions) ?>)</button>
                <button class="tab" onclick="showTab('created')">Created Sessions (<?= count($created_sessions) ?>)</button>
            </div>
            
            <!-- Joined Sessions Tab -->
            <div id="joined-tab" class="tab-content active">
                <div class="sessions-list">
                    <?php if (empty($joined_sessions)): ?>
                        <div class="no-sessions">
                            You haven't joined any study sessions yet.
                            <br><a href="browse.php" class="btn" style="margin-top: 15px;">Browse Sessions</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($joined_sessions as $session): ?>
                            <div class="session-card">
                                <div class="session-header">
                                    <h3 class="session-title"><?= htmlspecialchars($session['subject']) ?></h3>
                                    <div style="display: flex; gap: 10px; align-items: center;">
                                        <span class="session-id">ID: <?= $session['session_id'] ?></span>
                                        <span class="account-status status-<?= getSessionStatus($session['date'], $session['time']) ?>">
                                            <?= ucfirst(getSessionStatus($session['date'], $session['time'])) ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="session-details">
                                    <div class="detail-item">
                                        <span class="detail-label">Host:</span>
                                        <span class="detail-value"><?= htmlspecialchars($session['host_name']) ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Location:</span>
                                        <span class="detail-value"><?= htmlspecialchars($session['location']) ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Date:</span>
                                        <span class="detail-value"><?= date('M j, Y', strtotime($session['date'])) ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Time:</span>
                                        <span class="detail-value"><?= date('g:i A', strtotime($session['time'])) ?></span>
                                    </div>
                                </div>
                                
                                <?php if (!empty($session['description'])): ?>
                                    <div class="session-description">
                                        <?= htmlspecialchars($session['description']) ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="session-footer">
                                    <button class="participants-info btn participants-btn-white" type="button" onclick="showParticipantsModal(<?= $session['session_id'] ?>)">
                                        <?= $session['current_participants'] ?>/<?= $session['max_participants'] ?> participants
                                    </button>
                                    
                                    <div class="session-actions">
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to leave this session?')">
                                            <input type="hidden" name="session_id" value="<?= $session['session_id'] ?>">
                                            <button type="submit" name="leave_session" class="btn btn-danger">Leave Session</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Created Sessions Tab -->
            <div id="created-tab" class="tab-content">
                <div class="sessions-list">
                    <?php if (empty($created_sessions)): ?>
                        <div class="no-sessions">
                            You haven't created any study sessions yet.
                            <br><a href="create.php" class="btn" style="margin-top: 15px;">Create Session</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($created_sessions as $session): ?>
                            <div class="session-card">
                                <div class="session-header">
                                    <h3 class="session-title"><?= htmlspecialchars($session['subject']) ?></h3>
                                    <div style="display: flex; gap: 10px; align-items: center;">
                                        <span class="session-id">ID: <?= $session['session_id'] ?></span>
                                        <span class="account-status status-<?= getSessionStatus($session['date'], $session['time']) ?>">
                                            <?= ucfirst(getSessionStatus($session['date'], $session['time'])) ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="session-details">
                                    <div class="detail-item">
                                        <span class="detail-label">Location:</span>
                                        <span class="detail-value"><?= htmlspecialchars($session['location']) ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Date:</span>
                                        <span class="detail-value"><?= date('M j, Y', strtotime($session['date'])) ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Time:</span>
                                        <span class="detail-value"><?= date('g:i A', strtotime($session['time'])) ?></span>
                                    </div>
                                </div>
                                
                                <?php if (!empty($session['description'])): ?>
                                    <div class="session-description">
                                        <?= htmlspecialchars($session['description']) ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="session-footer">
                                    <button class="participants-info btn participants-btn-white" type="button" onclick="showParticipantsModal(<?= $session['session_id'] ?>)">
                                        <?= $session['current_participants'] ?>/<?= $session['max_participants'] ?> participants
                                    </button>
                                    
                                    <div class="session-actions">
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this session? This action cannot be undone.')">
                                            <input type="hidden" name="session_id" value="<?= $session['session_id'] ?>">
                                            <button type="submit" name="delete_session" class="btn btn-danger">Delete Session</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Modal for showing participants -->
    <div id="participants-modal" class="modal" style="display:none;">
        <div class="modal-content participants-modal-content">
            <button class="close-modal-btn" onclick="closeParticipantsModal()" aria-label="Close">&times;</button>
            <h2 class="modal-title">Session Participants</h2>
            <div id="participants-list"></div>
        </div>
    </div>
    
    <style>
    .participants-modal-content {
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 4px 24px rgba(0,0,0,0.18);
        max-width: 500px;
        margin: 60px auto;
        padding: 32px 24px 24px 24px;
        position: relative;
        animation: fadeIn 0.3s;
    }
    .close-modal-btn {
        position: absolute;
        top: 18px;
        right: 18px;
        background: none;
        border: none;
        font-size: 2rem;
        color: var(--primary-color);
        cursor: pointer;
        transition: color 0.2s;
    }
    .close-modal-btn:hover {
        color: var(--danger-color);
    }
    .modal-title {
        text-align: center;
        color: var(--primary-color);
        margin-bottom: 20px;
        font-size: 1.5rem;
        font-weight: bold;
    }
    #participants-list table {
        width: 100%;
        border-collapse: collapse;
        background: #f9f9f9;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    }
    #participants-list th, #participants-list td {
        padding: 12px 10px;
        text-align: left;
    }
    #participants-list th {
        background: var(--primary-color);
        color: #fff;
        font-weight: 600;
        border-bottom: 2px solid #e0e0e0;
    }
    #participants-list tr:nth-child(even) {
        background: #f1f5fa;
    }
    #participants-list tr:hover {
        background: #e9ecef;
    }
    @media (max-width: 600px) {
        .participants-modal-content {
            max-width: 95vw;
            padding: 16px 6px 16px 6px;
        }
        #participants-list th, #participants-list td {
            padding: 8px 4px;
            font-size: 0.95rem;
        }
    }
    .participants-btn-white {
        color: #fff !important;
    }
    </style>
    
    <script>
    function showTab(tabName) {
        // Hide all tab contents
        const tabContents = document.querySelectorAll('.tab-content');
        tabContents.forEach(content => content.classList.remove('active'));
        
        // Remove active class from all tabs
        const tabs = document.querySelectorAll('.tab');
        tabs.forEach(tab => tab.classList.remove('active'));
        
        // Show selected tab content
        document.getElementById(tabName + '-tab').classList.add('active');
        
        // Add active class to clicked tab
        event.target.classList.add('active');
    }

    function showParticipantsModal(sessionId) {
        fetch('get_participants.php?session_id=' + sessionId)
            .then(response => response.json())
            .then(data => {
                let html = '';
                if (data.length === 0) {
                    html = '<p style="text-align:center;color:var(--text-light);margin:24px 0;">No participants yet.</p>';
                } else {
                    html = '<table>';
                    html += '<tr><th>Username</th><th>Email</th><th>Joined At</th></tr>';
                    html += data.map(p => `<tr><td>${p.username}</td><td>${p.email}</td><td>${p.joined_at}</td></tr>`).join('');
                    html += '</table>';
                }
                document.getElementById('participants-list').innerHTML = html;
                document.getElementById('participants-modal').style.display = 'block';
            });
    }

    function closeParticipantsModal() {
        document.getElementById('participants-modal').style.display = 'none';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        var modal = document.getElementById('participants-modal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
    </script>
    
    <?php include('footer.php'); ?>
</body>
</html>
