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

# This is a backend php file for handling warning acknowledgments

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

$member_id = $_SESSION['member_id'];
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'acknowledge':
        $warning_id = $_POST['warning_id'] ?? null;
        
        if ($warning_id === null) {
            $_SESSION['error_message'] = "Invalid warning ID.";
            break;
        }
        
        $result = acknowledge_warning($pdo, $warning_id, $member_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Warning acknowledged.";
        } else {
            $_SESSION['error_message'] = "Error acknowledging warning.";
        }
        break;
        
    default:
        $_SESSION['error_message'] = "Invalid action.";
        break;
}

header("Location: ../../frontend/php_pages/warnings_page.php");
exit;
?>