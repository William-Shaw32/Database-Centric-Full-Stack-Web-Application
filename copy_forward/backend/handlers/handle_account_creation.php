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

# This is a backend php file for handling the creation of an account

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../db_config/db.php"; # Database connection
require_once "../helpers/query_functions.php"; # Query functions

# Function to create tables if they don't exist
function ensure_tables_exist($pdo) {
    # Check if members table exists
    try {
        $pdo->query("SELECT 1 FROM members LIMIT 1");
        
        # Members table exists, but check if committee_memberships exists (for existing DBs)
        try {
            $pdo->query("SELECT 1 FROM committee_memberships LIMIT 1");
        } catch (PDOException $e) {
            # Committee voting tables don't exist, create them
            create_committee_voting_tables($pdo);
        }
        
        return true; # Tables exist
    } catch (PDOException $e) {
        # Tables don't exist, create them
        $schema = "
        -- Member Entity
        CREATE TABLE IF NOT EXISTS members
        (
            member_id INT AUTO_INCREMENT PRIMARY KEY,
            pseudonym VARCHAR(255) UNIQUE NOT NULL,
            email_address VARCHAR(255) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            orcid_id VARCHAR(255),
            full_name VARCHAR(255) NOT NULL,
            organization VARCHAR(255) NOT NULL,
            address TEXT NOT NULL,
            recovery_email VARCHAR(255) UNIQUE NOT NULL,
            role ENUM('member','author','moderator','administrator') NOT NULL DEFAULT 'member',
            inviter_member_id INT NULL,
            matrix_code TEXT,
            matrix_expires_at DATETIME,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            warning_count INT NOT NULL DEFAULT 0,
            last_warning_at DATETIME NULL,
            FOREIGN KEY (inviter_member_id) REFERENCES members(member_id)
        );

        -- Publication Entity
        CREATE TABLE IF NOT EXISTS publications
        (
            pub_id INT AUTO_INCREMENT PRIMARY KEY,
            author_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            topic VARCHAR(255),
            content TEXT NOT NULL,
            upload_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            derived_from_pub_id INT NULL,
            moderation_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
            moderated_by INT NULL,
            moderated_at DATETIME NULL,
            rejection_reason TEXT NULL,
            FOREIGN KEY (author_id) REFERENCES members(member_id),
            FOREIGN KEY (derived_from_pub_id) REFERENCES publications(pub_id),
            FOREIGN KEY (moderated_by) REFERENCES members(member_id)
        );

        -- Publication Update Requests
        CREATE TABLE IF NOT EXISTS publication_updates
        (
            update_id INT AUTO_INCREMENT PRIMARY KEY,
            pub_id INT NOT NULL,
            author_id INT NOT NULL,
            new_title VARCHAR(255) NOT NULL,
            new_topic VARCHAR(255),
            new_content TEXT NOT NULL,
            update_reason TEXT,
            submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            moderation_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
            moderated_by INT NULL,
            moderated_at DATETIME NULL,
            rejection_reason TEXT NULL,
            FOREIGN KEY (pub_id) REFERENCES publications(pub_id),
            FOREIGN KEY (author_id) REFERENCES members(member_id),
            FOREIGN KEY (moderated_by) REFERENCES members(member_id)
        );

        -- Content Warnings
        CREATE TABLE IF NOT EXISTS content_warnings
        (
            warning_id INT AUTO_INCREMENT PRIMARY KEY,
            member_id INT NOT NULL,
            content_type ENUM('publication', 'update', 'comment') NOT NULL,
            content_id INT NOT NULL,
            reason TEXT NOT NULL,
            issued_by INT NOT NULL,
            issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            acknowledged BOOLEAN NOT NULL DEFAULT 0,
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            FOREIGN KEY (issued_by) REFERENCES members(member_id)
        );

        -- Download Relation
        CREATE TABLE IF NOT EXISTS download_Rel
        (
            download_id INT AUTO_INCREMENT PRIMARY KEY,
            member_id INT NOT NULL,
            pub_id INT NOT NULL,
            download_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            FOREIGN KEY (pub_id) REFERENCES publications(pub_id)
        );

        -- Charities Entity (must be created before donations)
        CREATE TABLE IF NOT EXISTS charities
        (
            charity_id INT AUTO_INCREMENT PRIMARY KEY,
            charity_name VARCHAR(255) UNIQUE NOT NULL,
            description TEXT NOT NULL,
            is_approved BOOLEAN NOT NULL DEFAULT 1,
            suggested_by INT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (suggested_by) REFERENCES members(member_id)
        );

        -- Charity Suggestions
        CREATE TABLE IF NOT EXISTS charity_suggestions
        (
            suggestion_id INT AUTO_INCREMENT PRIMARY KEY,
            charity_name VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            suggested_by INT NOT NULL,
            suggested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
            reviewed_by INT NULL,
            reviewed_at DATETIME NULL,
            FOREIGN KEY (suggested_by) REFERENCES members(member_id),
            FOREIGN KEY (reviewed_by) REFERENCES members(member_id)
        );

        -- Donations Relation
        CREATE TABLE IF NOT EXISTS donations
        (
            donation_id INT AUTO_INCREMENT PRIMARY KEY,
            member_id INT NOT NULL,
            pub_id INT NOT NULL,
            amount DECIMAL(10, 2) NOT NULL,
            charity_id INT NOT NULL,
            charity_percent DECIMAL(5, 2) NOT NULL,
            cfp_percent DECIMAL(5, 2) NOT NULL,
            author_percent DECIMAL(5, 2) NOT NULL,
            charity_amount DECIMAL(10, 2) NOT NULL,
            cfp_amount DECIMAL(10, 2) NOT NULL,
            author_amount DECIMAL(10, 2) NOT NULL,
            donation_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            FOREIGN KEY (pub_id) REFERENCES publications(pub_id),
            FOREIGN KEY (charity_id) REFERENCES charities(charity_id)
        );

        -- Committees Entity
        CREATE TABLE IF NOT EXISTS committees
        (
            committee_id INT AUTO_INCREMENT PRIMARY KEY,
            committee_name VARCHAR(255) UNIQUE NOT NULL,
            description TEXT NOT NULL
        );

        -- Committee_members Relation
        CREATE TABLE IF NOT EXISTS committee_members
        (
            member_id INT AUTO_INCREMENT PRIMARY KEY,
            committee_id INT NOT NULL,
            join_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (committee_id) REFERENCES committees(committee_id),
            FOREIGN KEY (member_id) REFERENCES members(member_id)
        );

        -- Comments Entity
        CREATE TABLE IF NOT EXISTS comments
        (
            comment_id INT AUTO_INCREMENT PRIMARY KEY,
            pub_id INT NOT NULL,
            member_id INT NOT NULL,
            comment_text TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            is_author_response BOOLEAN NOT NULL DEFAULT 0,
            parent_comment_id INT NULL,
            FOREIGN KEY (pub_id) REFERENCES publications(pub_id),
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            FOREIGN KEY (parent_comment_id) REFERENCES comments(comment_id)
        );

        -- ============================================================================
        -- COMMITTEE VOTING SYSTEM - Plagiarism Discussion and Appeal Tables
        -- ============================================================================

        -- Committee membership (members volunteer for committees)
        CREATE TABLE IF NOT EXISTS committee_memberships
        (
            membership_id INT AUTO_INCREMENT PRIMARY KEY,
            committee_id INT NOT NULL,
            member_id INT NOT NULL,
            joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            is_active BOOLEAN NOT NULL DEFAULT 1,
            FOREIGN KEY (committee_id) REFERENCES committees(committee_id),
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            UNIQUE KEY unique_committee_member (committee_id, member_id)
        );

        -- Plagiarism discussions initiated by committee members
        CREATE TABLE IF NOT EXISTS plagiarism_discussions
        (
            discussion_id INT AUTO_INCREMENT PRIMARY KEY,
            pub_id INT NOT NULL,
            committee_id INT NOT NULL,
            initiated_by INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            status ENUM('discussion', 'voting', 'blacklisted', 'cleared', 'appealing', 'appeal_granted', 'appeal_denied') NOT NULL DEFAULT 'discussion',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            voting_started_at DATETIME NULL,
            voting_ends_at DATETIME NULL,
            voting_result VARCHAR(50) NULL,
            FOREIGN KEY (pub_id) REFERENCES publications(pub_id),
            FOREIGN KEY (committee_id) REFERENCES committees(committee_id),
            FOREIGN KEY (initiated_by) REFERENCES members(member_id)
        );

        -- Discussion messages/posts
        CREATE TABLE IF NOT EXISTS discussion_posts
        (
            post_id INT AUTO_INCREMENT PRIMARY KEY,
            discussion_id INT NOT NULL,
            member_id INT NOT NULL,
            content TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (discussion_id) REFERENCES plagiarism_discussions(discussion_id),
            FOREIGN KEY (member_id) REFERENCES members(member_id)
        );

        -- Votes on plagiarism (by members who downloaded the publication)
        CREATE TABLE IF NOT EXISTS plagiarism_votes
        (
            vote_id INT AUTO_INCREMENT PRIMARY KEY,
            discussion_id INT NOT NULL,
            member_id INT NOT NULL,
            vote ENUM('blacklist', 'clear') NOT NULL,
            voted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (discussion_id) REFERENCES plagiarism_discussions(discussion_id),
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            UNIQUE KEY unique_vote (discussion_id, member_id)
        );

        -- Appeals by authors of blacklisted content
        CREATE TABLE IF NOT EXISTS blacklist_appeals
        (
            appeal_id INT AUTO_INCREMENT PRIMARY KEY,
            discussion_id INT NOT NULL,
            author_id INT NOT NULL,
            appeal_committee_id INT NOT NULL,
            appeal_reason TEXT NOT NULL,
            status ENUM('pending', 'granted', 'denied') NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            decided_at DATETIME NULL,
            decision_reason TEXT NULL,
            decided_by INT NULL,
            FOREIGN KEY (discussion_id) REFERENCES plagiarism_discussions(discussion_id),
            FOREIGN KEY (author_id) REFERENCES members(member_id),
            FOREIGN KEY (appeal_committee_id) REFERENCES committees(committee_id),
            FOREIGN KEY (decided_by) REFERENCES members(member_id)
        );

        -- Appeal committee votes (for committee decision)
        CREATE TABLE IF NOT EXISTS appeal_votes
        (
            appeal_vote_id INT AUTO_INCREMENT PRIMARY KEY,
            appeal_id INT NOT NULL,
            member_id INT NOT NULL,
            vote ENUM('grant', 'deny') NOT NULL,
            voted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (appeal_id) REFERENCES blacklist_appeals(appeal_id),
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            UNIQUE KEY unique_appeal_vote (appeal_id, member_id)
        );
        ";
        
        # Execute each statement separately
        $statements = array_filter(array_map('trim', explode(';', $schema)));
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        # Insert default committees
        $pdo->exec("INSERT IGNORE INTO committees (committee_name, description) VALUES 
            ('Plagiarism Review Committee', 'Committee responsible for reviewing and discussing potential plagiarism cases'),
            ('Appeals Committee', 'Independent committee responsible for handling appeals from authors whose content has been blacklisted')");
        
        return true;
    }
}

# Helper function to create committee voting tables for existing databases
function create_committee_voting_tables($pdo) {
    $committee_schema = "
    -- Committee membership (members volunteer for committees)
    CREATE TABLE IF NOT EXISTS committee_memberships
    (
        membership_id INT AUTO_INCREMENT PRIMARY KEY,
        committee_id INT NOT NULL,
        member_id INT NOT NULL,
        joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        is_active BOOLEAN NOT NULL DEFAULT 1,
        FOREIGN KEY (committee_id) REFERENCES committees(committee_id),
        FOREIGN KEY (member_id) REFERENCES members(member_id),
        UNIQUE KEY unique_committee_member (committee_id, member_id)
    );

    -- Plagiarism discussions initiated by committee members
    CREATE TABLE IF NOT EXISTS plagiarism_discussions
    (
        discussion_id INT AUTO_INCREMENT PRIMARY KEY,
        pub_id INT NOT NULL,
        committee_id INT NOT NULL,
        initiated_by INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        status ENUM('discussion', 'voting', 'blacklisted', 'cleared', 'appealing', 'appeal_granted', 'appeal_denied') NOT NULL DEFAULT 'discussion',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        voting_started_at DATETIME NULL,
        voting_ends_at DATETIME NULL,
        voting_result VARCHAR(50) NULL,
        FOREIGN KEY (pub_id) REFERENCES publications(pub_id),
        FOREIGN KEY (committee_id) REFERENCES committees(committee_id),
        FOREIGN KEY (initiated_by) REFERENCES members(member_id)
    );

    -- Discussion messages/posts
    CREATE TABLE IF NOT EXISTS discussion_posts
    (
        post_id INT AUTO_INCREMENT PRIMARY KEY,
        discussion_id INT NOT NULL,
        member_id INT NOT NULL,
        content TEXT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (discussion_id) REFERENCES plagiarism_discussions(discussion_id),
        FOREIGN KEY (member_id) REFERENCES members(member_id)
    );

    -- Votes on plagiarism (by members who downloaded the publication)
    CREATE TABLE IF NOT EXISTS plagiarism_votes
    (
        vote_id INT AUTO_INCREMENT PRIMARY KEY,
        discussion_id INT NOT NULL,
        member_id INT NOT NULL,
        vote ENUM('blacklist', 'clear') NOT NULL,
        voted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (discussion_id) REFERENCES plagiarism_discussions(discussion_id),
        FOREIGN KEY (member_id) REFERENCES members(member_id),
        UNIQUE KEY unique_vote (discussion_id, member_id)
    );

    -- Appeals by authors of blacklisted content
    CREATE TABLE IF NOT EXISTS blacklist_appeals
    (
        appeal_id INT AUTO_INCREMENT PRIMARY KEY,
        discussion_id INT NOT NULL,
        author_id INT NOT NULL,
        appeal_committee_id INT NOT NULL,
        appeal_reason TEXT NOT NULL,
        status ENUM('pending', 'granted', 'denied') NOT NULL DEFAULT 'pending',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        decided_at DATETIME NULL,
        decision_reason TEXT NULL,
        decided_by INT NULL,
        FOREIGN KEY (discussion_id) REFERENCES plagiarism_discussions(discussion_id),
        FOREIGN KEY (author_id) REFERENCES members(member_id),
        FOREIGN KEY (appeal_committee_id) REFERENCES committees(committee_id),
        FOREIGN KEY (decided_by) REFERENCES members(member_id)
    );

    -- Appeal committee votes (for committee decision)
    CREATE TABLE IF NOT EXISTS appeal_votes
    (
        appeal_vote_id INT AUTO_INCREMENT PRIMARY KEY,
        appeal_id INT NOT NULL,
        member_id INT NOT NULL,
        vote ENUM('grant', 'deny') NOT NULL,
        voted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (appeal_id) REFERENCES blacklist_appeals(appeal_id),
        FOREIGN KEY (member_id) REFERENCES members(member_id),
        UNIQUE KEY unique_appeal_vote (appeal_id, member_id)
    );
    ";
    
    # Execute each statement separately
    $statements = array_filter(array_map('trim', explode(';', $committee_schema)));
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }
    
    # Insert default committees
    $pdo->exec("INSERT IGNORE INTO committees (committee_name, description) VALUES 
        ('Plagiarism Review Committee', 'Committee responsible for reviewing and discussing potential plagiarism cases'),
        ('Appeals Committee', 'Independent committee responsible for handling appeals from authors whose content has been blacklisted')");
}

# Ensure tables exist before proceeding
ensure_tables_exist($pdo);

# Check if user came through invitation process
if (!isset($_SESSION['inviter_member_id']) && !isset($_SESSION['inviter_pseudonym'])) {
    $_SESSION['error_message'] = "Invalid registration process. Please start from invitation.";
    header("Location: ../../frontend/php_pages/invitation_page.php");
    exit;
}

# Check if this is the first user
$is_first_user = ($_SESSION['inviter_pseudonym'] ?? '') === 'FIRST_USER';

# Receives POST data
$email_address = trim($_POST['email_address'] ?? '');
$password = $_POST['password'] ?? null;
$pseudonym = trim($_POST['pseudonym'] ?? '');
$orcid_id = trim($_POST['orcid_id'] ?? '');
$full_name = trim($_POST['full_name'] ?? '');
$organization = trim($_POST['organization'] ?? '');
$address = trim($_POST['address'] ?? '');
$recovery_email = trim($_POST['recovery_email'] ?? '');
$role = $_POST['role'] ?? 'member';
$inviter_member_id = $is_first_user ? null : $_SESSION['inviter_member_id'];

# Store form data in session to preserve on error (except password and ORCID for security)
$_SESSION['form_data'] = [
    'email_address' => $email_address,
    'pseudonym' => $pseudonym,
    'full_name' => $full_name,
    'organization' => $organization,
    'address' => $address,
    'recovery_email' => $recovery_email,
    'role' => $role,
    'orcid_id' => $orcid_id
];

# First user is always administrator
if ($is_first_user) {
    $role = 'administrator';
} else {
    # Validate role for non-first users
    if ($role !== 'member' && $role !== 'author') {
        $role = 'member';
    }
}

# Extra null check for required fields
if ($email_address === '' || $password === null || $pseudonym === '' || 
    $full_name === '' || $organization === '' || $address === '' || $recovery_email === '') {
    $_SESSION['error_message'] = "Missing required field";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Check ORCID requirement for authors (but not for administrators/moderators who want to just browse)
# Note: Administrator doesn't need ORCID unless they want to post
if ($role === 'author' && $orcid_id === '') {
    $_SESSION['error_message'] = "ORCID ID is required for authors";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Checks for repeat email
$select_stmt = $pdo->prepare("SELECT 1 FROM members WHERE email_address = ?");
$select_stmt->execute([$email_address]);
if($select_stmt->fetch() !== false)
{
    $_SESSION['error_message'] = "Email already in use";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Checks for repeat Pseudonym
$select_stmt = $pdo->prepare("SELECT 1 FROM members WHERE pseudonym = ?");
$select_stmt->execute([$pseudonym]);
if($select_stmt->fetch() !== false)
{
    $_SESSION['error_message'] = "Pseudonym already in use";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;   
}

# Checks for repeat recovery email
$select_stmt = $pdo->prepare("SELECT 1 FROM members WHERE recovery_email = ?");
$select_stmt->execute([$recovery_email]);
if($select_stmt->fetch() !== false)
{
    $_SESSION['error_message'] = "Recovery email already in use";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;   
}

# Checks for repeat ORCID (only if ORCID is provided)
if ($orcid_id !== '') {
    $select_stmt = $pdo->prepare("SELECT 1 FROM members WHERE orcid_id = ?");
    $select_stmt->execute([$orcid_id]);
    if($select_stmt->fetch() !== false)
    {
        $_SESSION['form_data']['orcid_id'] = ''; # Clear only the ORCID
        $_SESSION['error_message'] = "This ORCID is already in use";
        header("Location: ../../frontend/php_pages/create_account_page.php");
        exit;   
    }
}

# Hashes password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

# Generate verification matrix
$matrix_code = generate_matrix_code();
$matrix_expires_at = get_matrix_expiry();

# Set ORCID to null if empty
if ($orcid_id === '') {
    $orcid_id = null;
}

# Inserts attributes
$result = create_member(
    $pdo, 
    $pseudonym, 
    $email_address, 
    $password_hash, 
    $orcid_id,
    $full_name,
    $organization,
    $address,
    $recovery_email,
    $role,
    $inviter_member_id,
    $matrix_code,
    $matrix_expires_at
);

if ($result) {
    # Clear invitation session data and form data
    unset($_SESSION['inviter_member_id']);
    unset($_SESSION['inviter_pseudonym']);
    unset($_SESSION['form_data']);
    
    # Store success message with matrix info
    if ($is_first_user) {
        $_SESSION['success_message'] = "Administrator account created successfully!";
    } else {
        $_SESSION['success_message'] = "Account created successfully!";
    }
    $_SESSION['new_matrix_code'] = $matrix_code;
    $_SESSION['new_matrix_expires'] = $matrix_expires_at;
    
    # Redirects to matrix display page
    header("Location: ../../frontend/php_pages/matrix_display_page.php");
    exit;
} else {
    $_SESSION['error_message'] = "Error creating account. Please try again.";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}
?>