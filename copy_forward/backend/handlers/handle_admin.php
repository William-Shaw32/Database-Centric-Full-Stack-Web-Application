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

# This is a backend php file for handling administrator actions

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

$admin_id = $_SESSION['member_id'];

# Check if user is administrator
if (!is_administrator($pdo, $admin_id)) {
    $_SESSION['error_message'] = "Access denied. Only administrators can perform this action.";
    header("Location: ../../frontend/php_pages/home_page.php");
    exit;
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'change_role':
        $member_id = $_POST['member_id'] ?? null;
        $new_role = $_POST['new_role'] ?? null;
        
        if ($member_id === null || $new_role === null) {
            $_SESSION['error_message'] = "Missing required information.";
            break;
        }
        
        # Prevent changing own role
        if ($member_id == $admin_id) {
            $_SESSION['error_message'] = "You cannot change your own role.";
            break;
        }
        
        # Validate role (cannot assign administrator through this interface)
        $allowed_roles = ['member', 'author', 'moderator'];
        if (!in_array($new_role, $allowed_roles)) {
            $_SESSION['error_message'] = "Invalid role specified.";
            break;
        }
        
        # Check if target is an administrator (cannot demote administrators)
        if (is_administrator($pdo, $member_id)) {
            $_SESSION['error_message'] = "Cannot change the role of another administrator.";
            break;
        }
        
        # Check ORCID requirement for author role
        if ($new_role === 'author') {
            $member = get_member_by_id($pdo, $member_id);
            if (empty($member['orcid_id'])) {
                $_SESSION['error_message'] = "Cannot assign author role to a member without ORCID ID.";
                break;
            }
        }
        
        $result = update_member_role($pdo, $member_id, $new_role);
        
        if ($result) {
            $_SESSION['success_message'] = "Member role updated successfully.";
        } else {
            $_SESSION['error_message'] = "Error updating member role.";
        }
        break;
    
    case 'approve_charity':
        $suggestion_id = $_POST['suggestion_id'] ?? null;
        
        if ($suggestion_id === null) {
            $_SESSION['error_message'] = "Invalid suggestion ID.";
            break;
        }
        
        $result = approve_charity_suggestion($pdo, $suggestion_id, $admin_id);
        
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
        
        $result = reject_charity_suggestion($pdo, $suggestion_id, $admin_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Charity suggestion rejected.";
        } else {
            $_SESSION['error_message'] = "Error rejecting charity suggestion.";
        }
        break;
    
    case 'add_charity':
        $charity_name = trim($_POST['charity_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if ($charity_name === '' || $description === '') {
            $_SESSION['error_message'] = "Charity name and description are required.";
            break;
        }
        
        try {
            $stmt = $pdo->prepare("INSERT INTO charities (charity_name, description, is_approved, suggested_by) VALUES (?, ?, 1, NULL)");
            $result = $stmt->execute([$charity_name, $description]);
            
            if ($result) {
                $_SESSION['success_message'] = "Charity added successfully.";
            } else {
                $_SESSION['error_message'] = "Error adding charity.";
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error adding charity: " . $e->getMessage();
        }
        break;
        
    default:
        $_SESSION['error_message'] = "Invalid action.";
        break;
}

header("Location: ../../frontend/php_pages/admin_page.php");
exit;
?>