<?php
session_start();

include __DIR__ . '/../db_config/db.php'; 

if (!isset($_SESSION["member_id"])) {
    header("Location: ../php_pages/login_page.php?error=not_logged_in");
    exit();
}

if (!isset($_SESSION["orcid_id"]) || empty($_SESSION["orcid_id"])) {
    $_SESSION['error_message'] = "Need ORCID to upload publication.";
}

$author_id = $_SESSION["member_id"];
$title = trim($_POST["title"]);
$content = trim($_POST["content"]);

$stmt = $pdo->prepare("INSERT INTO publications (author_id, title, content) VALUES (?, ?, ?)");
$success = $stmt->execute([$author_id, $title, $content]);

# Sets success boolean flash
$_SESSION['success_message'] = "Publication uploaded successfully";
# Redirects back to frontend page
header("Location: ../../frontend/php_pages/pub_upload_page.php");
exit;
?>
