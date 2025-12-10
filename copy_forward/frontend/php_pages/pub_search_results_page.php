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

# This is the frontend php file for the search results

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}   
require_once "../../backend/db_config/db.php"; # Database connection
$filtered_pubs = $filtered_pubs ?? [];  // In case page visited directly
?>

<!DOCTYPE html>
<html>
<head>
    <title>Home - CopyForward</title>
    <meta charset="UTF-8">
    <style>
        .container {
            max-width: 1500px;
            margin: 0 auto;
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
            font-size: 24px;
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
<div class="container">
    
<div class="nav-links">
    <a href="../../frontend/php_pages/home_page.php">← Return to Home</a>
    <a href="../../frontend/php_pages/search_pub_page.php">Make another search</a>
</div>
<h1>Publication Search Results</h1>

<!-- Search Results Table -->
<h2>Results</h2>
<?php if (empty($filtered_pubs)): ?>
    <p>None</p>
<?php else: ?>
    <table border="1">
        <tr>
            <th>Title</th>
            <th>Author</th>
            <th>Topic</th>
            <th>Upload Time</th>
            <th>Downloads</th>
        </tr>
        <?php foreach ($filtered_pubs as $item): ?>
            <tr>
                <td><a href="../../frontend/php_pages/view_pub_page.php?pub_id=<?php echo $item['pub_id']; ?>"><?php echo htmlspecialchars($item['title']); ?></a></td>
                <td><?php echo htmlspecialchars($item['pseudonym'] ?? 'Unknown'); ?></td>
                <td><?php echo htmlspecialchars($item['topic'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($item['upload_time']); ?></td>
                <td><?php echo $item['download_count']; ?></td>
            </tr>
        <?php endforeach; ?>
    </table><br><br>
<?php endif; ?>
<div class="nav-links">
    <a href="../../frontend/php_pages/search_pub_page.php">Make another search</a>
</div>
</div>
</body>
</html>