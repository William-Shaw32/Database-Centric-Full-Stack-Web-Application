<?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    session_unset(); # Unsets the session
    session_destroy(); # Destroys the session
    setcookie("PHPSESSID", "", 0, "/"); # Replaces the session cookie with an empty expirerd cookie
    header("Location: ../../frontend/php_pages/login_page.php");
?>