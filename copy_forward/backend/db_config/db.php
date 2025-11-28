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

# This file sets the pdo (PHP Database Object) which is the database connection

$host = $_SERVER['HTTP_HOST'] ?? '';

$running_locally = strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false;

# Picks the right configuration file
if ($running_locally)
    require_once __DIR__ . "/db_local.php";
else 
    require_once __DIR__ . "/db_encs_server.php";

# Tries to set database connection object
try
{
    $pdo = new PDO($dsn, $user, $password);
}
catch (PDOException $e)
{
    die("Unable to connect to database: " . $e->getMessage());
}
?>