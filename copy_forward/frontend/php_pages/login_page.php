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

# This is the frontend php file for the login page

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

# Include query functions to check 2FA status
require_once "../../backend/helpers/query_functions.php";

$success_message = $_SESSION['success_message'] ?? null; # Gets successful login message if it exists
$error_message = $_SESSION['error_message'] ?? null; # Gets an error message if it exists
unset($_SESSION['success_message']); # Unsets the success message
unset($_SESSION['error_message']); # Unsets the error message

# Clear any pending login data when returning to login page
unset($_SESSION['pending_login']);
unset($_SESSION['matrix_challenge']);

# Check 2FA status
$twofa_enabled = is_matrix_2fa_enabled();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <meta charset="UTF-8">
    <style>
        .twofa-status {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
            max-width: 400px;
        }
        .twofa-enabled {
            background-color: #d4edda;
            border: 1px solid #28a745;
            color: #155724;
        }
        .twofa-disabled {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
        }
        .error-message {
            color: red;
            background-color: #ffe6e6;
            padding: 10px;
            border: 1px solid red;
            margin: 10px 0;
            max-width: 400px;
        }
        .success-message {
            color: green;
            background-color: #e6ffe6;
            padding: 10px;
            border: 1px solid green;
            margin: 10px 0;
            max-width: 400px;
        }
        .container {
            max-width: 500px;
            margin: 0 auto;
        }
        h1 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        .nav-links {
            margin-bottom: 20px;
        }
        .nav-links a {
            color: #007bff;
            text-decoration: none;
            margin-right: 20px;
        }
        .nav-links a:hover {
            text-decoration: underline;
        }
        form 
        {
            font-size: 18px;
        }
        form label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
        }
        form input[type="text"],
        form select,
        form button {
            font-size: 18px; 
            padding: 8px 12px;
            margin-bottom: 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
    </style>
</head>

<body>
<div class="container">
<h1>Login</h1>

<?php if ($twofa_enabled): ?>
<div class="twofa-status twofa-enabled">
    <strong>Two-Factor Authentication is enabled.</strong><br>
    <small>You will need your verification matrix card to complete login.</small>
</div>
<?php else: ?>
<div class="twofa-status twofa-disabled">
    <strong>Two-Factor Authentication is disabled.</strong><br>
    <small>Matrix verification is bypassed (testing mode).</small>
</div>
<?php endif; ?>

<br>

<!-- Form to login to account -->
<form method="POST" action="../../backend/handlers/handle_login.php"> 
    <label>Email Address:</label>
    <input type="email" name="email_address" required style="width: 300px; padding: 5px;"><br><br>
    <label>Password:</label>
    <input type="password" name="password" required style="width: 300px; padding: 5px;"><br><br><br>
    <button type="submit">Login</button>
</form>
<br><br><br>

<div class="nav-links">
    <a href="create_account_page.php">Create new account</a><br><br>
    <a href="home_page.php">Browse as guest</a>
</div>
<br><br>

<?php
# Prints any messages if they exist
if ($success_message !== null)
    echo '<div class="success-message">' . htmlspecialchars($success_message) . '</div>';
if ($error_message !== null)
    echo '<div class="error-message">' . htmlspecialchars($error_message) . '</div>';
?>

</div>
</body>
</html>