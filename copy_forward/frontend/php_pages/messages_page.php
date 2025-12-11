<?php
/*
Comp 353: Databases 
Section F 
Bipin C. Desai 
Final Project
Group 14 
William Shaw (40251876) 
William Picard (40190199) 
Jeremy Jauffred (40150046) 
*/

# This page allows users to view their private messages (inbox and sent)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../../backend/db_config/db.php";
require_once "../../backend/helpers/query_functions.php";

$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

# Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: login_page.php?error=not_logged_in");
    exit;
}

$member_id = $_SESSION['member_id'];

# Ensure private_messages table exists
try {
    $pdo->query("SELECT 1 FROM private_messages LIMIT 1");
} catch (PDOException $e) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS private_messages (
            message_id INT AUTO_INCREMENT PRIMARY KEY,
            sender_id INT NOT NULL,
            recipient_id INT NOT NULL,
            subject VARCHAR(255) NOT NULL,
            message_text TEXT NOT NULL,
            related_pub_id INT NULL,
            related_comment_id INT NULL,
            is_read BOOLEAN NOT NULL DEFAULT 0,
            sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            read_at DATETIME NULL,
            FOREIGN KEY (sender_id) REFERENCES members(member_id),
            FOREIGN KEY (recipient_id) REFERENCES members(member_id),
            FOREIGN KEY (related_pub_id) REFERENCES publications(pub_id),
            FOREIGN KEY (related_comment_id) REFERENCES comments(comment_id)
        )
    ");
}

# Get current tab
$tab = $_GET['tab'] ?? 'inbox';

# Get message ID if viewing a specific message
$view_message_id = $_GET['message_id'] ?? null;

# Get inbox messages (received)
$inbox_messages = [];
$stmt = $pdo->prepare("
    SELECT pm.*, m.pseudonym AS sender_name, p.title AS pub_title
    FROM private_messages pm
    JOIN members m ON pm.sender_id = m.member_id
    LEFT JOIN publications p ON pm.related_pub_id = p.pub_id
    WHERE pm.recipient_id = ?
    ORDER BY pm.sent_at DESC
");
$stmt->execute([$member_id]);
$inbox_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

# Get sent messages
$sent_messages = [];
$stmt = $pdo->prepare("
    SELECT pm.*, m.pseudonym AS recipient_name, p.title AS pub_title
    FROM private_messages pm
    JOIN members m ON pm.recipient_id = m.member_id
    LEFT JOIN publications p ON pm.related_pub_id = p.pub_id
    WHERE pm.sender_id = ?
    ORDER BY pm.sent_at DESC
");
$stmt->execute([$member_id]);
$sent_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

# Count unread messages
$unread_count = 0;
foreach ($inbox_messages as $msg) {
    if (!$msg['is_read']) $unread_count++;
}

# If viewing a specific message, get its details
$current_message = null;
if ($view_message_id) {
    $stmt = $pdo->prepare("
        SELECT pm.*, 
               sender.pseudonym AS sender_name,
               recipient.pseudonym AS recipient_name,
               p.title AS pub_title,
               c.comment_text AS related_comment_text
        FROM private_messages pm
        JOIN members sender ON pm.sender_id = sender.member_id
        JOIN members recipient ON pm.recipient_id = recipient.member_id
        LEFT JOIN publications p ON pm.related_pub_id = p.pub_id
        LEFT JOIN comments c ON pm.related_comment_id = c.comment_id
        WHERE pm.message_id = ? AND (pm.sender_id = ? OR pm.recipient_id = ?)
    ");
    $stmt->execute([$view_message_id, $member_id, $member_id]);
    $current_message = $stmt->fetch(PDO::FETCH_ASSOC);
    
    # Mark as read if recipient is viewing
    if ($current_message && $current_message['recipient_id'] == $member_id && !$current_message['is_read']) {
        $stmt = $pdo->prepare("UPDATE private_messages SET is_read = 1, read_at = NOW() WHERE message_id = ?");
        $stmt->execute([$view_message_id]);
        $current_message['is_read'] = 1;
        $unread_count--;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Messages - CopyForward</title>
    <meta charset="UTF-8">
    <style>
        a {
            color: #007bff;
            text-decoration: none;
            margin-right: 20px;
        }
        a:hover {
            text-decoration: underline;
        }
        body { font-family: Arial, sans-serif; margin: 20px; max-width: 1000px; }
        
        .tabs { display: flex; border-bottom: 2px solid #ddd; margin-bottom: 20px; }
        .tab { padding: 10px 20px; cursor: pointer; border: 1px solid #ddd; border-bottom: none; 
               margin-right: 5px; background-color: #f5f5f5; text-decoration: none; color: #333; }
        .tab:hover { background-color: #e0e0e0; }
        .tab.active { background-color: white; border-bottom: 2px solid white; margin-bottom: -2px; font-weight: bold; }
        .tab .badge { background-color: #f44336; color: white; padding: 2px 8px; border-radius: 10px; 
                      font-size: 12px; margin-left: 5px; }
        
        .message-list { border: 1px solid #ddd; border-radius: 5px; }
        .message-item { padding: 15px; border-bottom: 1px solid #eee; display: flex; 
                        align-items: center; text-decoration: none; color: inherit; }
        .message-item:hover { background-color: #f5f5f5; }
        .message-item:last-child { border-bottom: none; }
        .message-item.unread { background-color: #e3f2fd; font-weight: bold; }
        .message-item.unread:hover { background-color: #bbdefb; }
        
        .message-avatar { width: 40px; height: 40px; background-color: #2196F3; color: white; 
                         border-radius: 50%; display: flex; align-items: center; justify-content: center;
                         font-weight: bold; margin-right: 15px; flex-shrink: 0; }
        .message-content { flex-grow: 1; min-width: 0; }
        .message-subject { font-size: 16px; margin-bottom: 3px; white-space: nowrap; 
                          overflow: hidden; text-overflow: ellipsis; }
        .message-preview { font-size: 13px; color: #666; white-space: nowrap; 
                          overflow: hidden; text-overflow: ellipsis; font-weight: normal; }
        .message-meta { font-size: 12px; color: #999; text-align: right; flex-shrink: 0; margin-left: 15px; }
        
        .message-view { background-color: #f9f9f9; padding: 20px; border-radius: 5px; margin-bottom: 20px; }
        .message-header { border-bottom: 1px solid #ddd; padding-bottom: 15px; margin-bottom: 15px; }
        .message-header h2 { margin: 0 0 10px 0; }
        .message-body { line-height: 1.6; white-space: pre-wrap; }
        
        .related-info { background-color: #fff3cd; border: 1px solid #ffc107; padding: 10px; 
                        border-radius: 5px; margin-bottom: 15px; }
        
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; 
               text-decoration: none; display: inline-block; margin-right: 5px; }
        .btn-primary { background-color: #2196F3; color: white; }
        .btn-primary:hover { background-color: #1976D2; }
        .btn-danger { background-color: #f44336; color: white; }
        .btn-danger:hover { background-color: #d32f2f; }
        .btn-secondary { background-color: #9e9e9e; color: white; }
        .btn-secondary:hover { background-color: #757575; }
        
        .empty-state { text-align: center; padding: 40px; color: #666; }
        .empty-state h3 { margin-bottom: 10px; }
        
        .success-msg { color: green; background-color: #e8f5e9; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .error-msg { color: red; background-color: #ffebee; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        
        .reply-form { background-color: #f5f5f5; padding: 15px; border-radius: 5px; margin-top: 20px; }
        .reply-form textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; 
                               min-height: 100px; margin-bottom: 10px; }
    </style>
</head>

<body>
<a href="home_page.php">← Return to Home</a>
<h1>📬 Messages</h1>

<?php if ($success_message): ?>
<div class="success-msg"><?php echo htmlspecialchars($success_message); ?></div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="error-msg"><?php echo htmlspecialchars($error_message); ?></div>
<?php endif; ?>

<!-- Tabs -->
<div class="tabs">
    <a href="?tab=inbox" class="tab <?php echo $tab === 'inbox' && !$view_message_id ? 'active' : ''; ?>">
        Inbox
        <?php if ($unread_count > 0): ?>
            <span class="badge"><?php echo $unread_count; ?></span>
        <?php endif; ?>
    </a>
    <a href="?tab=sent" class="tab <?php echo $tab === 'sent' ? 'active' : ''; ?>">Sent</a>
</div>

<?php if ($view_message_id && $current_message): ?>
<!-- ============================================ -->
<!-- VIEW SINGLE MESSAGE -->
<!-- ============================================ -->

<p><a href="?tab=<?php echo $current_message['sender_id'] == $member_id ? 'sent' : 'inbox'; ?>">&larr; Back to messages</a></p>

<div class="message-view">
    <div class="message-header">
        <h2><?php echo htmlspecialchars($current_message['subject']); ?></h2>
        <p>
            <strong>From:</strong> <?php echo htmlspecialchars($current_message['sender_name']); ?><br>
            <strong>To:</strong> <?php echo htmlspecialchars($current_message['recipient_name']); ?><br>
            <strong>Date:</strong> <?php echo htmlspecialchars(date('F j, Y g:i A', strtotime($current_message['sent_at']))); ?>
            <?php if ($current_message['is_read'] && $current_message['read_at']): ?>
                <br><small style="color: #666;">Read: <?php echo htmlspecialchars(date('F j, Y g:i A', strtotime($current_message['read_at']))); ?></small>
            <?php endif; ?>
        </p>
    </div>
    
    <?php if ($current_message['related_pub_id']): ?>
    <div class="related-info">
        <strong>Related to publication:</strong> 
        <a href="view_pub_page.php?pub_id=<?php echo $current_message['related_pub_id']; ?>">
            <?php echo htmlspecialchars($current_message['pub_title']); ?>
        </a>
        <?php if ($current_message['related_comment_text']): ?>
            <br><strong>Regarding comment:</strong> 
            <em>"<?php echo htmlspecialchars(substr($current_message['related_comment_text'], 0, 100)); ?>..."</em>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <div class="message-body">
<?php echo htmlspecialchars($current_message['message_text']); ?>
    </div>
</div>

<!-- Reply Form (only if you're the recipient) -->
<?php if ($current_message['recipient_id'] == $member_id): ?>
<div class="reply-form">
    <h3>Reply</h3>
    <form method="POST" action="../../backend/handlers/handle_message.php">
        <input type="hidden" name="action" value="send">
        <input type="hidden" name="recipient_id" value="<?php echo $current_message['sender_id']; ?>">
        <input type="hidden" name="subject" value="Re: <?php echo htmlspecialchars($current_message['subject']); ?>">
        <input type="hidden" name="related_pub_id" value="<?php echo $current_message['related_pub_id'] ?? ''; ?>">
        <textarea name="message_text" required placeholder="Write your reply..."></textarea>
        <button type="submit" class="btn btn-primary">Send Reply</button>
    </form>
</div>
<?php endif; ?>

<!-- Delete Button -->
<form method="POST" action="../../backend/handlers/handle_message.php" style="margin-top: 15px;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="message_id" value="<?php echo $current_message['message_id']; ?>">
    <button type="submit" class="btn btn-danger" onclick="return confirm('Delete this message?');">Delete Message</button>
</form>

<?php elseif ($tab === 'inbox'): ?>
<!-- ============================================ -->
<!-- INBOX -->
<!-- ============================================ -->

<?php if (empty($inbox_messages)): ?>
<div class="empty-state">
    <h3>📭 Your inbox is empty</h3>
    <p>You haven't received any messages yet.</p>
</div>
<?php else: ?>
<div class="message-list">
    <?php foreach ($inbox_messages as $msg): ?>
    <a href="?message_id=<?php echo $msg['message_id']; ?>" class="message-item <?php echo !$msg['is_read'] ? 'unread' : ''; ?>">
        <div class="message-avatar"><?php echo strtoupper(substr($msg['sender_name'], 0, 1)); ?></div>
        <div class="message-content">
            <div class="message-subject">
                <?php if (!$msg['is_read']): ?>●<?php endif; ?>
                <?php echo htmlspecialchars($msg['subject']); ?>
            </div>
            <div class="message-preview">
                From: <?php echo htmlspecialchars($msg['sender_name']); ?>
                <?php if ($msg['pub_title']): ?>
                    — Re: <?php echo htmlspecialchars($msg['pub_title']); ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="message-meta">
            <?php echo htmlspecialchars(date('M j', strtotime($msg['sent_at']))); ?><br>
            <small><?php echo htmlspecialchars(date('g:i A', strtotime($msg['sent_at']))); ?></small>
        </div>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php elseif ($tab === 'sent'): ?>
<!-- ============================================ -->
<!-- SENT -->
<!-- ============================================ -->

<?php if (empty($sent_messages)): ?>
<div class="empty-state">
    <h3>📤 No sent messages</h3>
    <p>You haven't sent any messages yet.</p>
</div>
<?php else: ?>
<div class="message-list">
    <?php foreach ($sent_messages as $msg): ?>
    <a href="?message_id=<?php echo $msg['message_id']; ?>" class="message-item">
        <div class="message-avatar"><?php echo strtoupper(substr($msg['recipient_name'], 0, 1)); ?></div>
        <div class="message-content">
            <div class="message-subject"><?php echo htmlspecialchars($msg['subject']); ?></div>
            <div class="message-preview">
                To: <?php echo htmlspecialchars($msg['recipient_name']); ?>
                <?php if ($msg['pub_title']): ?>
                    — Re: <?php echo htmlspecialchars($msg['pub_title']); ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="message-meta">
            <?php echo htmlspecialchars(date('M j', strtotime($msg['sent_at']))); ?><br>
            <small>
                <?php if ($msg['is_read']): ?>
                    ✓ Read
                <?php else: ?>
                    Unread
                <?php endif; ?>
            </small>
        </div>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php endif; ?>

</body>
</html>