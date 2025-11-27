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
session_start();
$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

if (!isset($_SESSION["member_id"])) {
    header("Location: login_page.php?error=not_logged_in");
    exit();
}

# Check if user is an author
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'author') {
    die("Only authors can upload publications. Your account type is 'member'.");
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
    <h1>Upload Publication</h1>
    <p>You are logged in as: <strong><?php echo htmlspecialchars($_SESSION['pseudonym']); ?></strong> (Author)</p>
    <br>
    
    <form action="../../backend/handlers/handle_pub_upload.php" method="post">
        <label for="title">Title: *</label><br>
        <input type="text" id="title" name="title" required size="60"><br><br>
        
        <label for="topic">Topic:</label><br>
        <input type="text" id="topic" name="topic" size="60"><br><br>
        
        <label for="content">Content: *</label><br>
        <textarea id="content" name="content" required style="width: 500px; height: 200px;"></textarea><br><br>
        
        <input type="submit" value="Upload Publication">
    </form>
    <br><br>
    
    <a href="author_page.php?member_id=<?php echo $_SESSION['member_id']; ?>">View My Author Page</a><br><br>
    <a href="home_page.php">Return to Home</a><br><br>
    
<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>
</body>
</html>