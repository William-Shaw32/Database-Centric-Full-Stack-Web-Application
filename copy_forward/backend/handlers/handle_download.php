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

# This is a backend php file for handling downloads
# Download limits: 
# - Non-contributors: 1 download per 7 days
# - Contributors (donated in past year): 1 download per day

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../db_config/db.php"; # Database connection
require_once "../helpers/query_functions.php"; # Query functions

# Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    $_SESSION['error_message'] = "You must be logged in to download publications.";
    header("Location: ../../frontend/php_pages/login_page.php");
    exit;
}

$member_id = $_SESSION['member_id'];
$pub_id = $_GET['pub_id'] ?? null;

# Validate publication ID
if ($pub_id === null) {
    $_SESSION['error_message'] = "No publication specified.";
    header("Location: ../../frontend/php_pages/home_page.php");
    exit;
}

# Get publication details
$publication = get_publication_by_id($pdo, $pub_id);

if (!$publication) {
    $_SESSION['error_message'] = "Publication not found.";
    header("Location: ../../frontend/php_pages/home_page.php");
    exit;
}

# Check if publication is approved
if ($publication['moderation_status'] !== 'approved') {
    $_SESSION['error_message'] = "This publication is not available for download.";
    header("Location: ../../frontend/php_pages/home_page.php");
    exit;
}

# Check if user has already downloaded this specific publication
if (has_member_downloaded($pdo, $member_id, $pub_id)) {
    $_SESSION['success_message'] = "You have already downloaded this publication. You can comment on it.";
    header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
    exit;
}

# Check download limits
$download_info = get_download_limit_info($pdo, $member_id);

if (!$download_info['can_download']) {
    if ($download_info['has_contributed']) {
        $_SESSION['error_message'] = "You have reached your daily download limit (1 per day for contributors). Please try again tomorrow.";
    } else {
        $_SESSION['error_message'] = "You have reached your weekly download limit (1 per 7 days). Make a donation to unlock daily downloads, or wait until next week.";
    }
    header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
    exit;
}

# Record the download
$result = record_download($pdo, $member_id, $pub_id);

if ($result) {
    $remaining = $download_info['remaining'] - 1;
    if ($download_info['has_contributed']) {
        $_SESSION['success_message'] = "Publication downloaded successfully! You can now leave comments. (Daily downloads remaining: " . max(0, $remaining) . ")";
    } else {
        $_SESSION['success_message'] = "Publication downloaded successfully! You can now leave comments. (Weekly download used. Make a donation to unlock daily downloads!)";
    }
} else {
    $_SESSION['error_message'] = "Error recording download. Please try again.";
}

# Redirect back to the publication page
header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
exit;
?>