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

# This page allows logged-in members to generate invite codes for new users

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../../backend/db_config/db.php";
require_once "../../backend/helpers/query_functions.php";

$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
$new_invite_code = $_SESSION['new_invite_code'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);
unset($_SESSION['new_invite_code']);

# Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: login_page.php?error=not_logged_in");
    exit;
}

$member_id = $_SESSION['member_id'];

# Ensure invitation_codes table exists
try {
    $pdo->query("SELECT 1 FROM invitation_codes LIMIT 1");
} catch (PDOException $e) {
    # Create the table if it doesn't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS invitation_codes (
            code_id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(8) UNIQUE NOT NULL,
            created_by INT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME NOT NULL,
            used_by INT NULL,
            used_at DATETIME NULL,
            is_used BOOLEAN NOT NULL DEFAULT 0,
            FOREIGN KEY (created_by) REFERENCES members(member_id),
            FOREIGN KEY (used_by) REFERENCES members(member_id)
        )
    ");
}

# Get user's existing invite codes
$stmt = $pdo->prepare("
    SELECT ic.*, m.pseudonym AS used_by_name
    FROM invitation_codes ic
    LEFT JOIN members m ON ic.used_by = m.member_id
    WHERE ic.created_by = ?
    ORDER BY ic.created_at DESC
");
$stmt->execute([$member_id]);
$my_codes = $stmt->fetchAll(PDO::FETCH_ASSOC);

# Count active (unused, not expired) codes
$active_codes = array_filter($my_codes, function($code) {
    return !$code['is_used'] && strtotime($code['expires_at']) > time();
});
?>

<!DOCTYPE html>
<html>
<head>
    <title>Invite New Members - CopyForward</title>
    <meta charset="UTF-8">
    <style>
        h1 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        h2 {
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
        .invite-code-display {
            font-size: 32px;
            font-family: monospace;
            letter-spacing: 4px;
            background-color: #e8f5e9;
            border: 2px solid #4CAF50;
            padding: 20px 40px;
            display: inline-block;
            margin: 20px 0;
            border-radius: 5px;
        }
        .code-box {
            background-color: #f5f5f5;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            border-left: 4px solid #2196F3;
        }
        .code-box.used {
            border-left-color: #9e9e9e;
            opacity: 0.7;
        }
        .code-box.expired {
            border-left-color: #f44336;
            opacity: 0.7;
        }
        .code-box.active {
            border-left-color: #4CAF50;
        }
        .status-badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-active { background-color: #4CAF50; color: white; }
        .status-used { background-color: #9e9e9e; color: white; }
        .status-expired { background-color: #f44336; color: white; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f5f5f5; }
        .copy-btn {
            padding: 5px 10px;
            cursor: pointer;
            background-color: #2196F3;
            color: white;
            border: none;
            border-radius: 3px;
        }
        .copy-btn:hover { background-color: #1976D2; }
    </style>
</head>

<body>
<a href="home_page.php">← Return to Home</a>
<h1>Invite New Members</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['pseudonym']); ?>!</p>

<?php if ($success_message): ?>
<p style="color: green; font-weight: bold;"><?php echo htmlspecialchars($success_message); ?></p>
<?php endif; ?>

<?php if ($error_message): ?>
<p style="color: red; font-weight: bold;"><?php echo htmlspecialchars($error_message); ?></p>
<?php endif; ?>

<?php if ($new_invite_code): ?>
<div style="background-color: #e8f5e9; border: 2px solid #4CAF50; padding: 20px; margin: 20px 0; text-align: center;">
    <h2>Your New Invite Code</h2>
    <div class="invite-code-display" id="newCode"><?php echo htmlspecialchars($new_invite_code); ?></div>
    <br>
    <button class="copy-btn" onclick="copyCode('<?php echo htmlspecialchars($new_invite_code); ?>')">📋 Copy Code</button>
    <p><strong>Share this code with the person you want to invite.</strong></p>
    <p>The code expires in 7 days and can only be used once.</p>
</div>
<?php endif; ?>

<br>

<h2>Generate New Invite Code</h2>
<p>Create an invite code to share with someone you want to invite to CopyForward.</p>
<p>You currently have <strong><?php echo count($active_codes); ?></strong> active invite code(s).</p>

<form method="POST" action="../../backend/handlers/handle_invite.php">
    <input type="hidden" name="action" value="generate">
    <label>Code expires in:</label>
    <select name="expires_days">
        <option value="1">1 day</option>
        <option value="3">3 days</option>
        <option value="7" selected>7 days</option>
        <option value="14">14 days</option>
        <option value="30">30 days</option>
    </select>
    <button type="submit">Generate Invite Code</button>
</form>

<br><br>

<h2>My Invite Codes</h2>
<?php if (empty($my_codes)): ?>
<p>You haven't created any invite codes yet.</p>
<?php else: ?>
<table>
    <tr>
        <th>Code</th>
        <th>Created</th>
        <th>Expires</th>
        <th>Status</th>
        <th>Used By</th>
        <th>Actions</th>
    </tr>
    <?php foreach ($my_codes as $code): 
        $is_expired = strtotime($code['expires_at']) < time();
        $status = $code['is_used'] ? 'used' : ($is_expired ? 'expired' : 'active');
    ?>
    <tr>
        <td><code style="font-size: 14px;"><?php echo htmlspecialchars($code['code']); ?></code></td>
        <td><?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($code['created_at']))); ?></td>
        <td><?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($code['expires_at']))); ?></td>
        <td>
            <?php if ($code['is_used']): ?>
                <span class="status-badge status-used">Used</span>
            <?php elseif ($is_expired): ?>
                <span class="status-badge status-expired">Expired</span>
            <?php else: ?>
                <span class="status-badge status-active">Active</span>
            <?php endif; ?>
        </td>
        <td>
            <?php if ($code['is_used'] && $code['used_by_name']): ?>
                <?php echo htmlspecialchars($code['used_by_name']); ?>
                <br><small>(<?php echo htmlspecialchars(date('M j, Y', strtotime($code['used_at']))); ?>)</small>
            <?php else: ?>
                -
            <?php endif; ?>
        </td>
        <td>
            <?php if ($status === 'active'): ?>
                <button class="copy-btn" onclick="copyCode('<?php echo htmlspecialchars($code['code']); ?>')">📋 Copy</button>
                <form method="POST" action="../../backend/handlers/handle_invite.php" style="display: inline;">
                    <input type="hidden" name="action" value="revoke">
                    <input type="hidden" name="code_id" value="<?php echo $code['code_id']; ?>">
                    <button type="submit" onclick="return confirm('Revoke this invite code?');" style="background-color: #f44336; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;">Revoke</button>
                </form>
            <?php else: ?>
                -
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<script>
function copyCode(code) {
    navigator.clipboard.writeText(code).then(function() {
        alert('Invite code copied to clipboard: ' + code);
    }, function() {
        prompt('Copy this invite code:', code);
    });
}
</script>

</body>
</html>