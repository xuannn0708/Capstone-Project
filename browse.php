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

// Handle session joining
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['join_session'])) {
    $session_id = (int)$_POST['session_id'];
    $user_id = $_SESSION['user_id'];
    
    try {
        // Check if user is already a participant
        $stmt = $pdo->prepare("SELECT * FROM participants WHERE user_id = ? AND session_id = ?");
        $stmt->execute([$user_id, $session_id]);
        
        if ($stmt->rowCount() > 0) {
            $message = "You are already registered for this session.";
            $messageType = "error";
        } else {
            // Check if session is full
            $stmt = $pdo->prepare("
                SELECT s.max_participants, COUNT(p.participant_id) as current_participants 
                FROM sessions s 
                LEFT JOIN participants p ON s.session_id = p.session_id 
                WHERE s.session_id = ? 
                GROUP BY s.session_id
            ");
            $stmt->execute([$session_id]);
            $sessionInfo = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($sessionInfo['current_participants'] >= $sessionInfo['max_participants']) {
                $message = "This session is already full.";
                $messageType = "error";
            } else {
                // Join the session
                $stmt = $pdo->prepare("INSERT INTO participants (user_id, session_id) VALUES (?, ?)");
                $stmt->execute([$user_id, $session_id]);
                
                $message = "Successfully joined the study session!";
                $messageType = "success";
            }
        }
    } catch(PDOException $e) {
        $message = "Error joining session: " . $e->getMessage();
        $messageType = "error";
    }
}

// Get filter parameters
$searchSubject = isset($_GET['searchSubject']) ? trim($_GET['searchSubject']) : '';
$searchLocation = isset($_GET['searchLocation']) ? trim($_GET['searchLocation']) : '';
$searchDate = isset($_GET['searchDate']) ? $_GET['searchDate'] : '';
$searchSessionId = isset($_GET['searchSessionId']) ? trim($_GET['searchSessionId']) : '';

// Build query with filters
$whereConditions = ["s.date >= CURDATE()"]; // Only show future sessions
$params = [];

if (!empty($searchSubject)) {
    $whereConditions[] = "s.subject LIKE ?";
    $params[] = "%$searchSubject%";
}

if (!empty($searchLocation)) {
    $whereConditions[] = "s.location LIKE ?";
    $params[] = "%$searchLocation%";
}

if (!empty($searchDate)) {
    $whereConditions[] = "s.date = ?";
    $params[] = $searchDate;
}

if (!empty($searchSessionId)) {
    $whereConditions[] = "s.session_id = ?";
    $params[] = $searchSessionId;
}

$whereClause = implode(" AND ", $whereConditions);

// Get sessions with participant count and host info
$query = "
    SELECT s.*, u.username as host_name, 
           COUNT(p.participant_id) as current_participants,
           CASE WHEN user_participant.participant_id IS NOT NULL THEN 1 ELSE 0 END as is_joined
    FROM sessions s
    JOIN users u ON s.host_id = u.user_id
    LEFT JOIN participants p ON s.session_id = p.session_id
    LEFT JOIN participants user_participant ON s.session_id = user_participant.session_id AND user_participant.user_id = ?
    WHERE $whereClause
    GROUP BY s.session_id
    ORDER BY s.date ASC, s.time ASC
";

$params = array_merge([$_SESSION['user_id']], $params);
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlueBook - Browse Study Sessions</title>
    <link rel="stylesheet" href="css/styles.css"/>
</head>
<body>
    <?php include('header.php'); ?>
    
    <main class="main-content">
        <div class="content-container">
            <a href="user.php" class="back-button">← Back to Dashboard</a>
            
            <h1>Browse Study Sessions</h1>
            
            <?php if (!empty($message)): ?>
                <div class="message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>
            
            <div class="filter-bar">
                <form method="GET" class="filter-form">
                    <div class="filter-row">
                        <input type="text" name="searchSubject" placeholder="Search by subject..." 
                               class="form-input" value="<?= htmlspecialchars($searchSubject) ?>">
                        <input type="text" name="searchLocation" placeholder="Search by location..." 
                               class="form-input" value="<?= htmlspecialchars($searchLocation) ?>">
                        <input type="text" name="searchSessionId" placeholder="Search by Session ID..." 
                               class="form-input" value="<?= htmlspecialchars($searchSessionId) ?>">
                    </div>
                    <div class="filter-row">
                        <input type="date" name="searchDate" class="form-input" 
                               value="<?= htmlspecialchars($searchDate) ?>">
                        <button type="submit" class="btn">Apply Filters</button>
                        <a href="browse.php" class="btn btn-warning">Clear All</a>
                    </div>
                </form>
            </div>
            
            <div class="sessions-list">
                <?php if (empty($sessions)): ?>
                    <div class="no-sessions">
                        <?php if (!empty($searchSubject) || !empty($searchLocation) || !empty($searchDate) || !empty($searchSessionId)): ?>
                            No sessions found matching your search criteria.
                        <?php else: ?>
                            No study sessions available at the moment.
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($sessions as $session): ?>
                        <div class="session-card">
                            <div class="session-header">
                                <h3 class="session-title"><?= htmlspecialchars($session['subject']) ?></h3>
                                <span class="session-id">ID: <?= $session['session_id'] ?></span>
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
                                    <?php if ($session['is_joined']): ?>
                                        <span class="btn btn-joined">Already Joined</span>
                                    <?php elseif ($session['current_participants'] >= $session['max_participants']): ?>
                                        <span class="btn btn-full">Session Full</span>
                                    <?php else: ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="session_id" value="<?= $session['session_id'] ?>">
                                            <button type="submit" name="join_session" class="btn btn-join">Join Session</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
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