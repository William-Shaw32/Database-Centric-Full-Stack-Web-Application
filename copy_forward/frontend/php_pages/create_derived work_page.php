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
# This page shows all derived works based on a specific publication
if (session_status() === PHP_SESSION_NONE) {
    session_start();
} 
require_once "../../backend/db_config/db.php";
require_once "../../backend/helpers/query_functions.php";

$pub_id = $_GET['pub_id'] ?? null;

if ($pub_id === null) {
    die("No publication ID provided.");
}

# Get original publication
$publication = get_publication_by_id($pdo, $pub_id);
if (!$publication) {
    die("Publication not found.");
}

# Get author name
$author_query = $pdo->prepare("SELECT pseudonym FROM members WHERE member_id = ?");
$author_query->execute([$publication['author_id']]);
$author = $author_query->fetch(PDO::FETCH_ASSOC);

# Get derived works
$derived_works = get_derived_publications($pdo, $pub_id);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Derived Works - <?php echo htmlspecialchars($publication['title']); ?></title>
    <meta charset="UTF-8">
</head>

<body>
<h1>Derived Works</h1>

<h2>Original Publication</h2>
<table border="1" cellpadding="5">
    <tr>
        <td><strong>Title:</strong></td>
        <td><a href="view_pub_page.php?pub_id=<?php echo $pub_id; ?>"><?php echo htmlspecialchars($publication['title']); ?></a></td>
    </tr>
    <tr>
        <td><strong>Author:</strong></td>
        <td><a href="author_page.php?member_id=<?php echo $publication['author_id']; ?>"><?php echo htmlspecialchars($author['pseudonym'] ?? 'Unknown'); ?></a></td>
    </tr>
    <tr>
        <td><strong>Topic:</strong></td>
        <td><?php echo htmlspecialchars($publication['topic'] ?? 'N/A'); ?></td>
    </tr>
</table>

<hr>

<h2>Works Derived From This Publication</h2>
<?php if (empty($derived_works)): ?>
    <p>No derived works have been created from this publication yet.</p>
<?php else: ?>
    <table border="1" cellpadding="5">
        <tr>
            <th>Title</th>
            <th>Author</th>
            <th>Topic</th>
            <th>Upload Date</th>
        </tr>
        <?php foreach ($derived_works as $work): ?>
            <tr>
                <td><a href="view_pub_page.php?pub_id=<?php echo $work['pub_id']; ?>"><?php echo htmlspecialchars($work['title']); ?></a></td>
                <td><?php echo htmlspecialchars($work['author_name'] ?? 'Unknown'); ?></td>
                <td><?php echo htmlspecialchars($work['topic'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($work['upload_time']); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<hr>

<a href="view_pub_page.php?pub_id=<?php echo $pub_id; ?>">Back to Publication</a><br><br>
<a href="home_page.php">Return to Home</a>
</body>
</html>