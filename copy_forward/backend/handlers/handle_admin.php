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

session_start(); 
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
$redirect = $_POST['redirect'] ?? '../../frontend/php_pages/admin_page.php';

switch ($action) {
    // ============================================
    // MEMBER MANAGEMENT
    // ============================================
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
    
    case 'create_member':
        $pseudonym = trim($_POST['pseudonym'] ?? '');
        $email_address = trim($_POST['email_address'] ?? '');
        $password = $_POST['password'] ?? '';
        $full_name = trim($_POST['full_name'] ?? '');
        $organization = trim($_POST['organization'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $recovery_email = trim($_POST['recovery_email'] ?? '');
        $orcid_id = trim($_POST['orcid_id'] ?? '');
        $role = $_POST['role'] ?? 'member';
        
        if ($pseudonym === '' || $email_address === '' || $password === '' || 
            $full_name === '' || $organization === '' || $address === '' || $recovery_email === '') {
            $_SESSION['error_message'] = "All required fields must be filled.";
            break;
        }
        
        # Check for duplicate email
        $existing = $pdo->prepare("SELECT 1 FROM members WHERE email_address = ?");
        $existing->execute([$email_address]);
        if ($existing->fetch()) {
            $_SESSION['error_message'] = "Email already in use.";
            break;
        }
        
        # Check for duplicate pseudonym
        $existing = $pdo->prepare("SELECT 1 FROM members WHERE pseudonym = ?");
        $existing->execute([$pseudonym]);
        if ($existing->fetch()) {
            $_SESSION['error_message'] = "Pseudonym already in use.";
            break;
        }
        
        if ($orcid_id === '') {
            $orcid_id = null;
        }
        
        $result = admin_create_member($pdo, $pseudonym, $email_address, $password, $full_name, 
                                      $organization, $address, $recovery_email, $orcid_id, $role);
        
        if ($result) {
            $_SESSION['success_message'] = "Member created successfully.";
        } else {
            $_SESSION['error_message'] = "Error creating member.";
        }
        break;
    
    case 'update_member':
        $member_id = $_POST['member_id'] ?? null;
        $pseudonym = trim($_POST['pseudonym'] ?? '');
        $email_address = trim($_POST['email_address'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $organization = trim($_POST['organization'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $orcid_id = trim($_POST['orcid_id'] ?? '');
        $role = $_POST['role'] ?? 'member';
        
        if ($member_id === null || $pseudonym === '' || $email_address === '' || 
            $full_name === '' || $organization === '' || $address === '') {
            $_SESSION['error_message'] = "All required fields must be filled.";
            break;
        }
        
        # Cannot edit own admin role
        if ($member_id == $admin_id && $role !== 'administrator') {
            $_SESSION['error_message'] = "You cannot change your own role.";
            break;
        }
        
        # Check for duplicate email (excluding current member)
        $existing = $pdo->prepare("SELECT 1 FROM members WHERE email_address = ? AND member_id != ?");
        $existing->execute([$email_address, $member_id]);
        if ($existing->fetch()) {
            $_SESSION['error_message'] = "Email already in use by another member.";
            break;
        }
        
        # Check for duplicate pseudonym (excluding current member)
        $existing = $pdo->prepare("SELECT 1 FROM members WHERE pseudonym = ? AND member_id != ?");
        $existing->execute([$pseudonym, $member_id]);
        if ($existing->fetch()) {
            $_SESSION['error_message'] = "Pseudonym already in use by another member.";
            break;
        }
        
        if ($orcid_id === '') {
            $orcid_id = null;
        }
        
        $result = admin_update_member($pdo, $member_id, $pseudonym, $email_address, $full_name, 
                                      $organization, $address, $orcid_id, $role);
        
        if ($result) {
            $_SESSION['success_message'] = "Member updated successfully.";
        } else {
            $_SESSION['error_message'] = "Error updating member.";
        }
        break;
    
    case 'delete_member':
        $member_id = $_POST['member_id'] ?? null;
        
        if ($member_id === null) {
            $_SESSION['error_message'] = "Invalid member ID.";
            break;
        }
        
        # Cannot delete self
        if ($member_id == $admin_id) {
            $_SESSION['error_message'] = "You cannot delete your own account.";
            break;
        }
        
        # Cannot delete other administrators
        if (is_administrator($pdo, $member_id)) {
            $_SESSION['error_message'] = "Cannot delete another administrator.";
            break;
        }
        
        $result = delete_member($pdo, $member_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Member deleted successfully.";
        } else {
            $_SESSION['error_message'] = "Error deleting member. The member may have associated data.";
        }
        break;
    
    // ============================================
    // COMMITTEE MANAGEMENT
    // ============================================
    case 'create_committee':
        $committee_name = trim($_POST['committee_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if ($committee_name === '' || $description === '') {
            $_SESSION['error_message'] = "Committee name and description are required.";
            break;
        }
        
        $result = create_committee($pdo, $committee_name, $description);
        
        if ($result) {
            $_SESSION['success_message'] = "Committee created successfully.";
        } else {
            $_SESSION['error_message'] = "Error creating committee. Name may already exist.";
        }
        break;
    
    case 'update_committee':
        $committee_id = $_POST['committee_id'] ?? null;
        $committee_name = trim($_POST['committee_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if ($committee_id === null || $committee_name === '' || $description === '') {
            $_SESSION['error_message'] = "All fields are required.";
            break;
        }
        
        $result = update_committee($pdo, $committee_id, $committee_name, $description);
        
        if ($result) {
            $_SESSION['success_message'] = "Committee updated successfully.";
        } else {
            $_SESSION['error_message'] = "Error updating committee.";
        }
        break;
    
    case 'delete_committee':
        $committee_id = $_POST['committee_id'] ?? null;
        
        if ($committee_id === null) {
            $_SESSION['error_message'] = "Invalid committee ID.";
            break;
        }
        
        # First remove all committee members
        $stmt = $pdo->prepare("DELETE FROM committee_members WHERE committee_id = ?");
        $stmt->execute([$committee_id]);
        
        $result = delete_committee($pdo, $committee_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Committee deleted successfully.";
        } else {
            $_SESSION['error_message'] = "Error deleting committee.";
        }
        break;
    
    case 'add_committee_member':
        $committee_id = $_POST['committee_id'] ?? null;
        $member_id = $_POST['member_id'] ?? null;
        
        if ($committee_id === null || $member_id === null) {
            $_SESSION['error_message'] = "Committee and member must be specified.";
            break;
        }
        
        $result = add_member_to_committee($pdo, $member_id, $committee_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Member added to committee successfully.";
        } else {
            $_SESSION['error_message'] = "Error adding member to committee. They may already be a member.";
        }
        $redirect = "../../frontend/php_pages/admin_page.php?tab=committees&committee_id=" . $committee_id;
        break;
    
    case 'remove_committee_member':
        $committee_id = $_POST['committee_id'] ?? null;
        $member_id = $_POST['member_id'] ?? null;
        
        if ($committee_id === null || $member_id === null) {
            $_SESSION['error_message'] = "Committee and member must be specified.";
            break;
        }
        
        $result = remove_member_from_committee($pdo, $member_id, $committee_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Member removed from committee successfully.";
        } else {
            $_SESSION['error_message'] = "Error removing member from committee.";
        }
        $redirect = "../../frontend/php_pages/admin_page.php?tab=committees&committee_id=" . $committee_id;
        break;
    
    // ============================================
    // CHARITY MANAGEMENT
    // ============================================
    case 'create_charity':
        $charity_name = trim($_POST['charity_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if ($charity_name === '' || $description === '') {
            $_SESSION['error_message'] = "Charity name and description are required.";
            break;
        }
        
        $result = create_charity($pdo, $charity_name, $description);
        
        if ($result) {
            $_SESSION['success_message'] = "Charity created successfully.";
        } else {
            $_SESSION['error_message'] = "Error creating charity. Name may already exist.";
        }
        break;
    
    case 'update_charity':
        $charity_id = $_POST['charity_id'] ?? null;
        $charity_name = trim($_POST['charity_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if ($charity_id === null || $charity_name === '' || $description === '') {
            $_SESSION['error_message'] = "All fields are required.";
            break;
        }
        
        $result = update_charity($pdo, $charity_id, $charity_name, $description);
        
        if ($result) {
            $_SESSION['success_message'] = "Charity updated successfully.";
        } else {
            $_SESSION['error_message'] = "Error updating charity.";
        }
        break;
    
    case 'delete_charity':
        $charity_id = $_POST['charity_id'] ?? null;
        
        if ($charity_id === null) {
            $_SESSION['error_message'] = "Invalid charity ID.";
            break;
        }
        
        $result = delete_charity($pdo, $charity_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Charity deleted successfully.";
        } else {
            $_SESSION['error_message'] = "Error deleting charity.";
        }
        break;
    
    // ============================================
    // PUBLICATION MANAGEMENT
    // ============================================
    case 'update_publication':
        $pub_id = $_POST['pub_id'] ?? null;
        $title = trim($_POST['title'] ?? '');
        $topic = trim($_POST['topic'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $moderation_status = $_POST['moderation_status'] ?? 'pending';
        
        if ($pub_id === null || $title === '' || $content === '') {
            $_SESSION['error_message'] = "Title and content are required.";
            break;
        }
        
        $result = admin_update_publication($pdo, $pub_id, $title, $topic, $content, $moderation_status);
        
        if ($result) {
            $_SESSION['success_message'] = "Publication updated successfully.";
        } else {
            $_SESSION['error_message'] = "Error updating publication.";
        }
        break;
    
    case 'delete_publication':
        $pub_id = $_POST['pub_id'] ?? null;
        
        if ($pub_id === null) {
            $_SESSION['error_message'] = "Invalid publication ID.";
            break;
        }
        
        $result = admin_delete_publication($pdo, $pub_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Publication deleted successfully.";
        } else {
            $_SESSION['error_message'] = "Error deleting publication.";
        }
        break;
        
    default:
        $_SESSION['error_message'] = "Invalid action.";
        break;
}

header("Location: " . $redirect);
exit;
?>