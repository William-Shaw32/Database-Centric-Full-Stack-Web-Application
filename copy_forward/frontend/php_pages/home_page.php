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
# This is the frontend php file for the home page
session_start(); 
require_once "../../backend/db_config/db.php"; # Database connection

$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);
$hasOrcid = !empty($_SESSION['orcid_id']);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Home - CopyForward</title>
    <meta charset="UTF-8">
</head>

<body>
<h1>CopyForward Publishing System</h1>
<?php
if (isset($_SESSION['pseudonym'])) {
    echo "<p>Welcome back, " . htmlspecialchars($_SESSION['pseudonym']) . "!</p>";
} else {
    echo "<p>Welcome, Guest! <a href='login_page.php'>Log in</a> or <a href='create_account_page.php'>create an account</a> to download publications.</p>";
}
?>

<hr>

<!-- Navigation Menu -->
<h2>Navigation</h2>
<ul>
    <li><a href="search_pub_page.php">Search for Publications</a></li>
    <li><a href="pub_upload_page.php" id="upload_link">Upload Publication</a></li>
    <li><a href="crud_page.php">CRUD Operations</a></li>
    <?php if (isset($_SESSION['member_id'])): ?>
        <li><a href="../../backend/handlers/handle_logout.php">Log Out</a></li>
    <?php else: ?>
        <li><a href="login_page.php">Log In</a></li>
    <?php endif; ?>
</ul>
<script>
    // Javascript to block upload link if no ORCID ID
    const userHasOrcid = <?php echo $hasOrcid ? "true" : "false"; ?>;
    document.getElementById("upload_link").addEventListener("click", function(event) 
    {
        if (!userHasOrcid) {
            event.preventDefault();
            alert("You must have an ORCID ID to upload a publication");
        }
    });
</script>
</body>
</html> 