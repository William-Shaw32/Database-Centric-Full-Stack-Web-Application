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

# This is a backend php file for handling verification of invite codes

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../db_config/db.php"; # Database connection
require_once "../helpers/query_functions.php"; # Query functions

# Receives POST data
$invite_code = strtoupper(trim($_POST['invite_code'] ?? ''));

# Check if this is the first user (special case)
$is_first_user = ($invite_code === 'FIRST_USER');

# Ensure invitation_codes table exists (but only if NOT first user)
if (!$is_first_user) {
    try {
        # First check if members table exists, if not, we can't create invitation_codes with foreign keys
        try {
            $pdo->query("SELECT 1 FROM members LIMIT 1");
        } catch (PDOException $e) {
            # Members table doesn't exist - need to create it first
            # This should not happen in normal flow, but handle it gracefully
            $_SESSION['error_message'] = "Database not initialized. Please use the account creation page first.";
            header("Location: ../../frontend/php_pages/invitation_page.php");
            exit;
        }
        
        # Now check if invitation_codes exists
        $pdo->query("SELECT 1 FROM invitation_codes LIMIT 1");
    } catch (PDOException $e) {
        # Create the invitation_codes table (members already exists)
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
            );
        ");
    }
}

# Check if this is the first user (no members exist yet)
$member_count = 0;
if (!$is_first_user) {
    # Only check member count if not explicitly FIRST_USER
    try {
        $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM members");
        $count_stmt->execute();
        $member_count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    } catch (PDOException $e) {
        # Table doesn't exist - treat as no members (this is fine for first user)
        $member_count = 0;
    }
}

if ($member_count == 0 || $is_first_user) {
    # First user - allow registration without invite code
    $_SESSION['inviter_member_id'] = null;
    $_SESSION['inviter_pseudonym'] = 'FIRST_USER';
    $_SESSION['invite_code'] = null;
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Validate invite code format
if ($invite_code === '' || strlen($invite_code) !== 8) {
    $_SESSION['error_message'] = "Please enter a valid 8-character invite code.";
    header("Location: ../../frontend/php_pages/invitation_page.php");
    exit;
}

# Check if invite code exists and is valid
$stmt = $pdo->prepare("
    SELECT ic.*, m.pseudonym AS inviter_pseudonym 
    FROM invitation_codes ic
    JOIN members m ON ic.created_by = m.member_id
    WHERE ic.code = ?
");
$stmt->execute([$invite_code]);
$code_info = $stmt->fetch(PDO::FETCH_ASSOC);

if ($code_info === false) {
    $_SESSION['error_message'] = "Invalid invite code. Please check and try again.";
    header("Location: ../../frontend/php_pages/invitation_page.php");
    exit;
}

# Check if code has already been used
if ($code_info['is_used']) {
    $_SESSION['error_message'] = "This invite code has already been used.";
    header("Location: ../../frontend/php_pages/invitation_page.php");
    exit;
}

# Check if code has expired
if (strtotime($code_info['expires_at']) < time()) {
    $_SESSION['error_message'] = "This invite code has expired. Please ask for a new one.";
    header("Location: ../../frontend/php_pages/invitation_page.php");
    exit;
}

# Store inviter info in session for the registration process
$_SESSION['inviter_member_id'] = $code_info['created_by'];
$_SESSION['inviter_pseudonym'] = $code_info['inviter_pseudonym'];
$_SESSION['invite_code'] = $invite_code;
$_SESSION['invite_code_id'] = $code_info['code_id'];

# Redirect to the full registration form
header("Location: ../../frontend/php_pages/create_account_page.php");
exit;
?>