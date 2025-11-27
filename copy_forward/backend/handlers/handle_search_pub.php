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

# This is a backend php file for handling searching for publications

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}  
require_once "../db_config/db.php"; # Database connection

# Receives POST data
$sort_by = $_POST['sort_dropdown'];
$author_pseudonym = trim($_POST['author_pseudonym']);
$topic = trim($_POST['topic']);
$keyword = trim($_POST['keyword']);

// Verifies author exists and sets author_id
$author_id = null;
if ($author_pseudonym !== '')
{
    $stmt = $pdo->prepare("SELECT member_id FROM members WHERE pseudonym = ?");
    $stmt->execute([$author_pseudonym]);
    $row = $stmt->fetch();
    if($row === false)
    {
        $_SESSION['error_message'] = "Author pseudonym does not exist. Please try again";  
        header("Location: ../../frontend/php_pages/search_pub_page.php");
        exit;  
    }
    $author_id = (int)$row['member_id'];
}

// Builds the base query - ONLY SEARCH APPROVED PUBLICATIONS
$query = "SELECT p.*, m.pseudonym, COALESCE(download_summary.download_count, 0) AS download_count 
FROM publications p 
LEFT JOIN members m ON p.author_id = m.member_id
LEFT JOIN (
    SELECT pub_id, COUNT(*) AS download_count 
    FROM download_Rel 
    GROUP BY pub_id
) AS download_summary 
ON p.pub_id = download_summary.pub_id
WHERE p.moderation_status = 'approved'";

// Appends filtration conditions
$params = []; 
if($author_id !== null)
{   
    $params[] = $author_id;
    $query .= " AND p.author_id = ?";
}
if($topic !== '')
{
    $params[] = $topic;
    $query .= " AND p.topic = ?";
}
if($keyword !== '')
{
    $params[] = "%$keyword%";
    $query .= " AND p.content LIKE ?";
}

// Appends sort instructions
if($sort_by === "new")
    $query .= " ORDER BY p.upload_time DESC";
elseif($sort_by === "most_downloaded")
    $query .= " ORDER BY download_count DESC";

// Executes the search query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$filtered_pubs = $stmt->fetchALL(PDO::FETCH_ASSOC);

if(empty($filtered_pubs))
{
    $_SESSION['error_message'] = "0 results found";  
    header("Location: ../../frontend/php_pages/search_pub_page.php");
    exit;    
}

require_once "../../frontend/php_pages/pub_search_results_page.php";

?>