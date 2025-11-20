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

<!-- This is the frontend php file for the create account page -->

<?php
session_start(); 
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Account</title>
    <meta charset="UTF-8">
</head>

<body>
<h1>Create New Account</h1><br><br>
<form method="POST" action="../../backend/handlers/handle_account_creation.php"> 
    <label>Email Address: *</label><br><br>
    <input type="email" name="email_adress" required><br><br>
    <label>Password: *</label><br><br>
    <input type="password" name="password" required><br><br>
    <label>Pseudonym: *</label><br><br>
    <input type="text" name="pseudonym" required><br><br>
    <label>Orcid ID:</label><br><br>
    <input type="number" name="orcid_id"><br><br><br>
    <button type="submit">Create Account</button><br><br>
    <a href="login_page.php">Return to Login</a>
</form>
</body>
</html> 