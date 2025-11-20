<!--
Comp 353: Databases 
Section F 
Bipin C. Desai 
Final Project
Group 14 
William Shaw (40251876) 
William Picard (40190199) 
Jeremy Jauffred (40150046) 
-->

<!-- This is the frontend php file for the login page -->

<?php
session_start(); 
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
    <input type="email" name="email_adress" required><br><br>
    <label>Password:</label><br><br>
    <input type="password" name="password" required><br><br><br>
    <button type="submit">Login</button><br><br>
    <a href="create_account_page.php">Create new account</a>
</form>
</body>
</html> 