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
# This page shows an author's blacklisted content and appeals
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

# Get author's blacklisted discussions (publications that were blacklisted)
$blacklisted = get_author_blacklisted_discussions($pdo, $member_id);

# Get author's appeals
$appeals = get_author_appeals($pdo, $member_id);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Blacklisted Content & Appeals - CopyForward</title>
    <meta charset="UTF-8">
</head>

<body>
<h1>My Blacklisted Content & Appeals</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['pseudonym']); ?></p>

<hr>

<h2>Blacklisted Publications</h2>
<p>These are your publications that have been blacklisted due to plagiarism concerns.</p>

<?php if (empty($blacklisted)): ?>
<p>You have no blacklisted publications.</p>
<?php else: ?>
<table border="1" cellpadding="5">
    <tr>
        <th>Publication</th>
        <th>Blacklisted Date</th>
        <th>Result</th>
        <th>Appeal Status</th>
        <th>Action</th>
    </tr>
    <?php foreach ($blacklisted as $item): ?>
    <?php 
        $has_appeal = discussion_has_appeal($pdo, $item['discussion_id']);
    ?>
    <tr>
        <td><?php echo htmlspecialchars($item['pub_title']); ?></td>
        <td><?php echo htmlspecialchars($item['created_at']); ?></td>
        <td><?php echo htmlspecialchars($item['voting_result'] ?? 'N/A'); ?></td>
        <td>
            <?php if ($has_appeal): ?>
                Appeal Submitted
            <?php else: ?>
                No Appeal
            <?php endif; ?>
        </td>
        <td>
            <a href="discussion_page.php?discussion_id=<?php echo $item['discussion_id']; ?>">View Discussion</a>
            <?php if (!$has_appeal): ?>
                | <a href="discussion_page.php?discussion_id=<?php echo $item['discussion_id']; ?>">File Appeal</a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<hr>

<h2>My Appeals</h2>
<p>Track the status of your appeals here.</p>

<?php if (empty($appeals)): ?>
<p>You have no appeals.</p>
<?php else: ?>
<table border="1" cellpadding="5">
    <tr>
        <th>Publication</th>
        <th>Appeal Date</th>
        <th>Status</th>
        <th>Decision</th>
        <th>Action</th>
    </tr>
    <?php foreach ($appeals as $appeal): ?>
    <tr>
        <td><?php echo htmlspecialchars($appeal['pub_title']); ?></td>
        <td><?php echo htmlspecialchars($appeal['created_at']); ?></td>
        <td><?php echo strtoupper(htmlspecialchars($appeal['status'])); ?></td>
        <td>
            <?php if ($appeal['status'] === 'granted'): ?>
                Appeal Granted - Publication Restored
            <?php elseif ($appeal['status'] === 'denied'): ?>
                Appeal Denied - Blacklist Upheld
            <?php else: ?>
                Pending Review
            <?php endif; ?>
        </td>
        <td>
            <a href="discussion_page.php?discussion_id=<?php echo $appeal['discussion_id']; ?>">View Details</a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<hr>

<h2>Understanding the Appeal Process</h2>
<ul>
    <li>If your content is blacklisted, you can file an appeal from the discussion page.</li>
    <li>Appeals are reviewed by an independent Appeals Committee.</li>
    <li>Committee members vote on whether to grant or deny your appeal.</li>
    <li>If your appeal is granted, your publication will be restored.</li>
    <li>If denied, the blacklist decision stands.</li>
</ul>

<hr>

<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>

<a href="committees_page.php">Back to Committees</a><br><br>
<a href="home_page.php">Return to Home</a>
</body>
</html>