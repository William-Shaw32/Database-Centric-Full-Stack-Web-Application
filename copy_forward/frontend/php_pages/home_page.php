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
    <li><a href="login_page.php">Logout</a></li>
    <li><a href="create_account_page.php">Create Account</a></li>
    <li><a href="pub_upload_page.php">Upload Publication</a></li>
    <li><a href="crud_page.php">CRUD Operations</a></li>
</ul>


</body>
</html> 