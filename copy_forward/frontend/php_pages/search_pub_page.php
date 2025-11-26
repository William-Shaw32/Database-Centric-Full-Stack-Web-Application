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
$success_message = $_SESSION['success_message'] ?? null; # Gets successful login message if it exists
$error_message = $_SESSION['error_message'] ?? null; # Gets an error message if it exists
unset($_SESSION['success_message']); # Unsets the success message
unset($_SESSION['error_message']); # Unsets the error message
$hasOrcid = !empty($_SESSION['orcid_id']);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Search for Publications</title>
    <meta charset="UTF-8">
</head>

<body>
<h1>Search for Publications</h1><br><br>

<form method="POST", action="../../backend/handlers/handle_search_pub.php">
    
    <label for="sort_dropdown">Sort by: </label>
    <select name="sort_dropdown", id="sort_dropdown">
        <option value="new">New</option>
        <option value="most_downloaded">Most downloaded</option>
    </select><br><br><br>

    <label>Filter by: </label><br><br>
    <label for="author_input">Author Pseudonym: </label>
    <input type="text", name="author_input", id="author_input"><br><br>
    <label for="topic_input">Topic: </label>
    <input type="text", name="topic_input", id="topic_input"><br><br>
    <label for="keyword_input">Keyword: </label>
    <input type="text", name="keyword_input", id="keyword_input"><br><br><br>

    <button type="submit">Search</button><br><br><br>
</form>
<a href="home_page.php">Return to Home</a><br><br>
</body>
</html>