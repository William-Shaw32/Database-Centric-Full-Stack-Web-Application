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
# This is the frontend php file for the home page
session_start(); 
require_once "../../backend/db_config/db.php"; # Database connection
require_once "../../backend/helpers/query_functions.php"; # Query functions

$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);
$hasOrcid = !empty($_SESSION['orcid_id']);
$role = $_SESSION['role'] ?? null;

# Check for unacknowledged warnings
$unacknowledged_warnings = [];
$download_info = null;
$member_donations = [];
if (isset($_SESSION['member_id'])) {
    try {
        $unacknowledged_warnings = get_unacknowledged_warnings($pdo, $_SESSION['member_id']);
        $download_info = get_download_limit_info($pdo, $_SESSION['member_id']);
        $member_donations = get_member_donations($pdo, $_SESSION['member_id']);
    } catch (Exception $e) {
        $unacknowledged_warnings = [];
        $download_info = null;
        $member_donations = [];
    }
}

# Initialize arrays with empty defaults
$popular_items = [];
$new_items = [];
$authors = [];

try {
    # Query for most downloaded publications (popular items) - ONLY APPROVED
    $popular_query = $pdo->prepare("
        SELECT p.pub_id, p.title, p.topic, m.pseudonym AS author_name, 
               COUNT(d.download_id) AS download_count
        FROM publications p
        LEFT JOIN download_Rel d ON p.pub_id = d.pub_id
        LEFT JOIN members m ON p.author_id = m.member_id
        WHERE p.moderation_status = 'approved'
        GROUP BY p.pub_id, p.title, p.topic, m.pseudonym
        ORDER BY download_count DESC
        LIMIT 5
    ");
    $popular_query->execute();
    $popular_items = $popular_query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    # Table might not exist yet, keep empty array
    $popular_items = [];
}

try {
    # Query for newest publications (new items) - ONLY APPROVED
    $new_query = $pdo->prepare("
        SELECT p.pub_id, p.title, p.topic, p.upload_time, m.pseudonym AS author_name
        FROM publications p
        LEFT JOIN members m ON p.author_id = m.member_id
        WHERE p.moderation_status = 'approved'
        ORDER BY p.upload_time DESC
        LIMIT 5
    ");
    $new_query->execute();
    $new_items = $new_query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    # Table might not exist yet, keep empty array
    $new_items = [];
}

try {
    # Query for list of authors (members with ORCID who have APPROVED publications)
    $authors_query = $pdo->prepare("
        SELECT DISTINCT m.member_id, m.pseudonym, COUNT(p.pub_id) AS publication_count
        FROM members m
        INNER JOIN publications p ON m.member_id = p.author_id
        WHERE m.orcid_id IS NOT NULL AND m.orcid_id != ''
        AND p.moderation_status = 'approved'
        GROUP BY m.member_id, m.pseudonym
        ORDER BY publication_count DESC
        LIMIT 10
    ");
    $authors_query->execute();
    $authors = $authors_query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    # Table might not exist yet, keep empty array
    $authors = [];
}

# Get pending content count for moderators/admins
$pending_count = 0;
if (isset($_SESSION['member_id']) && ($role === 'moderator' || $role === 'administrator')) {
    try {
        $pending_pubs = $pdo->query("SELECT COUNT(*) FROM publications WHERE moderation_status = 'pending'")->fetchColumn();
        $pending_updates = $pdo->query("SELECT COUNT(*) FROM publication_updates WHERE moderation_status = 'pending'")->fetchColumn();
        $pending_charities = $pdo->query("SELECT COUNT(*) FROM charity_suggestions WHERE status = 'pending'")->fetchColumn();
        $pending_count = $pending_pubs + $pending_updates + $pending_charities;
    } catch (PDOException $e) {
        $pending_count = 0;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Home - CopyForward</title>
    <meta charset="UTF-8">
    <style>
        .warning-banner {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            padding: 10px;
            margin-bottom: 15px;
        }
        .pending-badge {
            background-color: #f44336;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
        }
        .role-badge {
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 12px;
            color: white;
        }
        .role-administrator { background-color: #ff9800; }
        .role-moderator { background-color: #2196F3; }
        .role-author { background-color: #4CAF50; }
        .role-member { background-color: #9e9e9e; }
    </style>
</head>

<body>
<h1>CopyForward Publishing System</h1>
<?php
if (isset($_SESSION['pseudonym'])) {
    echo "<p>Welcome back, " . htmlspecialchars($_SESSION['pseudonym']) . "! ";
    if ($role) {
        echo "<span class='role-badge role-" . htmlspecialchars($role) . "'>" . ucfirst(htmlspecialchars($role)) . "</span>";
    }
    echo "</p>";
} else {
    echo "<p>Welcome, Guest! <a href='login_page.php'>Log in</a> or <a href='invitation_page.php'>create an account</a> to download publications.</p>";
}
?>

<?php if (!empty($unacknowledged_warnings)): ?>
<div class="warning-banner">
    <strong>âš ï¸ You have <?php echo count($unacknowledged_warnings); ?> unacknowledged warning(s).</strong>
    <a href="warnings_page.php">View Warnings</a>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['member_id']) && $download_info && !$download_info['has_contributed']): ?>
<div style="background-color: #fff3cd; border: 1px solid #ffc107; padding: 10px; margin-bottom: 15px;">
    <strong>Download Status:</strong> <?php echo $download_info['remaining']; ?> weekly download(s) remaining | 
    <a href="donate_page.php">Make a donation</a> to unlock daily downloads!
</div>
<?php endif; ?>

<hr>

<!-- Navigation Menu -->
<h2>Navigation</h2>
<ul>
    <li><a href="search_pub_page.php">Search for Publications</a></li>
    <?php if (isset($_SESSION['member_id'])): ?>
        <li><a href="pub_upload_page.php" id="upload_link">Upload Publication</a></li>
        <?php if ($download_info && $download_info['has_contributed']): ?>
            <li><a href="donate_page.php">Make a Donation</a></li>
        <?php endif; ?>
        <li><a href="warnings_page.php">My Warnings</a></li>
        <?php if ($role === 'moderator' || $role === 'administrator'): ?>
            <li><a href="moderation_page.php">Content Moderation <?php if ($pending_count > 0): ?><span class="pending-badge"><?php echo $pending_count; ?></span><?php endif; ?></a></li>
        <?php endif; ?>
        <?php if ($role === 'administrator'): ?>
            <li><a href="admin_page.php">Administrator Panel</a></li>
        <?php endif; ?>
        <li><a href="crud_page.php">CRUD Operations</a></li>
        <li><a href="../../backend/handlers/handle_logout.php">Log Out</a></li>
    <?php endif; ?>
</ul>

<hr>

<!-- Popular Items Section -->
<h2>Most Popular Publications</h2>
<?php if (empty($popular_items)): ?>
    <p>None</p>
<?php else: ?>
    <table border="1">
        <tr>
            <th>Title</th>
            <th>Author</th>
            <th>Topic</th>
            <th>Downloads</th>
        </tr>
        <?php foreach ($popular_items as $item): ?>
            <tr>
                <td><a href="view_pub_page.php?pub_id=<?php echo $item['pub_id']; ?>"><?php echo htmlspecialchars($item['title']); ?></a></td>
                <td><?php echo htmlspecialchars($item['author_name'] ?? 'Unknown'); ?></td>
                <td><?php echo htmlspecialchars($item['topic'] ?? 'N/A'); ?></td>
                <td><?php echo $item['download_count']; ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<hr>

<!-- New Items Section -->
<h2>Newest Publications</h2>
<?php if (empty($new_items)): ?>
    <p>None</p>
<?php else: ?>
    <table border="1">
        <tr>
            <th>Title</th>
            <th>Author</th>
            <th>Topic</th>
            <th>Upload Date</th>
        </tr>
        <?php foreach ($new_items as $item): ?>
            <tr>
                <td><a href="view_pub_page.php?pub_id=<?php echo $item['pub_id']; ?>"><?php echo htmlspecialchars($item['title']); ?></a></td>
                <td><?php echo htmlspecialchars($item['author_name'] ?? 'Unknown'); ?></td>
                <td><?php echo htmlspecialchars($item['topic'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($item['upload_time']); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<hr>

<!-- Authors List Section -->
<h2>Authors</h2>
<?php if (empty($authors)): ?>
    <p>None</p>
<?php else: ?>
    <table border="1">
        <tr>
            <th>Author Pseudonym</th>
            <th>Publications</th>
        </tr>
        <?php foreach ($authors as $author): ?>
            <tr>
                <td><a href="author_page.php?member_id=<?php echo $author['member_id']; ?>"><?php echo htmlspecialchars($author['pseudonym']); ?></a></td>
                <td><?php echo $author['publication_count']; ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<hr>

<!-- Messages -->
<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>

<script>
    // Javascript to block upload link if no ORCID ID
    const userHasOrcid = <?php echo $hasOrcid ? "true" : "false"; ?>;
    document.getElementById("upload_link").addEventListener("click", function(event) 
    {
        if (!userHasOrcid) {
            event.preventDefault();
            alert("You must have an ORCID ID to upload a publication");
        }
    });
</script>
</body>
</html>