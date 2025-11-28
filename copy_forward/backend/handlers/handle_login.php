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

# This is a backend php file for handling login

if (session_status() === PHP_SESSION_NONE) {
    session_start();
} 
require_once "../db_config/db.php"; # Database connection
require_once "../helpers/query_functions.php"; # Query functions

# Receives POST data
$email_address = $_POST['email_address'] ?? null;
$password = $_POST['password'] ?? null;

# Extra null check
if ($email_address === null || $password === null)
    die("Missing required field");

# Checks if email exists
$select_stmt = $pdo->prepare("SELECT 1 FROM members WHERE email_address = ?");
$select_stmt->execute([$email_address]);
if($select_stmt->fetch() === false)
{
    $_SESSION['error_message'] = "Email does not exist";
    header("Location: ../../frontend/php_pages/login_page.php");
    exit;
}

# Gets member data from database
$select_stmt = $pdo->prepare("SELECT * FROM members WHERE email_address = ?");
$select_stmt->execute([$email_address]);
$row = $select_stmt->fetch();
$password_in_database = $row['password_hash'];

# Checks if passwords match
if(password_verify($password, $password_in_database) === false)
{
    $_SESSION['error_message'] = "Password does not match";
    header("Location: ../../frontend/php_pages/login_page.php");
    exit;
}

# Check if matrix needs renewal
$matrix_expires_at = $row['matrix_expires_at'];
$needs_matrix_renewal = is_matrix_expired($matrix_expires_at);

if ($needs_matrix_renewal) {
    # Generate new matrix
    $new_matrix = generate_matrix_code();
    $new_expiry = get_matrix_expiry();
    
    # Update in database
    update_member_matrix($pdo, $row['member_id'], $new_matrix, $new_expiry);
    
    # Store for display
    $_SESSION['matrix_renewed'] = true;
    $_SESSION['new_matrix_code'] = $new_matrix;
    $_SESSION['new_matrix_expires'] = $new_expiry;
}

# Sets user session data
$_SESSION['member_id'] = $row['member_id'];
$_SESSION['pseudonym'] = $row['pseudonym'];
$_SESSION['orcid_id'] = $row['orcid_id'];
$_SESSION['role'] = $row['role'];
$_SESSION['full_name'] = $row['full_name'];

# Check if matrix was renewed
if ($needs_matrix_renewal) {
    header("Location: ../../frontend/php_pages/matrix_renewal_page.php");
    exit;
}

# Goes to home page
header("Location: ../../frontend/php_pages/home_page.php");
exit;
?>