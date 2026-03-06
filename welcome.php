<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

$currentUser = $_SESSION['username'];
$users = json_decode(file_get_contents('users.json'), true);
$messagesFile = 'messages.json';

// Initialize messages file if not exists
if (!file_exists($messagesFile)) {
    file_put_contents($messagesFile, json_encode([]));
}

// Handle sending a message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['receiver'], $_POST['message'])) {
    $receiver = $_POST['receiver'];
    $messageText = trim($_POST['message']);
    if ($messageText !== '') {
        $messages = json_decode(file_get_contents($messagesFile), true);
        $messages[] = [
            'sender' => $currentUser,
            'receiver' => $receiver,
            'message' => $messageText,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        file_put_contents($messagesFile, json_encode($messages, JSON_PRETTY_PRINT));
    }
    // Redirect to avoid form resubmission
    header('Location: welcome.php');
    exit;
}

// Get all messages for current user (as receiver)
$allMessages = json_decode(file_get_contents($messagesFile), true);
// Get messages where current user is sender OR receiver
$myMessages = array_filter($allMessages, function($msg) use ($currentUser) {
    return $msg['sender'] === $currentUser || $msg['receiver'] === $currentUser;
});

// Sort by timestamp descending
usort($myMessages, function($a, $b) {
    return strtotime($b['timestamp']) - strtotime($a['timestamp']);
});

// Get list of other users
$otherUsers = array_filter($users, function($user) use ($currentUser) {
    return $user['username'] !== $currentUser;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welcome</title>
    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }
        body {
            background: #f0f2f5; margin: 0; padding: 20px;
            display: flex; justify-content: center;
        }
        .container {
            max-width: 800px; width: 100%;
        }
        .header {
            background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header h1 { margin: 0; font-size: 24px; }
        .logout { background: #dc3545; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none; }
        .logout:hover { background: #c82333; }
        .content { display: flex; gap: 20px; flex-wrap: wrap; }
        .users-panel, .messages-panel {
            background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            flex: 1 1 300px;
        }
        h2 { margin-top: 0; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        .user-list { list-style: none; padding: 0; }
        .user-list li {
            padding: 10px; border-bottom: 1px solid #eee; display: flex; align-items: center;
            justify-content: space-between;
        }
        .send-form { display: flex; flex-direction: column; gap: 10px; margin-top: 15px; }
        select, textarea, button {
            padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;
        }
        textarea { resize: vertical; min-height: 60px; }
        button {
            background: #667eea; color: white; border: none; cursor: pointer; font-weight: bold;
        }
        button:hover { background: #5a67d8; }
        .message {
            background: #f9f9f9; padding: 10px; border-radius: 4px; margin-bottom: 10px;
            border-left: 4px solid #667eea;
        }
        .message small { color: #666; display: block; margin-top: 5px; }
        .no-messages { color: #999; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Welcome, <?= htmlspecialchars($currentUser) ?>!</h1>
            <a href="logout.php" class="logout">Logout</a>
        </div>

        <div class="content">
            <!-- Left panel: Users and message form -->
            <div class="users-panel">
                <h2>Other Users</h2>
                <?php if (empty($otherUsers)): ?>
                    <p>No other users found.</p>
                <?php else: ?>
                    <ul class="user-list">
                        <?php foreach ($otherUsers as $user): ?>
                            <li>
                                <?= htmlspecialchars($user['username']) ?>
                                <button onclick="document.getElementById('receiver').value='<?= $user['username'] ?>'; document.getElementById('message').focus();">Send</button>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <form method="post" class="send-form">
                        <select name="receiver" id="receiver" required>
                            <option value="">Select user</option>
                            <?php foreach ($otherUsers as $user): ?>
                                <option value="<?= $user['username'] ?>"><?= $user['username'] ?></option>
                            <?php endforeach; ?>
                        </select>
                        <textarea name="message" id="message" placeholder="Type your message..." required></textarea>
                        <button type="submit">Send Message</button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Right panel: Inbox -->
            <div class="messages-panel">
                <h2>Inbox</h2>
                <?php if (empty($myMessages)): ?>
                    <p class="no-messages">No messages yet.</p>
                <?php else: ?>
                    <?php foreach ($myMessages as $msg): ?>
                        <div class="message">
                            <strong><?= htmlspecialchars($msg['sender']) ?>:</strong>
                            <p><?= nl2br(htmlspecialchars($msg['message'])) ?></p>
                            <small><?= $msg['timestamp'] ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Simple script to set receiver when clicking "Send" button next to a user
        document.querySelectorAll('.user-list button').forEach(btn => {
            btn.addEventListener('click', function() {
                const username = this.parentElement.firstChild.textContent.trim();
                document.getElementById('receiver').value = username;
            });
        });
    </script>
</body>
</html>
