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

# This is a backend php file for handling comments

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../db_config/db.php"; # Database connection
require_once "../helpers/query_functions.php"; # Query functions

# Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    $_SESSION['error_message'] = "You must be logged in to comment.";
    header("Location: ../../frontend/php_pages/login_page.php");
    exit;
}

$member_id = $_SESSION['member_id'];
$pub_id = $_POST['pub_id'] ?? null;
$comment_text = trim($_POST['comment_text'] ?? '');
$action = $_POST['action'] ?? '';
$parent_comment_id = $_POST['parent_comment_id'] ?? null;

# Validate required fields
if ($pub_id === null || $comment_text === '') {
    $_SESSION['error_message'] = "Missing required information.";
    header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
    exit;
}

# Get publication to check author
$publication = get_publication_by_id($pdo, $pub_id);
if (!$publication) {
    $_SESSION['error_message'] = "Publication not found.";
    header("Location: ../../frontend/php_pages/home_page.php");
    exit;
}

if ($action === 'add_comment') {
    # Regular user comment - must have downloaded the publication
    if (!has_member_downloaded($pdo, $member_id, $pub_id)) {
        $_SESSION['error_message'] = "You must download the publication before commenting.";
        header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
        exit;
    }
    
    # Cannot be the author
    if ($member_id == $publication['author_id']) {
        $_SESSION['error_message'] = "Authors cannot comment on their own publications. Use the response feature instead.";
        header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
        exit;
    }
    
    # Create the comment
    $result = create_comment($pdo, $pub_id, $member_id, $comment_text, 0, null);
    
    if ($result) {
        $_SESSION['success_message'] = "Comment added successfully.";
    } else {
        $_SESSION['error_message'] = "Error adding comment. Please try again.";
    }
    
} elseif ($action === 'author_response') {
    # Author response - must be the publication author
    if ($member_id != $publication['author_id']) {
        $_SESSION['error_message'] = "Only the author can respond to comments.";
        header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
        exit;
    }
    
    # Validate parent comment exists
    if ($parent_comment_id === null) {
        $_SESSION['error_message'] = "Invalid comment reference.";
        header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
        exit;
    }
    
    $parent_comment = get_comment_by_id($pdo, $parent_comment_id);
    if (!$parent_comment || $parent_comment['pub_id'] != $pub_id) {
        $_SESSION['error_message'] = "Invalid comment reference.";
        header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
        exit;
    }
    
    # Create the author response
    $result = create_comment($pdo, $pub_id, $member_id, $comment_text, 1, $parent_comment_id);
    
    if ($result) {
        $_SESSION['success_message'] = "Response added successfully.";
    } else {
        $_SESSION['error_message'] = "Error adding response. Please try again.";
    }
    
} else {
    $_SESSION['error_message'] = "Invalid action.";
}

header("Location: ../../frontend/php_pages/view_pub_page.php?pub_id=" . $pub_id);
exit;
?>