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

# This page allows members to view their content warnings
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

# Get member details
$member = get_member_by_id($pdo, $member_id);

# Get all warnings for this member
$warnings = get_member_warnings($pdo, $member_id);

# Get unacknowledged warnings
$unacknowledged = get_unacknowledged_warnings($pdo, $member_id);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Warnings - CopyForward</title>
    <meta charset="UTF-8">
    <style>
        .warning-card {
            border: 1px solid #f44336;
            padding: 15px;
            margin: 10px 0;
            background-color: #ffebee;
        }
        .warning-card.acknowledged {
            border-color: #9e9e9e;
            background-color: #f5f5f5;
        }
        .warning-count {
            font-size: 24px;
            color: #f44336;
        }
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
    </style>
</head>

<body>
<a href="home_page.php">← Return to Home</a>
<h1>My Content Warnings</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['pseudonym']); ?></p>

<br><br>

<h2>Warning Summary</h2>
<p>Total Warnings: <span class="warning-count"><?php echo $member['warning_count']; ?></span></p>
<?php if ($member['last_warning_at']): ?>
<p>Last Warning: <?php echo htmlspecialchars($member['last_warning_at']); ?></p>
<?php endif; ?>

<?php if (!empty($unacknowledged)): ?>
<div style="background-color: #fff3cd; border: 1px solid #ffc107; padding: 15px; margin: 20px 0;">
    <strong>⚠️ You have <?php echo count($unacknowledged); ?> unacknowledged warning(s).</strong>
    <p>Please review and acknowledge your warnings below.</p>
</div>
<?php endif; ?>

<br><br>

<h2>Warning History</h2>
<?php if (empty($warnings)): ?>
    <p style="color: green;">You have no warnings. Keep up the good work!</p>
<?php else: ?>
    <?php foreach ($warnings as $warning): ?>
        <div class="warning-card <?php echo $warning['acknowledged'] ? 'acknowledged' : ''; ?>">
            <p><strong>Date:</strong> <?php echo htmlspecialchars($warning['issued_at']); ?></p>
            <p><strong>Content Type:</strong> <?php echo ucfirst(htmlspecialchars($warning['content_type'])); ?></p>
            <p><strong>Reason:</strong> <?php echo htmlspecialchars($warning['reason']); ?></p>
            <p><strong>Issued By:</strong> <?php echo htmlspecialchars($warning['issued_by_name'] ?? 'Moderator'); ?></p>
            
            <?php if (!$warning['acknowledged']): ?>
                <form method="POST" action="../../backend/handlers/handle_warning.php">
                    <input type="hidden" name="action" value="acknowledge">
                    <input type="hidden" name="warning_id" value="<?php echo $warning['warning_id']; ?>">
                    <button type="submit" style="background-color: #4CAF50; color: white; padding: 8px 16px; border: none; cursor: pointer;">
                        I Acknowledge This Warning
                    </button>
                </form>
            <?php else: ?>
                <p style="color: green;">✓ Acknowledged</p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<br><br>

<h2>Understanding Warnings</h2>
<p>Warnings are issued when content you submit is found to be uncivil or violates our content guidelines.</p>
<ul>
    <li>Content that receives a warning is <strong>not published</strong> (blacklisted)</li>
    <li>Repeated warnings may result in account restrictions</li>
    <li>Please ensure all submissions follow community guidelines</li>
</ul>

<br><br>

<!-- Messages -->
<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>

</body>
</html>