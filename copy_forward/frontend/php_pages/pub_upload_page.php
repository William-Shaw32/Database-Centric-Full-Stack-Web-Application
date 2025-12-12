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
$plagiarism_strike_count = 0;

if (function_exists('is_author_blacklisted')) {
    $is_blacklisted = is_author_blacklisted($pdo, $_SESSION['member_id']);
    if ($is_blacklisted) {
        // Get actual strike count from members table (authoritative source)
        if (function_exists('get_plagiarism_strike_count')) {
            $plagiarism_strike_count = get_plagiarism_strike_count($pdo, $_SESSION['member_id']);
        } else {
            // Fallback to counting discussions
            $plagiarism_strike_count = count_author_plagiarism_blacklists($pdo, $_SESSION['member_id']);
        }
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
    <style>
        .container {
            max-width: 600px;
            margin: 0 auto;
        }
        h1 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        form 
        {
            font-size: 18px;
        }
        form label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
        }
        form input[type="text"],
        form button {
            font-size: 18px; 
            padding: 8px 12px;
            margin-bottom: 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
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
    </style>
</head>

<body>
<div class="container">
    
    <div class="nav-links">
        <a href="home_page.php">â† Return to Home</a>
        <a href="author_page.php?member_id=<?php echo $_SESSION['member_id']; ?>">View My Author Page</a>
    </div>
    <h1>Upload Publication</h1>
    <p>You are logged in as: <strong><?php echo htmlspecialchars($_SESSION['pseudonym']); ?></strong></p>
    <br>
    
    <?php if ($is_blacklisted): ?>
    <div style="border: 2px solid red; padding: 15px; margin-bottom: 20px;">
        <h2>YOU ARE BLACKLISTED</h2>
        <p>You have been found to plagiarize <strong><?php echo $plagiarism_strike_count; ?></strong> items.</p>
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
        <label for="title">Title: *</label>
        <input type="text" id="title" name="title" required size="60"><br><br>
        
        <label for="topic">Topic:</label>
        <input type="text" id="topic" name="topic" size="60"><br><br>
        
        <label for="content">Content: *</label>
        <textarea id="content" name="content" required style="width: 500px; height: 200px;"></textarea><br><br>
        
        <button type="submit">Submit for Review</button>
    </form>
    <br><br>
    
<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>
    <?php endif; ?>
</div>
</body>
</html>