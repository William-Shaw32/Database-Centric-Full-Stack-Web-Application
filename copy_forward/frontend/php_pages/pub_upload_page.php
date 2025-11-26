<?php
session_start();
$success_message = $_SESSION['success_message'] ?? null; # Gets successful account creation messsage if it exists
$error_message = $_SESSION['error_message'] ?? null; # Gets an error message if it exists
unset($_SESSION['success_message']); # Unsets the success message
unset($_SESSION['error_message']); # Unsets the error message

if (!isset($_SESSION["member_id"])) {
    header("Location: login_page.php?error=not_logged_in");
    exit();
}
if(!isset($_SESSION["orcid_id"]) || empty($_SESSION["orcid_id"])) {
    die("Need ORCID ID to upload publication.");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Upload Publication</title>
    <meta charset="UTF-8">
</head>
<body>
    <h1>Upload Publication</h1><br><br>
    <form action="../../backend/handlers/handle_pub_upload.php" method="post">
        <label for="title">Title:</label><br>
        <input type="text" id="title" name="title" required><br><br>
        <label for="topic">Topic:</label><br>
        <input type="text" id="topic" name="topic"><br><br>
        <label for="content">Content:</label><br>
        <textarea id="content" name="content" required style="width: 400px; height: 120px;"></textarea><br><br>
        <input type="submit" value="Upload Publication">
    </form><br><br>
<a href="home_page.php">Return to Home</a><br><br>
<?php
# Prints any messages if they exist
if ($success_message !== null)
    echo $success_message;
if ($error_message !== null)
    echo $error_message;
?>
</body>
</html> 
        