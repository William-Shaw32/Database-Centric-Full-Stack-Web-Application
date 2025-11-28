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

# This is a backend php file for handling publication edits
# Updates are now submitted for moderation before being applied

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../db_config/db.php"; # Database connection
require_once "../helpers/query_functions.php"; # Query functions

# Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: ../../frontend/php_pages/login_page.php");
    exit;
}

$member_id = $_SESSION['member_id'];
$pub_id = $_POST['pub_id'] ?? null;
$title = trim($_POST['title'] ?? '');
$topic = trim($_POST['topic'] ?? '');
$content = trim($_POST['content'] ?? '');
$update_reason = trim($_POST['update_reason'] ?? '');

# Validate required fields
if ($pub_id === null || $title === '' || $content === '') {
    $_SESSION['error_message'] = "Title and content are required.";
    header("Location: ../../frontend/php_pages/edit_pub_page.php?pub_id=" . $pub_id);
    exit;
}

# Get publication to verify ownership
$publication = get_publication_by_id($pdo, $pub_id);
if (!$publication) {
    $_SESSION['error_message'] = "Publication not found.";
    header("Location: ../../frontend/php_pages/home_page.php");
    exit;
}

# Check if current user is the author
if ($member_id != $publication['author_id']) {
    $_SESSION['error_message'] = "You can only edit your own publications.";
    header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
    exit;
}

# Check if publication is approved (only approved publications can be updated)
if ($publication['moderation_status'] !== 'approved') {
    $_SESSION['error_message'] = "You can only edit approved publications. Please wait for your publication to be approved first.";
    header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
    exit;
}

# Submit update for moderation instead of direct edit
$result = create_publication_update($pdo, $pub_id, $member_id, $title, $topic, $content, $update_reason);

if ($result) {
    $_SESSION['success_message'] = "Your update has been submitted for moderation. It will be reviewed by a moderator before being applied.";
    header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
} else {
    $_SESSION['error_message'] = "Error submitting update. Please try again.";
    header("Location: ../../frontend/php_pages/edit_pub_page.php?pub_id=" . $pub_id);
}
exit;
?>