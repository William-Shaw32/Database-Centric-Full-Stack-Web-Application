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

# This is a backend php file for handling private messages

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../db_config/db.php";
require_once "../helpers/query_functions.php";

# Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    $_SESSION['error_message'] = "You must be logged in.";
    header("Location: ../../frontend/php_pages/login_page.php");
    exit;
}

$member_id = $_SESSION['member_id'];
$action = $_POST['action'] ?? '';

# Helper function to handle redirects
function redirect_with_path($redirect_to, $default = "../../frontend/php_pages/messages_page.php") {
    if ($redirect_to) {
        // Handle relative redirect - if it doesn't start with http or /, prepend frontend path
        if (strpos($redirect_to, 'http') !== 0 && strpos($redirect_to, '/') !== 0 && strpos($redirect_to, '..') !== 0) {
            $redirect_to = "../../frontend/php_pages/" . $redirect_to;
        }
        header("Location: " . $redirect_to);
    } else {
        header("Location: " . $default);
    }
    exit;
}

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

switch ($action) {
    case 'send':
        $recipient_id = $_POST['recipient_id'] ?? null;
        $subject = trim($_POST['subject'] ?? '');
        $message_text = trim($_POST['message_text'] ?? '');
        $related_pub_id = $_POST['related_pub_id'] ?? null;
        $related_comment_id = $_POST['related_comment_id'] ?? null;
        $redirect_to = $_POST['redirect_to'] ?? null;
        
        # Validate required fields
        if ($recipient_id === null || $subject === '' || $message_text === '') {
            $_SESSION['error_message'] = "Recipient, subject, and message are required.";
            redirect_with_path($redirect_to);
        }
        
        # Cannot send message to yourself
        if ($recipient_id == $member_id) {
            $_SESSION['error_message'] = "You cannot send a message to yourself.";
            redirect_with_path($redirect_to);
        }
        
        # Verify recipient exists
        $stmt = $pdo->prepare("SELECT member_id FROM members WHERE member_id = ?");
        $stmt->execute([$recipient_id]);
        if (!$stmt->fetch()) {
            $_SESSION['error_message'] = "Recipient not found.";
            redirect_with_path($redirect_to);
        }
        
        # Clean up related IDs (empty string to null)
        if ($related_pub_id === '' || $related_pub_id === '0') $related_pub_id = null;
        if ($related_comment_id === '' || $related_comment_id === '0') $related_comment_id = null;
        
        # Send the message
        try {
            $stmt = $pdo->prepare("
                INSERT INTO private_messages (sender_id, recipient_id, subject, message_text, related_pub_id, related_comment_id)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $result = $stmt->execute([$member_id, $recipient_id, $subject, $message_text, $related_pub_id, $related_comment_id]);
            
            if ($result) {
                $_SESSION['success_message'] = "Message sent successfully.";
            } else {
                $_SESSION['error_message'] = "Error sending message.";
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error sending message: " . $e->getMessage();
        }
        
        redirect_with_path($redirect_to, "../../frontend/php_pages/messages_page.php?tab=sent");
        
    case 'delete':
        $message_id = $_POST['message_id'] ?? null;
        
        if ($message_id === null) {
            $_SESSION['error_message'] = "Invalid message ID.";
            header("Location: ../../frontend/php_pages/messages_page.php");
            exit;
        }
        
        # Verify the message belongs to this user (sender or recipient)
        $stmt = $pdo->prepare("SELECT * FROM private_messages WHERE message_id = ? AND (sender_id = ? OR recipient_id = ?)");
        $stmt->execute([$message_id, $member_id, $member_id]);
        $message = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$message) {
            $_SESSION['error_message'] = "Message not found or you don't have permission to delete it.";
            header("Location: ../../frontend/php_pages/messages_page.php");
            exit;
        }
        
        # Delete the message
        $stmt = $pdo->prepare("DELETE FROM private_messages WHERE message_id = ?");
        $result = $stmt->execute([$message_id]);
        
        if ($result) {
            $_SESSION['success_message'] = "Message deleted.";
        } else {
            $_SESSION['error_message'] = "Error deleting message.";
        }
        
        header("Location: ../../frontend/php_pages/messages_page.php");
        exit;
        
    case 'mark_read':
        $message_id = $_POST['message_id'] ?? null;
        
        if ($message_id) {
            $stmt = $pdo->prepare("UPDATE private_messages SET is_read = 1, read_at = NOW() WHERE message_id = ? AND recipient_id = ?");
            $stmt->execute([$message_id, $member_id]);
        }
        
        header("Location: ../../frontend/php_pages/messages_page.php");
        exit;
        
    case 'mark_all_read':
        $stmt = $pdo->prepare("UPDATE private_messages SET is_read = 1, read_at = NOW() WHERE recipient_id = ? AND is_read = 0");
        $stmt->execute([$member_id]);
        
        $_SESSION['success_message'] = "All messages marked as read.";
        header("Location: ../../frontend/php_pages/messages_page.php");
        exit;
        
    default:
        $_SESSION['error_message'] = "Invalid action.";
        header("Location: ../../frontend/php_pages/messages_page.php");
        exit;
}
?>