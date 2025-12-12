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

# This is the frontend php file for the home page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
} 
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
if (isset($_SESSION['member_id'])) {
    try {
        $unacknowledged_warnings = get_unacknowledged_warnings($pdo, $_SESSION['member_id']);
    } catch (Exception $e) {
        $unacknowledged_warnings = [];
    }
}

# Check for voteable discussions
$voteable_count = 0;
if (isset($_SESSION['member_id']) && function_exists('get_voteable_discussions_for_member')) {
    try {
        $voteable = get_voteable_discussions_for_member($pdo, $_SESSION['member_id']);
        $voteable_count = count($voteable);
    } catch (Exception $e) {
        $voteable_count = 0;
    }
}

# Check for blacklisted publications without appeals or acceptance
$blacklisted_no_appeal = [];
if (isset($_SESSION['member_id']) && function_exists('get_author_blacklisted_discussions')) {
    try {
        $all_blacklisted = get_author_blacklisted_discussions($pdo, $_SESSION['member_id']);
        foreach ($all_blacklisted as $item) {
            // Only show if not appealed AND not accepted
            if (!discussion_has_appeal($pdo, $item['discussion_id']) && $item['status'] !== 'accepted') {
                $blacklisted_no_appeal[] = $item;
            }
        }
    } catch (Exception $e) {
        $blacklisted_no_appeal = [];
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
        $pending_count = $pending_pubs + $pending_updates;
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
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 220px;
            height: 100%;
            background-color: #f8f8f8;
            border-right: 1px solid #ccc;
            padding: 20px;
        }
        .sidebar h2 {
            font-size: 22px;
            margin-bottom: 10px;
        }
        .sidebar ul {
            list-style: none;
            padding-left: 0;
        }
        .sidebar li {
            margin-bottom: 12px;
        }
        .sidebar a {
            color: #007bff;
            text-decoration: none;
            margin-right: 20px;
        }
        .sidebar a:hover {
            color: #005bbb;
        }
        .content {
            margin-left: 240px;
            padding: 20px;
        }
        .content-inner {
            max-width: 1200px;    
            margin: 0 auto;       
        }
        .content-inner a {
            color: #007bff;
            text-decoration: none;
        }
        table {
            border-collapse: collapse;
        }
        h1 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        table {
            border-collapse: collapse;
            width: 100%;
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
    </style>
</head>

<body>
    
<!-- Navigation Menu -->
<div class="sidebar">
<h2>Navigation</h2>
<ul>
    <li><a href="search_pub_page.php">Search for Publications</a></li>
    <li><a href="pub_upload_page.php" id="upload_link">Upload Publication</a></li>
    <?php if (isset($_SESSION['member_id'])): ?>
        <li><a href="my_profile_page.php">My Profile</a></li>
        <li><a href="invite_page.php">Invite New Members</a></li>
        <li><a href="messages_page.php">Messages</a></li>
        <li><a href="committees_page.php">Committees <?php if ($voteable_count > 0): ?>(<?php echo $voteable_count; ?> votes pending)<?php endif; ?></a></li>
        <li><a href="my_appeals_page.php">My Appeals <?php if (!empty($blacklisted_no_appeal)): ?><span style="color: #d32f2f; font-weight: bold;">(<?php echo count($blacklisted_no_appeal); ?> need attention)</span><?php endif; ?></a></li>
        <li><a href="warnings_page.php">My Warnings</a></li>
        <?php if ($role === 'moderator' || $role === 'administrator'): ?>
            <li><a href="moderation_page.php">Content Moderation <?php if ($pending_count > 0): ?>(<?php echo $pending_count; ?> pending)<?php endif; ?></a></li>
        <?php endif; ?>
        <?php if ($role === 'administrator'): ?>
            <li><a href="admin_page.php">Administrator Panel</a></li>
        <?php endif; ?>
         <li><a href="statistics_page.php">View CFP Statistics</a></li>
        <li><a href="../../backend/handlers/handle_logout.php">Log Out</a></li>
    <?php else: ?>
        <li><a href="login_page.php">Log In</a></li>
    <?php endif; ?>
</ul>
</div>

<div class="content">
<div class="content-inner">
<h1>CopyForward Publishing System</h1>
<?php
if (isset($_SESSION['pseudonym'])) {
    echo "<p>Welcome back, " . htmlspecialchars($_SESSION['pseudonym']) . "! ";
    if ($role) {
        echo "(" . ucfirst(htmlspecialchars($role)) . ")";
    }
    echo "</p>";
} else {
    echo "<p>Welcome, Guest! <a href='login_page.php'>Log in</a> or <a href='invitation_page.php'>create an account</a> to download publications.</p>";
}
?>

<?php if (!empty($unacknowledged_warnings)): ?>
<p><strong>Warning: You have <?php echo count($unacknowledged_warnings); ?> unacknowledged warning(s).</strong>
<a href="warnings_page.php">View Warnings</a></p>
<?php endif; ?>

<?php if ($voteable_count > 0): ?>
<p><strong>Notice: You have <?php echo $voteable_count; ?> active plagiarism vote(s) requiring your attention.</strong>
<a href="committees_page.php">View and Vote</a></p>
<?php endif; ?>

<?php if (!empty($blacklisted_no_appeal)): ?>
<div style="background: #ffebee; border: 2px solid #d32f2f; padding: 15px; margin: 15px 0; border-radius: 5px;">
    <h3 style="color: #d32f2f; margin-top: 0;">⚠️ URGENT: Blacklisted Publication<?php echo count($blacklisted_no_appeal) > 1 ? 's' : ''; ?> Require<?php echo count($blacklisted_no_appeal) > 1 ? '' : 's'; ?> Your Attention!</h3>
    <p><strong><?php echo count($blacklisted_no_appeal); ?> of your publication<?php echo count($blacklisted_no_appeal) > 1 ? 's have' : ' has'; ?> been blacklisted for plagiarism.</strong></p>
    <p>You have received a plagiarism strike. You may appeal this decision to an independent committee.</p>
    <ul style="margin: 10px 0;">
        <?php foreach ($blacklisted_no_appeal as $item): ?>
        <li>
            <strong><?php echo htmlspecialchars($item['pub_title']); ?></strong>
            - <a href="discussion_page.php?discussion_id=<?php echo $item['discussion_id']; ?>" style="color: #d32f2f; font-weight: bold;">File Appeal Now</a>
        </li>
        <?php endforeach; ?>
    </ul>
    <p><a href="my_appeals_page.php" style="color: #d32f2f; font-weight: bold;">View All Blacklisted Publications & Appeals →</a></p>
</div>
<?php endif; ?>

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
<br><br>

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
<br><br>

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
<br><br><br>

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
</div>
</div>
</body>
</html>