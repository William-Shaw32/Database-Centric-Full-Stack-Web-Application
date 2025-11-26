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

$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);
$hasOrcid = !empty($_SESSION['orcid_id']);

# Initialize arrays with empty defaults
$popular_items = [];
$new_items = [];
$authors = [];

try {
    # Query for most downloaded publications (popular items)
    $popular_query = $pdo->prepare("
        SELECT p.pub_id, p.title, p.topic, m.pseudonym AS author_name, 
               COUNT(d.download_id) AS download_count
        FROM publications p
        LEFT JOIN download_Rel d ON p.pub_id = d.pub_id
        LEFT JOIN members m ON p.author_id = m.member_id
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
    # Query for newest publications (new items)
    $new_query = $pdo->prepare("
        SELECT p.pub_id, p.title, p.topic, p.upload_time, m.pseudonym AS author_name
        FROM publications p
        LEFT JOIN members m ON p.author_id = m.member_id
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
    # Query for list of authors (members with ORCID who have publications)
    $authors_query = $pdo->prepare("
        SELECT DISTINCT m.member_id, m.pseudonym, COUNT(p.pub_id) AS publication_count
        FROM members m
        INNER JOIN publications p ON m.member_id = p.author_id
        WHERE m.orcid_id IS NOT NULL AND m.orcid_id != ''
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
?>

<!DOCTYPE html>
<html>
<head>
    <title>Home - CopyForward</title>
    <meta charset="UTF-8">
</head>

<body>
<h1>CopyForward Publishing System</h1>
<?php
if (isset($_SESSION['pseudonym'])) {
    echo "<p>Welcome back, " . htmlspecialchars($_SESSION['pseudonym']) . "!</p>";
} else {
    echo "<p>Welcome, Guest! <a href='login_page.php'>Log in</a> or <a href='create_account_page.php'>create an account</a> to download publications.</p>";
}
?>

<hr>

<!-- Navigation Menu -->
<h2>Navigation</h2>
<ul>
    <li><a href="search_pub_page.php">Search for Publications</a></li>
    <li><a href="pub_upload_page.php" id="upload_link">Upload Publication</a></li>
    <li><a href="crud_page.php">CRUD Operations</a></li>
    <?php if (isset($_SESSION['member_id'])): ?>
        <li><a href="../../backend/handlers/handle_logout.php">Log Out</a></li>
    <?php else: ?>
        <li><a href="login_page.php">Log In</a></li>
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