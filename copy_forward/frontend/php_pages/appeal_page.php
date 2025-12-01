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
# This page shows an appeal and allows the appeals committee to review and decide
session_start(); 
require_once "../../backend/db_config/db.php";
require_once "../../backend/helpers/query_functions.php";
require_once "../../backend/helpers/committee_functions.php";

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
$appeal_id = $_GET['appeal_id'] ?? null;

if ($appeal_id === null) {
    die("No appeal ID provided.");
}

# Get appeal details
$appeal = get_appeal_by_id($pdo, $appeal_id);
if (!$appeal) {
    die("Appeal not found.");
}

# Check if user is an appeals committee member
$is_committee_member = is_committee_member($pdo, $appeal['appeal_committee_id'], $member_id);

# Get committee members for quorum check
$committee_members = get_committee_members($pdo, $appeal['appeal_committee_id']);
$committee_size = count($committee_members);

# Get votes
$votes = get_appeal_votes($pdo, $appeal_id);
$vote_counts = get_appeal_vote_counts($pdo, $appeal_id);

# Check if user has voted
$user_voted = false;
foreach ($votes as $vote) {
    if ($vote['member_id'] == $member_id) {
        $user_voted = true;
        break;
    }
}

# Check if appeal can be decided (majority vote)
$can_decide = false;
$total_votes = $vote_counts['total_votes'] ?? 0;
$grant_votes = $vote_counts['grant_votes'] ?? 0;
$deny_votes = $vote_counts['deny_votes'] ?? 0;
$majority = ceil($committee_size / 2);

if ($total_votes >= $majority && $appeal['status'] === 'pending') {
    $can_decide = true;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Appeal: <?php echo htmlspecialchars($appeal['pub_title']); ?> - CopyForward</title>
    <meta charset="UTF-8">
</head>

<body>
<h1>Blacklist Appeal</h1>

<h2>Appeal Details</h2>
<table border="1" cellpadding="5">
    <tr>
        <td><strong>Publication:</strong></td>
        <td><a href="view_pub_page.php?pub_id=<?php echo $appeal['pub_id']; ?>"><?php echo htmlspecialchars($appeal['pub_title']); ?></a></td>
    </tr>
    <tr>
        <td><strong>Author:</strong></td>
        <td><?php echo htmlspecialchars($appeal['author_name']); ?></td>
    </tr>
    <tr>
        <td><strong>Original Discussion:</strong></td>
        <td><a href="discussion_page.php?discussion_id=<?php echo $appeal['discussion_id']; ?>"><?php echo htmlspecialchars($appeal['discussion_title']); ?></a></td>
    </tr>
    <tr>
        <td><strong>Appeal Committee:</strong></td>
        <td><?php echo htmlspecialchars($appeal['appeal_committee_name']); ?></td>
    </tr>
    <tr>
        <td><strong>Status:</strong></td>
        <td><strong><?php echo strtoupper(htmlspecialchars($appeal['status'])); ?></strong></td>
    </tr>
    <tr>
        <td><strong>Submitted:</strong></td>
        <td><?php echo htmlspecialchars($appeal['created_at']); ?></td>
    </tr>
    <?php if ($appeal['decided_at']): ?>
    <tr>
        <td><strong>Decided:</strong></td>
        <td><?php echo htmlspecialchars($appeal['decided_at']); ?></td>
    </tr>
    <?php endif; ?>
</table>

<h3>Author's Appeal Reason</h3>
<div style="border: 1px solid #ccc; padding: 10px; background-color: #f9f9f9;">
    <?php echo nl2br(htmlspecialchars($appeal['appeal_reason'])); ?>
</div>

<?php if ($appeal['decision_reason']): ?>
<h3>Committee Decision</h3>
<div style="border: 1px solid #ccc; padding: 10px; background-color: #f9f9f9;">
    <p><strong>Decision:</strong> <?php echo strtoupper(htmlspecialchars($appeal['status'])); ?></p>
    <p><?php echo nl2br(htmlspecialchars($appeal['decision_reason'])); ?></p>
</div>
<?php endif; ?>

<hr>

<?php if ($is_committee_member && $appeal['status'] === 'pending'): ?>
<h2>Committee Voting</h2>
<table border="1" cellpadding="5">
    <tr>
        <td><strong>Committee Size:</strong></td>
        <td><?php echo $committee_size; ?></td>
    </tr>
    <tr>
        <td><strong>Votes Cast:</strong></td>
        <td><?php echo $total_votes; ?></td>
    </tr>
    <tr>
        <td><strong>Votes to Grant:</strong></td>
        <td><?php echo $grant_votes; ?></td>
    </tr>
    <tr>
        <td><strong>Votes to Deny:</strong></td>
        <td><?php echo $deny_votes; ?></td>
    </tr>
    <tr>
        <td><strong>Majority Required:</strong></td>
        <td><?php echo $majority; ?></td>
    </tr>
</table>

<?php if (!$user_voted): ?>
<h3>Cast Your Vote</h3>
<form method="POST" action="../../backend/handlers/handle_committee.php">
    <input type="hidden" name="action" value="cast_appeal_vote">
    <input type="hidden" name="appeal_id" value="<?php echo $appeal_id; ?>">
    
    <input type="radio" name="vote" value="grant" id="vote_grant" required>
    <label for="vote_grant">Grant Appeal (restore publication)</label><br>
    
    <input type="radio" name="vote" value="deny" id="vote_deny">
    <label for="vote_deny">Deny Appeal (uphold blacklist)</label><br><br>
    
    <button type="submit">Submit Vote</button>
</form>
<?php else: ?>
<p><strong>You have already voted on this appeal.</strong></p>
<?php endif; ?>

<?php if ($can_decide): ?>
<hr>
<h3>Finalize Decision</h3>
<p>A majority of committee members have voted. You can now finalize the decision.</p>

<?php 
$suggested_decision = ($grant_votes > $deny_votes) ? 'granted' : 'denied';
?>

<form method="POST" action="../../backend/handlers/handle_committee.php">
    <input type="hidden" name="action" value="decide_appeal">
    <input type="hidden" name="appeal_id" value="<?php echo $appeal_id; ?>">
    
    <label>Decision:</label><br>
    <select name="decision" required>
        <option value="granted" <?php echo $suggested_decision === 'granted' ? 'selected' : ''; ?>>Grant Appeal (restore publication)</option>
        <option value="denied" <?php echo $suggested_decision === 'denied' ? 'selected' : ''; ?>>Deny Appeal (uphold blacklist)</option>
    </select><br><br>
    
    <label>Decision Explanation:</label><br>
    <textarea name="decision_reason" required rows="4" cols="60" placeholder="Explain the committee's decision..."></textarea><br><br>
    
    <button type="submit">Finalize Decision</button>
</form>
<?php endif; ?>

<h3>Votes Cast</h3>
<?php if (empty($votes)): ?>
<p>No votes cast yet.</p>
<?php else: ?>
<table border="1" cellpadding="5">
    <tr>
        <th>Member</th>
        <th>Vote</th>
        <th>Date</th>
    </tr>
    <?php foreach ($votes as $vote): ?>
    <tr>
        <td><?php echo htmlspecialchars($vote['voter_name']); ?></td>
        <td><?php echo strtoupper(htmlspecialchars($vote['vote'])); ?></td>
        <td><?php echo htmlspecialchars($vote['voted_at']); ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<?php endif; ?>

<hr>

<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>

<a href="committee_page.php?committee_id=<?php echo $appeal['appeal_committee_id']; ?>">Back to Appeals Committee</a><br><br>
<a href="committees_page.php">Back to Committees</a><br><br>
<a href="home_page.php">Return to Home</a>
</body>
</html>