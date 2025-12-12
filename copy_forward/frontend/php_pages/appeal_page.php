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

# This page shows an appeal and allows the appeals committee to review and decide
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
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #007bff;
            padding-bottom: 10px;
            margin-top: 0;
        }
        h2 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 8px;
            margin-top: 30px;
        }
        h3 {
            color: #555;
            margin-top: 25px;
            font-size: 18px;
        }
        a {
            color: #007bff;
            text-decoration: none;
            font-weight: 500;
        }
        a:hover {
            color: #005bbb;
            text-decoration: underline;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th {
            background-color: #007bff;
            color: white;
            font-weight: bold;
            text-align: center;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        tr:hover {
            background-color: #e9ecef;
        }
        .info-table td:first-child {
            background-color: #f8f9fa;
            font-weight: bold;
            width: 200px;
        }
        .status-pending {
            color: #ffc107;
            font-weight: bold;
        }
        .status-granted {
            color: #28a745;
            font-weight: bold;
        }
        .status-denied {
            color: #dc3545;
            font-weight: bold;
        }
        .appeal-reason-box {
            border: 2px solid #007bff;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 5px;
            margin: 15px 0;
            line-height: 1.6;
        }
        .decision-box {
            border: 2px solid #28a745;
            padding: 20px;
            background-color: #d4edda;
            border-radius: 5px;
            margin: 15px 0;
        }
        .decision-box.denied {
            border-color: #dc3545;
            background-color: #f8d7da;
        }
        .voting-section {
            background-color: #fff3cd;
            border: 2px solid #ffc107;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .finalize-section {
            background-color: #d1ecf1;
            border: 2px solid #17a2b8;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
        }
        form {
            margin: 15px 0;
        }
        label {
            display: block;
            margin: 10px 0 5px 0;
            font-weight: bold;
            color: #333;
        }
        input[type="radio"] {
            margin-right: 8px;
        }
        select {
            padding: 8px 12px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 4px;
            margin: 5px 0;
            width: 100%;
            max-width: 400px;
        }
        textarea {
            width: 100%;
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-family: Arial, sans-serif;
            resize: vertical;
        }
        button {
            background-color: #007bff;
            color: white;
            padding: 12px 24px;
            font-size: 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            margin: 10px 5px 10px 0;
        }
        button:hover {
            background-color: #005bbb;
        }
        button[type="submit"] {
            background-color: #28a745;
        }
        button[type="submit"]:hover {
            background-color: #218838;
        }
        .nav-links {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }
        .nav-links a {
            display: inline-block;
            margin-right: 20px;
            margin-bottom: 10px;
        }
        .success-message {
            background-color: #d4edda;
            border: 1px solid #28a745;
            color: #155724;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
        }
        .error-message {
            background-color: #f8d7da;
            border: 1px solid #dc3545;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
        }
        .vote-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 14px;
        }
        .vote-grant {
            background-color: #28a745;
            color: white;
        }
        .vote-deny {
            background-color: #dc3545;
            color: white;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 15px 0;
        }
        .stat-card {
            background-color: #f8f9fa;
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
        }
        .stat-card strong {
            display: block;
            color: #007bff;
            font-size: 24px;
            margin-top: 5px;
        }
        hr {
            border: none;
            border-top: 1px solid #ddd;
            margin: 30px 0;
        }
    </style>
</head>

<body>
<div class="container">
<h1>Blacklist Appeal</h1>

<h2>Appeal Details</h2>
<table class="info-table">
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
        <td>
            <span class="status-<?php echo strtolower($appeal['status']); ?>">
                <?php echo strtoupper(htmlspecialchars($appeal['status'])); ?>
            </span>
        </td>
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
<div class="appeal-reason-box">
    <?php echo nl2br(htmlspecialchars($appeal['appeal_reason'])); ?>
</div>

<?php if ($appeal['decision_reason']): ?>
<h3>Committee Decision</h3>
<div class="decision-box <?php echo $appeal['status'] === 'denied' ? 'denied' : ''; ?>">
    <p><strong>Decision:</strong> 
        <span class="status-<?php echo strtolower($appeal['status']); ?>">
            <?php echo strtoupper(htmlspecialchars($appeal['status'])); ?>
        </span>
    </p>
    <p><?php echo nl2br(htmlspecialchars($appeal['decision_reason'])); ?></p>
</div>
<?php endif; ?>

<hr>

<?php if ($is_committee_member && $appeal['status'] === 'pending'): ?>
<h2>Committee Voting</h2>

<div class="stats-grid">
    <div class="stat-card">
        <div>Committee Size</div>
        <strong><?php echo $committee_size; ?></strong>
    </div>
    <div class="stat-card">
        <div>Votes Cast</div>
        <strong><?php echo $total_votes; ?></strong>
    </div>
    <div class="stat-card">
        <div>Grant Votes</div>
        <strong style="color: #28a745;"><?php echo $grant_votes; ?></strong>
    </div>
    <div class="stat-card">
        <div>Deny Votes</div>
        <strong style="color: #dc3545;"><?php echo $deny_votes; ?></strong>
    </div>
    <div class="stat-card">
        <div>Majority Required</div>
        <strong><?php echo $majority; ?></strong>
    </div>
</div>

<?php if (!$user_voted): ?>
<div class="voting-section">
    <h3 style="margin-top: 0;">Cast Your Vote</h3>
    <form method="POST" action="../../backend/handlers/handle_committee.php">
        <input type="hidden" name="action" value="cast_appeal_vote">
        <input type="hidden" name="appeal_id" value="<?php echo $appeal_id; ?>">
        
        <label style="cursor: pointer;">
            <input type="radio" name="vote" value="grant" id="vote_grant" required>
            <strong>Grant Appeal</strong> - Restore publication and remove plagiarism strike
        </label><br>
        
        <label style="cursor: pointer;">
            <input type="radio" name="vote" value="deny" id="vote_deny">
            <strong>Deny Appeal</strong> - Uphold blacklist decision and keep strike
        </label><br><br>
        
        <button type="submit">Submit Vote</button>
    </form>
</div>
<?php else: ?>
<div class="voting-section">
    <p><strong>✓ You have already voted on this appeal.</strong></p>
</div>
<?php endif; ?>

<?php if ($can_decide): ?>
<div class="finalize-section">
    <h3 style="margin-top: 0;">🔔 Finalize Decision</h3>
    <p><strong>A majority of committee members have voted. You can now finalize the decision.</strong></p>
    
    <?php 
    $suggested_decision = ($grant_votes > $deny_votes) ? 'granted' : 'denied';
    ?>
    
    <form method="POST" action="../../backend/handlers/handle_committee.php">
        <input type="hidden" name="action" value="decide_appeal">
        <input type="hidden" name="appeal_id" value="<?php echo $appeal_id; ?>">
        
        <label>Decision:</label>
        <select name="decision" required>
            <option value="granted" <?php echo $suggested_decision === 'granted' ? 'selected' : ''; ?>>✓ Grant Appeal (restore publication)</option>
            <option value="denied" <?php echo $suggested_decision === 'denied' ? 'selected' : ''; ?>>✗ Deny Appeal (uphold blacklist)</option>
        </select>
        
        <label>Decision Explanation:</label>
        <textarea name="decision_reason" required rows="5" placeholder="Explain the committee's decision to the author..."></textarea>
        
        <button type="submit">Finalize Decision</button>
    </form>
</div>
<?php endif; ?>

<h3>Votes Cast</h3>
<?php if (empty($votes)): ?>
<p style="color: #666; font-style: italic;">No votes cast yet.</p>
<?php else: ?>
<table>
    <tr>
        <th>Member</th>
        <th>Vote</th>
        <th>Date</th>
    </tr>
    <?php foreach ($votes as $vote): ?>
    <tr>
        <td><?php echo htmlspecialchars($vote['voter_name']); ?></td>
        <td>
            <span class="vote-badge vote-<?php echo strtolower($vote['vote']); ?>">
                <?php echo strtoupper(htmlspecialchars($vote['vote'])); ?>
            </span>
        </td>
        <td style="text-align: center;"><?php echo htmlspecialchars($vote['voted_at']); ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<?php endif; ?>

<hr>

<?php if ($success_message !== null): ?>
<div class="success-message">
    <strong>✓ Success!</strong> <?php echo htmlspecialchars($success_message); ?>
</div>
<?php endif; ?>

<?php if ($error_message !== null): ?>
<div class="error-message">
    <strong>✗ Error:</strong> <?php echo htmlspecialchars($error_message); ?>
</div>
<?php endif; ?>

<div class="nav-links">
    <a href="committee_page.php?committee_id=<?php echo $appeal['appeal_committee_id']; ?>">← Back to Appeals Committee</a>
    <a href="committees_page.php">← Back to Committees</a>
    <a href="home_page.php">← Return to Home</a>
</div>

</div><!-- end container -->
</body>
</html>