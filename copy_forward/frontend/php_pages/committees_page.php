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
# This page shows all committees and allows members to join/leave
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

# Get all committees
$committees = get_all_committees($pdo);

# Get member's committees
$my_committees = get_member_committees($pdo, $member_id);
$my_committee_ids = array_column($my_committees, 'committee_id');

# Get discussions member can vote on
$voteable_discussions = get_voteable_discussions_for_member($pdo, $member_id);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Committees - CopyForward</title>
    <meta charset="UTF-8">
</head>

<body>
<h1>Committees</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['pseudonym']); ?></p>
<p>Volunteer for committees to help maintain content quality on CopyForward.</p>

<hr>

<?php if (!empty($voteable_discussions)): ?>
<h2>Active Plagiarism Votes Requiring Your Attention</h2>
<p>You have downloaded publications that are currently being voted on for plagiarism. As a downloader, you are eligible to vote:</p>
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
<hr>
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
        <td><?php echo htmlspecialchars($committee['joined_at']); ?></td>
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

<hr>

<h2>All Committees</h2>
<table border="1" cellpadding="5">
    <tr>
        <th>Committee Name</th>
        <th>Description</th>
        <th>Action</th>
    </tr>
    <?php foreach ($committees as $committee): ?>
    <tr>
        <td><?php echo htmlspecialchars($committee['committee_name']); ?></td>
        <td><?php echo htmlspecialchars($committee['description']); ?></td>
        <td>
            <?php if (in_array($committee['committee_id'], $my_committee_ids)): ?>
                <em>Member</em>
            <?php else: ?>
                <form method="POST" action="../../backend/handlers/handle_committee.php" style="display:inline;">
                    <input type="hidden" name="action" value="join">
                    <input type="hidden" name="committee_id" value="<?php echo $committee['committee_id']; ?>">
                    <button type="submit">Join</button>
                </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

<hr>

<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>

<a href="home_page.php">Return to Home</a>
</body>
</html>