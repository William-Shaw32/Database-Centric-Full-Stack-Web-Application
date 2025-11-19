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

<h1>Login Page</h1>

<form method="POST" action="../../Backend/handlers/handle_login.php">   