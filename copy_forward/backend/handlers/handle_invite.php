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

# This is a backend php file for handling invite code generation and management

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../db_config/db.php";
require_once "../helpers/query_functions.php";

# Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    $_SESSION['error_message'] = "You must be logged in to generate invite codes.";
    header("Location: ../../frontend/php_pages/login_page.php");
    exit;
}

$member_id = $_SESSION['member_id'];
$action = $_POST['action'] ?? '';

# Ensure invitation_codes table exists
try {
    $pdo->query("SELECT 1 FROM invitation_codes LIMIT 1");
} catch (PDOException $e) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS invitation_codes (
            code_id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(8) UNIQUE NOT NULL,
            created_by INT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME NOT NULL,
            used_by INT NULL,
            used_at DATETIME NULL,
            is_used BOOLEAN NOT NULL DEFAULT 0,
            FOREIGN KEY (created_by) REFERENCES members(member_id),
            FOREIGN KEY (used_by) REFERENCES members(member_id)
        )
    ");
}

/**
 * Generate a random 8-character alphanumeric code
 */
function generate_invite_code() {
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // Excluded confusing chars: I, O, 0, 1
    $code = '';
    for ($i = 0; $i < 8; $i++) {
        $code .= $characters[random_int(0, strlen($characters) - 1)];
    }
    return $code;
}

switch ($action) {
    case 'generate':
        $expires_days = intval($_POST['expires_days'] ?? 7);
        
        // Validate expiry days
        if ($expires_days < 1) $expires_days = 1;
        if ($expires_days > 30) $expires_days = 30;
        
        // Generate unique code
        $max_attempts = 10;
        $code = null;
        
        for ($i = 0; $i < $max_attempts; $i++) {
            $potential_code = generate_invite_code();
            
            // Check if code already exists
            $stmt = $pdo->prepare("SELECT 1 FROM invitation_codes WHERE code = ?");
            $stmt->execute([$potential_code]);
            
            if (!$stmt->fetch()) {
                $code = $potential_code;
                break;
            }
        }
        
        if ($code === null) {
            $_SESSION['error_message'] = "Error generating invite code. Please try again.";
            header("Location: ../../frontend/php_pages/invite_page.php");
            exit;
        }
        
        // Calculate expiry date
        $expires_at = date('Y-m-d H:i:s', strtotime("+{$expires_days} days"));
        
        // Insert the code
        $stmt = $pdo->prepare("INSERT INTO invitation_codes (code, created_by, expires_at) VALUES (?, ?, ?)");
        $result = $stmt->execute([$code, $member_id, $expires_at]);
        
        if ($result) {
            $_SESSION['success_message'] = "Invite code generated successfully!";
            $_SESSION['new_invite_code'] = $code;
        } else {
            $_SESSION['error_message'] = "Error generating invite code. Please try again.";
        }
        break;
        
    case 'revoke':
        $code_id = $_POST['code_id'] ?? null;
        
        if ($code_id === null) {
            $_SESSION['error_message'] = "Invalid code ID.";
            break;
        }
        
        // Verify the code belongs to this user and is not used
        $stmt = $pdo->prepare("SELECT * FROM invitation_codes WHERE code_id = ? AND created_by = ?");
        $stmt->execute([$code_id, $member_id]);
        $code_info = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$code_info) {
            $_SESSION['error_message'] = "Code not found or you don't have permission to revoke it.";
            break;
        }
        
        if ($code_info['is_used']) {
            $_SESSION['error_message'] = "Cannot revoke a code that has already been used.";
            break;
        }
        
        // Delete the code
        $stmt = $pdo->prepare("DELETE FROM invitation_codes WHERE code_id = ?");
        $result = $stmt->execute([$code_id]);
        
        if ($result) {
            $_SESSION['success_message'] = "Invite code revoked successfully.";
        } else {
            $_SESSION['error_message'] = "Error revoking invite code.";
        }
        break;
        
    default:
        $_SESSION['error_message'] = "Invalid action.";
        break;
}

header("Location: ../../frontend/php_pages/invite_page.php");
exit;
?>