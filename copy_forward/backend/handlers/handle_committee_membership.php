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

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../db_config/db.php";
require_once "../helpers/query_functions.php";
require_once "../helpers/committee_functions.php";

# Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: ../../frontend/php_pages/login_page.php");
    exit;
}

$member_id = $_SESSION['member_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    
    // ==========================================
    // MEMBER ACTIONS
    // ==========================================
    
    case 'request_join':
        $committee_id = $_POST['committee_id'] ?? null;
        
        if ($committee_id === null) {
            $_SESSION['error_message'] = "Committee ID is required.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        $result = request_join_committee($pdo, $committee_id, $member_id);
        
        if ($result['success']) {
            $_SESSION['success_message'] = $result['message'] ?? "Your request to join the committee has been submitted for approval.";
        } else {
            $_SESSION['error_message'] = $result['error'] ?? "Failed to submit join request.";
        }
        
        header("Location: ../../frontend/php_pages/committees_page.php");
        exit;
    
    case 'cancel_request':
        $committee_id = $_POST['committee_id'] ?? null;
        
        if ($committee_id === null) {
            $_SESSION['error_message'] = "Committee ID is required.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        $result = cancel_committee_request($pdo, $committee_id, $member_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Join request cancelled.";
        } else {
            $_SESSION['error_message'] = "Failed to cancel request.";
        }
        
        header("Location: ../../frontend/php_pages/committees_page.php");
        exit;
    
    case 'leave':
        $committee_id = $_POST['committee_id'] ?? null;
        
        if ($committee_id === null) {
            $_SESSION['error_message'] = "Committee ID is required.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        $result = leave_committee($pdo, $committee_id, $member_id);
        
        if ($result) {
            $_SESSION['success_message'] = "You have left the committee.";
        } else {
            $_SESSION['error_message'] = "Failed to leave committee.";
        }
        
        header("Location: ../../frontend/php_pages/committees_page.php");
        exit;
    
    // ==========================================
    // ADMIN/MODERATOR ACTIONS
    // ==========================================
    
    case 'approve_membership':
        # Check if user is admin or moderator
        if (!is_moderator($pdo, $member_id) && !is_administrator($pdo, $member_id)) {
            $_SESSION['error_message'] = "You don't have permission to approve memberships.";
            header("Location: ../../frontend/php_pages/home_page.php");
            exit;
        }
        
        $membership_id = $_POST['membership_id'] ?? null;
        
        if ($membership_id === null) {
            $_SESSION['error_message'] = "Membership ID is required.";
            header("Location: ../../frontend/php_pages/moderation_page.php");
            exit;
        }
        
        $result = approve_committee_membership($pdo, $membership_id, $member_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Committee membership approved.";
        } else {
            $_SESSION['error_message'] = "Failed to approve membership.";
        }
        
        header("Location: " . ($_POST['redirect'] ?? "../../frontend/php_pages/moderation_page.php"));
        exit;
    
    case 'reject_membership':
        # Check if user is admin or moderator
        if (!is_moderator($pdo, $member_id) && !is_administrator($pdo, $member_id)) {
            $_SESSION['error_message'] = "You don't have permission to reject memberships.";
            header("Location: ../../frontend/php_pages/home_page.php");
            exit;
        }
        
        $membership_id = $_POST['membership_id'] ?? null;
        
        if ($membership_id === null) {
            $_SESSION['error_message'] = "Membership ID is required.";
            header("Location: ../../frontend/php_pages/moderation_page.php");
            exit;
        }
        
        $result = reject_committee_membership($pdo, $membership_id, $member_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Committee membership request rejected.";
        } else {
            $_SESSION['error_message'] = "Failed to reject membership.";
        }
        
        header("Location: " . ($_POST['redirect'] ?? "../../frontend/php_pages/moderation_page.php"));
        exit;
    
    case 'admin_add_member':
        # Check if user is admin
        if (!is_administrator($pdo, $member_id)) {
            $_SESSION['error_message'] = "Only administrators can directly add members.";
            header("Location: ../../frontend/php_pages/home_page.php");
            exit;
        }
        
        $committee_id = $_POST['committee_id'] ?? null;
        $target_member_id = $_POST['member_id'] ?? null;
        
        if ($committee_id === null || $target_member_id === null) {
            $_SESSION['error_message'] = "Committee ID and Member ID are required.";
            header("Location: ../../frontend/php_pages/admin_page.php?tab=committees");
            exit;
        }
        
        $result = admin_add_to_committee($pdo, $target_member_id, $committee_id, $member_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Member added to committee.";
        } else {
            $_SESSION['error_message'] = "Failed to add member to committee.";
        }
        
        header("Location: ../../frontend/php_pages/admin_page.php?tab=committees&committee_id=" . $committee_id);
        exit;
    
    case 'admin_remove_member':
        # Check if user is admin
        if (!is_administrator($pdo, $member_id)) {
            $_SESSION['error_message'] = "Only administrators can remove members.";
            header("Location: ../../frontend/php_pages/home_page.php");
            exit;
        }
        
        $committee_id = $_POST['committee_id'] ?? null;
        $target_member_id = $_POST['member_id'] ?? null;
        
        if ($committee_id === null || $target_member_id === null) {
            $_SESSION['error_message'] = "Committee ID and Member ID are required.";
            header("Location: ../../frontend/php_pages/admin_page.php?tab=committees");
            exit;
        }
        
        $result = admin_remove_from_committee($pdo, $target_member_id, $committee_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Member removed from committee.";
        } else {
            $_SESSION['error_message'] = "Failed to remove member from committee.";
        }
        
        header("Location: ../../frontend/php_pages/admin_page.php?tab=committees&committee_id=" . $committee_id);
        exit;
    
    default:
        $_SESSION['error_message'] = "Invalid action.";
        header("Location: ../../frontend/php_pages/committees_page.php");
        exit;
}
?>