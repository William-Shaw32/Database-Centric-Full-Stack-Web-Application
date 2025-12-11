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

# This page shows all committees and allows members to join/leave them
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

# Get all committees
$committees = get_all_committees($pdo);

# Get member's approved committees
$my_committees = get_member_committees($pdo, $member_id);
$my_committee_ids = array_column($my_committees, 'committee_id');

# Get member's pending requests
$my_pending_requests = get_member_pending_requests($pdo, $member_id);
$my_pending_committee_ids = array_column($my_pending_requests, 'committee_id');

# Get discussions where user can vote (as a downloader)
$voteable_discussions = get_voteable_discussions_for_member($pdo, $member_id);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Committees - CopyForward</title>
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
        .pending-badge {
            background-color: #ffc107;
            color: #000;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        .member-badge {
            background-color: #28a745;
            color: #fff;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        .pending-section {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
        }
        table {
            border-collapse: collapse;
        }
        th, td {
            padding: 14px 18px;
            font-size: 20px;
            text-align: center;
        }
    </style>
</head>

<body>
<a href="home_page.php">← Return to Home</a>
<h1>Committees</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['pseudonym']); ?></p>
<p>Committees discuss and vote on plagiarism cases. Members who download publications can vote on discussions.</p>

<br><br>

<?php if (!empty($voteable_discussions)): ?>
<h2>🗳️ Your Pending Votes (<?php echo count($voteable_discussions); ?>)</h2>
<p>As a downloader, you are eligible to vote on these publications:</p>
<table border="1" cellpadding="5">
    <tr>
        <th>Publication</th>
        <th>Discussion Title</th>
        <th>Voting Ends</th>
        <th>Action</th>
    </tr>
    <?php foreach ($voteable_discussions as $disc): ?>
    <tr>
        <td><?php echo htmlspecialchars($disc['pub_title']); ?></td>
        <td><?php echo htmlspecialchars($disc['title']); ?></td>
        <td><?php echo htmlspecialchars($disc['voting_ends_at']); ?></td>
        <td><a href="discussion_page.php?discussion_id=<?php echo $disc['discussion_id']; ?>">View and Vote</a></td>
    </tr>
    <?php endforeach; ?>
</table>
<br><br>
<?php endif; ?>

<?php if (!empty($my_pending_requests)): ?>
<div class="pending-section">
    <h2>⏳ Pending Join Requests (<?php echo count($my_pending_requests); ?>)</h2>
    <p>Your requests are awaiting approval from a moderator or administrator.</p>
    <table border="1" cellpadding="5">
        <tr>
            <th>Committee Name</th>
            <th>Requested</th>
            <th>Action</th>
        </tr>
        <?php foreach ($my_pending_requests as $request): ?>
        <tr>
            <td><?php echo htmlspecialchars($request['committee_name']); ?></td>
            <td><?php echo htmlspecialchars($request['joined_at']); ?></td>
            <td>
                <form method="POST" action="../../backend/handlers/handle_committee.php" style="display:inline;">
                    <input type="hidden" name="action" value="cancel_request">
                    <input type="hidden" name="committee_id" value="<?php echo $request['committee_id']; ?>">
                    <button type="submit" onclick="return confirm('Cancel this join request?');">Cancel Request</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>

<h2>My Committees</h2>
<?php if (empty($my_committees)): ?>
<p>You have not joined any committees yet.</p>
<?php else: ?>
<table border="1" cellpadding="5">
    <tr>
        <th>Committee Name</th>
        <th>Description</th>
        <th>Joined</th>
        <th>Actions</th>
    </tr>
    <?php foreach ($my_committees as $committee): ?>
    <tr>
        <td><?php echo htmlspecialchars($committee['committee_name']); ?></td>
        <td><?php echo htmlspecialchars($committee['description']); ?></td>
        <td><?php echo htmlspecialchars($committee['approved_at'] ?? $committee['joined_at']); ?></td>
        <td>
            <a href="committee_page.php?committee_id=<?php echo $committee['committee_id']; ?>">View</a>
            <form method="POST" action="../../backend/handlers/handle_committee.php" style="display:inline;">
                <input type="hidden" name="action" value="leave">
                <input type="hidden" name="committee_id" value="<?php echo $committee['committee_id']; ?>">
                <button type="submit" onclick="return confirm('Are you sure you want to leave this committee?');">Leave</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<br><br>

<h2>All Committees</h2>
<table border="1" cellpadding="5">
    <tr>
        <th>Committee Name</th>
        <th>Description</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
    <?php foreach ($committees as $committee): ?>
    <tr>
        <td><?php echo htmlspecialchars($committee['committee_name']); ?></td>
        <td><?php echo htmlspecialchars($committee['description']); ?></td>
        <td>
            <?php if (in_array($committee['committee_id'], $my_committee_ids)): ?>
                <span class="member-badge">Member</span>
            <?php elseif (in_array($committee['committee_id'], $my_pending_committee_ids)): ?>
                <span class="pending-badge">Pending Approval</span>
            <?php else: ?>
                -
            <?php endif; ?>
        </td>
        <td>
            <?php if (in_array($committee['committee_id'], $my_committee_ids)): ?>
                <a href="committee_page.php?committee_id=<?php echo $committee['committee_id']; ?>">View</a>
            <?php elseif (in_array($committee['committee_id'], $my_pending_committee_ids)): ?>
                <em>Awaiting approval</em>
            <?php else: ?>
                <form method="POST" action="../../backend/handlers/handle_committee.php" style="display:inline;">
                    <input type="hidden" name="action" value="join">
                    <input type="hidden" name="committee_id" value="<?php echo $committee['committee_id']; ?>">
                    <button type="submit">Request to Join</button>
                </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

<br><br>

<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>

</body>
</html>