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

# This is a backend php file for handling profile updates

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

switch ($action) {
    case 'update_profile':
        $full_name = trim($_POST['full_name'] ?? '');
        $email_address = trim($_POST['email_address'] ?? '');
        $organization = trim($_POST['organization'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $recovery_email = trim($_POST['recovery_email'] ?? '');
        $orcid_id = trim($_POST['orcid_id'] ?? '');
        
        # Validate required fields
        if ($full_name === '' || $email_address === '' || $organization === '' || 
            $address === '' || $recovery_email === '') {
            $_SESSION['error_message'] = "All required fields must be filled.";
            header("Location: ../../frontend/php_pages/my_profile_page.php?tab=edit");
            exit;
        }
        
        # Check if email is already used by another member
        $stmt = $pdo->prepare("SELECT member_id FROM members WHERE email_address = ? AND member_id != ?");
        $stmt->execute([$email_address, $member_id]);
        if ($stmt->fetch()) {
            $_SESSION['error_message'] = "This email address is already in use by another member.";
            header("Location: ../../frontend/php_pages/my_profile_page.php?tab=edit");
            exit;
        }
        
        # Check if recovery email is already used by another member
        $stmt = $pdo->prepare("SELECT member_id FROM members WHERE recovery_email = ? AND member_id != ?");
        $stmt->execute([$recovery_email, $member_id]);
        if ($stmt->fetch()) {
            $_SESSION['error_message'] = "This recovery email is already in use by another member.";
            header("Location: ../../frontend/php_pages/my_profile_page.php?tab=edit");
            exit;
        }
        
        # Check if ORCID is already used by another member (if provided)
        if ($orcid_id !== '') {
            $stmt = $pdo->prepare("SELECT member_id FROM members WHERE orcid_id = ? AND member_id != ?");
            $stmt->execute([$orcid_id, $member_id]);
            if ($stmt->fetch()) {
                $_SESSION['error_message'] = "This ORCID ID is already in use by another member.";
                header("Location: ../../frontend/php_pages/my_profile_page.php?tab=edit");
                exit;
            }
        }
        
        # Update profile
        try {
            $stmt = $pdo->prepare("
                UPDATE members 
                SET full_name = ?, email_address = ?, organization = ?, 
                    address = ?, recovery_email = ?, orcid_id = ?
                WHERE member_id = ?
            ");
            $result = $stmt->execute([
                $full_name, 
                $email_address, 
                $organization, 
                $address, 
                $recovery_email, 
                $orcid_id ?: null,
                $member_id
            ]);
            
            if ($result) {
                $_SESSION['success_message'] = "Profile updated successfully.";
            } else {
                $_SESSION['error_message'] = "Error updating profile.";
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Database error: " . $e->getMessage();
        }
        
        header("Location: ../../frontend/php_pages/my_profile_page.php?tab=view");
        exit;
        
    case 'change_password':
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        # Validate inputs
        if ($current_password === '' || $new_password === '' || $confirm_password === '') {
            $_SESSION['error_message'] = "All password fields are required.";
            header("Location: ../../frontend/php_pages/my_profile_page.php?tab=password");
            exit;
        }
        
        if ($new_password !== $confirm_password) {
            $_SESSION['error_message'] = "New passwords do not match.";
            header("Location: ../../frontend/php_pages/my_profile_page.php?tab=password");
            exit;
        }
        
        # Validate password strength using the new function
        $password_validation = validate_password($new_password);
        if (!$password_validation['valid']) {
            $_SESSION['error_message'] = implode(' ', $password_validation['errors']);
            header("Location: ../../frontend/php_pages/my_profile_page.php?tab=password");
            exit;
        }
        
        # Get current password hash
        $member = get_member_by_id($pdo, $member_id);
        
        # Verify current password
        if (!password_verify($current_password, $member['password_hash'])) {
            $_SESSION['error_message'] = "Current password is incorrect.";
            header("Location: ../../frontend/php_pages/my_profile_page.php?tab=password");
            exit;
        }
        
        # Update password
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE members SET password_hash = ? WHERE member_id = ?");
        $result = $stmt->execute([$new_hash, $member_id]);
        
        if ($result) {
            $_SESSION['success_message'] = "Password changed successfully.";
        } else {
            $_SESSION['error_message'] = "Error changing password.";
        }
        
        header("Location: ../../frontend/php_pages/my_profile_page.php?tab=password");
        exit;
        
    case 'delete_account':
        # Get member info
        $member = get_member_by_id($pdo, $member_id);
        
        # Prevent administrator from deleting themselves if they're the only admin
        if ($member['role'] === 'administrator') {
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM members WHERE role = 'administrator'");
            $stmt->execute();
            $admin_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            if ($admin_count <= 1) {
                $_SESSION['error_message'] = "Cannot delete the only administrator account.";
                header("Location: ../../frontend/php_pages/my_profile_page.php?tab=security");
                exit;
            }
        }
        
        try {
            $pdo->beginTransaction();
            
            # Delete user's comments
            $stmt = $pdo->prepare("DELETE FROM comments WHERE member_id = ?");
            $stmt->execute([$member_id]);
            
            # Delete user's downloads
            $stmt = $pdo->prepare("DELETE FROM download_Rel WHERE member_id = ?");
            $stmt->execute([$member_id]);
            
            # Delete user's donations
            $stmt = $pdo->prepare("DELETE FROM donations WHERE member_id = ?");
            $stmt->execute([$member_id]);
            
            # Delete the member
            $stmt = $pdo->prepare("DELETE FROM members WHERE member_id = ?");
            $stmt->execute([$member_id]);
            
            $pdo->commit();
            
            # Clear session and redirect to login
            session_destroy();
            session_start();
            $_SESSION['success_message'] = "Your account has been deleted.";
            header("Location: ../../frontend/php_pages/login_page.php");
            exit;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error_message'] = "Error deleting account: " . $e->getMessage();
            header("Location: ../../frontend/php_pages/my_profile_page.php?tab=security");
            exit;
        }
        
    default:
        $_SESSION['error_message'] = "Invalid action.";
        header("Location: ../../frontend/php_pages/my_profile_page.php");
        exit;
}
?>