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
    try {
        $pdo->query("SELECT 1 FROM members LIMIT 1");
        return true; # Tables exist
    } catch (PDOException $e) {
        # Tables don't exist, create them
        $schema = "
        CREATE TABLE IF NOT EXISTS members (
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
            plagiarism_strike_count INT NOT NULL DEFAULT 0,
            last_warning_at DATETIME NULL,
            FOREIGN KEY (inviter_member_id) REFERENCES members(member_id)
        );

        CREATE TABLE IF NOT EXISTS publications (
            pub_id INT AUTO_INCREMENT PRIMARY KEY,
            author_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            topic VARCHAR(255),
            content TEXT NOT NULL,
            upload_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            moderation_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
            moderated_by INT NULL,
            moderated_at DATETIME NULL,
            rejection_reason TEXT NULL,
            derived_from_pub_id INT NULL,
            FOREIGN KEY (author_id) REFERENCES members(member_id),
            FOREIGN KEY (moderated_by) REFERENCES members(member_id),
            FOREIGN KEY (derived_from_pub_id) REFERENCES publications(pub_id)
        );

        CREATE TABLE IF NOT EXISTS publication_updates (
            update_id INT AUTO_INCREMENT PRIMARY KEY,
            pub_id INT NOT NULL,
            author_id INT NOT NULL,
            new_title VARCHAR(255) NOT NULL,
            new_topic VARCHAR(255),
            new_content TEXT NOT NULL,
            update_reason TEXT,
            moderation_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
            moderated_by INT NULL,
            moderated_at DATETIME NULL,
            rejection_reason TEXT NULL,
            submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (pub_id) REFERENCES publications(pub_id),
            FOREIGN KEY (author_id) REFERENCES members(member_id),
            FOREIGN KEY (moderated_by) REFERENCES members(member_id)
        );

        CREATE TABLE IF NOT EXISTS comments (
            comment_id INT AUTO_INCREMENT PRIMARY KEY,
            pub_id INT NOT NULL,
            member_id INT NOT NULL,
            comment_text TEXT NOT NULL,
            is_author_response TINYINT(1) DEFAULT 0,
            parent_comment_id INT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (pub_id) REFERENCES publications(pub_id),
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            FOREIGN KEY (parent_comment_id) REFERENCES comments(comment_id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS download_Rel (
            download_id INT AUTO_INCREMENT PRIMARY KEY,
            member_id INT NOT NULL,
            pub_id INT NOT NULL,
            download_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            FOREIGN KEY (pub_id) REFERENCES publications(pub_id)
        );

        CREATE TABLE IF NOT EXISTS invitations (
            invitation_id INT AUTO_INCREMENT PRIMARY KEY,
            inviter_id INT NOT NULL,
            invitee_email VARCHAR(255) NOT NULL,
            invitation_code VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            status ENUM('pending', 'used', 'expired') NOT NULL DEFAULT 'pending',
            FOREIGN KEY (inviter_id) REFERENCES members(member_id)
        );

        CREATE TABLE IF NOT EXISTS charities (
            charity_id INT AUTO_INCREMENT PRIMARY KEY,
            charity_name VARCHAR(255) UNIQUE NOT NULL,
            description TEXT,
            website VARCHAR(255),
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS charity_suggestions (
            suggestion_id INT AUTO_INCREMENT PRIMARY KEY,
            suggested_by INT NOT NULL,
            charity_name VARCHAR(255) NOT NULL,
            description TEXT,
            website VARCHAR(255),
            status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
            reviewed_by INT NULL,
            reviewed_at DATETIME NULL,
            suggested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (suggested_by) REFERENCES members(member_id),
            FOREIGN KEY (reviewed_by) REFERENCES members(member_id)
        );

        CREATE TABLE IF NOT EXISTS donations (
            donation_id INT AUTO_INCREMENT PRIMARY KEY,
            member_id INT NOT NULL,
            pub_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            charity_id INT NOT NULL,
            charity_percent INT NOT NULL DEFAULT 50,
            cfp_percent INT NOT NULL DEFAULT 25,
            author_percent INT NOT NULL DEFAULT 25,
            charity_amount DECIMAL(10,2) NOT NULL,
            cfp_amount DECIMAL(10,2) NOT NULL,
            author_amount DECIMAL(10,2) NOT NULL,
            donation_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            FOREIGN KEY (pub_id) REFERENCES publications(pub_id),
            FOREIGN KEY (charity_id) REFERENCES charities(charity_id)
        );

        CREATE TABLE IF NOT EXISTS committees (
            committee_id INT AUTO_INCREMENT PRIMARY KEY,
            committee_name VARCHAR(255) UNIQUE NOT NULL,
            description TEXT,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS committee_members (
            id INT AUTO_INCREMENT PRIMARY KEY,
            member_id INT NOT NULL,
            committee_id INT NOT NULL,
            join_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            FOREIGN KEY (committee_id) REFERENCES committees(committee_id),
            UNIQUE KEY unique_member_committee (member_id, committee_id)
        );

        CREATE TABLE IF NOT EXISTS committee_memberships (
            membership_id INT AUTO_INCREMENT PRIMARY KEY,
            committee_id INT NOT NULL,
            member_id INT NOT NULL,
            status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            approved_by INT NULL,
            approved_at DATETIME NULL,
            FOREIGN KEY (committee_id) REFERENCES committees(committee_id),
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            FOREIGN KEY (approved_by) REFERENCES members(member_id),
            UNIQUE KEY unique_committee_member (committee_id, member_id)
        );

        CREATE TABLE IF NOT EXISTS plagiarism_discussions (
            discussion_id INT AUTO_INCREMENT PRIMARY KEY,
            pub_id INT NOT NULL,
            committee_id INT NOT NULL,
            initiated_by INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            status ENUM('discussion', 'voting', 'blacklisted', 'cleared', 'accepted', 'appealing', 'appeal_granted', 'appeal_denied') NOT NULL DEFAULT 'discussion',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            voting_started_at DATETIME NULL,
            voting_ends_at DATETIME NULL,
            voting_result VARCHAR(50) NULL,
            FOREIGN KEY (pub_id) REFERENCES publications(pub_id),
            FOREIGN KEY (committee_id) REFERENCES committees(committee_id),
            FOREIGN KEY (initiated_by) REFERENCES members(member_id)
        );

        CREATE TABLE IF NOT EXISTS discussion_posts (
            post_id INT AUTO_INCREMENT PRIMARY KEY,
            discussion_id INT NOT NULL,
            member_id INT NOT NULL,
            content TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (discussion_id) REFERENCES plagiarism_discussions(discussion_id),
            FOREIGN KEY (member_id) REFERENCES members(member_id)
        );

        CREATE TABLE IF NOT EXISTS plagiarism_comments (
            comment_id INT AUTO_INCREMENT PRIMARY KEY,
            discussion_id INT NOT NULL,
            member_id INT NOT NULL,
            content TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (discussion_id) REFERENCES plagiarism_discussions(discussion_id),
            FOREIGN KEY (member_id) REFERENCES members(member_id)
        );

        CREATE TABLE IF NOT EXISTS plagiarism_votes (
            vote_id INT AUTO_INCREMENT PRIMARY KEY,
            discussion_id INT NOT NULL,
            member_id INT NOT NULL,
            vote ENUM('blacklist', 'clear') NOT NULL,
            voted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (discussion_id) REFERENCES plagiarism_discussions(discussion_id),
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            UNIQUE KEY unique_discussion_vote (discussion_id, member_id)
        );

        CREATE TABLE IF NOT EXISTS blacklist_appeals (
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

        CREATE TABLE IF NOT EXISTS appeal_votes (
            appeal_vote_id INT AUTO_INCREMENT PRIMARY KEY,
            appeal_id INT NOT NULL,
            member_id INT NOT NULL,
            vote ENUM('grant', 'deny') NOT NULL,
            voted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (appeal_id) REFERENCES blacklist_appeals(appeal_id),
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            UNIQUE KEY unique_appeal_vote (appeal_id, member_id)
        );

        CREATE TABLE IF NOT EXISTS content_warnings (
            warning_id INT AUTO_INCREMENT PRIMARY KEY,
            member_id INT NOT NULL,
            issued_by INT NOT NULL,
            reason TEXT NOT NULL,
            content_type VARCHAR(50) NULL,
            content_id INT NULL,
            pub_id INT NULL,
            acknowledged TINYINT(1) DEFAULT 0,
            issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (member_id) REFERENCES members(member_id),
            FOREIGN KEY (issued_by) REFERENCES members(member_id),
            FOREIGN KEY (pub_id) REFERENCES publications(pub_id)
        );

        CREATE TABLE IF NOT EXISTS invitation_codes (
            code_id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(8) UNIQUE NOT NULL,
            created_by INT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME NOT NULL,
            used_by INT NULL,
            used_at DATETIME NULL,
            is_used BOOLEAN NOT NULL DEFAULT 0,
            FOREIGN KEY (created_by) REFERENCES members(member_id),
            FOREIGN KEY (used_by) REFERENCES members(member_id)
        );

        CREATE TABLE IF NOT EXISTS messages (
            message_id INT AUTO_INCREMENT PRIMARY KEY,
            sender_id INT NOT NULL,
            receiver_id INT NOT NULL,
            subject VARCHAR(255) NOT NULL,
            message_text TEXT NOT NULL,
            is_read TINYINT(1) DEFAULT 0,
            sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (sender_id) REFERENCES members(member_id),
            FOREIGN KEY (receiver_id) REFERENCES members(member_id)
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

        # Insert default charities
        $pdo->exec("INSERT IGNORE INTO charities (charity_name, description, website) VALUES
            ('Red Cross', 'International humanitarian organization', 'https://www.redcross.org'),
            ('Doctors Without Borders', 'Medical humanitarian organization', 'https://www.doctorswithoutborders.org'),
            ('UNICEF', 'United Nations Childrens Fund', 'https://www.unicef.org')");

        return true;
    }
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
$inviter_member_id = $is_first_user ? null : ($_SESSION['inviter_member_id'] ?? null);

# Validate required fields
if (empty($email_address) || empty($password) || empty($pseudonym) || empty($full_name) || empty($organization) || empty($address) || empty($recovery_email)) {
    $_SESSION['error_message'] = "All required fields must be filled.";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Validate email format
if (!filter_var($email_address, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error_message'] = "Invalid email format.";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Validate recovery email format
if (!filter_var($recovery_email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error_message'] = "Invalid recovery email format.";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Check if email or recovery email are the same
if ($email_address === $recovery_email) {
    $_SESSION['error_message'] = "Email and recovery email must be different.";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Validate password strength
$password_validation = validate_password($password);
if (!$password_validation['valid']) {
    $_SESSION['error_message'] = implode(' ', $password_validation['errors']);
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
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Check if email already exists
$select_stmt = $pdo->prepare("SELECT 1 FROM members WHERE email_address = ?");
$select_stmt->execute([$email_address]);
if ($select_stmt->fetch() !== false) {
    $_SESSION['error_message'] = "Email already in use";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Check if pseudonym already exists
$select_stmt = $pdo->prepare("SELECT 1 FROM members WHERE pseudonym = ?");
$select_stmt->execute([$pseudonym]);
if ($select_stmt->fetch() !== false) {
    $_SESSION['error_message'] = "Pseudonym already in use";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Check if recovery email already exists
$select_stmt = $pdo->prepare("SELECT 1 FROM members WHERE recovery_email = ?");
$select_stmt->execute([$recovery_email]);
if ($select_stmt->fetch() !== false) {
    $_SESSION['error_message'] = "Recovery email already in use";
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}

# Hash the password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

# Generate matrix code and expiry
$matrix_code = generate_matrix_code();
$matrix_expires_at = get_matrix_expiry();

# First user becomes administrator
if ($is_first_user) {
    $role = 'administrator';
}

# Create the member
try {
    $result = create_member(
        $pdo,
        $pseudonym,
        $email_address,
        $password_hash,
        $orcid_id ?: null,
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
        # Get the new member's ID
        $new_member_id = $pdo->lastInsertId();
        
        # Mark invite code as used (if one was used)
        if (isset($_SESSION['invite_code_id']) && $_SESSION['invite_code_id']) {
            try {
                $stmt = $pdo->prepare("UPDATE invitation_codes SET is_used = 1, used_by = ?, used_at = NOW() WHERE code_id = ?");
                $stmt->execute([$new_member_id, $_SESSION['invite_code_id']]);
            } catch (PDOException $e) {
                # Ignore errors - code marking is not critical
            }
        }
        
        # Clear invitation session data
        unset($_SESSION['inviter_member_id']);
        unset($_SESSION['inviter_pseudonym']);
        unset($_SESSION['invite_code']);
        unset($_SESSION['invite_code_id']);
        unset($_SESSION['form_data']);
        
        # Store success message with matrix info
        if ($is_first_user) {
            $_SESSION['success_message'] = "Administrator account created successfully!";
        } else {
            $_SESSION['success_message'] = "Account created successfully!";
        }
        $_SESSION['new_matrix_code'] = $matrix_code;
        $_SESSION['new_matrix_expires'] = $matrix_expires_at;
        
        # Redirect to matrix display page
        header("Location: ../../frontend/php_pages/matrix_display_page.php");
        exit;
    } else {
        $_SESSION['error_message'] = "Error creating account. Please try again.";
        header("Location: ../../frontend/php_pages/create_account_page.php");
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
    header("Location: ../../frontend/php_pages/create_account_page.php");
    exit;
}
?>