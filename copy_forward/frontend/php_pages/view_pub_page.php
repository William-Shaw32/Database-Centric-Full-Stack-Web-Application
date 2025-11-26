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
# This is the frontend php file for viewing a single publication
session_start(); 
require_once "../../backend/db_config/db.php";

$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

$pub_id = $_GET['pub_id'] ?? null;

if ($pub_id === null) {
    die("No publication ID provided.");
}

# Get publication details
$pub_query = $pdo->prepare("
    SELECT p.*, m.pseudonym AS author_name, m.member_id AS author_id
    FROM publications p
    LEFT JOIN members m ON p.author_id = m.member_id
    WHERE p.pub_id = ?
");
$pub_query->execute([$pub_id]);
$publication = $pub_query->fetch(PDO::FETCH_ASSOC);

if (!$publication) {
    die("Publication not found.");
}

# Get download count
$download_count = 0;
try {
    $download_query = $pdo->prepare("SELECT COUNT(*) AS download_count FROM download_Rel WHERE pub_id = ?");
    $download_query->execute([$pub_id]);
    $download_count = $download_query->fetch(PDO::FETCH_ASSOC)['download_count'];
} catch (PDOException $e) {
    # Table might not exist yet
    $download_count = 0;
}

# Get total donations for this publication
$total_donations = 0;
try {
    $donation_query = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) AS total_donations FROM donations WHERE pub_id = ?");
    $donation_query->execute([$pub_id]);
    $total_donations = $donation_query->fetch(PDO::FETCH_ASSOC)['total_donations'];
} catch (PDOException $e) {
    # Table might not exist yet
    $total_donations = 0;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($publication['title']); ?> - CopyForward</title>
    <meta charset="UTF-8">
</head>

<body>
<h1><?php echo htmlspecialchars($publication['title']); ?></h1>

<p><strong>Author:</strong> <a href="author_page.php?member_id=<?php echo $publication['author_id']; ?>"><?php echo htmlspecialchars($publication['author_name'] ?? 'Unknown'); ?></a></p>
<p><strong>Topic:</strong> <?php echo htmlspecialchars($publication['topic'] ?? 'N/A'); ?></p>
<p><strong>Uploaded:</strong> <?php echo htmlspecialchars($publication['upload_time']); ?></p>
<p><strong>Downloads:</strong> <?php echo $download_count; ?></p>
<p><strong>Total Donations:</strong> $<?php echo number_format($total_donations, 2); ?></p>

<hr>

<h2>Content</h2>
<div style="border: 1px solid #ccc; padding: 10px; background-color: #f9f9f9;">
    <?php echo nl2br(htmlspecialchars($publication['content'])); ?>
</div>

<hr>

<?php if (isset($_SESSION['member_id'])): ?>
    <p><a href="../../backend/handlers/handle_download.php?pub_id=<?php echo $pub_id; ?>">Download this publication</a></p>
    <p><a href="donate_page.php?pub_id=<?php echo $pub_id; ?>">Donate to this publication</a></p>
<?php else: ?>
    <p><a href="login_page.php">Log in</a> to download this publication.</p>
<?php endif; ?>

<hr>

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