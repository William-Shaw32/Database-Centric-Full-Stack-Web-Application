<?php
session_start();

include __DIR__ . '/../db_config/db.php'; 

if (!isset($_SESSION["member_id"])) {
    header("Location: ../php_pages/login_page.php?error=not_logged_in");
    exit();
}

if(!isset($_SESSION["orcid_id"]) || empty($_SESSION["orcid_id"])) {
    die("Need ORCID to upload publication.");
}

$author_id = $_SESSION["author_id"];
$title = trim($_POST["title"]);
$content = trim($_POST["content"]);

$stmt = $mysqli->prepare("INSERT INTO publications (author_id, title, content) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $author_id, $title, $content);


 if ($stmt->execute()) {
        echo "W.";
} else {
        echo "L.";
    }

$stmt->close();
$mysqli->close();
?>