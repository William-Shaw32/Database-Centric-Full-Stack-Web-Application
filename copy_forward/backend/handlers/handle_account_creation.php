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

# This is a backend php file for handling the creation of an account

session_start(); 
require_once "../db_config/db.php"; # Database connection

# Receives POST data
$email_address = $_POST['email_address'] ?? null;
$password = $_POST['password'] ?? null;
$pseudonym = $_POST['pseudonym'] ?? null;
$orcid_id = $_POST['orcid_id'] ?? null;

# Extra null check
if ($email_address === null || $password === null || $pseudonym === null)
    die("Missing required field");

# Checks for repeat email
$select_stmt = $pdo->prepare("SELECT 1 FROM members WHERE email_address = ?");
$select_stmt->execute([$email_address]);
if($select_stmt->fetch() !== false)
{
    $_SESSION['error_message'] = "Email already in use";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Checks for repeat Pseudonym
$select_stmt = $pdo->prepare("SELECT 1 FROM members WHERE pseudonym = ?");
$select_stmt->execute([$pseudonym]);
if($select_stmt->fetch() !== false)
{
    $_SESSION['error_message'] = "Pseudonym already in use";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;   
}

# Hashes password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

# Inserts attributes
$insert_stmt = $pdo->prepare("
    INSERT INTO members (email_address, password_hash, pseudonym, orcid_id)
    VALUES (?, ?, ?, ?)
");
$insert_stmt->execute([$email_address, $password_hash, $pseudonym, $orcid_id]);

# Sets success boolean flash
$_SESSION['success_message'] = "Account created successfully";
# Redirects back to frontend page
header("Location: ../../frontend/php_pages/create_account_page.php");
exit;
?>