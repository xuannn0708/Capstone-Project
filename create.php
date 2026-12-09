<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Database connection (adjust these values according to your database setup)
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_session'])) {
    $subject = trim($_POST['subject']);
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    $date = $_POST['startDate'];
    $time = $_POST['startTime'];
    $max_participants = (int)$_POST['maxParticipants'];
    $host_id = $_SESSION['user_id'];
    
    // Validation
    if (empty($subject) || empty($location) || empty($date) || empty($time) || $max_participants < 1) {
        $message = "Please fill in all required fields correctly.";
        $messageType = "error";
    } elseif (strlen($location) < 3) {
        $message = "Location must be at least 3 characters long.";
        $messageType = "error";
    } else {
        // Check if date is not in the past
        $session_datetime = $date . ' ' . $time;
        if (strtotime($session_datetime) <= time()) {
            $message = "Session date and time must be in the future.";
            $messageType = "error";
        } else {
            try {
                // Start transaction to ensure both operations succeed or fail together
                $pdo->beginTransaction();
                
                // Insert the session
                $stmt = $pdo->prepare("INSERT INTO sessions (subject, description, host_id, date, time, max_participants, location) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$subject, $description, $host_id, $date, $time, $max_participants, $location]);
                
                // Get the session ID of the newly created session
                $session_id = $pdo->lastInsertId();
                
                // Automatically add the host as the first participant
                $stmt = $pdo->prepare("INSERT INTO participants (user_id, session_id) VALUES (?, ?)");
                $stmt->execute([$host_id, $session_id]);
                
                // Commit the transaction
                $pdo->commit();
                
                $message = "Study session created successfully! You have been automatically enrolled as a participant.";
                $messageType = "success";
                
                // Clear form data after successful submission
                $_POST = array();
            } catch(PDOException $e) {
                // Rollback transaction on error
                $pdo->rollback();
                $message = "Error creating session: " . $e->getMessage();
                $messageType = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlueBook - Create Study Session</title>
    <link rel="stylesheet" href="css/styles.css"/>
</head>
<body>
    <?php include('header.php'); ?>
    
    <main class="main-content">
        <div class="content-container">
            <a href="user.php" class="back-button">← Back to Dashboard</a>
            
            <h1>Create Study Session</h1>
            
            <?php if (!empty($message)): ?>
                <div class="message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>
            
            <div class="form-container">
                <form method="POST" class="session-form">
                    <div class="form-group">
                        <label for="subject" class="form-label">Subject:</label>
                        <input type="text" id="subject" name="subject" required class="form-input" 
                               value="<?= isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : '' ?>"
                               placeholder="Enter subject name">
                    </div>
                    
                    <div class="form-group">
                        <label for="location" class="form-label">Location: *</label>
                        <input type="text" id="location" name="location" required class="form-input"
                               value="<?= isset($_POST['location']) ? htmlspecialchars($_POST['location']) : '' ?>"
                               placeholder="Enter location (e.g., Library, Room 101, Online)">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="startDate" class="form-label">Date:</label>
                            <input type="date" id="startDate" name="startDate" required class="form-input"
                                   value="<?= isset($_POST['startDate']) ? $_POST['startDate'] : '' ?>"
                                   min="<?= date('Y-m-d') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="startTime" class="form-label">Start Time:</label>
                            <input type="time" id="startTime" name="startTime" required class="form-input"
                                   value="<?= isset($_POST['startTime']) ? $_POST['startTime'] : '' ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="maxParticipants" class="form-label">Maximum Participants:</label>
                            <input type="number" id="maxParticipants" name="maxParticipants" min="1" max="50" required class="form-input"
                                   value="<?= isset($_POST['maxParticipants']) ? $_POST['maxParticipants'] : '5' ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description" class="form-label">Description (optional):</label>
                        <textarea id="description" name="description" class="form-textarea" rows="4"
                                  placeholder="Describe what you'll be studying, topics to cover, etc."><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '' ?></textarea>
                    </div>
                    
                    <div style="text-align: center;">
                        <button type="submit" name="create_session" class="btn">Create Session</button>
                        <a href="user.php" class="btn btn-warning">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </main>
    
    <?php include('footer.php'); ?>
    
    <script>
        // Set minimum date to today
        document.getElementById('startDate').min = new Date().toISOString().split('T')[0];
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const subject = document.getElementById('subject').value.trim();
            const location = document.getElementById('location').value.trim();
            const date = document.getElementById('startDate').value;
            const time = document.getElementById('startTime').value;
            const maxParticipants = document.getElementById('maxParticipants').value;
            
            if (!subject || !location || !date || !time) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return;
            }
            
            if (subject.length < 3) {
                e.preventDefault();
                alert('Subject must be at least 3 characters long.');
                return;
            }
            
            if (location.length < 3) {
                e.preventDefault();
                alert('Location must be at least 3 characters long.');
                return;
            }
            
            if (maxParticipants < 1 || maxParticipants > 50) {
                e.preventDefault();
                alert('Maximum participants must be between 1 and 50.');
                return;
            }
            
            // Check if date and time combination is in the future
            const sessionDateTime = new Date(date + ' ' + time);
            const now = new Date();
            
            if (sessionDateTime <= now) {
                e.preventDefault();
                alert('Session date and time must be in the future.');
                return;
            }
        });
    </script>
</body>
</html>