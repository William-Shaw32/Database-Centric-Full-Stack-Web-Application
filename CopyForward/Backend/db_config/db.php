<!--
Comp 353: Databases 
Section F 
Bipin C. Desai 
Final Project
Group 14 
William Shaw (40251876) 
William Picard (40190199) 
Jeremy Jauffred (40150046) 
-->

<!-- This file sets the pdo (PHP Database Object) which is the database connection -->

<?php
    # Flag for running on ence server
    $using_encs_server = false;

    # Picks the right configuration file
    if ($using_encs_server)
        require __DIR__ . "/db_encs_server.php";
    else 
        require __DIR__ . "/db_local.php";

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