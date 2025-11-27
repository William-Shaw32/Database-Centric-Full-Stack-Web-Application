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
# This is the frontend php file for viewing an author's page (enhanced)
session_start(); 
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

# Check if this is an author
if ($author['role'] !== 'author') {
    die("This member is not an author.");
}

# Get author's publications with download counts and donations
$publications = [];
try {
    $pubs_query = $pdo->prepare("
        SELECT p.pub_id, p.title, p.topic, p.upload_time,
               (SELECT COUNT(*) FROM download_Rel d WHERE d.pub_id = p.pub_id) AS download_count,
               (SELECT COALESCE(SUM(amount), 0) FROM donations dn WHERE dn.pub_id = p.pub_id) AS total_donations,
               (SELECT COUNT(*) FROM comments c WHERE c.pub_id = p.pub_id AND c.is_author_response = 0) AS comment_count
        FROM publications p
        WHERE p.author_id = ?
        ORDER BY p.upload_time DESC
    ");
    $pubs_query->execute([$member_id]);
    $publications = $pubs_query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    # Fallback query without derived_from_pub_id
    try {
        $pubs_query = $pdo->prepare("
            SELECT p.pub_id, p.title, p.topic, p.upload_time,
                   0 AS download_count,
                   0 AS total_donations,
                   0 AS comment_count
            FROM publications p
            WHERE p.author_id = ?
            ORDER BY p.upload_time DESC
        ");
        $pubs_query->execute([$member_id]);
        $publications = $pubs_query->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e2) {
        $publications = [];
    }
}

# Get total downloads for all author's publications
$total_downloads = 0;
try {
    $total_downloads_query = $pdo->prepare("
        SELECT COUNT(*) AS total_downloads
        FROM download_Rel d
        INNER JOIN publications p ON d.pub_id = p.pub_id
        WHERE p.author_id = ?
    ");
    $total_downloads_query->execute([$member_id]);
    $total_downloads = $total_downloads_query->fetch(PDO::FETCH_ASSOC)['total_downloads'];
} catch (PDOException $e) {
    $total_downloads = 0;
}

# Get total donations for all author's publications
$total_donations = 0;
try {
    $total_donations_query = $pdo->prepare("
        SELECT COALESCE(SUM(dn.amount), 0) AS total_donations
        FROM donations dn
        INNER JOIN publications p ON dn.pub_id = p.pub_id
        WHERE p.author_id = ?
    ");
    $total_donations_query->execute([$member_id]);
    $total_donations = $total_donations_query->fetch(PDO::FETCH_ASSOC)['total_donations'];
} catch (PDOException $e) {
    $total_donations = 0;
}

# Check if current user is the author (for edit permissions)
$is_owner = isset($_SESSION['member_id']) && $_SESSION['member_id'] == $member_id;
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($author['pseudonym']); ?> - Author Page - CopyForward</title>
    <meta charset="UTF-8">
</head>

<body>
<h1>Author: <?php echo htmlspecialchars($author['pseudonym']); ?></h1>

<h2>Author Statistics</h2>
<table border="1" cellpadding="5">
    <tr>
        <td><strong>ORCID ID:</strong></td>
        <td><?php echo htmlspecialchars($author['orcid_id'] ?? 'Not provided'); ?></td>
    </tr>
    <tr>
        <td><strong>Total Publications:</strong></td>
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

<hr>

<h2>Publications Index</h2>
<?php if (empty($publications)): ?>
    <p>This author has no publications yet.</p>
<?php else: ?>
    <table border="1" cellpadding="5">
        <tr>
            <th>Title</th>
            <th>Topic</th>
            <th>Upload Date</th>
            <th>Downloads</th>
            <th>Donations</th>
            <th>Comments</th>
            <?php if ($is_owner): ?>
            <th>Actions</th>
            <?php endif; ?>
        </tr>
        <?php foreach ($publications as $pub): ?>
            <tr>
                <td><a href="view_pub_page.php?pub_id=<?php echo $pub['pub_id']; ?>"><?php echo htmlspecialchars($pub['title']); ?></a></td>
                <td><?php echo htmlspecialchars($pub['topic'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($pub['upload_time']); ?></td>
                <td><?php echo $pub['download_count']; ?></td>
                <td>$<?php echo number_format($pub['total_donations'], 2); ?></td>
                <td><?php echo $pub['comment_count']; ?></td>
                <?php if ($is_owner): ?>
                <td>
                    <a href="edit_pub_page.php?pub_id=<?php echo $pub['pub_id']; ?>">Edit</a>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<hr>

<?php if ($is_owner): ?>
<h2>Manage Your Publications</h2>
<p><a href="pub_upload_page.php">Upload New Publication</a></p>
<hr>
<?php endif; ?>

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