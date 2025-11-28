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
# This is the moderation page for moderators and administrators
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

# Check if user is moderator or administrator
if (!is_moderator($pdo, $_SESSION['member_id'])) {
    die("Access denied. Only moderators and administrators can access this page.");
}

$is_admin = is_administrator($pdo, $_SESSION['member_id']);

# Get pending publications
$pending_publications = get_pending_publications($pdo);

# Get pending updates
$pending_updates = get_pending_updates($pdo);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Content Moderation - CopyForward</title>
    <meta charset="UTF-8">
    <style>
        .pending-item {
            border: 1px solid #ddd;
            padding: 15px;
            margin: 10px 0;
            background-color: #fafafa;
        }
        .content-preview {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #ccc;
            padding: 10px;
            background-color: #fff;
            margin: 10px 0;
        }
        .warning-badge {
            background-color: #ff6b6b;
            color: white;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 12px;
        }
        .action-buttons {
            margin-top: 10px;
        }
        .action-buttons button {
            margin-right: 10px;
            padding: 8px 16px;
        }
        .approve-btn {
            background-color: #4CAF50;
            color: white;
            border: none;
            cursor: pointer;
        }
        .reject-btn {
            background-color: #f44336;
            color: white;
            border: none;
            cursor: pointer;
        }
    </style>
</head>

<body>
<h1>Content Moderation Dashboard</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['pseudonym']); ?> 
   (<?php echo $is_admin ? 'Administrator' : 'Moderator'; ?>)</p>

<hr>

<!-- Navigation -->
<h2>Navigation</h2>
<ul>
    <li><a href="home_page.php">Home</a></li>
    <?php if ($is_admin): ?>
    <li><a href="admin_page.php">Administrator Panel</a></li>
    <?php endif; ?>
</ul>

<hr>

<!-- Pending Publications Section -->
<h2>Pending Publications (<?php echo count($pending_publications); ?>)</h2>
<?php if (empty($pending_publications)): ?>
    <p>No pending publications to review.</p>
<?php else: ?>
    <?php foreach ($pending_publications as $pub): ?>
        <div class="pending-item">
            <h3><?php echo htmlspecialchars($pub['title']); ?></h3>
            <p>
                <strong>Author:</strong> <?php echo htmlspecialchars($pub['author_name'] ?? 'Unknown'); ?>
                <?php if ($pub['warning_count'] > 0): ?>
                    <span class="warning-badge"><?php echo $pub['warning_count']; ?> warning(s)</span>
                <?php endif; ?>
            </p>
            <p><strong>Topic:</strong> <?php echo htmlspecialchars($pub['topic'] ?? 'N/A'); ?></p>
            <p><strong>Submitted:</strong> <?php echo htmlspecialchars($pub['upload_time']); ?></p>
            
            <div class="content-preview">
                <strong>Content Preview:</strong><br>
                <?php echo nl2br(htmlspecialchars(substr($pub['content'], 0, 1000))); ?>
                <?php if (strlen($pub['content']) > 1000): ?>
                    <br><em>... (content truncated)</em>
                <?php endif; ?>
            </div>
            
            <div class="action-buttons">
                <form method="POST" action="../../backend/handlers/handle_moderation.php" style="display: inline;">
                    <input type="hidden" name="action" value="approve_publication">
                    <input type="hidden" name="pub_id" value="<?php echo $pub['pub_id']; ?>">
                    <button type="submit" class="approve-btn">Approve</button>
                </form>
                
                <form method="POST" action="../../backend/handlers/handle_moderation.php" style="display: inline;">
                    <input type="hidden" name="action" value="reject_publication">
                    <input type="hidden" name="pub_id" value="<?php echo $pub['pub_id']; ?>">
                    <input type="hidden" name="author_id" value="<?php echo $pub['author_id']; ?>">
                    <input type="text" name="rejection_reason" placeholder="Reason for rejection (required)" required style="width: 300px;">
                    <button type="submit" class="reject-btn">Reject & Warn Author</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<hr>

<!-- Pending Updates Section -->
<h2>Pending Publication Updates (<?php echo count($pending_updates); ?>)</h2>
<p><em>These are updates submitted by authors in response to reader comments.</em></p>
<?php if (empty($pending_updates)): ?>
    <p>No pending updates to review.</p>
<?php else: ?>
    <?php foreach ($pending_updates as $update): ?>
        <div class="pending-item">
            <h3>Update for: <?php echo htmlspecialchars($update['original_title']); ?></h3>
            <p>
                <strong>Author:</strong> <?php echo htmlspecialchars($update['author_name'] ?? 'Unknown'); ?>
                <?php if ($update['warning_count'] > 0): ?>
                    <span class="warning-badge"><?php echo $update['warning_count']; ?> warning(s)</span>
                <?php endif; ?>
            </p>
            <p><strong>Update Reason:</strong> <?php echo htmlspecialchars($update['update_reason'] ?? 'Not specified'); ?></p>
            <p><strong>Submitted:</strong> <?php echo htmlspecialchars($update['submitted_at']); ?></p>
            
            <h4>Proposed Changes:</h4>
            <p><strong>New Title:</strong> <?php echo htmlspecialchars($update['new_title']); ?></p>
            <p><strong>New Topic:</strong> <?php echo htmlspecialchars($update['new_topic'] ?? 'N/A'); ?></p>
            
            <div class="content-preview">
                <strong>New Content:</strong><br>
                <?php echo nl2br(htmlspecialchars(substr($update['new_content'], 0, 1000))); ?>
                <?php if (strlen($update['new_content']) > 1000): ?>
                    <br><em>... (content truncated)</em>
                <?php endif; ?>
            </div>
            
            <p><a href="view_pub_page.php?pub_id=<?php echo $update['pub_id']; ?>" target="_blank">View Original Publication</a></p>
            
            <div class="action-buttons">
                <form method="POST" action="../../backend/handlers/handle_moderation.php" style="display: inline;">
                    <input type="hidden" name="action" value="approve_update">
                    <input type="hidden" name="update_id" value="<?php echo $update['update_id']; ?>">
                    <button type="submit" class="approve-btn">Approve & Apply Update</button>
                </form>
                
                <form method="POST" action="../../backend/handlers/handle_moderation.php" style="display: inline;">
                    <input type="hidden" name="action" value="reject_update">
                    <input type="hidden" name="update_id" value="<?php echo $update['update_id']; ?>">
                    <input type="hidden" name="author_id" value="<?php echo $update['author_id']; ?>">
                    <input type="text" name="rejection_reason" placeholder="Reason for rejection (required)" required style="width: 300px;">
                    <button type="submit" class="reject-btn">Reject & Warn Author</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<hr>

<!-- Pending Charity Suggestions Section -->
<?php $pending_suggestions = get_pending_charity_suggestions($pdo); ?>
<h2>Pending Charity Suggestions (<?php echo count($pending_suggestions); ?>)</h2>
<p><em>Members can suggest children's charities for the donation system.</em></p>
<?php if (empty($pending_suggestions)): ?>
    <p>No pending charity suggestions to review.</p>
<?php else: ?>
    <?php foreach ($pending_suggestions as $suggestion): ?>
        <div class="pending-item" style="border-color: #9c27b0;">
            <h3><?php echo htmlspecialchars($suggestion['charity_name']); ?></h3>
            <p><strong>Description:</strong> <?php echo htmlspecialchars($suggestion['description']); ?></p>
            <p><strong>Suggested By:</strong> <?php echo htmlspecialchars($suggestion['suggester_name'] ?? 'Unknown'); ?></p>
            <p><strong>Submitted:</strong> <?php echo htmlspecialchars($suggestion['suggested_at']); ?></p>
            
            <div class="action-buttons">
                <form method="POST" action="../../backend/handlers/handle_moderation.php" style="display: inline;">
                    <input type="hidden" name="action" value="approve_charity">
                    <input type="hidden" name="suggestion_id" value="<?php echo $suggestion['suggestion_id']; ?>">
                    <button type="submit" class="approve-btn">Approve Charity</button>
                </form>
                
                <form method="POST" action="../../backend/handlers/handle_moderation.php" style="display: inline;">
                    <input type="hidden" name="action" value="reject_charity">
                    <input type="hidden" name="suggestion_id" value="<?php echo $suggestion['suggestion_id']; ?>">
                    <button type="submit" class="reject-btn">Reject</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<hr>

<!-- Messages -->
<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>

</body>
</html>