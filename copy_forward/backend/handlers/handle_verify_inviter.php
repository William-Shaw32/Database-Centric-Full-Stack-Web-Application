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
?>

<?php

# This is a backend php file for handling verification of inviter

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../db_config/db.php"; # Database connection
require_once "../helpers/query_functions.php"; # Query functions

# Receives POST data
$inviter_pseudonym = trim($_POST['inviter_pseudonym'] ?? '');

# Check if this is the first user (no members exist yet)
try {
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM members");
    $count_stmt->execute();
    $member_count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
} catch (PDOException $e) {
    # Table doesn't exist - treat as no members
    $member_count = 0;
}

if ($member_count == 0) {
    # First user - allow registration without inviter
    $_SESSION['inviter_member_id'] = null;
    $_SESSION['inviter_pseudonym'] = 'FIRST_USER';
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Extra null check
if ($inviter_pseudonym === '')
{
    $_SESSION['error_message'] = "Please enter an inviter's pseudonym";
    header("Location: ../../frontend/php_pages/invitation_page.php");
    exit;
}

# Check if inviter exists
$inviter = get_member_by_pseudonym($pdo, $inviter_pseudonym);

if ($inviter === false)
{
    $_SESSION['error_message'] = "No member found with that pseudonym. Please check with your inviter.";
    header("Location: ../../frontend/php_pages/invitation_page.php");
    exit;
}

# Store inviter info in session for the registration process
$_SESSION['inviter_member_id'] = $inviter['member_id'];
$_SESSION['inviter_pseudonym'] = $inviter['pseudonym'];

# Redirect to the full registration form
header("Location: ../../frontend/php_pages/create_account_page.php");
exit;
?>