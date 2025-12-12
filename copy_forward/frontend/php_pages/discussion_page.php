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

# This page shows a specific plagiarism discussion with posts and voting
# IMPORTANT: Only accessible to members who downloaded the publication (during voting)
# and committee members (during discussion phase)
session_start(); 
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
$discussion_id = $_GET['discussion_id'] ?? null;

if ($discussion_id === null) {
    die("No discussion ID provided.");
}

# Process any expired voting periods first
$expired = get_expired_voting_discussions($pdo);
foreach ($expired as $exp) {
    finalize_voting($pdo, $exp['discussion_id']);
}

# Get discussion details
$discussion = get_discussion_by_id($pdo, $discussion_id);
if (!$discussion) {
    die("Discussion not found.");
}

# Check if user is a committee member
$is_committee_member = is_committee_member($pdo, $discussion['committee_id'], $member_id);

# Check if user has downloaded the publication (eligible to vote and view during voting)
$has_downloaded = has_member_downloaded($pdo, $member_id, $discussion['pub_id']);

# Check if user is the author of the publication
$is_author = ($discussion['author_id'] == $member_id);

# ACCESS CONTROL:
# - Committee members can always view
# - During voting: only members who downloaded can view
# - Author can view (to see status and appeal if blacklisted)
$can_access = false;
if ($is_committee_member) {
    $can_access = true;
} elseif ($is_author) {
    $can_access = true;
} elseif ($has_downloaded && in_array($discussion['status'], ['voting', 'blacklisted', 'cleared', 'appealing', 'appeal_granted', 'appeal_denied'])) {
    $can_access = true;
}

if (!$can_access) {
    die("Access denied. Only committee members or members who downloaded this publication can view this discussion.");
}

# Check if user has already voted
$has_voted = has_member_voted($pdo, $discussion_id, $member_id);

# Get discussion posts
$posts = get_discussion_posts($pdo, $discussion_id);

# Get vote counts
$votes = get_vote_counts($pdo, $discussion_id);

# Get eligible voter count (members who downloaded)
$eligible_count = count_eligible_voters($pdo, $discussion['pub_id']);

# Check if voting is active and not expired
$voting_active = ($discussion['status'] === 'voting' && strtotime($discussion['voting_ends_at']) > time());

# Check if appeal exists
$has_appeal = discussion_has_appeal($pdo, $discussion_id);

# Calculate time remaining for voting
$time_remaining = '';
if ($voting_active) {
    $ends = strtotime($discussion['voting_ends_at']);
    $now = time();
    $diff = $ends - $now;
    $days = floor($diff / 86400);
    $hours = floor(($diff % 86400) / 3600);
    $time_remaining = "{$days} days, {$hours} hours remaining";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Discussion: <?php echo htmlspecialchars($discussion['title']); ?> - CopyForward</title>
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
        table {
            border-collapse: collapse;
            margin: 10px 0;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        table th {
            background-color: #f5f5f5;
        }
    </style>
</head>

<body>

<a href="home_page.php">Return to Home</a>
<a href="view_pub_page.php?pub_id=<?php echo $discussion['pub_id']; ?>">Back to Publication</a>
<a href="committees_page.php">Back to Committees</a>

<h1>Plagiarism Discussion</h1><br>
<h2><?php echo htmlspecialchars($discussion['title']); ?></h2>

<table border="1" cellpadding="5">
    <tr>
        <td><strong>Publication:</strong></td>
        <td><a href="view_pub_page.php?pub_id=<?php echo $discussion['pub_id']; ?>"><?php echo htmlspecialchars($discussion['pub_title']); ?></a> (ID: <?php echo $discussion['pub_id']; ?>)</td>
    </tr>
    <tr>
        <td><strong>Author:</strong></td>
        <td><?php echo htmlspecialchars($discussion['author_name']); ?></td>
    </tr>
    <tr>
        <td><strong>Committee:</strong></td>
        <td><?php echo htmlspecialchars($discussion['committee_name']); ?></td>
    </tr>
    <tr>
        <td><strong>Initiated By:</strong></td>
        <td><?php echo htmlspecialchars($discussion['initiator_name']); ?></td>
    </tr>
    <tr>
        <td><strong>Status:</strong></td>
        <td><strong><?php echo strtoupper(htmlspecialchars($discussion['status'])); ?></strong></td>
    </tr>
    <tr>
        <td><strong>Created:</strong></td>
        <td><?php echo htmlspecialchars($discussion['created_at']); ?></td>
    </tr>
    <?php if ($discussion['voting_started_at']): ?>
    <tr>
        <td><strong>Voting Started:</strong></td>
        <td><?php echo htmlspecialchars($discussion['voting_started_at']); ?></td>
    </tr>
    <tr>
        <td><strong>Voting Ends:</strong></td>
        <td><?php echo htmlspecialchars($discussion['voting_ends_at']); ?>
            <?php if ($voting_active): ?>
                <br><em>(<?php echo $time_remaining; ?>)</em>
            <?php endif; ?>
        </td>
    </tr>
    <?php endif; ?>
    <?php if ($discussion['voting_result']): ?>
    <tr>
        <td><strong>Result:</strong></td>
        <td><?php echo htmlspecialchars($discussion['voting_result']); ?></td>
    </tr>
    <?php endif; ?>
</table>

<h3>Plagiarism Concern Description</h3>
<div style="border: 1px solid #ccc; padding: 10px;">
    <?php echo nl2br(htmlspecialchars($discussion['description'])); ?>
</div>

<br>

<?php if ($discussion['status'] === 'blacklisted' && $is_author && !$has_appeal): ?>
<h2>Blacklist Decision - Your Options</h2>
<p><strong>Your content has been blacklisted for plagiarism.</strong> You have received a plagiarism strike. You have two options:</p>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 20px 0;">
    <!-- Option 1: File Appeal -->
    <div style="border: 2px solid #007bff; padding: 20px; border-radius: 5px; background-color: #f8f9fa;">
        <h3 style="margin-top: 0; color: #007bff;">📝 Option 1: File an Appeal</h3>
        <p><strong>Appeal to an independent committee to review this decision.</strong></p>
        <ul style="text-align: left;">
            <li>Provide evidence this is not plagiarism</li>
            <li>Appeals Committee will review and vote</li>
            <li>If granted: Publication restored, strike removed</li>
            <li>If denied: Blacklist remains</li>
        </ul>
        <form method="POST" action="../../backend/handlers/handle_committee.php">
            <input type="hidden" name="action" value="create_appeal">
            <input type="hidden" name="discussion_id" value="<?php echo $discussion_id; ?>">
            
            <label><strong>Reason for Appeal:</strong></label><br>
            <textarea name="appeal_reason" required rows="5" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;" placeholder="Explain why you believe this decision should be reversed..."></textarea><br><br>
            
            <button type="submit" style="background-color: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: bold;">Submit Appeal</button>
        </form>
    </div>
    
    <!-- Option 2: Accept Blacklist -->
    <div style="border: 2px solid #dc3545; padding: 20px; border-radius: 5px; background-color: #fff5f5;">
        <h3 style="margin-top: 0; color: #dc3545;">✓ Option 2: Accept the Decision</h3>
        <p><strong>Acknowledge the blacklist and move forward.</strong></p>
        <ul style="text-align: left;">
            <li>Publication remains rejected</li>
            <li>Plagiarism strike remains on your record</li>
            <li>No further action needed</li>
            <li>Shows you accept the committee's judgment</li>
        </ul>
        <p style="margin-top: 40px;"><em>By accepting, you acknowledge this decision is final and will not file an appeal.</em></p>
        <form method="POST" action="../../backend/handlers/handle_committee.php" onsubmit="return confirm('Are you sure you want to accept this blacklist decision? This cannot be undone and the plagiarism strike will remain on your record.');">
            <input type="hidden" name="action" value="accept_blacklist">
            <input type="hidden" name="discussion_id" value="<?php echo $discussion_id; ?>">
            
            <button type="submit" style="background-color: #dc3545; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: bold;">Accept Blacklist Decision</button>
        </form>
    </div>
</div>
<br>
<?php endif; ?>

<?php if ($discussion['status'] === 'accepted' && $is_author): ?>
<div style="background-color: #f8d7da; border: 2px solid #dc3545; padding: 15px; border-radius: 5px; margin: 15px 0;">
    <h3 style="color: #dc3545; margin-top: 0;">✓ Blacklist Decision Accepted</h3>
    <p>You have accepted the blacklist decision. The plagiarism strike remains on your record.</p>
    <p>This decision is final and no appeal can be filed.</p>
</div>
<br>
<?php endif; ?>

<?php if ($has_appeal): ?>
<p><strong>Note:</strong> An appeal has been submitted for this case.</p>
<hr>
<?php endif; ?>

<h2>Voting Status</h2>
<p><strong>Eligible Voters:</strong> <?php echo $eligible_count; ?> members (those who downloaded this publication)</p>

<table border="1" cellpadding="5">
    <tr>
        <td><strong>Total Votes Cast:</strong></td>
        <td><?php echo $votes['total_votes'] ?? 0; ?></td>
    </tr>
    <tr>
        <td><strong>Votes to Blacklist:</strong></td>
        <td><?php echo $votes['blacklist_votes'] ?? 0; ?></td>
    </tr>
    <tr>
        <td><strong>Votes to Clear:</strong></td>
        <td><?php echo $votes['clear_votes'] ?? 0; ?></td>
    </tr>
    <tr>
        <td><strong>Required for Blacklist:</strong></td>
        <td>Two-thirds (2/3) of votes cast</td>
    </tr>
</table>

<?php 
$total = $votes['total_votes'] ?? 0;
$blacklist = $votes['blacklist_votes'] ?? 0;
if ($total > 0) {
    $threshold = ceil($total * 2 / 3);
    $remaining = max(0, $threshold - $blacklist);
    $percentage = round(($blacklist / $total) * 100, 1);
    echo "<p>Current blacklist percentage: {$percentage}% ({$blacklist}/{$total}). Need {$remaining} votes for blacklist.</p>";
}
?>

<?php if ($voting_active): ?>
    <?php if ($has_downloaded && !$has_voted && !$is_author): ?>
    <h3>Cast Your Vote</h3>
    <p>You have downloaded this publication and are eligible to vote.</p>
    <form method="POST" action="../../backend/handlers/handle_committee.php">
        <input type="hidden" name="action" value="cast_vote">
        <input type="hidden" name="discussion_id" value="<?php echo $discussion_id; ?>">
        
        <input type="radio" name="vote" value="blacklist" id="vote_blacklist" required>
        <label for="vote_blacklist">Blacklist (plagiarism confirmed)</label><br>
        
        <input type="radio" name="vote" value="clear" id="vote_clear">
        <label for="vote_clear">Clear (not plagiarism)</label><br><br>
        
        <button type="submit">Submit Vote</button>
    </form>
    <?php elseif ($has_voted): ?>
    <p><strong>You have already voted on this discussion.</strong></p>
    <?php elseif ($is_author): ?>
    <p><strong>You cannot vote on discussions about your own content.</strong></p>
    <?php elseif (!$has_downloaded): ?>
    <p><strong>You must download this publication to be eligible to vote.</strong></p>
    <?php endif; ?>
    
    <?php if (is_administrator($pdo, $member_id)): ?>
    <div style="background: #fff3cd; border: 1px solid #ffc107; padding: 10px; margin: 10px 0;">
        <h3 style="margin-top: 0;">⚡ Admin: Finalize Vote Now</h3>
        <p><strong>WARNING:</strong> This will immediately finalize the vote, bypassing the timer.</p>
        <p>Current votes: <?php echo $votes['blacklist_votes']; ?> blacklist, <?php echo $votes['clear_votes']; ?> clear</p>
        <form method="POST" action="../../backend/handlers/handle_committee.php" style="display: inline;" onsubmit="return confirm('Are you sure you want to finalize this vote now? This will immediately process the results.');">
            <input type="hidden" name="action" value="finalize_vote">
            <input type="hidden" name="discussion_id" value="<?php echo $discussion_id; ?>">
            <button type="submit" style="background: #ffc107; color: black; font-weight: bold;">Finalize Vote Now (Skip Timer)</button>
        </form>
    </div>
    <?php endif; ?>
<?php elseif ($discussion['status'] === 'discussion' && $is_committee_member): ?>
<h3>Call for Vote</h3>
<p>As a committee member, you can initiate voting on this discussion. Once voting starts, all members who have downloaded this publication will be able to view this discussion and cast their vote.</p>
<form method="POST" action="../../backend/handlers/handle_committee.php">
    <input type="hidden" name="action" value="start_voting">
    <input type="hidden" name="discussion_id" value="<?php echo $discussion_id; ?>">
    
    <label>Voting Period (days):</label>
    <select name="voting_days">
        <option value="1">1 day</option>
        <option value="3">3 days</option>
        <option value="7" selected>7 days</option>
        <option value="14">14 days</option>
    </select><br><br>
    
    <button type="submit">Start Voting</button>
</form>
<?php endif; ?>

<br>

<h2>Committee Discussion</h2>
<p><em>Discussion posts are recorded by CFP and visible to committee members and eligible voters.</em></p>

<?php if ($is_committee_member && in_array($discussion['status'], ['discussion', 'voting'])): ?>
<h3>Add Discussion Post</h3>
<form method="POST" action="../../backend/handlers/handle_committee.php">
    <input type="hidden" name="action" value="add_post">
    <input type="hidden" name="discussion_id" value="<?php echo $discussion_id; ?>">
    
    <textarea name="content" required rows="4" cols="60" placeholder="Add your analysis or comments about this plagiarism case..."></textarea><br><br>
    
    <button type="submit">Post</button>
</form>
<br>
<?php endif; ?>

<h2>Discussion Posts</h2>
<?php if (empty($posts)): ?>
<p>No discussion posts yet.</p>
<?php else: ?>
<?php foreach ($posts as $post): ?>
<div style="border: 1px solid #ccc; padding: 10px; margin: 10px 0;">
    <p><strong><?php echo htmlspecialchars($post['author_name']); ?></strong> 
       <small>(<?php echo htmlspecialchars($post['created_at']); ?>)</small></p>
    <p><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>
</div>
<?php endforeach; ?>
<?php endif; ?>

<br>

<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>

</body>
</html>