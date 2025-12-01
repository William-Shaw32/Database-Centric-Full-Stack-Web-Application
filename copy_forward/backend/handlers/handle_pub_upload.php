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

include __DIR__ . '/../db_config/db.php'; # Database connection
require_once "../helpers/query_functions.php"; # Query functions

# Include committee functions to check for blacklisted authors
if (file_exists("../helpers/committee_functions.php")) {
    require_once "../helpers/committee_functions.php";
}

if (!isset($_SESSION["member_id"])) {
    header("Location: ../../frontend/php_pages/login_page.php?error=not_logged_in");
    exit();
}

# Check if user has ORCID (required to post, regardless of role)
if (!isset($_SESSION["orcid_id"]) || empty($_SESSION["orcid_id"])) {
    $_SESSION['error_message'] = "Need ORCID to upload publication.";
    header("Location: ../../frontend/php_pages/pub_upload_page.php");
    exit();
}

# Check if author is blacklisted for plagiarism (3+ offenses)
if (function_exists('is_author_blacklisted') && is_author_blacklisted($pdo, $_SESSION['member_id'])) {
    $_SESSION['error_message'] = "You are blacklisted for repeated plagiarism and cannot upload new publications.";
    header("Location: ../../frontend/php_pages/pub_upload_page.php");
    exit();
}

$author_id = $_SESSION["member_id"];
$title = trim($_POST["title"]);
$topic = trim($_POST["topic"]);
$content = trim($_POST["content"]);

# Create publication (will be in 'pending' status)
$result = create_publication($pdo, $author_id, $title, $topic, $content);

if ($result) {
    $_SESSION['success_message'] = "Publication submitted successfully! It will be reviewed by a moderator before being published.";
    header("Location: ../../frontend/php_pages/pub_upload_page.php");
} else {
    $_SESSION['error_message'] = "Error uploading publication. Please try again.";
    header("Location: ../../frontend/php_pages/pub_upload_page.php");
}
exit;
?>