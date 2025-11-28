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

# This is a backend php file for handling donations
# Donations are credited to a publication with allocations to:
# - Children's charity (minimum 60%)
# - CFP (for continued existence)
# - Author of the publication

session_start(); 
require_once "../db_config/db.php"; # Database connection
require_once "../helpers/query_functions.php"; # Query functions

# Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    $_SESSION['error_message'] = "You must be logged in to make a donation.";
    header("Location: ../../frontend/php_pages/login_page.php");
    exit;
}

$member_id = $_SESSION['member_id'];
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'donate':
        $pub_id = $_POST['pub_id'] ?? null;
        $amount = floatval($_POST['amount'] ?? 0);
        $charity_id = $_POST['charity_id'] ?? null;
        $charity_percent = floatval($_POST['charity_percent'] ?? 60);
        $cfp_percent = floatval($_POST['cfp_percent'] ?? 20);
        $author_percent = floatval($_POST['author_percent'] ?? 20);
        
        # Validate publication
        if ($pub_id === null) {
            $_SESSION['error_message'] = "No publication specified.";
            header("Location: ../../frontend/php_pages/home_page.php");
            exit;
        }
        
        $publication = get_publication_by_id($pdo, $pub_id);
        if (!$publication || $publication['moderation_status'] !== 'approved') {
            $_SESSION['error_message'] = "Publication not found or not available.";
            header("Location: ../../frontend/php_pages/home_page.php");
            exit;
        }
        
        # Validate amount
        if ($amount <= 0) {
            $_SESSION['error_message'] = "Please enter a valid donation amount.";
            header("Location: ../../frontend/php_pages/donate_page.php?pub_id=" . $pub_id);
            exit;
        }
        
        # Validate charity selection
        if ($charity_id === null || $charity_id === '') {
            $_SESSION['error_message'] = "Please select a children's charity.";
            header("Location: ../../frontend/php_pages/donate_page.php?pub_id=" . $pub_id);
            exit;
        }
        
        # Validate charity percent (minimum 60%)
        if ($charity_percent < 60) {
            $_SESSION['error_message'] = "The minimum allocation to children's charity is 60%.";
            header("Location: ../../frontend/php_pages/donate_page.php?pub_id=" . $pub_id);
            exit;
        }
        
        # Validate total percentages
        $total_percent = $charity_percent + $cfp_percent + $author_percent;
        if (abs($total_percent - 100) > 0.01) {
            $_SESSION['error_message'] = "Allocation percentages must sum to 100%. Current total: " . $total_percent . "%";
            header("Location: ../../frontend/php_pages/donate_page.php?pub_id=" . $pub_id);
            exit;
        }
        
        # Validate no negative percentages
        if ($cfp_percent < 0 || $author_percent < 0) {
            $_SESSION['error_message'] = "Percentages cannot be negative.";
            header("Location: ../../frontend/php_pages/donate_page.php?pub_id=" . $pub_id);
            exit;
        }
        
        # Process donation
        $result = create_donation($pdo, $member_id, $pub_id, $amount, $charity_id, $charity_percent, $cfp_percent, $author_percent);
        
        if ($result['success']) {
            $charity_amount = round($amount * ($charity_percent / 100), 2);
            $cfp_amount = round($amount * ($cfp_percent / 100), 2);
            $author_amount = round($amount * ($author_percent / 100), 2);
            
            $_SESSION['success_message'] = "Thank you for your donation of $" . number_format($amount, 2) . "! " .
                "Allocation: $" . number_format($charity_amount, 2) . " to charity, " .
                "$" . number_format($cfp_amount, 2) . " to CFP, " .
                "$" . number_format($author_amount, 2) . " to the author. " .
                "You now have daily download privileges for the next year!";
            header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
        } else {
            $_SESSION['error_message'] = "Error processing donation: " . ($result['error'] ?? 'Unknown error');
            header("Location: ../../frontend/php_pages/donate_page.php?pub_id=" . $pub_id);
        }
        exit;
        
    case 'suggest_charity':
        $charity_name = trim($_POST['charity_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $pub_id = $_POST['pub_id'] ?? null;
        
        if ($charity_name === '' || $description === '') {
            $_SESSION['error_message'] = "Charity name and description are required.";
            header("Location: ../../frontend/php_pages/donate_page.php" . ($pub_id ? "?pub_id=" . $pub_id : ""));
            exit;
        }
        
        $result = suggest_charity($pdo, $charity_name, $description, $member_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Thank you for suggesting a charity! It will be reviewed by an administrator.";
        } else {
            $_SESSION['error_message'] = "Error submitting charity suggestion. Please try again.";
        }
        
        header("Location: ../../frontend/php_pages/donate_page.php" . ($pub_id ? "?pub_id=" . $pub_id : ""));
        exit;
        
    default:
        $_SESSION['error_message'] = "Invalid action.";
        header("Location: ../../frontend/php_pages/home_page.php");
        exit;
}
?>