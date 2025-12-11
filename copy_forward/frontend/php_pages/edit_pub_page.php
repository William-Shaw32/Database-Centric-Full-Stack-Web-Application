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

# This page allows authors to submit updates to their publications
# Updates are reviewed by a moderator before being applied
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

$pub_id = $_GET['pub_id'] ?? null;

if ($pub_id === null) {
    die("No publication ID provided.");
}

# Get publication
$publication = get_publication_by_id($pdo, $pub_id);
if (!$publication) {
    die("Publication not found.");
}

# Check if current user is the author
if ($_SESSION['member_id'] != $publication['author_id']) {
    die("You can only edit your own publications.");
}

# Check if publication is approved
if ($publication['moderation_status'] !== 'approved') {
    die("You can only edit approved publications. Please wait for your publication to be approved first.");
}

# Get any pending updates for this publication
$pending_updates = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM publication_updates WHERE pub_id = ? AND moderation_status = 'pending'");
    $stmt->execute([$pub_id]);
    $pending_updates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pending_updates = [];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Publication</title>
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
        .container {
            max-width: 600px;
            margin: 0 auto;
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
    </style>
</head>

<body>
<div class="container">

<a href="home_page.php">← Return to Home</a>
<a href="author_page.php?member_id=<?php echo $_SESSION['member_id']; ?>">Return to My Author Page</a>
<a href="view_pub_page.php?pub_id=<?php echo $pub_id; ?>">Cancel and Return to Publication</a>

<h1>Edit Publication</h1>
<p>Submit changes to your publication. Your update will be reviewed by a moderator before being applied.</p>
<p><em>This is useful for fixing errors mentioned in comments.</em></p>
<br>

<?php if (!empty($pending_updates)): ?>
<div style="background-color: #fff3cd; border: 1px solid #ffc107; padding: 10px; margin-bottom: 20px;">
    <strong>Notice:</strong> You already have <?php echo count($pending_updates); ?> pending update(s) for this publication awaiting moderation.
</div>
<?php endif; ?>

<form action="../../backend/handlers/handle_edit_pub.php" method="post">
    <input type="hidden" name="pub_id" value="<?php echo $pub_id; ?>">
    
    <label for="title">Title: *</label><br>
    <input type="text" id="title" name="title" required value="<?php echo htmlspecialchars($publication['title']); ?>" size="60"><br><br>
    
    <label for="topic">Topic:</label><br>
    <input type="text" id="topic" name="topic" value="<?php echo htmlspecialchars($publication['topic'] ?? ''); ?>" size="60"><br><br>
    
    <label for="content">Content: *</label><br>
    <textarea id="content" name="content" required style="width: 600px; height: 300px;"><?php echo htmlspecialchars($publication['content']); ?></textarea><br><br>
    
    <label for="update_reason">Reason for Update:</label><br>
    <textarea id="update_reason" name="update_reason" placeholder="e.g., Fixing typos mentioned in comments, Correcting factual errors, etc." style="width: 600px; height: 80px;"></textarea><br>
    <small>Providing a reason helps moderators understand your changes.</small><br><br>
    
    <button type="submit">Submit Update for Review</button>
</form>
<br>

<p><strong>Note:</strong> Your update will be reviewed by a moderator. If approved, it will replace the current version of your publication.</p>

<br>

<a href="view_pub_page.php?pub_id=<?php echo $pub_id; ?>">Cancel and Return to Publication</a><br><br>

<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>
</div>
</body>
</html>