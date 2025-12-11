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

# This page shows a specific committee's details and discussions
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
$committee_id = $_GET['committee_id'] ?? null;

if ($committee_id === null) {
    die("No committee ID provided.");
}

# Get committee details
$committee = get_committee_by_id($pdo, $committee_id);
if (!$committee) {
    die("Committee not found.");
}

# Check if user is a member of this committee
$is_member = is_committee_member($pdo, $committee_id, $member_id);

# Get committee members
$members = get_committee_members($pdo, $committee_id);

# Get discussions
$discussions = get_committee_discussions($pdo, $committee_id);

# Check for appeals if this is an appeals committee
$is_appeals_committee = (strpos(strtolower($committee['committee_name']), 'appeal') !== false);
$pending_appeals = [];
if ($is_appeals_committee && $is_member) {
    $pending_appeals = get_committee_appeals($pdo, $committee_id);
}

# Get approved publications for the dropdown (only for plagiarism committee members)
$approved_publications = [];
if ($is_member && !$is_appeals_committee) {
    try {
        $stmt = $pdo->prepare("
            SELECT p.pub_id, p.title, m.pseudonym AS author_name
            FROM publications p
            JOIN members m ON p.author_id = m.member_id
            WHERE p.moderation_status = 'approved'
            AND p.pub_id NOT IN (
                SELECT pub_id FROM plagiarism_discussions 
                WHERE status NOT IN ('cleared', 'appeal_granted')
            )
            ORDER BY p.title ASC
        ");
        $stmt->execute();
        $approved_publications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $approved_publications = [];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($committee['committee_name']); ?> - CopyForward</title>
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
            width: 100%;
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
<a href="home_page.php">← Return to Home</a>
<h1><?php echo htmlspecialchars($committee['committee_name']); ?></h1>
<p><?php echo htmlspecialchars($committee['description']); ?></p>

<br>

<h2>Committee Members (<?php echo count($members); ?>)</h2>
<table border="1" cellpadding="5">
    <tr>
        <th>Pseudonym</th>
        <th>Joined</th>
    </tr>
    <?php foreach ($members as $member): ?>
    <tr>
        <td><?php echo htmlspecialchars($member['pseudonym']); ?></td>
        <td><?php echo htmlspecialchars($member['joined_at']); ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<?php if (!$is_member): ?>
<p>
    <form method="POST" action="../../backend/handlers/handle_committee.php" style="display:inline;">
        <input type="hidden" name="action" value="join">
        <input type="hidden" name="committee_id" value="<?php echo $committee_id; ?>">
        <button type="submit">Join This Committee</button>
    </form>
</p>
<?php endif; ?>

<br>

<?php if ($is_appeals_committee && $is_member && !empty($pending_appeals)): ?>
<h2>Pending Appeals (<?php echo count($pending_appeals); ?>)</h2>
<table border="1" cellpadding="5">
    <tr>
        <th>Publication</th>
        <th>Author</th>
        <th>Appeal Date</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
    <?php foreach ($pending_appeals as $appeal): ?>
    <tr>
        <td><?php echo htmlspecialchars($appeal['pub_title']); ?></td>
        <td><?php echo htmlspecialchars($appeal['author_name']); ?></td>
        <td><?php echo htmlspecialchars($appeal['created_at']); ?></td>
        <td><?php echo strtoupper(htmlspecialchars($appeal['status'])); ?></td>
        <td><a href="appeal_page.php?appeal_id=<?php echo $appeal['appeal_id']; ?>">Review</a></td>
    </tr>
    <?php endforeach; ?>
</table>
<br>
<?php endif; ?>

<?php if ($is_member && !$is_appeals_committee): ?>
<h2>Start New Plagiarism Discussion</h2>
<?php if (empty($approved_publications)): ?>
<p>No publications available for review (all approved publications either have active discussions or none exist).</p>
<?php else: ?>
<form method="POST" action="../../backend/handlers/handle_committee.php">
    <input type="hidden" name="action" value="create_discussion">
    <input type="hidden" name="committee_id" value="<?php echo $committee_id; ?>">
    
    <label>Select Publication:</label><br>
    <select name="pub_id" required>
        <option value="">-- Select a Publication --</option>
        <?php foreach ($approved_publications as $pub): ?>
        <option value="<?php echo $pub['pub_id']; ?>">
            <?php echo htmlspecialchars($pub['title']); ?> (by <?php echo htmlspecialchars($pub['author_name']); ?>)
        </option>
        <?php endforeach; ?>
    </select><br><br>
    
    <label>Discussion Title:</label><br>
    <input type="text" name="title" required size="60" placeholder="e.g., Suspected plagiarism in..."><br><br>
    
    <label>Description of Plagiarism Concern:</label><br>
    <textarea name="description" required rows="4" cols="60" placeholder="Describe the plagiarism concern, including any evidence or sources..."></textarea><br><br>
    
    <button type="submit">Start Discussion</button>
</form>
<?php endif; ?>
<br>
<?php endif; ?>

<h2>All Discussions</h2>
<?php if (empty($discussions)): ?>
<p>No discussions yet.</p>
<?php else: ?>
<table border="1" cellpadding="5">
    <tr>
        <th>Title</th>
        <th>Publication</th>
        <th>Initiated By</th>
        <th>Status</th>
        <th>Created</th>
        <th>Action</th>
    </tr>
    <?php foreach ($discussions as $disc): ?>
    <tr>
        <td><?php echo htmlspecialchars($disc['title']); ?></td>
        <td><?php echo htmlspecialchars($disc['pub_title']); ?></td>
        <td><?php echo htmlspecialchars($disc['initiator_name']); ?></td>
        <td><?php echo strtoupper(htmlspecialchars($disc['status'])); ?></td>
        <td><?php echo htmlspecialchars($disc['created_at']); ?></td>
        <td><a href="discussion_page.php?discussion_id=<?php echo $disc['discussion_id']; ?>">View</a></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<br>

<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>

<a href="committees_page.php">Back to Committees</a><br><br>
</body>
</html>