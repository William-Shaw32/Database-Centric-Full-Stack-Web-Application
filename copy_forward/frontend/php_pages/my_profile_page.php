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

# This page allows users to view and edit their profile information

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../../backend/db_config/db.php";
require_once "../../backend/helpers/query_functions.php";

$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

# Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: login_page.php?error=not_logged_in");
    exit;
}

$member_id = $_SESSION['member_id'];

# Get current user info
$member = get_member_by_id($pdo, $member_id);
if (!$member) {
    die("Error: Could not load profile.");
}

# Check which tab is active
$active_tab = $_GET['tab'] ?? 'view';

# Get stats
$publication_count = 0;
$download_count = 0;
$donation_count = 0;
$invitee_count = 0;

try {
    # Publications count (if author)
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM publications WHERE author_id = ?");
    $stmt->execute([$member_id]);
    $publication_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    # Downloads made
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM download_Rel WHERE member_id = ?");
    $stmt->execute([$member_id]);
    $download_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    # Donations made
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM donations WHERE member_id = ?");
    $stmt->execute([$member_id]);
    $donation_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    # People invited
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM members WHERE inviter_member_id = ?");
    $stmt->execute([$member_id]);
    $invitee_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
} catch (PDOException $e) {
    # Ignore errors
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Profile - CopyForward</title>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; max-width: 900px; }
        .tabs { display: flex; border-bottom: 2px solid #ddd; margin-bottom: 20px; }
        .tab { padding: 10px 20px; cursor: pointer; border: 1px solid #ddd; border-bottom: none; 
               margin-right: 5px; background-color: #f5f5f5; text-decoration: none; color: #333; }
        .tab:hover { background-color: #e0e0e0; }
        .tab.active { background-color: white; border-bottom: 2px solid white; margin-bottom: -2px; font-weight: bold; }
        
        .profile-section { background-color: #f9f9f9; padding: 20px; border-radius: 5px; margin-bottom: 20px; }
        .profile-header { display: flex; align-items: center; margin-bottom: 20px; }
        .profile-avatar { width: 80px; height: 80px; background-color: #2196F3; color: white; 
                         border-radius: 50%; display: flex; align-items: center; justify-content: center;
                         font-size: 32px; font-weight: bold; margin-right: 20px; }
        .profile-name { font-size: 24px; font-weight: bold; }
        .profile-role { color: #666; font-size: 14px; text-transform: uppercase; }
        
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .info-item { background-color: white; padding: 15px; border-radius: 5px; border: 1px solid #ddd; }
        .info-label { font-size: 12px; color: #666; text-transform: uppercase; margin-bottom: 5px; }
        .info-value { font-size: 16px; word-break: break-word; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px; }
        .stat-box { background-color: white; padding: 20px; text-align: center; border-radius: 5px; border: 1px solid #ddd; }
        .stat-number { font-size: 28px; font-weight: bold; color: #2196F3; }
        .stat-label { font-size: 12px; color: #666; text-transform: uppercase; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group textarea { width: 100%; max-width: 400px; padding: 8px; 
                                                   border: 1px solid #ddd; border-radius: 4px; }
        .form-group textarea { height: 80px; }
        .form-group small { color: #666; display: block; margin-top: 3px; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin-right: 10px; }
        .btn-primary { background-color: #2196F3; color: white; }
        .btn-primary:hover { background-color: #1976D2; }
        .btn-danger { background-color: #f44336; color: white; }
        .btn-danger:hover { background-color: #d32f2f; }
        
        .warning-box { background-color: #fff3cd; border: 1px solid #ffc107; padding: 15px; 
                       border-radius: 5px; margin-bottom: 20px; }
        .danger-box { background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; 
                      border-radius: 5px; margin-top: 30px; }
        
        .success-msg { color: green; font-weight: bold; padding: 10px; background-color: #e8f5e9; 
                       border-radius: 5px; margin-bottom: 15px; }
        .error-msg { color: red; font-weight: bold; padding: 10px; background-color: #ffebee; 
                     border-radius: 5px; margin-bottom: 15px; }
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
    </style>
</head>

<body>

<div class="nav-links">
    <a href="home_page.php">← Return to Home</a>
</div>
<h1>My Profile</h1>

<?php if ($success_message): ?>
<div class="success-msg"><?php echo htmlspecialchars($success_message); ?></div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="error-msg"><?php echo htmlspecialchars($error_message); ?></div>
<?php endif; ?>

<!-- Tabs -->
<div class="tabs">
    <a href="?tab=view" class="tab <?php echo $active_tab === 'view' ? 'active' : ''; ?>">View Profile</a>
    <a href="?tab=edit" class="tab <?php echo $active_tab === 'edit' ? 'active' : ''; ?>">Edit Profile</a>
    <a href="?tab=password" class="tab <?php echo $active_tab === 'password' ? 'active' : ''; ?>">Change Password</a>
    <a href="?tab=security" class="tab <?php echo $active_tab === 'security' ? 'active' : ''; ?>">Security</a>
</div>

<?php if ($active_tab === 'view'): ?>
<!-- ============================================ -->
<!-- VIEW PROFILE TAB -->
<!-- ============================================ -->

<div class="profile-section">
    <div class="profile-header">
        <div class="profile-avatar"><?php echo strtoupper(substr($member['pseudonym'], 0, 1)); ?></div>
        <div>
            <div class="profile-name"><?php echo htmlspecialchars($member['pseudonym']); ?></div>
            <div class="profile-role"><?php echo htmlspecialchars($member['role']); ?></div>
        </div>
    </div>
    
    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-box">
            <div class="stat-number"><?php echo $publication_count; ?></div>
            <div class="stat-label">Publications</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo $download_count; ?></div>
            <div class="stat-label">Downloads</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo $donation_count; ?></div>
            <div class="stat-label">Donations</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo $invitee_count; ?></div>
            <div class="stat-label">Invited</div>
        </div>
    </div>
</div>

<!-- Profile Information -->
<h2>Profile Information</h2>
<div class="info-grid">
    <div class="info-item">
        <div class="info-label">Full Name</div>
        <div class="info-value"><?php echo htmlspecialchars($member['full_name']); ?></div>
    </div>
    <div class="info-item">
        <div class="info-label">Email Address</div>
        <div class="info-value"><?php echo htmlspecialchars($member['email_address']); ?></div>
    </div>
    <div class="info-item">
        <div class="info-label">Organization</div>
        <div class="info-value"><?php echo htmlspecialchars($member['organization']); ?></div>
    </div>
    <div class="info-item">
        <div class="info-label">Recovery Email</div>
        <div class="info-value"><?php echo htmlspecialchars($member['recovery_email']); ?></div>
    </div>
    <div class="info-item">
        <div class="info-label">Address</div>
        <div class="info-value"><?php echo nl2br(htmlspecialchars($member['address'])); ?></div>
    </div>
    <div class="info-item">
        <div class="info-label">ORCID ID</div>
        <div class="info-value"><?php echo htmlspecialchars($member['orcid_id'] ?? 'Not provided'); ?></div>
    </div>
    <div class="info-item">
        <div class="info-label">Member Since</div>
        <div class="info-value"><?php echo htmlspecialchars(date('F j, Y', strtotime($member['created_at']))); ?></div>
    </div>
    <div class="info-item">
        <div class="info-label">Warnings</div>
        <div class="info-value">
            <?php if ($member['warning_count'] > 0): ?>
                <span style="color: red;"><?php echo $member['warning_count']; ?> warning(s)</span>
            <?php else: ?>
                <span style="color: green;">No warnings</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php elseif ($active_tab === 'edit'): ?>
<!-- ============================================ -->
<!-- EDIT PROFILE TAB -->
<!-- ============================================ -->

<h2>Edit Profile Information</h2>
<p>Update your profile information below. Some fields cannot be changed.</p>

<form method="POST" action="../../backend/handlers/handle_profile.php">
    <input type="hidden" name="action" value="update_profile">
    
    <div class="form-group">
        <label>Pseudonym</label>
        <input type="text" value="<?php echo htmlspecialchars($member['pseudonym']); ?>" disabled>
        <small>Pseudonym cannot be changed.</small>
    </div>
    
    <div class="form-group">
        <label>Full Name *</label>
        <input type="text" name="full_name" value="<?php echo htmlspecialchars($member['full_name']); ?>" required>
    </div>
    
    <div class="form-group">
        <label>Email Address *</label>
        <input type="email" name="email_address" value="<?php echo htmlspecialchars($member['email_address']); ?>" required>
    </div>
    
    <div class="form-group">
        <label>Organization *</label>
        <input type="text" name="organization" value="<?php echo htmlspecialchars($member['organization']); ?>" required>
    </div>
    
    <div class="form-group">
        <label>Address *</label>
        <textarea name="address" required><?php echo htmlspecialchars($member['address']); ?></textarea>
    </div>
    
    <div class="form-group">
        <label>Recovery Email *</label>
        <input type="email" name="recovery_email" value="<?php echo htmlspecialchars($member['recovery_email']); ?>" required>
    </div>
    
    <div class="form-group">
        <label>ORCID ID</label>
        <input type="text" name="orcid_id" value="<?php echo htmlspecialchars($member['orcid_id'] ?? ''); ?>" 
               placeholder="e.g., 0000-0002-1234-5678">
        <small>Required to upload publications as an author.</small>
    </div>
    
    <button type="submit" class="btn btn-primary">Save Changes</button>
    <a href="?tab=view" class="btn" style="background-color: #ddd;">Cancel</a>
</form>

<?php elseif ($active_tab === 'password'): ?>
<<!-- ============================================ -->
<!-- CHANGE PASSWORD TAB -->
<!-- ============================================ -->

<h2>Change Password</h2>
<p>Enter your current password and choose a new password.</p>

<form method="POST" action="../../backend/handlers/handle_profile.php">
    <input type="hidden" name="action" value="change_password">
    
    <div class="form-group">
        <label>Current Password *</label>
        <input type="password" name="current_password" required>
    </div>
    
    <div class="form-group">
        <label>New Password *</label>
        <input type="password" name="new_password" id="new_password" required minlength="6">
        <small><?php echo get_password_requirements_text(); ?></small>
    </div>
    
    <div class="form-group">
        <label>Confirm New Password *</label>
        <input type="password" name="confirm_password" id="confirm_password" required>
    </div>
    
    <button type="submit" class="btn btn-primary" onclick="return validatePassword()">Change Password</button>
</form>

<script>
var enhancedPasswordValidation = <?php echo is_enhanced_password_validation_enabled() ? 'true' : 'false'; ?>;

function validatePassword() {
    var newPass = document.getElementById('new_password').value;
    var confirmPass = document.getElementById('confirm_password').value;
    
    if (newPass !== confirmPass) {
        alert('New passwords do not match!');
        return false;
    }
    
    if (newPass.length < 6) {
        alert('Password must be at least 6 characters long.');
        return false;
    }
    
    if (enhancedPasswordValidation) {
        if (!/[A-Z]/.test(newPass)) {
            alert('Password must contain at least one uppercase letter.');
            return false;
        }
        
        if (!/[0-9]/.test(newPass)) {
            alert('Password must contain at least one number.');
            return false;
        }
        
        if (!/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?~`]/.test(newPass)) {
            alert('Password must contain at least one symbol (!@#$%^&*...).');
            return false;
        }
    }
    
    return true;
}
</script>

<?php elseif ($active_tab === 'security'): ?>
<!-- ============================================ -->
<!-- SECURITY TAB -->
<!-- ============================================ -->

<h2>Security Settings</h2>

<div class="profile-section">
    <h3>Verification Matrix</h3>
    <p>Your verification matrix is used for secure login verification.</p>
    <p><strong>Matrix Expires:</strong> <?php echo htmlspecialchars($member['matrix_expires_at'] ?? 'Not set'); ?></p>
    <a href="my_matrix_page.php" class="btn btn-primary">View My Matrix</a>
</div>

<div class="danger-box">
    <h3>Danger</h3>
    <p>Deleting your account is permanent and cannot be undone.</p>
    <form method="POST" action="../../backend/handlers/handle_profile.php" 
          onsubmit="return confirm('Are you ABSOLUTELY sure you want to delete your account? This action CANNOT be undone. All your data will be permanently deleted.');">
        <input type="hidden" name="action" value="delete_account">
        <p><label><input type="checkbox" required> I understand this action is permanent and cannot be undone.</label></p>
        <button type="submit" class="btn btn-danger">Delete My Account</button>
    </form>
</div>

<?php endif; ?>

</body>
</html>