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

# This is the frontend php file for matrix 2FA verification during login

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

# Check if there's a pending login with matrix challenge
if (!isset($_SESSION['pending_login']) || !isset($_SESSION['matrix_challenge'])) {
    $_SESSION['error_message'] = "No pending login session. Please login again.";
    header("Location: login_page.php");
    exit;
}

$pending_login = $_SESSION['pending_login'];
$challenge_positions = $_SESSION['matrix_challenge'];
$pseudonym = htmlspecialchars($pending_login['pseudonym']);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Matrix Verification - 2FA</title>
    <meta charset="UTF-8">
    <style>
        .challenge-box {
            background-color: #f5f5f5;
            border: 2px solid #333;
            padding: 20px;
            margin: 20px 0;
            max-width: 400px;
        }
        .position-input {
            display: flex;
            align-items: center;
            margin: 10px 0;
        }
        .position-label {
            font-weight: bold;
            font-size: 18px;
            width: 80px;
        }
        .position-field {
            width: 50px;
            font-size: 18px;
            text-align: center;
            text-transform: uppercase;
            padding: 5px;
        }
        .help-text {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }
        .cancel-link {
            margin-top: 20px;
        }
    </style>
</head>

<body>
<h1>Matrix Verification</h1>
<p>Welcome, <strong><?php echo $pseudonym; ?></strong>!</p>
<br>

<h2>Two-Factor Authentication</h2>
<p>Please enter the characters from your verification matrix at the following positions:</p>

<div class="challenge-box">
    <form method="POST" action="../../backend/handlers/handle_login.php">
        <input type="hidden" name="action" value="verify_matrix">
        
        <?php foreach ($challenge_positions as $index => $position): ?>
        <div class="position-input">
            <span class="position-label">Position <?php echo htmlspecialchars($position); ?>:</span>
            <input type="text" 
                   name="response_<?php echo $index; ?>" 
                   class="position-field" 
                   maxlength="1" 
                   required 
                   autocomplete="off"
                   pattern="[A-Za-z0-9]"
                   title="Enter a single alphanumeric character">
        </div>
        <?php endforeach; ?>
        
        <p class="help-text">
            Example: Position A3 means row A, column 3 on your matrix card.
        </p>
        
        <br>
        <button type="submit">Verify</button>
    </form>
</div>

<p class="cancel-link">
    <a href="login_page.php">Cancel and return to login</a>
</p>

<br>
<hr>
<p>Your matrix was provided when you created your account and should be stored securely.</p>

<script>
    // Auto-uppercase and auto-focus next field
    const inputs = document.querySelectorAll('.position-field');
    inputs.forEach((input, index) => {
        input.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
            if (this.value.length === 1 && index < inputs.length - 1) {
                inputs[index + 1].focus();
            }
        });
    });
    // Auto-focus first input
    if (inputs.length > 0) {
        inputs[0].focus();
    }
</script>

</body>
</html>