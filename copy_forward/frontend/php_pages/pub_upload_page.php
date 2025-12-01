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

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../../backend/db_config/db.php";
require_once "../../backend/helpers/query_functions.php";

# Include committee functions to check for blacklisted authors
if (file_exists("../../backend/helpers/committee_functions.php")) {
    require_once "../../backend/helpers/committee_functions.php";
}

$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

if (!isset($_SESSION["member_id"])) {
    header("Location: login_page.php?error=not_logged_in");
    exit();
}

# Check if user has ORCID (required to post, regardless of role)
if(!isset($_SESSION["orcid_id"]) || empty($_SESSION["orcid_id"])) {
    die("Need ORCID ID to upload publication. Any role can post if they have an ORCID.");
}

# Check if author is blacklisted for plagiarism (3+ offenses)
$is_blacklisted = false;
$blacklist_count = 0;
if (function_exists('is_author_blacklisted')) {
    $is_blacklisted = is_author_blacklisted($pdo, $_SESSION['member_id']);
    if ($is_blacklisted) {
        $blacklist_count = count_author_plagiarism_blacklists($pdo, $_SESSION['member_id']);
    }
}

# Get user's pending publications
$pending_pubs = get_author_pending_publications($pdo, $_SESSION['member_id']);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Upload Publication</title>
    <meta charset="UTF-8">
</head>
<body>
    <h1>Upload Publication</h1>
    <p>You are logged in as: <strong><?php echo htmlspecialchars($_SESSION['pseudonym']); ?></strong></p>
    <br>
    
    <?php if ($is_blacklisted): ?>
    <div style="border: 2px solid red; padding: 15px; margin-bottom: 20px;">
        <h2>YOU ARE BLACKLISTED</h2>
        <p>You have been found to plagiarize <strong><?php echo $blacklist_count; ?></strong> items.</p>
        <p>As a result, you are <strong>blacklisted</strong> and <strong>not allowed to post any more material</strong>.</p>
        <p>All your existing work has been suspended.</p>
    </div>
    <a href="home_page.php">Return to Home</a>
    <?php else: ?>
    
    <div style="border: 1px solid #2196F3; padding: 15px; margin-bottom: 20px;">
        <strong>Moderation Notice:</strong>
        <p>All new publications are reviewed by a moderator before being published. You will be notified once your publication is approved.</p>
    </div>
    
    <?php if (!empty($pending_pubs)): ?>
    <div style="border: 1px solid #ffc107; padding: 15px; margin: 20px 0;">
        <strong>Your Pending Publications (<?php echo count($pending_pubs); ?>):</strong>
        <ul>
            <?php foreach ($pending_pubs as $pub): ?>
                <li><?php echo htmlspecialchars($pub['title']); ?> - Submitted: <?php echo htmlspecialchars($pub['upload_time']); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
    
    <form action="../../backend/handlers/handle_pub_upload.php" method="post">
        <label for="title">Title: *</label><br>
        <input type="text" id="title" name="title" required size="60"><br><br>
        
        <label for="topic">Topic:</label><br>
        <input type="text" id="topic" name="topic" size="60"><br><br>
        
        <label for="content">Content: *</label><br>
        <textarea id="content" name="content" required style="width: 500px; height: 200px;"></textarea><br><br>
        
        <input type="submit" value="Submit for Review">
    </form>
    <br><br>
    
    <a href="author_page.php?member_id=<?php echo $_SESSION['member_id']; ?>">View My Author Page</a><br><br>
    <a href="home_page.php">Return to Home</a><br><br>
    
<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>
    <?php endif; ?>
</body>
</html>