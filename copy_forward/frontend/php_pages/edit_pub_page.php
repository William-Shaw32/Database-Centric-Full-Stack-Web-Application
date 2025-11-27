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
# This page allows authors to edit their publications (e.g., to fix errors mentioned in comments)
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
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Publication</title>
    <meta charset="UTF-8">
</head>

<body>
<h1>Edit Publication</h1>
<p>Make changes to your publication below. This is useful for fixing errors mentioned in comments.</p>
<br>

<form action="../../backend/handlers/handle_edit_pub.php" method="post">
    <input type="hidden" name="pub_id" value="<?php echo $pub_id; ?>">
    
    <label for="title">Title: *</label><br>
    <input type="text" id="title" name="title" required value="<?php echo htmlspecialchars($publication['title']); ?>" size="60"><br><br>
    
    <label for="topic">Topic:</label><br>
    <input type="text" id="topic" name="topic" value="<?php echo htmlspecialchars($publication['topic'] ?? ''); ?>" size="60"><br><br>
    
    <label for="content">Content: *</label><br>
    <textarea id="content" name="content" required style="width: 600px; height: 300px;"><?php echo htmlspecialchars($publication['content']); ?></textarea><br><br>
    
    <input type="submit" value="Save Changes">
</form>
<br>

<a href="view_pub_page.php?pub_id=<?php echo $pub_id; ?>">Cancel and Return to Publication</a><br><br>
<a href="author_page.php?member_id=<?php echo $_SESSION['member_id']; ?>">Return to My Author Page</a><br><br>
<a href="home_page.php">Return to Home</a><br><br>

<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>
</body>
</html>