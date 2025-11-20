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
$success = $_SESSION['flash_success'] ?? null; # Checks if successful account creation message needs to be displayed
unset($_SESSION['flash_success']); # Unsets the success flash
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Account</title>
    <meta charset="UTF-8">
</head>

<body>
<h1>Create New Account</h1><br><br>
<!-- Form to create new account -->
<form method="POST" action="../../backend/handlers/handle_account_creation.php" onsubmit="return CheckPassword()"> 
    <label>Email Address: *</label><br><br>
    <input type="email" name="email_address" required><br><br>
    <label>Password: *</label><br><br>
    <input type="password" name="password" id="password" required><br><br>
    <label>Confirm Password: *</label><br><br>
    <input type="password" name="passwordConfirm" id="passwordConfirm" required><br><br>
    <label>Pseudonym: *</label><br><br>
    <input type="text" name="pseudonym" required><br><br>
    <label>Orcid ID:</label><br><br>
    <input type="number" name="orcid_id"><br><br><br>
    <button type="submit">Create Account</button><br><br>
    <a href="login_page.php">Return to Login</a>
</form>
<script> 
    // Javascript to check if password matches password confirmaiton
    function CheckPassword()
    {
        const password = document.getElementById("password").value
        const passwordConfirm = document.getElementById("passwordConfirm").value
        if (password != passwordConfirm)
        {
             alert("Passwords do not match");
             return false   
        }
        return true;
    }   
</script>
<?php
    # Prints on success
    if ($success === true)
        echo "Account successfully created"
?>
</body>
</html> 