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

# This is the frontend php file for the create account page

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

# Include query functions to check password validation status
require_once "../../backend/helpers/query_functions.php";

# Check if user came through invitation process
if (!isset($_SESSION['inviter_member_id']) && !isset($_SESSION['inviter_pseudonym'])) {
    header("Location: invitation_page.php");
    exit;
}

$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
$inviter_pseudonym = $_SESSION['inviter_pseudonym'] ?? '';
$is_first_user = ($inviter_pseudonym === 'FIRST_USER');

# Get stored form data if available (to preserve fields on error)
$form_data = $_SESSION['form_data'] ?? [];
$saved_email = $form_data['email_address'] ?? '';
$saved_pseudonym = $form_data['pseudonym'] ?? '';
$saved_full_name = $form_data['full_name'] ?? '';
$saved_organization = $form_data['organization'] ?? '';
$saved_address = $form_data['address'] ?? '';
$saved_recovery_email = $form_data['recovery_email'] ?? '';
$saved_role = $form_data['role'] ?? 'member';
$saved_orcid = $form_data['orcid_id'] ?? '';

unset($_SESSION['success_message']);
unset($_SESSION['error_message']);
# Don't unset form_data here - it will be cleared on successful registration
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Account</title>
    <meta charset="UTF-8">
    <style>
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        h1 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        h3 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        a {
            color: #007bff;
            text-decoration: none;
            margin-right: 20px;
        }
        a:hover {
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
<h1>Create New Account</h1>
<h2>Step 2: Account Information</h2>
<?php if ($is_first_user): ?>
<p style="color: green;"><strong>You are creating the first account (Administrator)</strong></p>
<p>As administrator, you will be able to:</p>
<ul>
    <li>Manage all members and assign moderator roles</li>
    <li>Moderate content (approve/reject publications and updates)</li>
    <li>Post publications (if you provide an ORCID ID)</li>
</ul>
<?php else: ?>
<p>You have been invited by: <strong><?php echo htmlspecialchars($inviter_pseudonym); ?></strong></p>
<?php endif; ?>
<br>

<?php if ($error_message !== null): ?>
<p style="color: red; font-weight: bold;"><?php echo htmlspecialchars($error_message); ?></p>
<?php endif; ?>

<?php if ($success_message !== null): ?>
<p style="color: green; font-weight: bold;"><?php echo htmlspecialchars($success_message); ?></p>
<?php endif; ?>

<form method="POST" action="../../backend/handlers/handle_account_creation.php" onsubmit="return ValidateForm()"> 
    
    <?php if (!$is_first_user): ?>
    <h3>Account Type</h3>
    <label>Select your role: *</label><br>
    <input type="radio" name="role" id="role_member" value="member" <?php echo ($saved_role === 'member' || $saved_role === '') ? 'checked' : ''; ?>>
    <label for="role_member">Member (can browse and download publications)</label><br>
    <input type="radio" name="role" id="role_author" value="author" <?php echo ($saved_role === 'author') ? 'checked' : ''; ?>>
    <label for="role_author">Author (can also upload publications - requires ORCID)</label><br><br>
    <?php else: ?>
    <input type="hidden" name="role" value="administrator">
    <?php endif; ?>

    <h3>Login Credentials</h3>
    <label>Email Address: *</label>
    <input type="email" name="email_address" value="<?php echo htmlspecialchars($saved_email); ?>" required><br><br>
    
    <label>Password: *</label>
    <input type="password" name="password" id="password" required><br>
    <small id="password-requirements"><?php echo get_password_requirements_text(); ?></small><br><br>
    
    <label>Confirm Password: *</label>
    <input type="password" name="passwordConfirm" id="passwordConfirm" required><br><br>
    
    <label>Pseudonym: *</label>
    <input type="text" name="pseudonym" value="<?php echo htmlspecialchars($saved_pseudonym); ?>" required><br><br>

    <h3>Personal Information</h3>
    <label>Full Name: *</label>
    <input type="text" name="full_name" value="<?php echo htmlspecialchars($saved_full_name); ?>" required><br><br>
    
    <label>Organization: *</label>
    <input type="text" name="organization" value="<?php echo htmlspecialchars($saved_organization); ?>" required><br><br>
    
    <label>Address: *</label>
    <textarea name="address" rows="3" cols="40" required><?php echo htmlspecialchars($saved_address); ?></textarea><br><br>
    
    <label>Recovery Email: *</label>    
    <input type="email" name="recovery_email" value="<?php echo htmlspecialchars($saved_recovery_email); ?>" required><br><br>

    <div id="orcid_section" style="<?php echo ($is_first_user || $saved_role === 'author') ? '' : 'display: none;'; ?>">
    <h3>Author Information <?php echo $is_first_user ? '(Optional for Administrator)' : '(Required for Authors)'; ?></h3>
    <label>ORCID ID:</label><br>
    <input type="text" name="orcid_id" id="orcid_id" placeholder="e.g., 0000-0002-1234-5678" value="<?php echo htmlspecialchars($saved_orcid); ?>">
    <br>
    <?php if ($is_first_user): ?>
    <small>ORCID is optional for administrators, but required if you want to upload publications.</small><br><br><br>
    <?php else: ?>
    <small>ORCID is required if you want to upload publications as an author.</small><br><br><br>
    <?php endif; ?>
    </div>
    <br>
    <button type="submit">Create Account</button>
</form>
<br><br>

<a href="login_page.php">Return to Login</a>
<a href="invitation_page.php">Back to Invitation</a><br><br>

<script> 
    const isFirstUser = <?php echo $is_first_user ? 'true' : 'false'; ?>;
    const enhancedPasswordValidation = <?php echo is_enhanced_password_validation_enabled() ? 'true' : 'false'; ?>;
    
    // Show/hide ORCID section based on role selection
    if (!isFirstUser) {
        document.querySelectorAll('input[name="role"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                document.getElementById('orcid_section').style.display = 
                    this.value === 'author' ? '' : 'none';
            });
        });
    }
    
    function ValidateForm() {
        var password = document.getElementById('password').value;
        var passwordConfirm = document.getElementById('passwordConfirm').value;
        
        // Check if passwords match
        if (password !== passwordConfirm) {
            alert('Passwords do not match!');
            return false;
        }
        
        // Password validation
        if (password.length < 6) {
            alert('Password must be at least 6 characters long.');
            return false;
        }
        
        if (enhancedPasswordValidation) {
            // Check for uppercase
            if (!/[A-Z]/.test(password)) {
                alert('Password must contain at least one uppercase letter.');
                return false;
            }
            
            // Check for number
            if (!/[0-9]/.test(password)) {
                alert('Password must contain at least one number.');
                return false;
            }
            
            // Check for symbol
            if (!/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?~`]/.test(password)) {
                alert('Password must contain at least one symbol (!@#$%^&*...).');
                return false;
            }
        }
        
        // ORCID validation for authors
        var role = document.querySelector('input[name="role"]:checked');
        if (role && role.value === 'author') {
            var orcid = document.getElementById('orcid_id').value.trim();
            if (orcid === '') {
                alert('ORCID ID is required for authors.');
                return false;
            }
        }
        
        return true;
    }
</script>
</div>
</body>
</html>