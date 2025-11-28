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

# This is the frontend php file for the invitation verification step

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../../backend/db_config/db.php";

$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['error_message']);

# Check if any members exist
$member_count = 0;
try {
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM members");
    $count_stmt->execute();
    $member_count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
} catch (PDOException $e) {
    # Table doesn't exist - no members
    $member_count = 0;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Account - Invitation Required</title>
    <meta charset="UTF-8">
</head>

<body>
<h1>Create New Account</h1>
<h2>Step 1: Invitation Verification</h2>

<?php if ($member_count == 0): ?>
<div style="border: 2px solid green; padding: 15px; margin-bottom: 20px; background-color: #e8f5e9;">
    <h3>Welcome! You are the first user.</h3>
    <p>Since no members exist yet, you can create the first account without an invitation.</p>
    <form method="POST" action="../../backend/handlers/handle_verify_inviter.php">
        <input type="hidden" name="inviter_pseudonym" value="">
        <button type="submit">Create First Account</button>
    </form>
</div>
<hr>
<?php endif; ?>

<p>To create an account, you must be invited by an existing member.</p>
<p>Please enter the pseudonym of the member who invited you:</p>
<br>

<form method="POST" action="../../backend/handlers/handle_verify_inviter.php"> 
    <label>Inviter's Pseudonym: *</label><br><br>
    <input type="text" name="inviter_pseudonym" required><br><br><br>
    <button type="submit">Verify Inviter</button>
</form>
<br><br>

<a href="login_page.php">Return to Login</a><br><br>

<?php
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>
</body>
</html>