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
# This is the frontend php file for viewing a single publication with comments
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../../backend/db_config/db.php";
require_once "../../backend/helpers/query_functions.php";

$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

$pub_id = $_GET['pub_id'] ?? null;

if ($pub_id === null) {
    die("No publication ID provided.");
}

# Get publication details
$pub_query = $pdo->prepare("
    SELECT p.*, m.pseudonym AS author_name, m.member_id AS author_id
    FROM publications p
    LEFT JOIN members m ON p.author_id = m.member_id
    WHERE p.pub_id = ?
");
$pub_query->execute([$pub_id]);
$publication = $pub_query->fetch(PDO::FETCH_ASSOC);

if (!$publication) {
    die("Publication not found.");
}

# Check if current user is the author
$is_author = isset($_SESSION['member_id']) && $_SESSION['member_id'] == $publication['author_id'];

# Only show publication if approved OR if current user is the author
if ($publication['moderation_status'] !== 'approved' && !$is_author) {
    die("This publication is not available.");
}

# Check if current user has downloaded this publication (required to comment)
$has_downloaded = false;
$download_info = null;
if (isset($_SESSION['member_id'])) {
    $has_downloaded = has_member_downloaded($pdo, $_SESSION['member_id'], $pub_id);
    $download_info = get_download_limit_info($pdo, $_SESSION['member_id']);
}

# Get download count
$download_count = 0;
try {
    $download_query = $pdo->prepare("SELECT COUNT(*) AS download_count FROM download_Rel WHERE pub_id = ?");
    $download_query->execute([$pub_id]);
    $download_count = $download_query->fetch(PDO::FETCH_ASSOC)['download_count'];
} catch (PDOException $e) {
    $download_count = 0;
}

# Get total donations for this publication
$total_donations = 0;
try {
    $donation_query = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) AS total_donations FROM donations WHERE pub_id = ?");
    $donation_query->execute([$pub_id]);
    $total_donations = $donation_query->fetch(PDO::FETCH_ASSOC)['total_donations'];
} catch (PDOException $e) {
    $total_donations = 0;
}

# Get comments for this publication
$comments = [];
try {
    $comments = get_comments_for_publication($pdo, $pub_id);
} catch (PDOException $e) {
    $comments = [];
}

# Organize comments into threads (parent comments with their replies)
$comment_threads = [];
$replies = [];
foreach ($comments as $comment) {
    if ($comment['parent_comment_id'] === null) {
        $comment_threads[$comment['comment_id']] = $comment;
        $comment_threads[$comment['comment_id']]['replies'] = [];
    } else {
        $replies[] = $comment;
    }
}
# Attach replies to parent comments
foreach ($replies as $reply) {
    if (isset($comment_threads[$reply['parent_comment_id']])) {
        $comment_threads[$reply['parent_comment_id']]['replies'][] = $reply;
    }
}

# Check for pending updates
$pending_updates = [];
if ($is_author) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM publication_updates WHERE pub_id = ? AND moderation_status = 'pending'");
        $stmt->execute([$pub_id]);
        $pending_updates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $pending_updates = [];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($publication['title']); ?> - CopyForward</title>
    <meta charset="UTF-8">
    <style>
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
            padding: 5px 10px;
            border-radius: 3px;
            margin-bottom: 15px;
            display: inline-block;
        }
        .pending-notice {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            padding: 10px;
            margin: 10px 0;
        }
    </style>
</head>

<body>
<h1><?php echo htmlspecialchars($publication['title']); ?></h1>

<?php if ($publication['moderation_status'] !== 'approved'): ?>
<div class="status-pending">
    â³ This publication is pending moderation
</div>
<?php endif; ?>

<?php if ($is_author && !empty($pending_updates)): ?>
<div class="pending-notice">
    <strong>â„¹ï¸ You have <?php echo count($pending_updates); ?> pending update(s) for this publication.</strong>
</div>
<?php endif; ?>

<table border="0" cellpadding="5">
    <tr>
        <td><strong>Author:</strong></td>
        <td><a href="author_page.php?member_id=<?php echo $publication['author_id']; ?>"><?php echo htmlspecialchars($publication['author_name'] ?? 'Unknown'); ?></a></td>
    </tr>
    <tr>
        <td><strong>Topic:</strong></td>
        <td><?php echo htmlspecialchars($publication['topic'] ?? 'N/A'); ?></td>
    </tr>
    <tr>
        <td><strong>Uploaded:</strong></td>
        <td><?php echo htmlspecialchars($publication['upload_time']); ?></td>
    </tr>
    <tr>
        <td><strong>Downloads:</strong></td>
        <td><?php echo $download_count; ?></td>
    </tr>
    <tr>
        <td><strong>Total Donations:</strong></td>
        <td>$<?php echo number_format($total_donations, 2); ?></td>
    </tr>

</table>

<hr>

<h2>Content</h2>
<div style="border: 1px solid #ccc; padding: 10px; background-color: #f9f9f9;">
    <?php echo nl2br(htmlspecialchars($publication['content'])); ?>
</div>

<hr>

<!-- Actions Section -->
<h2>Actions</h2>
<?php if (isset($_SESSION['member_id'])): ?>
    <?php if ($publication['moderation_status'] === 'approved'): ?>
        <?php if ($has_downloaded): ?>
            <p style="color: green;">✓ You have downloaded this publication.</p>
        <?php elseif ($download_info && $download_info['can_download']): ?>
            <p><a href="../../backend/handlers/handle_download.php?pub_id=<?php echo $pub_id; ?>">Download this publication</a>
            <?php if ($download_info['has_contributed']): ?>
                <small>(Daily downloads: <?php echo $download_info['remaining']; ?> remaining)</small>
            <?php else: ?>
                <small>(Weekly downloads: <?php echo $download_info['remaining']; ?> remaining)</small>
            <?php endif; ?>
            </p>
        <?php else: ?>
            <p style="color: orange;">
                <?php if ($download_info['has_contributed']): ?>
                    ⚠ Daily download limit reached. Try again tomorrow.
                <?php else: ?>
                    ⚠ Weekly download limit reached. <a href="donate_page.php?pub_id=<?php echo $pub_id; ?>">Make a donation</a> to unlock daily downloads!
                <?php endif; ?>
            </p>
        <?php endif; ?>
        
        <p><a href="donate_page.php?pub_id=<?php echo $pub_id; ?>">Donate to this publication</a>
        <?php if (!$download_info['has_contributed']): ?>
            <small style="color: #4CAF50;">(Unlock daily downloads!)</small>
        <?php endif; ?>
        </p>
    <?php endif; ?>

    <?php if ($is_author && $publication['moderation_status'] === 'approved'): ?>
        <p><a href="edit_pub_page.php?pub_id=<?php echo $pub_id; ?>">Submit Update for this publication</a></p>
    <?php endif; ?>
<?php else: ?>
    <p><a href="login_page.php">Log in</a> to download this publication or leave comments.</p>
<?php endif; ?>

<hr>

<!-- Comments Section (only for approved publications) -->
<?php if ($publication['moderation_status'] === 'approved'): ?>
<h2>Comments</h2>

<?php if ($has_downloaded && !$is_author): ?>
    <h3>Add a Comment</h3>
    <form method="POST" action="../../backend/handlers/handle_comment.php">
        <input type="hidden" name="pub_id" value="<?php echo $pub_id; ?>">
        <input type="hidden" name="action" value="add_comment">
        <textarea name="comment_text" rows="4" cols="50" required placeholder="Write your comment here..."></textarea><br><br>
        <button type="submit">Submit Comment</button>
    </form>
    <br>
<?php elseif (isset($_SESSION['member_id']) && !$is_author && !$has_downloaded): ?>
    <p><em>You must download this publication before you can comment on it.</em></p>
<?php endif; ?>

<?php if (empty($comment_threads)): ?>
    <p>No comments yet.</p>
<?php else: ?>
    <?php foreach ($comment_threads as $comment): ?>
        <div style="border: 1px solid #ddd; padding: 10px; margin: 10px 0; background-color: #fafafa;">
            <p><strong><?php echo htmlspecialchars($comment['commenter_name']); ?></strong> 
               <small>(<?php echo htmlspecialchars($comment['created_at']); ?>)</small></p>
            <p><?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?></p>
            
            <?php if ($is_author): ?>
                <!-- Author can respond to comments -->
                <form method="POST" action="../../backend/handlers/handle_comment.php" style="margin-top: 10px;">
                    <input type="hidden" name="pub_id" value="<?php echo $pub_id; ?>">
                    <input type="hidden" name="parent_comment_id" value="<?php echo $comment['comment_id']; ?>">
                    <input type="hidden" name="action" value="author_response">
                    <textarea name="comment_text" rows="2" cols="40" required placeholder="Author response..."></textarea><br>
                    <button type="submit">Respond</button>
                </form>
            <?php endif; ?>
            
            <!-- Display replies/author responses -->
            <?php if (!empty($comment['replies'])): ?>
                <?php foreach ($comment['replies'] as $reply): ?>
                    <div style="margin-left: 30px; border-left: 3px solid #007bff; padding: 10px; margin-top: 10px; background-color: #e8f4ff;">
                        <p><strong><?php echo htmlspecialchars($reply['commenter_name']); ?></strong>
                           <?php if ($reply['is_author_response']): ?>
                               <em>(Author Response)</em>
                           <?php endif; ?>
                           <small>(<?php echo htmlspecialchars($reply['created_at']); ?>)</small></p>
                        <p><?php echo nl2br(htmlspecialchars($reply['comment_text'])); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<?php endif; ?>

<hr>

<!-- Messages -->
<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>

<a href="home_page.php">Return to Home</a>
</body>
</html>