<?php
session_start();



if (!isset($_SESSION["member_id"])) {
    header("Location: login_page.php?error=not_logged_in");
    exit();
}


if(!isset($_SESSION["orcid_id"]) || empty($_SESSION["orcid_id"])) {
    die("Need ORCID to upload publication.");
}


?>

<!DOCTYPE html>
<head>
    <title>Upload Publication</title>
    <meta charset="UTF-8">
</head>
<body>
    <h1>Upload Publication</h1><br><br>
    <form action="../handlers/handle_pub_upload.php" method="post">
        <label for="title">Title:</label><br>
        <input type="text" id="title" name="title" required><br><br>

        <label for="author">Author:</label><br>
        <input type="text" id="author" name="author" required><br><br>

        <label for="content">Content:</label><br>
        <input type="text" id="content" name="content" required><br><br>

        <input type="submit" value="Upload Publication">
    </form>
        