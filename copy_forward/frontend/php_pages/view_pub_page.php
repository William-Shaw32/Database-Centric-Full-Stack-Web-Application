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
if (isset($_SESSION['member_id'])) {
    $has_downloaded = has_member_downloaded($pdo, $_SESSION['member_id'], $pub_id);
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

# Check if user is a Plagiarism Review Committee member
$is_plagiarism_committee_member = false;
$plagiarism_committee_id = null;
if (isset($_SESSION['member_id']) && function_exists('get_all_committees')) {
    try {
        $all_committees = get_all_committees($pdo);
        foreach ($all_committees as $comm) {
            if (strpos(strtolower($comm['committee_name']), 'plagiarism') !== false) {
                $plagiarism_committee_id = $comm['committee_id'];
                $is_plagiarism_committee_member = is_committee_member($pdo, $comm['committee_id'], $_SESSION['member_id']);
                break;
            }
        }
    } catch (PDOException $e) {
        $is_plagiarism_committee_member = false;
    }
}

# Check if there's an active plagiarism discussion for this publication
$active_discussion = null;
if (function_exists('get_committee_discussions') && $plagiarism_committee_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM plagiarism_discussions 
            WHERE pub_id = ? AND status NOT IN ('cleared', 'appeal_granted')
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->execute([$pub_id]);
        $active_discussion = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $active_discussion = null;
    }
}

# Check if user is author of a blacklisted publication (for appeal)
$can_appeal = false;
$blacklisted_discussion = null;
if ($is_author && $active_discussion && $active_discussion['status'] === 'blacklisted') {
    try {
        $stmt = $pdo->prepare("SELECT 1 FROM blacklist_appeals WHERE discussion_id = ?");
        $stmt->execute([$active_discussion['discussion_id']]);
        if (!$stmt->fetch()) {
            $can_appeal = true;
            $blacklisted_discussion = $active_discussion;
        }
    } catch (PDOException $e) {
        $can_appeal = false;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($publication['title']); ?> - CopyForward</title>
    <meta charset="UTF-8">
    <style>
        table {
            border-collapse: collapse;
        }
        th, td {
            padding: 14px 18px;
            font-size: 20px;
            text-align: center;
        }
        table td:first-child {
            text-align: left;
        }
        table a {
            color: #007bff;           
            text-decoration: none;    
            font-weight: 500;       
        }
        table a:hover {
            text-decoration: underline;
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
        .actions a {
            display: inline-block;
            padding: 8px 16px;
            margin: 4px 8px 4px 0;
            font-size: 16px;
            text-decoration: none;
            background-color: #4da3ff;
            color: #fff;
            border: 1px solid #004499;
            border-radius: 4px;
        }
        .actions a:hover {
            background-color: #007bff;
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
    </style>
</head>

<body>
<div class="nav-links">
    <a href="home_page.php">← Return to Home</a>
</div>
<h1><?php echo htmlspecialchars($publication['title']); ?></h1>

<?php if ($publication['moderation_status'] !== 'approved'): ?>
<p><strong>Status: This publication is pending moderation</strong></p>
<?php endif; ?>

<?php if ($publication['moderation_status'] === 'rejected'): ?>
<p><strong>Status: REJECTED</strong></p>
<p>Reason: <?php echo htmlspecialchars($publication['rejection_reason'] ?? 'No reason provided'); ?></p>
<?php endif; ?>

<?php if ($is_author && !empty($pending_updates)): ?>
<p><strong>Note: You have <?php echo count($pending_updates); ?> pending update(s) for this publication.</strong></p>
<?php endif; ?>

<?php if ($active_discussion && $active_discussion['status'] === 'blacklisted'): ?>
<p><strong>WARNING: This publication has been blacklisted for plagiarism.</strong></p>
<?php endif; ?>

<table border="1" cellpadding="5">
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

<!-- Actions Section -->
<div class="actions">
<?php if (isset($_SESSION['member_id'])): ?>
    <?php if ($publication['moderation_status'] === 'approved'): ?>
        <p><a href="../../backend/handlers/handle_download.php?pub_id=<?php echo $pub_id; ?>">Download this publication</a></p>
        <p><a href="donate_page.php?pub_id=<?php echo $pub_id; ?>">Donate to this publication</a></p>
    <?php endif; ?>

    <?php if ($is_author && $publication['moderation_status'] === 'approved'): ?>
        <p><a href="edit_pub_page.php?pub_id=<?php echo $pub_id; ?>">Submit Update for this publication</a></p>
    <?php endif; ?>
<?php else: ?>
    <p><a href="login_page.php">Log in</a> to download this publication or leave comments.</p>
<?php endif; ?>
</div>

<br>

<!-- Plagiarism Discussion Section (for committee members) -->
<?php if ($is_plagiarism_committee_member && $publication['moderation_status'] === 'approved' && !$is_author): ?>
<h2>Plagiarism Review Committee Actions</h2>

<?php if ($active_discussion): ?>
    <p>There is an active plagiarism discussion for this publication.</p>
    <p>Status: <strong><?php echo strtoupper(htmlspecialchars($active_discussion['status'])); ?></strong></p>
    <p><a href="discussion_page.php?discussion_id=<?php echo $active_discussion['discussion_id']; ?>">View Discussion</a></p>
<?php else: ?>
    <h3>Report Plagiarism</h3>
    <p>As a Plagiarism Review Committee member, you can initiate a plagiarism discussion for this publication.</p>
    <form method="POST" action="../../backend/handlers/handle_committee.php">
        <input type="hidden" name="action" value="create_discussion">
        <input type="hidden" name="committee_id" value="<?php echo $plagiarism_committee_id; ?>">
        <input type="hidden" name="pub_id" value="<?php echo $pub_id; ?>">
        
        <label>Discussion Title:</label><br>
        <input type="text" name="title" required size="60" placeholder="e.g., Suspected plagiarism in '<?php echo htmlspecialchars($publication['title']); ?>'"><br><br>
        
        <label>Description of Plagiarism Concern:</label><br>
        <textarea name="description" required rows="4" cols="60" placeholder="Describe the plagiarism concern, including any evidence or sources..."></textarea><br><br>
        
        <button type="submit">Start Plagiarism Discussion</button>
    </form>
<?php endif; ?>
<br>
<?php endif; ?>

<!-- Appeal Section (for blacklisted authors) -->
<?php if ($can_appeal): ?>
<h2>Appeal Blacklist Decision</h2>
<p>Your content has been blacklisted for plagiarism. You may appeal this decision to an independent committee.</p>
<form method="POST" action="../../backend/handlers/handle_committee.php">
    <input type="hidden" name="action" value="create_appeal">
    <input type="hidden" name="discussion_id" value="<?php echo $blacklisted_discussion['discussion_id']; ?>">
    
    <label>Reason for Appeal:</label><br>
    <textarea name="appeal_reason" required rows="5" cols="60" placeholder="Explain why you believe this decision should be reversed..."></textarea><br><br>
    
    <button type="submit">Submit Appeal</button>
</form>
<hr>
<?php endif; ?>

<!-- Active Discussion Notice (for users who downloaded) -->
<?php if ($has_downloaded && $active_discussion && in_array($active_discussion['status'], ['voting'])): ?>
<h2>Plagiarism Vote in Progress</h2>
<p>This publication is currently under review for plagiarism. As someone who downloaded this publication, you are eligible to vote.</p>
<p><a href="discussion_page.php?discussion_id=<?php echo $active_discussion['discussion_id']; ?>">View Discussion and Vote</a></p>
<br>
<?php endif; ?>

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
        <div style="border: 1px solid #ddd; padding: 10px; margin: 10px 0;">
            <p><strong><?php echo htmlspecialchars($comment['commenter_name']); ?></strong> 
               <small>(<?php echo htmlspecialchars($comment['created_at']); ?>)</small></p>
            <p><?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?></p>
            
            <?php if ($is_author): ?>
    <!-- Author can respond to comments (PUBLIC) -->
    <form method="POST" action="../../backend/handlers/handle_comment.php" style="margin-top: 10px;">
        <input type="hidden" name="pub_id" value="<?php echo $pub_id; ?>">
        <input type="hidden" name="parent_comment_id" value="<?php echo $comment['comment_id']; ?>">
        <input type="hidden" name="action" value="author_response">
        <textarea name="comment_text" rows="2" cols="40" required placeholder="Public response (visible to everyone)..."></textarea><br>
        <button type="submit">Post Public Response</button>
    </form>
    
    <!-- Author can send PRIVATE message to commenter -->
    <?php if ($comment['member_id'] != $member_id): ?>
    <details style="margin-top: 10px; background-color: #f5f5f5; padding: 10px; border-radius: 5px;">
        <summary style="cursor: pointer; color: #2196F3;"> Send Private Message to <?php echo htmlspecialchars($comment['commenter_name']); ?></summary>
        <form method="POST" action="../../backend/handlers/handle_message.php" style="margin-top: 10px;">
            <input type="hidden" name="action" value="send">
            <input type="hidden" name="recipient_id" value="<?php echo $comment['member_id']; ?>">
            <input type="hidden" name="related_pub_id" value="<?php echo $pub_id; ?>">
            <input type="hidden" name="related_comment_id" value="<?php echo $comment['comment_id']; ?>">
            <input type="hidden" name="redirect_to" value="view_pub_page.php?pub_id=<?php echo $pub_id; ?>">
            <input type="text" name="subject" value="Re: Your comment on <?php echo htmlspecialchars($publication['title']); ?>" 
                   style="width: 100%; padding: 5px; margin-bottom: 5px;" required><br>
            <textarea name="message_text" rows="3" style="width: 100%; padding: 5px;" required 
                      placeholder="Write a private message to this commenter..."></textarea><br>
            <small style="color: #666;">This message is private and only visible to you and <?php echo htmlspecialchars($comment['commenter_name']); ?>.</small><br><br>
            <button type="submit" style="background-color: #2196F3; color: white; border: none; padding: 8px 16px; cursor: pointer;">Send Private Message</button>
        </form>
    </details>
    <?php endif; ?>
<?php endif; ?>
            
            <!-- Display replies/author responses -->
            <?php if (!empty($comment['replies'])): ?>
                <?php foreach ($comment['replies'] as $reply): ?>
                    <div style="margin-left: 30px; border-left: 3px solid #007bff; padding: 10px; margin-top: 10px;">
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

<br><br>

<h2>Content</h2>
<div style="border: 1px solid #ccc; padding: 10px;">
    <?php echo nl2br(htmlspecialchars($publication['content'])); ?>
</div>

<!-- Messages -->
<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>

</body>
</html>