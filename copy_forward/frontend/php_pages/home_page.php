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
$success_message = $_SESSION['success_message'] ?? null; # Gets successful login message if it exists
$error_message = $_SESSION['error_message'] ?? null; # Gets an error message if it exists
unset($_SESSION['success_message']); # Unsets the success message
unset($_SESSION['error_message']); # Unsets the error message
$hasOrcid = !empty($_SESSION['orcid_id']);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Home</title>
    <meta charset="UTF-8">
</head>

<body>
<h1>Copy Forward Home Page</h1><br><br>
<?php
echo "Welcome back " . ($_SESSION['pseudonym'] ?? "");
?>
<ul>
    <li><a href="search_pub_page.php">Search for Publications</a></li><br>
    <li><a href="pub_upload_page.php", id="upload_link">Upload Publication</a></li><br>
    <li><a href="crud_page.php">CRUD Operations</a></li><br>
    <?php if (isset($_SESSION['member_id'])): ?>
        <li><a href="../../backend/handlers/handle_logout.php">Log Out</a></li><br>
    <?php else: ?>
        <li><a href="login_page.php">Log In</a></li><br>
    <?php endif; ?>
</ul>
<script>
    // Javascript to block upload link if no orchid ID
    const userHasOrcid = <?php echo $hasOrcid ? "true" : "false"; ?>;
    document.getElementById("upload_link").addEventListener("click", function(event) 
    {
        if (!userHasOrcid) {
            event.preventDefault(); // Stops the click event
            alert("You must have an ORCID ID to upload a publication");
        }
    });
</script>
<?php
# Prints any messages if they exist
if ($success_message !== null)
    echo $success_message;
if ($error_message !== null)
    echo $error_message;
?>
</body>
</html> 