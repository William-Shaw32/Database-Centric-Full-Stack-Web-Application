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

# This is the frontend php file for viewing an author's page (enhanced)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../../backend/db_config/db.php";
require_once "../../backend/helpers/query_functions.php";

$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

$member_id = $_GET['member_id'] ?? null;

if ($member_id === null) {
    die("No author ID provided.");
}

# Get author details
$author_query = $pdo->prepare("SELECT member_id, pseudonym, orcid_id, role FROM members WHERE member_id = ?");
$author_query->execute([$member_id]);
$author = $author_query->fetch(PDO::FETCH_ASSOC);

if (!$author) {
    die("Author not found.");
}

# Check if author has ORCID (required to be able to post)
if (empty($author['orcid_id'])) {
    die("This member does not have an ORCID and cannot be an author.");
}

# Check if current user is the author (for edit permissions and seeing pending items)
$is_owner = isset($_SESSION['member_id']) && $_SESSION['member_id'] == $member_id;

# Check if author is blacklisted for plagiarism
$is_blacklisted = false;
$blacklist_count = 0;
$plagiarism_strike_count = 0;

if (function_exists('is_author_blacklisted')) {
    $is_blacklisted = is_author_blacklisted($pdo, $member_id);
    if (function_exists('count_author_plagiarism_blacklists')) {
        $blacklist_count = count_author_plagiarism_blacklists($pdo, $member_id);
    }
}

// Get actual plagiarism strike count from members table (authoritative source)
if (function_exists('get_plagiarism_strike_count')) {
    $plagiarism_strike_count = get_plagiarism_strike_count($pdo, $member_id);
} else {
    // Fallback to counting discussions
    $plagiarism_strike_count = $blacklist_count;
}

# Get author's APPROVED publications with download counts and donations
$publications = [];
try {
    $pubs_query = $pdo->prepare("
        SELECT p.pub_id, p.title, p.topic, p.upload_time, p.moderation_status,
               (SELECT COUNT(*) FROM download_Rel d WHERE d.pub_id = p.pub_id) AS download_count,
               (SELECT COALESCE(SUM(amount), 0) FROM donations dn WHERE dn.pub_id = p.pub_id) AS total_donations,
               (SELECT COUNT(*) FROM comments c WHERE c.pub_id = p.pub_id AND c.is_author_response = 0) AS comment_count
        FROM publications p
        WHERE p.author_id = ? AND p.moderation_status = 'approved'
        ORDER BY p.upload_time DESC
    ");
    $pubs_query->execute([$member_id]);
    $publications = $pubs_query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $publications = [];
}

# Get pending publications (only for owner)
$pending_publications = [];
if ($is_owner) {
    try {
        $pending_query = $pdo->prepare("
            SELECT p.pub_id, p.title, p.topic, p.upload_time, p.moderation_status
            FROM publications p
            WHERE p.author_id = ? AND p.moderation_status = 'pending'
            ORDER BY p.upload_time DESC
        ");
        $pending_query->execute([$member_id]);
        $pending_publications = $pending_query->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $pending_publications = [];
    }
}

# Get rejected publications (only for owner)
$rejected_publications = [];
if ($is_owner) {
    try {
        $rejected_query = $pdo->prepare("
            SELECT p.pub_id, p.title, p.topic, p.upload_time, p.rejection_reason
            FROM publications p
            WHERE p.author_id = ? AND p.moderation_status = 'rejected'
            ORDER BY p.upload_time DESC
        ");
        $rejected_query->execute([$member_id]);
        $rejected_publications = $rejected_query->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $rejected_publications = [];
    }
}

# Get pending updates (only for owner)
$pending_updates = [];
if ($is_owner) {
    $pending_updates = get_author_pending_updates($pdo, $member_id);
}

# Get total downloads for all author's APPROVED publications
$total_downloads = 0;
try {
    $total_downloads_query = $pdo->prepare("
        SELECT COUNT(*) AS total_downloads
        FROM download_Rel d
        INNER JOIN publications p ON d.pub_id = p.pub_id
        WHERE p.author_id = ? AND p.moderation_status = 'approved'
    ");
    $total_downloads_query->execute([$member_id]);
    $total_downloads = $total_downloads_query->fetch(PDO::FETCH_ASSOC)['total_downloads'];
} catch (PDOException $e) {
    $total_downloads = 0;
}

# Get total donations for all author's APPROVED publications
$total_donations = 0;
try {
    $total_donations_query = $pdo->prepare("
        SELECT COALESCE(SUM(dn.amount), 0) AS total_donations
        FROM donations dn
        INNER JOIN publications p ON dn.pub_id = p.pub_id
        WHERE p.author_id = ? AND p.moderation_status = 'approved'
    ");
    $total_donations_query->execute([$member_id]);
    $total_donations = $total_donations_query->fetch(PDO::FETCH_ASSOC)['total_donations'];
} catch (PDOException $e) {
    $total_donations = 0;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($author['pseudonym']); ?> - Author Page - CopyForward</title>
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
        h1 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
    </style>
</head>

<body>

<div class="nav-links">
    <a href="home_page.php">â† Return to Home</a>
    <?php if ($is_owner && !$is_blacklisted): ?>
    <a href="pub_upload_page.php">Upload New Publication</a>
    <?php endif; ?>
</div>
    
<h1>Author: <?php echo htmlspecialchars($author['pseudonym']); ?></h1>

<?php if ($is_blacklisted): ?>
<div style="border: 2px solid red; padding: 15px; margin-bottom: 20px;">
    <h2>BLACKLISTED AUTHOR</h2>
    <p>This author has been blacklisted for repeated plagiarism (<?php echo $plagiarism_strike_count; ?> offenses).</p>
    <p>All their work has been suspended and they are not allowed to post new material.</p>
</div>
<?php endif; ?>

<h2>Author Statistics</h2>
<table border="1" cellpadding="5">
    <tr>
        <td><strong>ORCID ID:</strong></td>
        <td><?php echo htmlspecialchars($author['orcid_id'] ?? 'Not provided'); ?></td>
    </tr>
    <tr>
        <td><strong>Status:</strong></td>
        <td><?php echo $is_blacklisted ? '<strong style="color: red;">BLACKLISTED</strong>' : 'Active'; ?></td>
    </tr>
    <tr>
        <td><strong>Plagiarism Strikes:</strong></td>
        <td><?php echo $plagiarism_strike_count; ?> / 3</td>
    </tr>
    <tr>
        <td><strong>Total Published Works:</strong></td>
        <td><?php echo count($publications); ?></td>
    </tr>
    <tr>
        <td><strong>Total Downloads:</strong></td>
        <td><?php echo $total_downloads; ?></td>
    </tr>
    <tr>
        <td><strong>Total Donations Received:</strong></td>
        <td>$<?php echo number_format($total_donations, 2); ?></td>
    </tr>
</table>
<br><br><br>

<?php if ($is_owner && !empty($pending_publications)): ?>
<h2>Pending Publications (<?php echo count($pending_publications); ?>)</h2>
<p>These publications are awaiting moderator approval.</p>
<table border="1" cellpadding="5">
    <tr>
        <th>Title</th>
        <th>Topic</th>
        <th>Submitted</th>
        <th>Status</th>
    </tr>
    <?php foreach ($pending_publications as $pub): ?>
        <tr>
            <td><?php echo htmlspecialchars($pub['title']); ?></td>
            <td><?php echo htmlspecialchars($pub['topic'] ?? 'N/A'); ?></td>
            <td><?php echo htmlspecialchars($pub['upload_time']); ?></td>
            <td>Pending Review</td>
        </tr>
    <?php endforeach; ?>
</table>
<br><br><br>
<?php endif; ?>

<?php if ($is_owner && !empty($pending_updates)): ?>
<h2>Pending Updates (<?php echo count($pending_updates); ?>)</h2>
<p>These updates are awaiting moderator approval.</p>
<table border="1" cellpadding="5">
    <tr>
        <th>Original Publication</th>
        <th>New Title</th>
        <th>Submitted</th>
        <th>Status</th>
    </tr>
    <?php foreach ($pending_updates as $update): ?>
        <tr>
            <td><?php echo htmlspecialchars($update['original_title']); ?></td>
            <td><?php echo htmlspecialchars($update['new_title']); ?></td>
            <td><?php echo htmlspecialchars($update['submitted_at']); ?></td>
            <td>Pending Review</td>
        </tr>
    <?php endforeach; ?>
</table>
<br><br><br>
<?php endif; ?>

<?php if ($is_owner && !empty($rejected_publications)): ?>
<h2>Rejected Publications (<?php echo count($rejected_publications); ?>)</h2>
<table border="1" cellpadding="5">
    <tr>
        <th>Title</th>
        <th>Topic</th>
        <th>Submitted</th>
        <th>Rejection Reason</th>
    </tr>
    <?php foreach ($rejected_publications as $pub): ?>
        <tr>
            <td><?php echo htmlspecialchars($pub['title']); ?></td>
            <td><?php echo htmlspecialchars($pub['topic'] ?? 'N/A'); ?></td>
            <td><?php echo htmlspecialchars($pub['upload_time']); ?></td>
            <td><?php echo htmlspecialchars($pub['rejection_reason'] ?? 'No reason provided'); ?></td>
        </tr>
    <?php endforeach; ?>
</table>
<br><br><br>
<?php endif; ?>

<h2>Published Works</h2>
<?php if (empty($publications)): ?>
    <p>No published works yet.</p>
<?php else: ?>
    <table border="1" cellpadding="5">
        <tr>
            <th>Title</th>
            <th>Topic</th>
            <th>Published</th>
            <th>Downloads</th>
            <th>Donations</th>
            <th>Comments</th>
        </tr>
        <?php foreach ($publications as $pub): ?>
            <tr>
                <td><a href="view_pub_page.php?pub_id=<?php echo $pub['pub_id']; ?>"><?php echo htmlspecialchars($pub['title']); ?></a></td>
                <td><?php echo htmlspecialchars($pub['topic'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($pub['upload_time']); ?></td>
                <td><?php echo $pub['download_count']; ?></td>
                <td>$<?php echo number_format($pub['total_donations'], 2); ?></td>
                <td><?php echo $pub['comment_count']; ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <br><br><br>
<?php endif; ?>
    
<?php if ($is_owner && $is_blacklisted): ?>
<p><strong>You cannot upload new publications because you are blacklisted.</strong></p>
<?php endif; ?>

<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>

</body>
</html>