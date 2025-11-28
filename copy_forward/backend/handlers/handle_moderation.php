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

# This is a backend php file for handling moderation actions

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../db_config/db.php"; # Database connection
require_once "../helpers/query_functions.php"; # Query functions

# Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    $_SESSION['error_message'] = "You must be logged in.";
    header("Location: ../../frontend/php_pages/login_page.php");
    exit;
}

$moderator_id = $_SESSION['member_id'];

# Check if user is moderator or administrator
if (!is_moderator($pdo, $moderator_id)) {
    $_SESSION['error_message'] = "Access denied. Only moderators can perform this action.";
    header("Location: ../../frontend/php_pages/home_page.php");
    exit;
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'approve_publication':
        $pub_id = $_POST['pub_id'] ?? null;
        
        if ($pub_id === null) {
            $_SESSION['error_message'] = "Invalid publication ID.";
            break;
        }
        
        $result = approve_publication($pdo, $pub_id, $moderator_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Publication approved successfully.";
        } else {
            $_SESSION['error_message'] = "Error approving publication.";
        }
        break;
        
    case 'reject_publication':
        $pub_id = $_POST['pub_id'] ?? null;
        $author_id = $_POST['author_id'] ?? null;
        $reason = trim($_POST['rejection_reason'] ?? '');
        
        if ($pub_id === null || $author_id === null || $reason === '') {
            $_SESSION['error_message'] = "Missing required information for rejection.";
            break;
        }
        
        # Reject the publication
        $result = reject_publication($pdo, $pub_id, $moderator_id, $reason);
        
        if ($result) {
            # Issue warning to the author
            issue_warning($pdo, $author_id, 'publication', $pub_id, $reason, $moderator_id);
            $_SESSION['success_message'] = "Publication rejected and author has been warned.";
        } else {
            $_SESSION['error_message'] = "Error rejecting publication.";
        }
        break;
        
    case 'approve_update':
        $update_id = $_POST['update_id'] ?? null;
        
        if ($update_id === null) {
            $_SESSION['error_message'] = "Invalid update ID.";
            break;
        }
        
        $result = approve_update($pdo, $update_id, $moderator_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Update approved and applied to publication.";
        } else {
            $_SESSION['error_message'] = "Error approving update.";
        }
        break;
        
    case 'reject_update':
        $update_id = $_POST['update_id'] ?? null;
        $author_id = $_POST['author_id'] ?? null;
        $reason = trim($_POST['rejection_reason'] ?? '');
        
        if ($update_id === null || $author_id === null || $reason === '') {
            $_SESSION['error_message'] = "Missing required information for rejection.";
            break;
        }
        
        # Reject the update
        $result = reject_update($pdo, $update_id, $moderator_id, $reason);
        
        if ($result) {
            # Issue warning to the author
            issue_warning($pdo, $author_id, 'update', $update_id, $reason, $moderator_id);
            $_SESSION['success_message'] = "Update rejected and author has been warned.";
        } else {
            $_SESSION['error_message'] = "Error rejecting update.";
        }
        break;
    
    case 'approve_charity':
        $suggestion_id = $_POST['suggestion_id'] ?? null;
        
        if ($suggestion_id === null) {
            $_SESSION['error_message'] = "Invalid suggestion ID.";
            break;
        }
        
        $result = approve_charity_suggestion($pdo, $suggestion_id, $moderator_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Charity suggestion approved and added to the list.";
        } else {
            $_SESSION['error_message'] = "Error approving charity suggestion.";
        }
        break;
    
    case 'reject_charity':
        $suggestion_id = $_POST['suggestion_id'] ?? null;
        
        if ($suggestion_id === null) {
            $_SESSION['error_message'] = "Invalid suggestion ID.";
            break;
        }
        
        $result = reject_charity_suggestion($pdo, $suggestion_id, $moderator_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Charity suggestion rejected.";
        } else {
            $_SESSION['error_message'] = "Error rejecting charity suggestion.";
        }
        break;
        
    default:
        $_SESSION['error_message'] = "Invalid action.";
        break;
}

header("Location: ../../frontend/php_pages/moderation_page.php");
exit;
?>