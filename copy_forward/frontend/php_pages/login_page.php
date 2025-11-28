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

# This is the frontend php file for the login page

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$success_message = $_SESSION['success_message'] ?? null; # Gets successful login message if it exists
$error_message = $_SESSION['error_message'] ?? null; # Gets an error message if it exists
unset($_SESSION['success_message']); # Unsets the success message
unset($_SESSION['error_message']); # Unsets the error message
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <meta charset="UTF-8">
</head>

<body>
<h1>Login</h1><br><br>
<!-- Form to login to account -->
<form method="POST" action="../../backend/handlers/handle_login.php"> 
    <label>Email Address:</label><br><br>
    <input type="email" name="email_address" required><br><br>
    <label>Password:</label><br><br>
    <input type="password" name="password" required><br><br><br>
    <button type="submit">Login</button>
</form><br><br><br>
<a href="create_account_page.php">Create new account</a><br><br>
<a href="home_page.php">Browse as guest</a><br><br>
<?php
# Prints any messages if they exist
if ($success_message !== null)
    echo $success_message;
if ($error_message !== null)
    echo $error_message;
?>
</body>
</html> 