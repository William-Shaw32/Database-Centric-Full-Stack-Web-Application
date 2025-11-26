<?php
session_start();

include __DIR__ . '/../db_config/db.php'; # Database connection
require_once "../helpers/query_functions.php"; # Query functions

if (!isset($_SESSION["member_id"])) {
    header("Location: ../php_pages/login_page.php?error=not_logged_in");
    exit();
}

if (!isset($_SESSION["orcid_id"]) || empty($_SESSION["orcid_id"])) {
    $_SESSION['error_message'] = "Need ORCID to upload publication.";
}

$author_id = $_SESSION["member_id"];
$title = trim($_POST["title"]);
$topic = trim($_POST["topic"]);
$content = trim($_POST["content"]);

create_publication($pdo, $author_id, $title, $topic, $content);

# Sets success boolean flash
$_SESSION['success_message'] = "Publication uploaded successfully";
# Redirects back to frontend page
header("Location: ../../frontend/php_pages/pub_upload_page.php");
exit;
?>
