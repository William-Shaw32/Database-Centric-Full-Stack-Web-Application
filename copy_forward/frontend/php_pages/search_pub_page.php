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

# This is the frontend php file for the home page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
} 

$success_message = $_SESSION['success_message'] ?? null; # Gets successful login message if it exists
$error_message = $_SESSION['error_message'] ?? null; # Gets an error message if it exists
unset($_SESSION['success_message']); # Unsets the success message
unset($_SESSION['error_message']); # Unsets the error message
?>

<!DOCTYPE html>
<html>
<head>
    <title>Search for Publications</title>
    <meta charset="UTF-8">
    <style>
        .container {
            max-width: 600px;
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
        .search-form 
        {
            font-size: 18px;
        }
        .search-form label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
        }
        .search-form input[type="text"],
        .search-form select,
        .search-form button {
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

<div class="nav-links">
    <a href="home_page.php">← Return to Home</a>
</div>
<h1>Search for Publications</h1><br><br>

<form class="search-form" method="POST" action="../../backend/handlers/handle_search_pub.php">
    
    <label for="sort_dropdown">Sort by: </label>
    <select name="sort_dropdown", id="sort_dropdown">
        <option value="new">New</option>
        <option value="most_downloaded">Most downloaded</option>
    </select><br><br><br>

    <label>Filter by: </label><br>
    <label for="author_pseudonym">Author Pseudonym: </label>
    <input type="text", name="author_pseudonym", id="author_pseudonym"><br><br>
    <label for="topic">Topic: </label>
    <input type="text", name="topic", id="topic"><br><br>
    <label for="keyword">Keyword: </label>
    <input type="text", name="keyword", id="keyword"><br><br><br>

    <button type="submit">Search</button><br><br><br>
</form>
<br><br>
<?php
# Prints any messages if they exist
if ($success_message !== null)
    echo $success_message;
if ($error_message !== null)
    echo $error_message;
?>
</div>
</body>
</html>