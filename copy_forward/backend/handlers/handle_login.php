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

# This is a backend php file for handling login

if (session_status() === PHP_SESSION_NONE) {
    session_start();
} 
require_once "../db_config/db.php"; # Database connection
require_once "../helpers/query_functions.php"; # Query functions

# Check if this is a matrix verification submission
$action = $_POST['action'] ?? 'login';

if ($action === 'verify_matrix') {
    # Handle matrix 2FA verification
    handle_matrix_verification($pdo);
} else {
    # Handle initial login (email/password)
    handle_initial_login($pdo);
}

/**
 * Handle initial login with email and password
 */
function handle_initial_login($pdo) {
    # Receives POST data
    $email_address = $_POST['email_address'] ?? null;
    $password = $_POST['password'] ?? null;

    # Extra null check
    if ($email_address === null || $password === null)
        die("Missing required field");

    # Checks if email exists
    $select_stmt = $pdo->prepare("SELECT 1 FROM members WHERE email_address = ?");
    $select_stmt->execute([$email_address]);
    if($select_stmt->fetch() === false)
    {
        $_SESSION['error_message'] = "Email does not exist";
        header("Location: ../../frontend/php_pages/login_page.php");
        exit;
    }

    # Gets member data from database
    $select_stmt = $pdo->prepare("SELECT * FROM members WHERE email_address = ?");
    $select_stmt->execute([$email_address]);
    $row = $select_stmt->fetch();
    $password_in_database = $row['password_hash'];

    # Checks if passwords match
    if(password_verify($password, $password_in_database) === false)
    {
        $_SESSION['error_message'] = "Password does not match";
        header("Location: ../../frontend/php_pages/login_page.php");
        exit;
    }

    # Check if matrix needs renewal
    $matrix_expires_at = $row['matrix_expires_at'];
    $needs_matrix_renewal = is_matrix_expired($matrix_expires_at);

    if ($needs_matrix_renewal) {
        # Generate new matrix
        $new_matrix = generate_matrix_code();
        $new_expiry = get_matrix_expiry();
        
        # Update in database
        update_member_matrix($pdo, $row['member_id'], $new_matrix, $new_expiry);
        
        # Update row data with new matrix for 2FA
        $row['matrix_code'] = $new_matrix;
        $row['matrix_expires_at'] = $new_expiry;
        
        # Store renewal flag for display after 2FA
        $_SESSION['matrix_renewed'] = true;
        $_SESSION['new_matrix_code'] = $new_matrix;
        $_SESSION['new_matrix_expires'] = $new_expiry;
    }

    # Check if 2FA is enabled
    if (is_matrix_2fa_enabled()) {
        # Generate matrix challenge (3 random positions)
        $challenge_positions = generate_matrix_challenge();
        
        # Store pending login data in session
        $_SESSION['pending_login'] = [
            'member_id' => $row['member_id'],
            'pseudonym' => $row['pseudonym'],
            'orcid_id' => $row['orcid_id'],
            'role' => $row['role'],
            'full_name' => $row['full_name'],
            'matrix_code' => $row['matrix_code'],
            'needs_matrix_renewal' => $needs_matrix_renewal
        ];
        $_SESSION['matrix_challenge'] = $challenge_positions;
        
        # Redirect to 2FA verification page
        header("Location: ../../frontend/php_pages/matrix_verify_page.php");
        exit;
    }

    # 2FA disabled - complete login directly
    complete_login($row, $needs_matrix_renewal);
}

/**
 * Handle matrix 2FA verification
 */
function handle_matrix_verification($pdo) {
    # Check for pending login
    if (!isset($_SESSION['pending_login']) || !isset($_SESSION['matrix_challenge'])) {
        $_SESSION['error_message'] = "No pending login. Please start over.";
        header("Location: ../../frontend/php_pages/login_page.php");
        exit;
    }

    $pending = $_SESSION['pending_login'];
    $challenges = $_SESSION['matrix_challenge'];
    
    # Get responses from form
    $responses = [];
    for ($i = 0; $i < count($challenges); $i++) {
        $responses[] = $_POST['response_' . $i] ?? '';
    }

    # Verify the matrix challenge
    if (!verify_matrix_challenge($pending['matrix_code'], $challenges, $responses)) {
        # Failed verification - clear pending login and return to login
        unset($_SESSION['pending_login']);
        unset($_SESSION['matrix_challenge']);
        $_SESSION['error_message'] = "Matrix verification failed. Please try again.";
        header("Location: ../../frontend/php_pages/login_page.php");
        exit;
    }

    # Verification successful - complete login
    $needs_matrix_renewal = $pending['needs_matrix_renewal'];
    
    # Clear pending data
    unset($_SESSION['pending_login']);
    unset($_SESSION['matrix_challenge']);
    
    # Complete the login
    complete_login($pending, $needs_matrix_renewal);
}

/**
 * Complete the login process after all verifications pass
 */
function complete_login($user_data, $needs_matrix_renewal) {
    # Sets user session data
    $_SESSION['member_id'] = $user_data['member_id'];
    $_SESSION['pseudonym'] = $user_data['pseudonym'];
    $_SESSION['orcid_id'] = $user_data['orcid_id'];
    $_SESSION['role'] = $user_data['role'];
    $_SESSION['full_name'] = $user_data['full_name'];

    # Check if matrix was renewed
    if ($needs_matrix_renewal) {
        header("Location: ../../frontend/php_pages/matrix_renewal_page.php");
        exit;
    }

    # Goes to home page
    header("Location: ../../frontend/php_pages/home_page.php");
    exit;
}
?>