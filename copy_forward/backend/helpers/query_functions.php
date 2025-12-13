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

// Member
function create_member($pdo, $pseudonym, $email_address, $password_hash, $orcid_id, $full_name, $organization, $address, $recovery_email, $role, $inviter_member_id, $matrix_code, $matrix_expires_at) {
    $stmt = $pdo->prepare("INSERT INTO members (pseudonym, email_address, password_hash, orcid_id, full_name, organization, address, recovery_email, role, inviter_member_id, matrix_code, matrix_expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    return $stmt->execute([$pseudonym, $email_address, $password_hash, $orcid_id, $full_name, $organization, $address, $recovery_email, $role, $inviter_member_id, $matrix_code, $matrix_expires_at]);
}

function update_member($pdo, $member_id, $pseudonym, $email_address, $password_hash, $orcid_id) {
    $stmt = $pdo->prepare("UPDATE members SET pseudonym = ?, email_address = ?, password_hash = ?, orcid_id = ? WHERE member_id = ?");
    return $stmt->execute([$pseudonym, $email_address, $password_hash, $orcid_id, $member_id]);
}

function delete_member($pdo, $member_id) {
    $stmt = $pdo->prepare("DELETE FROM members WHERE member_id = ?");
    return $stmt->execute([$member_id]);
}

function get_member_by_pseudonym($pdo, $pseudonym) {
    $stmt = $pdo->prepare("SELECT * FROM members WHERE pseudonym = ?");
    $stmt->execute([$pseudonym]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function get_member_by_id($pdo, $member_id) {
    $stmt = $pdo->prepare("SELECT * FROM members WHERE member_id = ?");
    $stmt->execute([$member_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Update member role (for administrator to assign moderators)
function update_member_role($pdo, $member_id, $new_role) {
    $valid_roles = ['member', 'author', 'moderator', 'administrator'];
    if (!in_array($new_role, $valid_roles)) {
        return false;
    }
    $stmt = $pdo->prepare("UPDATE members SET role = ? WHERE member_id = ?");
    return $stmt->execute([$new_role, $member_id]);
}

// Get all members (for admin management)
function get_all_members($pdo) {
    $stmt = $pdo->prepare("SELECT member_id, pseudonym, email_address, role, orcid_id, warning_count, created_at FROM members ORDER BY created_at DESC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Check if user is administrator
function is_administrator($pdo, $member_id) {
    $stmt = $pdo->prepare("SELECT role FROM members WHERE member_id = ?");
    $stmt->execute([$member_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row && $row['role'] === 'administrator';
}

// Check if user is moderator (moderators and administrators can moderate)
function is_moderator($pdo, $member_id) {
    $stmt = $pdo->prepare("SELECT role FROM members WHERE member_id = ?");
    $stmt->execute([$member_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row && ($row['role'] === 'moderator' || $row['role'] === 'administrator');
}

// Check if user can post (has ORCID)
function can_post_publications($pdo, $member_id) {
    $stmt = $pdo->prepare("SELECT orcid_id, role FROM members WHERE member_id = ?");
    $stmt->execute([$member_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    // Must have ORCID to post, regardless of role
    return $row && !empty($row['orcid_id']);
}

// Generate a 5x5 matrix of random alphanumeric characters
function generate_matrix_code() {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $matrix = '';
    for ($i = 0; $i < 5; $i++) {
        for ($j = 0; $j < 5; $j++) {
            $matrix .= $characters[random_int(0, strlen($characters) - 1)];
        }
        if ($i < 4) {
            $matrix .= "\n"; // Row separator
        }
    }
    return $matrix;
}

// Calculate matrix expiry (30 days from now)
function get_matrix_expiry() {
    return date('Y-m-d H:i:s', strtotime('+30 days'));
}

// Update member's matrix code
function update_member_matrix($pdo, $member_id, $matrix_code, $matrix_expires_at) {
    $stmt = $pdo->prepare("UPDATE members SET matrix_code = ?, matrix_expires_at = ? WHERE member_id = ?");
    return $stmt->execute([$matrix_code, $matrix_expires_at, $member_id]);
}

// Check if matrix is expired
function is_matrix_expired($matrix_expires_at) {
    if ($matrix_expires_at === null) {
        return true;
    }
    return strtotime($matrix_expires_at) < time();
}

// ============================================
// ENHANCED PASSWORD VALIDATION CONFIGURATION
// ============================================

// Flag to enable/disable enhanced password validation
// Set to false to use simple validation (minimum 6 characters only)
define('ENHANCED_PASSWORD_VALIDATION_ENABLED', true);

// ============================================
// PASSWORD VALIDATION FUNCTIONS
// ============================================

/**
 * Validate password against enhanced requirements
 * Requirements when enabled:
 * - At least 6 characters
 * - At least 1 uppercase letter
 * - At least 1 symbol (special character)
 * - At least 1 number
 * 
 * @param string $password The password to validate
 * @return array ['valid' => bool, 'errors' => array of error messages]
 */
function validate_password($password) {
    $errors = [];
    
    // Check if enhanced validation is enabled
    if (!is_enhanced_password_validation_enabled()) {
        // Simple validation: minimum 6 characters
        if (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters long.";
        }
        return ['valid' => empty($errors), 'errors' => $errors];
    }
    
    // Enhanced validation
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter.";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number.";
    }
    
    if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?~`]/', $password)) {
        $errors[] = "Password must contain at least one symbol (!@#$%^&*...).";
    }
    
    return ['valid' => empty($errors), 'errors' => $errors];
}

/**
 * Check if enhanced password validation is enabled
 * @return bool
 */
function is_enhanced_password_validation_enabled() {
    return defined('ENHANCED_PASSWORD_VALIDATION_ENABLED') && ENHANCED_PASSWORD_VALIDATION_ENABLED === true;
}

/**
 * Get password requirements as a string for display
 * @return string
 */
function get_password_requirements_text() {
    if (is_enhanced_password_validation_enabled()) {
        return "Password must be at least 6 characters and contain: 1 uppercase letter, 1 number, and 1 symbol.";
    }
    return "Minimum 6 characters.";
}

// ============================================
// MATRIX 2FA CONFIGURATION
// ============================================

// Flag to enable/disable 2FA for testing
// Set to false to bypass matrix verification during login
define('MATRIX_2FA_ENABLED', false);

// ============================================
// MATRIX 2FA VERIFICATION FUNCTIONS
// ============================================

// Get matrix character at a specific position (e.g., 'A3' returns character at row A, column 3)
function get_matrix_char_at_position($matrix_code, $position) {
    // Parse position (e.g., 'A3', 'B2', 'E5')
    $position = strtoupper(trim($position));
    if (strlen($position) < 2) {
        return null;
    }
    
    $row_letter = $position[0];
    $col_number = intval(substr($position, 1));
    
    // Validate row (A-E = 0-4)
    $row_map = ['A' => 0, 'B' => 1, 'C' => 2, 'D' => 3, 'E' => 4];
    if (!isset($row_map[$row_letter])) {
        return null;
    }
    $row_index = $row_map[$row_letter];
    
    // Validate column (1-5 = 0-4)
    if ($col_number < 1 || $col_number > 5) {
        return null;
    }
    $col_index = $col_number - 1;
    
    // Parse matrix (rows separated by newlines)
    $rows = explode("\n", $matrix_code);
    if (!isset($rows[$row_index])) {
        return null;
    }
    
    $row_chars = $rows[$row_index];
    if (!isset($row_chars[$col_index])) {
        return null;
    }
    
    return $row_chars[$col_index];
}

// Generate random matrix positions for 2FA challenge (returns array of 3 positions)
function generate_matrix_challenge() {
    $positions = [];
    $row_letters = ['A', 'B', 'C', 'D', 'E'];
    $used_positions = [];
    
    // Generate 3 unique random positions
    while (count($positions) < 3) {
        $row = $row_letters[random_int(0, 4)];
        $col = random_int(1, 5);
        $pos = $row . $col;
        
        if (!in_array($pos, $used_positions)) {
            $used_positions[] = $pos;
            $positions[] = $pos;
        }
    }
    
    return $positions;
}

// Verify matrix challenge response
function verify_matrix_challenge($matrix_code, $challenges, $responses) {
    if (count($challenges) !== count($responses)) {
        return false;
    }
    
    foreach ($challenges as $index => $position) {
        $expected = get_matrix_char_at_position($matrix_code, $position);
        $provided = strtoupper(trim($responses[$index] ?? ''));
        
        if ($expected === null || $expected !== $provided) {
            return false;
        }
    }
    
    return true;
}

// Check if 2FA is enabled
function is_matrix_2fa_enabled() {
    return defined('MATRIX_2FA_ENABLED') && MATRIX_2FA_ENABLED === true;
}

// Get member's matrix code
function get_member_matrix($pdo, $member_id) {
    $stmt = $pdo->prepare("SELECT matrix_code, matrix_expires_at FROM members WHERE member_id = ?");
    $stmt->execute([$member_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Publication
function create_publication($pdo, $author_id, $title, $topic, $content) {
    // Publications start with 'pending' status and need moderation
    $stmt = $pdo->prepare("INSERT INTO publications (author_id, title, topic, content, moderation_status) VALUES (?, ?, ?, ?, 'pending')");
    return $stmt->execute([$author_id, $title, $topic, $content]);
}

function update_publication($pdo, $pub_id, $author_id, $title, $content) {
    $stmt = $pdo->prepare("UPDATE publications SET author_id = ?, title = ?, content = ? WHERE pub_id = ?");
    return $stmt->execute([$author_id, $title, $content, $pub_id]);
}

function update_publication_content($pdo, $pub_id, $title, $topic, $content) {
    $stmt = $pdo->prepare("UPDATE publications SET title = ?, topic = ?, content = ? WHERE pub_id = ?");
    return $stmt->execute([$title, $topic, $content, $pub_id]);
}

function delete_publication($pdo, $pub_id) {
    $stmt = $pdo->prepare("DELETE FROM publications WHERE pub_id = ?");
    return $stmt->execute([$pub_id]);
}

function get_publication_by_id($pdo, $pub_id) {
    $stmt = $pdo->prepare("SELECT * FROM publications WHERE pub_id = ?");
    $stmt->execute([$pub_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get only approved publications (for public viewing)
function get_approved_publications($pdo) {
    $stmt = $pdo->prepare("SELECT p.*, m.pseudonym AS author_name FROM publications p LEFT JOIN members m ON p.author_id = m.member_id WHERE p.moderation_status = 'approved' ORDER BY p.upload_time DESC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get pending publications for moderation
function get_pending_publications($pdo) {
    $stmt = $pdo->prepare("
        SELECT p.*, m.pseudonym AS author_name, m.warning_count 
        FROM publications p 
        LEFT JOIN members m ON p.author_id = m.member_id 
        WHERE p.moderation_status = 'pending' 
        ORDER BY p.upload_time ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Approve publication
function approve_publication($pdo, $pub_id, $moderator_id) {
    $stmt = $pdo->prepare("UPDATE publications SET moderation_status = 'approved', moderated_by = ?, moderated_at = NOW() WHERE pub_id = ?");
    return $stmt->execute([$moderator_id, $pub_id]);
}

// Reject publication (blacklist)
function reject_publication($pdo, $pub_id, $moderator_id, $reason) {
    $stmt = $pdo->prepare("UPDATE publications SET moderation_status = 'rejected', moderated_by = ?, moderated_at = NOW(), rejection_reason = ? WHERE pub_id = ?");
    return $stmt->execute([$moderator_id, $reason, $pub_id]);
}

// Publication Update Requests
function create_publication_update($pdo, $pub_id, $author_id, $new_title, $new_topic, $new_content, $update_reason) {
    $stmt = $pdo->prepare("INSERT INTO publication_updates (pub_id, author_id, new_title, new_topic, new_content, update_reason) VALUES (?, ?, ?, ?, ?, ?)");
    return $stmt->execute([$pub_id, $author_id, $new_title, $new_topic, $new_content, $update_reason]);
}

function get_pending_updates($pdo) {
    $stmt = $pdo->prepare("
        SELECT pu.*, p.title AS original_title, p.topic AS original_topic, m.pseudonym AS author_name, m.warning_count
        FROM publication_updates pu
        JOIN publications p ON pu.pub_id = p.pub_id
        LEFT JOIN members m ON pu.author_id = m.member_id
        WHERE pu.moderation_status = 'pending'
        ORDER BY pu.submitted_at ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_update_by_id($pdo, $update_id) {
    $stmt = $pdo->prepare("SELECT * FROM publication_updates WHERE update_id = ?");
    $stmt->execute([$update_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Approve update and apply changes to publication
function approve_update($pdo, $update_id, $moderator_id) {
    // Get the update details
    $update = get_update_by_id($pdo, $update_id);
    if (!$update) {
        return false;
    }
    
    // Apply the update to the publication
    $stmt = $pdo->prepare("UPDATE publications SET title = ?, topic = ?, content = ? WHERE pub_id = ?");
    $result = $stmt->execute([$update['new_title'], $update['new_topic'], $update['new_content'], $update['pub_id']]);
    
    if ($result) {
        // Mark update as approved
        $stmt = $pdo->prepare("UPDATE publication_updates SET moderation_status = 'approved', moderated_by = ?, moderated_at = NOW() WHERE update_id = ?");
        return $stmt->execute([$moderator_id, $update_id]);
    }
    return false;
}

// Reject update
function reject_update($pdo, $update_id, $moderator_id, $reason) {
    $stmt = $pdo->prepare("UPDATE publication_updates SET moderation_status = 'rejected', moderated_by = ?, moderated_at = NOW(), rejection_reason = ? WHERE update_id = ?");
    return $stmt->execute([$moderator_id, $reason, $update_id]);
}

// Content Warnings
function issue_warning($pdo, $member_id, $content_type, $content_id, $reason, $issued_by) {
    // Insert warning record - try with all columns first, fallback if columns missing
    try {
        $stmt = $pdo->prepare("INSERT INTO content_warnings (member_id, content_type, content_id, reason, issued_by) VALUES (?, ?, ?, ?, ?)");
        $result = $stmt->execute([$member_id, $content_type, $content_id, $reason, $issued_by]);
    } catch (PDOException $e) {
        // Fallback: try without content_type and content_id columns
        try {
            $stmt = $pdo->prepare("INSERT INTO content_warnings (member_id, reason, issued_by) VALUES (?, ?, ?)");
            $result = $stmt->execute([$member_id, $reason, $issued_by]);
        } catch (PDOException $e2) {
            // Last resort: just increment warning count without detailed record
            $result = true;
        }
    }
    
    if ($result) {
        // Increment warning count on member
        $stmt = $pdo->prepare("UPDATE members SET warning_count = warning_count + 1, last_warning_at = NOW() WHERE member_id = ?");
        $stmt->execute([$member_id]);
    }
    return $result;
}

function get_member_warnings($pdo, $member_id) {
    $stmt = $pdo->prepare("
        SELECT cw.*, m.pseudonym AS issued_by_name 
        FROM content_warnings cw 
        LEFT JOIN members m ON cw.issued_by = m.member_id 
        WHERE cw.member_id = ? 
        ORDER BY cw.issued_at DESC
    ");
    $stmt->execute([$member_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_unacknowledged_warnings($pdo, $member_id) {
    $stmt = $pdo->prepare("SELECT * FROM content_warnings WHERE member_id = ? AND acknowledged = 0 ORDER BY issued_at DESC");
    $stmt->execute([$member_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function acknowledge_warning($pdo, $warning_id, $member_id) {
    $stmt = $pdo->prepare("UPDATE content_warnings SET acknowledged = 1 WHERE warning_id = ? AND member_id = ?");
    return $stmt->execute([$warning_id, $member_id]);
}

// Get author's pending updates
function get_author_pending_updates($pdo, $author_id) {
    $stmt = $pdo->prepare("
        SELECT pu.*, p.title AS original_title
        FROM publication_updates pu
        JOIN publications p ON pu.pub_id = p.pub_id
        WHERE pu.author_id = ? AND pu.moderation_status = 'pending'
        ORDER BY pu.submitted_at DESC
    ");
    $stmt->execute([$author_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get author's pending publications
function get_author_pending_publications($pdo, $author_id) {
    $stmt = $pdo->prepare("SELECT * FROM publications WHERE author_id = ? AND moderation_status = 'pending' ORDER BY upload_time DESC");
    $stmt->execute([$author_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get derived publications
function get_derived_publications($pdo, $pub_id) {
    $stmt = $pdo->prepare("
        SELECT p.*, m.pseudonym AS author_name 
        FROM publications p 
        LEFT JOIN members m ON p.author_id = m.member_id 
        WHERE p.derived_from_pub_id = ? AND p.moderation_status = 'approved'
        ORDER BY p.upload_time DESC
    ");
    $stmt->execute([$pub_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Check if member has downloaded a publication
function has_member_downloaded($pdo, $member_id, $pub_id) {
    try {
        $stmt = $pdo->prepare("SELECT 1 FROM download_Rel WHERE member_id = ? AND pub_id = ?");
        $stmt->execute([$member_id, $pub_id]);
        return $stmt->fetch() !== false;
    } catch (PDOException $e) {
        return false;
    }
}

// Comments
function create_comment($pdo, $pub_id, $member_id, $comment_text, $is_author_response = 0, $parent_comment_id = null) {
    $stmt = $pdo->prepare("INSERT INTO comments (pub_id, member_id, comment_text, is_author_response, parent_comment_id) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$pub_id, $member_id, $comment_text, $is_author_response, $parent_comment_id]);
}

function get_comments_for_publication($pdo, $pub_id) {
    $stmt = $pdo->prepare("
        SELECT c.*, m.pseudonym AS commenter_name 
        FROM comments c
        LEFT JOIN members m ON c.member_id = m.member_id
        WHERE c.pub_id = ?
        ORDER BY c.created_at ASC
    ");
    $stmt->execute([$pub_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_comment_by_id($pdo, $comment_id) {
    $stmt = $pdo->prepare("SELECT * FROM comments WHERE comment_id = ?");
    $stmt->execute([$comment_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Charity
function create_charity($pdo, $name, $description) {
    $stmt = $pdo->prepare("INSERT INTO charities (charity_name, description) VALUES (?, ?)");
    return $stmt->execute([$name, $description]);
}

function update_charity($pdo, $charity_id, $name, $description) {
    $stmt = $pdo->prepare("UPDATE charities SET charity_name = ?, description = ? WHERE charity_id = ?");
    return $stmt->execute([$name, $description, $charity_id]);
}

function delete_charity($pdo, $charity_id) {
    $stmt = $pdo->prepare("DELETE FROM charities WHERE charity_id = ?");
    return $stmt->execute([$charity_id]);
}

// Committee
function create_committee($pdo, $name, $description) {
    $stmt = $pdo->prepare("INSERT INTO committees (committee_name, description) VALUES (?, ?)");
    return $stmt->execute([$name, $description]);
}

function update_committee($pdo, $committee_id, $name, $description) {
    $stmt = $pdo->prepare("UPDATE committees SET committee_name = ?, description = ? WHERE committee_id = ?");
    return $stmt->execute([$name, $description, $committee_id]);
}

function delete_committee($pdo, $committee_id) {
    $stmt = $pdo->prepare("DELETE FROM committees WHERE committee_id = ?");
    return $stmt->execute([$committee_id]);
}

// Download recording
function record_download($pdo, $member_id, $pub_id) {
    try {
        $stmt = $pdo->prepare("INSERT INTO download_Rel (member_id, pub_id) VALUES (?, ?)");
        return $stmt->execute([$member_id, $pub_id]);
    } catch (PDOException $e) {
        return false;
    }
}

// ============================================
// ADMIN CRUD FUNCTIONS
// ============================================

// --- MEMBER MANAGEMENT ---

// Get member details with donations for current year
function get_member_details_with_donations($pdo, $member_id) {
    $stmt = $pdo->prepare("
        SELECT m.*, 
               COALESCE(d.total_donations, 0) AS donations_this_year,
               COALESCE(d.donation_count, 0) AS donation_count_this_year
        FROM members m
        LEFT JOIN (
            SELECT member_id, 
                   SUM(amount) AS total_donations, 
                   COUNT(*) AS donation_count
            FROM donations 
            WHERE YEAR(donation_time) = YEAR(CURDATE())
            GROUP BY member_id
        ) d ON m.member_id = d.member_id
        WHERE m.member_id = ?
    ");
    $stmt->execute([$member_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all members with their donation stats
function get_all_members_with_donations($pdo) {
    $stmt = $pdo->prepare("
        SELECT m.member_id, m.pseudonym, m.email_address, m.role, m.orcid_id, 
               m.full_name, m.organization, m.warning_count, m.created_at,
               COALESCE(d.total_donations, 0) AS donations_this_year,
               COALESCE(d.donation_count, 0) AS donation_count_this_year,
               COALESCE(p.pub_count, 0) AS publication_count
        FROM members m
        LEFT JOIN (
            SELECT member_id, 
                   SUM(amount) AS total_donations, 
                   COUNT(*) AS donation_count
            FROM donations 
            WHERE YEAR(donation_time) = YEAR(CURDATE())
            GROUP BY member_id
        ) d ON m.member_id = d.member_id
        LEFT JOIN (
            SELECT author_id, COUNT(*) AS pub_count
            FROM publications
            WHERE moderation_status = 'approved'
            GROUP BY author_id
        ) p ON m.member_id = p.author_id
        ORDER BY m.created_at DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Admin update member (full details)
function admin_update_member($pdo, $member_id, $pseudonym, $email_address, $full_name, $organization, $address, $orcid_id, $role) {
    $stmt = $pdo->prepare("
        UPDATE members 
        SET pseudonym = ?, email_address = ?, full_name = ?, organization = ?, 
            address = ?, orcid_id = ?, role = ?
        WHERE member_id = ?
    ");
    return $stmt->execute([$pseudonym, $email_address, $full_name, $organization, $address, $orcid_id, $role, $member_id]);
}

// Admin create member
function admin_create_member($pdo, $pseudonym, $email_address, $password, $full_name, $organization, $address, $recovery_email, $orcid_id, $role) {
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    $matrix_code = generate_matrix_code();
    $matrix_expires_at = get_matrix_expiry();
    
    $stmt = $pdo->prepare("
        INSERT INTO members (pseudonym, email_address, password_hash, full_name, organization, 
                            address, recovery_email, orcid_id, role, matrix_code, matrix_expires_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$pseudonym, $email_address, $password_hash, $full_name, $organization, 
                          $address, $recovery_email, $orcid_id, $role, $matrix_code, $matrix_expires_at]);
}

// --- COMMITTEE MANAGEMENT (Admin) ---

// Get all committees with member counts (admin version - counts approved members only)
function get_all_committees_with_counts($pdo) {
    $stmt = $pdo->prepare("
        SELECT c.*, 
               COALESCE(cm.member_count, 0) AS member_count,
               COALESCE(pending.pending_count, 0) AS pending_count
        FROM committees c
        LEFT JOIN (
            SELECT committee_id, COUNT(*) AS member_count
            FROM committee_memberships
            WHERE status = 'approved' AND is_active = 1
            GROUP BY committee_id
        ) cm ON c.committee_id = cm.committee_id
        LEFT JOIN (
            SELECT committee_id, COUNT(*) AS pending_count
            FROM committee_memberships
            WHERE status = 'pending'
            GROUP BY committee_id
        ) pending ON c.committee_id = pending.committee_id
        ORDER BY c.committee_name
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get committee members for admin (with email) - approved only
function get_committee_members_admin($pdo, $committee_id) {
    $stmt = $pdo->prepare("
        SELECT m.member_id, m.pseudonym, m.email_address, cm.joined_at, cm.approved_at, 
               approver.pseudonym AS approved_by_name
        FROM committee_memberships cm
        JOIN members m ON cm.member_id = m.member_id
        LEFT JOIN members approver ON cm.approved_by = approver.member_id
        WHERE cm.committee_id = ? AND cm.status = 'approved' AND cm.is_active = 1
        ORDER BY cm.approved_at DESC
    ");
    $stmt->execute([$committee_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Add member to committee (admin - directly approved, uses committee_memberships table)
function add_member_to_committee($pdo, $member_id, $committee_id, $admin_id = null) {
    try {
        // Check if membership already exists
        $stmt = $pdo->prepare("SELECT membership_id, status FROM committee_memberships WHERE committee_id = ? AND member_id = ?");
        $stmt->execute([$committee_id, $member_id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            // Update existing record to approved
            $stmt = $pdo->prepare("UPDATE committee_memberships SET status = 'approved', is_active = 1, approved_by = ?, approved_at = NOW() WHERE membership_id = ?");
            return $stmt->execute([$admin_id, $existing['membership_id']]);
        }
        
        // Insert new approved membership
        $stmt = $pdo->prepare("INSERT INTO committee_memberships (committee_id, member_id, status, approved_by, approved_at, is_active) VALUES (?, ?, 'approved', ?, NOW(), 1)");
        return $stmt->execute([$committee_id, $member_id, $admin_id]);
    } catch (PDOException $e) {
        return false;
    }
}

// Remove member from committee (admin - uses committee_memberships table)
function remove_member_from_committee($pdo, $member_id, $committee_id) {
    $stmt = $pdo->prepare("DELETE FROM committee_memberships WHERE member_id = ? AND committee_id = ?");
    return $stmt->execute([$member_id, $committee_id]);
}

// --- CHARITY MANAGEMENT ---

// Get all charities
function get_all_charities($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM charities ORDER BY charity_name");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get charity by ID
function get_charity_by_id($pdo, $charity_id) {
    $stmt = $pdo->prepare("SELECT * FROM charities WHERE charity_id = ?");
    $stmt->execute([$charity_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// --- PUBLICATION MANAGEMENT (Admin view) ---

// Get all publications by a specific author/member
function get_publications_by_member($pdo, $member_id) {
    $stmt = $pdo->prepare("
        SELECT p.*, 
               COALESCE(d.download_count, 0) AS download_count,
               COALESCE(dn.total_donations, 0) AS total_donations,
               COALESCE(c.comment_count, 0) AS comment_count
        FROM publications p
        LEFT JOIN (
            SELECT pub_id, COUNT(*) AS download_count
            FROM download_Rel
            GROUP BY pub_id
        ) d ON p.pub_id = d.pub_id
        LEFT JOIN (
            SELECT pub_id, SUM(amount) AS total_donations
            FROM donations
            GROUP BY pub_id
        ) dn ON p.pub_id = dn.pub_id
        LEFT JOIN (
            SELECT pub_id, COUNT(*) AS comment_count
            FROM comments
            GROUP BY pub_id
        ) c ON p.pub_id = c.pub_id
        WHERE p.author_id = ?
        ORDER BY p.upload_time DESC
    ");
    $stmt->execute([$member_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get all publications with stats (for admin overview)
function get_all_publications_with_stats($pdo) {
    $stmt = $pdo->prepare("
        SELECT p.*, m.pseudonym AS author_name,
               COALESCE(d.download_count, 0) AS download_count,
               COALESCE(dn.total_donations, 0) AS total_donations,
               COALESCE(c.comment_count, 0) AS comment_count
        FROM publications p
        LEFT JOIN members m ON p.author_id = m.member_id
        LEFT JOIN (
            SELECT pub_id, COUNT(*) AS download_count
            FROM download_Rel
            GROUP BY pub_id
        ) d ON p.pub_id = d.pub_id
        LEFT JOIN (
            SELECT pub_id, SUM(amount) AS total_donations
            FROM donations
            GROUP BY pub_id
        ) dn ON p.pub_id = dn.pub_id
        LEFT JOIN (
            SELECT pub_id, COUNT(*) AS comment_count
            FROM comments
            GROUP BY pub_id
        ) c ON p.pub_id = c.pub_id
        ORDER BY p.upload_time DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Admin delete publication
function admin_delete_publication($pdo, $pub_id) {
    // First delete related records
    try {
        $pdo->beginTransaction();
        
        // Delete comments
        $stmt = $pdo->prepare("DELETE FROM comments WHERE pub_id = ?");
        $stmt->execute([$pub_id]);
        
        // Delete downloads
        $stmt = $pdo->prepare("DELETE FROM download_Rel WHERE pub_id = ?");
        $stmt->execute([$pub_id]);
        
        // Delete donations
        $stmt = $pdo->prepare("DELETE FROM donations WHERE pub_id = ?");
        $stmt->execute([$pub_id]);
        
        // Delete publication updates
        $stmt = $pdo->prepare("DELETE FROM publication_updates WHERE pub_id = ?");
        $stmt->execute([$pub_id]);
        
        // Update derived publications to remove reference
        $stmt = $pdo->prepare("UPDATE publications SET derived_from_pub_id = NULL WHERE derived_from_pub_id = ?");
        $stmt->execute([$pub_id]);
        
        // Delete the publication
        $stmt = $pdo->prepare("DELETE FROM publications WHERE pub_id = ?");
        $stmt->execute([$pub_id]);
        
        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        $pdo->rollBack();
        return false;
    }
}

// Admin update publication
function admin_update_publication($pdo, $pub_id, $title, $topic, $content, $moderation_status) {
    $stmt = $pdo->prepare("UPDATE publications SET title = ?, topic = ?, content = ?, moderation_status = ? WHERE pub_id = ?");
    return $stmt->execute([$title, $topic, $content, $moderation_status, $pub_id]);
}

// --- DONATION STATS ---

// Get member's donation history
function get_member_donation_history($pdo, $member_id) {
    $stmt = $pdo->prepare("
        SELECT d.*, p.title AS publication_title, m.pseudonym AS author_name
        FROM donations d
        JOIN publications p ON d.pub_id = p.pub_id
        JOIN members m ON p.author_id = m.member_id
        WHERE d.member_id = ?
        ORDER BY d.donation_time DESC
    ");
    $stmt->execute([$member_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get donations received by a member (as author)
function get_donations_received_by_member($pdo, $member_id) {
    $stmt = $pdo->prepare("
        SELECT d.*, p.title AS publication_title, donor.pseudonym AS donor_name
        FROM donations d
        JOIN publications p ON d.pub_id = p.pub_id
        JOIN members donor ON d.member_id = donor.member_id
        WHERE p.author_id = ?
        ORDER BY d.donation_time DESC
    ");
    $stmt->execute([$member_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ============================================
// DOWNLOAD LIMIT FUNCTIONS
// ============================================

// Check if member has contributed (donated) in the past year
function has_contributed_past_year($pdo, $member_id) {
    $stmt = $pdo->prepare("
        SELECT 1 FROM donations 
        WHERE member_id = ? 
        AND donation_time >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
        LIMIT 1
    ");
    $stmt->execute([$member_id]);
    return $stmt->fetch() !== false;
}

// Get download limit info for a member
// Contributors: 1 download per day
// Non-contributors: 1 download per 7 days
function get_download_limit_info($pdo, $member_id) {
    $has_contributed = has_contributed_past_year($pdo, $member_id);
    
    // Determine the time window based on contribution status
    if ($has_contributed) {
        // Contributors: 1 per day
        $time_window = 'INTERVAL 1 DAY';
        $limit = 1;
        $period = 'day';
    } else {
        // Non-contributors: 1 per 7 days
        $time_window = 'INTERVAL 7 DAY';
        $limit = 1;
        $period = 'week';
    }
    
    // Count downloads in the time window
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS download_count 
        FROM download_Rel 
        WHERE member_id = ? 
        AND download_time >= DATE_SUB(NOW(), $time_window)
    ");
    $stmt->execute([$member_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $downloads_in_period = $result['download_count'];
    
    return [
        'has_contributed' => $has_contributed,
        'limit' => $limit,
        'period' => $period,
        'downloads_in_period' => $downloads_in_period,
        'remaining' => max(0, $limit - $downloads_in_period),
        'can_download' => $downloads_in_period < $limit
    ];
}

// ============================================
// CHARITY FUNCTIONS
// ============================================

// Get approved charities for donation selection
function get_approved_charities($pdo) {
    try {
        // Try with is_approved column first
        $stmt = $pdo->prepare("SELECT * FROM charities WHERE is_approved = 1 ORDER BY charity_name");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Fallback if is_approved column doesn't exist - return all charities
        $stmt = $pdo->prepare("SELECT * FROM charities ORDER BY charity_name");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Suggest a new charity
function suggest_charity($pdo, $charity_name, $description, $suggested_by) {
    $stmt = $pdo->prepare("INSERT INTO charity_suggestions (charity_name, description, suggested_by) VALUES (?, ?, ?)");
    return $stmt->execute([$charity_name, $description, $suggested_by]);
}

// Get pending charity suggestions (for moderators)
function get_pending_charity_suggestions($pdo) {
    $stmt = $pdo->prepare("
        SELECT cs.*, m.pseudonym AS suggester_name
        FROM charity_suggestions cs
        LEFT JOIN members m ON cs.suggested_by = m.member_id
        WHERE cs.status = 'pending'
        ORDER BY cs.suggested_at ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Approve a charity suggestion
function approve_charity_suggestion($pdo, $suggestion_id, $reviewed_by) {
    // Get suggestion details
    $stmt = $pdo->prepare("SELECT * FROM charity_suggestions WHERE suggestion_id = ?");
    $stmt->execute([$suggestion_id]);
    $suggestion = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$suggestion) {
        return false;
    }
    
    // Create the charity - try with suggested_by first, fallback to without
    try {
        $stmt = $pdo->prepare("INSERT INTO charities (charity_name, description, suggested_by) VALUES (?, ?, ?)");
        $result = $stmt->execute([$suggestion['charity_name'], $suggestion['description'], $suggestion['suggested_by']]);
    } catch (PDOException $e) {
        // Fallback if suggested_by column doesn't exist
        $stmt = $pdo->prepare("INSERT INTO charities (charity_name, description) VALUES (?, ?)");
        $result = $stmt->execute([$suggestion['charity_name'], $suggestion['description']]);
    }
    
    if ($result) {
        // Update suggestion status
        $stmt = $pdo->prepare("UPDATE charity_suggestions SET status = 'approved', reviewed_by = ?, reviewed_at = NOW() WHERE suggestion_id = ?");
        $stmt->execute([$reviewed_by, $suggestion_id]);
    }
    
    return $result;
}

// Reject a charity suggestion
function reject_charity_suggestion($pdo, $suggestion_id, $reviewed_by) {
    $stmt = $pdo->prepare("UPDATE charity_suggestions SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW() WHERE suggestion_id = ?");
    return $stmt->execute([$reviewed_by, $suggestion_id]);
}

// ============================================
// DONATION FUNCTIONS
// ============================================

// Create a donation with allocation
function create_donation($pdo, $member_id, $pub_id, $amount, $charity_id, $charity_percent, $cfp_percent, $author_percent) {
    try {
        // Calculate amounts
        $charity_amount = round($amount * ($charity_percent / 100), 2);
        $cfp_amount = round($amount * ($cfp_percent / 100), 2);
        $author_amount = round($amount * ($author_percent / 100), 2);
        
        $stmt = $pdo->prepare("
            INSERT INTO donations (member_id, pub_id, amount, charity_id, charity_percent, cfp_percent, author_percent, charity_amount, cfp_amount, author_amount) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $result = $stmt->execute([
            $member_id, $pub_id, $amount, $charity_id, 
            $charity_percent, $cfp_percent, $author_percent,
            $charity_amount, $cfp_amount, $author_amount
        ]);
        
        return ['success' => $result];
    } catch (PDOException $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// ============================================
// COMMITTEE MEMBERSHIP FUNCTIONS (WITH APPROVAL WORKFLOW)
// ============================================

// Get all committees
function get_all_committees($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM committees ORDER BY committee_name");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get committee by ID
function get_committee_by_id($pdo, $committee_id) {
    $stmt = $pdo->prepare("SELECT * FROM committees WHERE committee_id = ?");
    $stmt->execute([$committee_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Check if member is in a committee (approved and active only)
function is_committee_member($pdo, $committee_id, $member_id) {
    $stmt = $pdo->prepare("SELECT 1 FROM committee_memberships WHERE committee_id = ? AND member_id = ? AND status = 'approved' AND is_active = 1");
    $stmt->execute([$committee_id, $member_id]);
    return $stmt->fetch() !== false;
}

// Request to join a committee (creates pending membership)
function request_join_committee($pdo, $committee_id, $member_id) {
    // Check if already a member or has pending request
    $stmt = $pdo->prepare("SELECT membership_id, status, is_active FROM committee_memberships WHERE committee_id = ? AND member_id = ?");
    $stmt->execute([$committee_id, $member_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        if ($existing['status'] === 'approved' && $existing['is_active']) {
            return ['success' => false, 'error' => 'Already a member of this committee'];
        }
        if ($existing['status'] === 'pending') {
            return ['success' => false, 'error' => 'You already have a pending request for this committee'];
        }
        // Reactivate rejected or inactive membership as pending
        $stmt = $pdo->prepare("UPDATE committee_memberships SET status = 'pending', is_active = 1, joined_at = NOW(), approved_by = NULL, approved_at = NULL WHERE membership_id = ?");
        $result = $stmt->execute([$existing['membership_id']]);
        return ['success' => $result, 'message' => 'Join request submitted for approval'];
    }
    
    // Create new pending membership
    $stmt = $pdo->prepare("INSERT INTO committee_memberships (committee_id, member_id, status) VALUES (?, ?, 'pending')");
    $result = $stmt->execute([$committee_id, $member_id]);
    return ['success' => $result, 'message' => 'Join request submitted for approval'];
}

// Join a committee (wrapper for request_join_committee for backward compatibility)
function join_committee($pdo, $committee_id, $member_id) {
    $result = request_join_committee($pdo, $committee_id, $member_id);
    return $result['success'];
}

// Leave a committee
function leave_committee($pdo, $committee_id, $member_id) {
    $stmt = $pdo->prepare("UPDATE committee_memberships SET is_active = 0 WHERE committee_id = ? AND member_id = ? AND status = 'approved'");
    return $stmt->execute([$committee_id, $member_id]);
}

// Get member's committees (approved and active only)
function get_member_committees($pdo, $member_id) {
    $stmt = $pdo->prepare("
        SELECT c.*, cm.joined_at, cm.approved_at
        FROM committees c 
        JOIN committee_memberships cm ON c.committee_id = cm.committee_id 
        WHERE cm.member_id = ? AND cm.status = 'approved' AND cm.is_active = 1
        ORDER BY c.committee_name
    ");
    $stmt->execute([$member_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get committee members (approved and active only)
function get_committee_members($pdo, $committee_id) {
    $stmt = $pdo->prepare("
        SELECT m.member_id, m.pseudonym, cm.joined_at, cm.approved_at
        FROM members m 
        JOIN committee_memberships cm ON m.member_id = cm.member_id 
        WHERE cm.committee_id = ? AND cm.status = 'approved' AND cm.is_active = 1
        ORDER BY cm.approved_at
    ");
    $stmt->execute([$committee_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get committee member count (approved and active only)
function get_committee_member_count($pdo, $committee_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM committee_memberships WHERE committee_id = ? AND status = 'approved' AND is_active = 1");
    $stmt->execute([$committee_id]);
    return $stmt->fetchColumn();
}

// Approve committee membership (admin/moderator only)
function approve_committee_membership($pdo, $membership_id, $approved_by) {
    $stmt = $pdo->prepare("UPDATE committee_memberships SET status = 'approved', approved_by = ?, approved_at = NOW() WHERE membership_id = ? AND status = 'pending'");
    return $stmt->execute([$approved_by, $membership_id]);
}

// Reject committee membership (admin/moderator only)
function reject_committee_membership($pdo, $membership_id, $approved_by) {
    $stmt = $pdo->prepare("UPDATE committee_memberships SET status = 'rejected', is_active = 0, approved_by = ?, approved_at = NOW() WHERE membership_id = ? AND status = 'pending'");
    return $stmt->execute([$approved_by, $membership_id]);
}

// Get all pending committee membership requests (for admin/moderator)
function get_pending_committee_requests($pdo) {
    $stmt = $pdo->prepare("
        SELECT cm.*, c.committee_name, m.pseudonym AS member_name, m.email_address
        FROM committee_memberships cm
        JOIN committees c ON cm.committee_id = c.committee_id
        JOIN members m ON cm.member_id = m.member_id
        WHERE cm.status = 'pending'
        ORDER BY cm.joined_at ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get pending requests for a specific committee
function get_pending_requests_for_committee($pdo, $committee_id) {
    $stmt = $pdo->prepare("
        SELECT cm.*, m.pseudonym AS member_name, m.email_address
        FROM committee_memberships cm
        JOIN members m ON cm.member_id = m.member_id
        WHERE cm.committee_id = ? AND cm.status = 'pending'
        ORDER BY cm.joined_at ASC
    ");
    $stmt->execute([$committee_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Check if member has pending request
function has_pending_committee_request($pdo, $committee_id, $member_id) {
    $stmt = $pdo->prepare("SELECT 1 FROM committee_memberships WHERE committee_id = ? AND member_id = ? AND status = 'pending'");
    $stmt->execute([$committee_id, $member_id]);
    return $stmt->fetch() !== false;
}

// Cancel pending request (by the member themselves)
function cancel_committee_request($pdo, $committee_id, $member_id) {
    $stmt = $pdo->prepare("DELETE FROM committee_memberships WHERE committee_id = ? AND member_id = ? AND status = 'pending'");
    return $stmt->execute([$committee_id, $member_id]);
}

// Get member's pending committee requests
function get_member_pending_requests($pdo, $member_id) {
    $stmt = $pdo->prepare("
        SELECT c.*, cm.joined_at, cm.membership_id
        FROM committees c 
        JOIN committee_memberships cm ON c.committee_id = cm.committee_id 
        WHERE cm.member_id = ? AND cm.status = 'pending'
        ORDER BY cm.joined_at DESC
    ");
    $stmt->execute([$member_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Admin: directly add member to committee (bypasses approval)
function admin_add_to_committee($pdo, $member_id, $committee_id, $approved_by) {
    // Check if already exists
    $stmt = $pdo->prepare("SELECT membership_id FROM committee_memberships WHERE committee_id = ? AND member_id = ?");
    $stmt->execute([$committee_id, $member_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        // Update existing record
        $stmt = $pdo->prepare("UPDATE committee_memberships SET status = 'approved', is_active = 1, approved_by = ?, approved_at = NOW() WHERE membership_id = ?");
        return $stmt->execute([$approved_by, $existing['membership_id']]);
    }
    
    // Insert new approved membership
    $stmt = $pdo->prepare("INSERT INTO committee_memberships (committee_id, member_id, status, approved_by, approved_at) VALUES (?, ?, 'approved', ?, NOW())");
    return $stmt->execute([$committee_id, $member_id, $approved_by]);
}

// Admin: remove member from committee
function admin_remove_from_committee($pdo, $member_id, $committee_id) {
    $stmt = $pdo->prepare("DELETE FROM committee_memberships WHERE member_id = ? AND committee_id = ?");
    return $stmt->execute([$member_id, $committee_id]);
}

// ============================================
// PLAGIARISM DISCUSSION FUNCTIONS
// ============================================

// Create plagiarism discussion
function create_plagiarism_discussion($pdo, $pub_id, $committee_id, $initiated_by, $title, $description) {
    $stmt = $pdo->prepare("INSERT INTO plagiarism_discussions (pub_id, committee_id, initiated_by, title, description) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$pub_id, $committee_id, $initiated_by, $title, $description]);
}

// Get discussion by ID
function get_discussion_by_id($pdo, $discussion_id) {
    $stmt = $pdo->prepare("
        SELECT pd.*, p.title AS pub_title, p.author_id, m.pseudonym AS initiator_name, c.committee_name,
               author.pseudonym AS author_name
        FROM plagiarism_discussions pd
        JOIN publications p ON pd.pub_id = p.pub_id
        JOIN members m ON pd.initiated_by = m.member_id
        JOIN members author ON p.author_id = author.member_id
        JOIN committees c ON pd.committee_id = c.committee_id
        WHERE pd.discussion_id = ?
    ");
    $stmt->execute([$discussion_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all discussions for a committee
function get_committee_discussions($pdo, $committee_id) {
    $stmt = $pdo->prepare("
        SELECT pd.*, p.title AS pub_title, m.pseudonym AS initiator_name
        FROM plagiarism_discussions pd
        JOIN publications p ON pd.pub_id = p.pub_id
        JOIN members m ON pd.initiated_by = m.member_id
        WHERE pd.committee_id = ?
        ORDER BY pd.created_at DESC
    ");
    $stmt->execute([$committee_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Add post to discussion
function add_discussion_post($pdo, $discussion_id, $member_id, $content) {
    $stmt = $pdo->prepare("INSERT INTO discussion_posts (discussion_id, member_id, content) VALUES (?, ?, ?)");
    return $stmt->execute([$discussion_id, $member_id, $content]);
}

// Get discussion posts
function get_discussion_posts($pdo, $discussion_id) {
    $stmt = $pdo->prepare("
        SELECT dp.*, m.pseudonym AS author_name
        FROM discussion_posts dp
        JOIN members m ON dp.member_id = m.member_id
        WHERE dp.discussion_id = ?
        ORDER BY dp.created_at ASC
    ");
    $stmt->execute([$discussion_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Start voting on a discussion (committee members can call for vote)
// $voting_duration can be specified in days (default 7) or with units like "10 minutes", "1 hour", "7 days"
function start_discussion_voting($pdo, $discussion_id, $voting_duration = 7) {
    // Check if duration has units specified (e.g., "10 minutes", "1 hour")
    if (is_string($voting_duration) && !is_numeric($voting_duration)) {
        $voting_ends = date('Y-m-d H:i:s', strtotime("+{$voting_duration}"));
    } else {
        // Default: treat as number of days
        $voting_ends = date('Y-m-d H:i:s', strtotime("+{$voting_duration} days"));
    }
    $stmt = $pdo->prepare("UPDATE plagiarism_discussions SET status = 'voting', voting_started_at = NOW(), voting_ends_at = ? WHERE discussion_id = ?");
    return $stmt->execute([$voting_ends, $discussion_id]);
}

// Cast vote on plagiarism discussion
function cast_plagiarism_vote($pdo, $discussion_id, $member_id, $vote) {
    // Check if already voted
    $stmt = $pdo->prepare("SELECT 1 FROM plagiarism_votes WHERE discussion_id = ? AND member_id = ?");
    $stmt->execute([$discussion_id, $member_id]);
    if ($stmt->fetch()) {
        return false; // Already voted
    }
    
    $stmt = $pdo->prepare("INSERT INTO plagiarism_votes (discussion_id, member_id, vote) VALUES (?, ?, ?)");
    return $stmt->execute([$discussion_id, $member_id, $vote]);
}

// Get votes for a discussion
function get_discussion_votes($pdo, $discussion_id) {
    $stmt = $pdo->prepare("
        SELECT pv.*, m.pseudonym AS voter_name
        FROM plagiarism_votes pv
        JOIN members m ON pv.member_id = m.member_id
        WHERE pv.discussion_id = ?
        ORDER BY pv.voted_at
    ");
    $stmt->execute([$discussion_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get vote counts
function get_vote_counts($pdo, $discussion_id) {
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN vote = 'blacklist' THEN 1 ELSE 0 END) AS blacklist_votes,
            SUM(CASE WHEN vote = 'clear' THEN 1 ELSE 0 END) AS clear_votes,
            COUNT(*) AS total_votes
        FROM plagiarism_votes
        WHERE discussion_id = ?
    ");
    $stmt->execute([$discussion_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Check if member has voted
function has_member_voted($pdo, $discussion_id, $member_id) {
    $stmt = $pdo->prepare("SELECT 1 FROM plagiarism_votes WHERE discussion_id = ? AND member_id = ?");
    $stmt->execute([$discussion_id, $member_id]);
    return $stmt->fetch() !== false;
}

// Get eligible voters (members who downloaded the publication)
function get_eligible_voters($pdo, $pub_id) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT m.member_id, m.pseudonym
        FROM members m
        JOIN download_Rel d ON m.member_id = d.member_id
        WHERE d.pub_id = ?
    ");
    $stmt->execute([$pub_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Count eligible voters
function count_eligible_voters($pdo, $pub_id) {
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT member_id) AS count FROM download_Rel WHERE pub_id = ?");
    $stmt->execute([$pub_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] ?? 0;
}

// Finalize voting (check results and update status)
function finalize_voting($pdo, $discussion_id) {
    $discussion = get_discussion_by_id($pdo, $discussion_id);
    if (!$discussion || $discussion['status'] !== 'voting') {
        return false;
    }
    
    $votes = get_vote_counts($pdo, $discussion_id);
    $total = $votes['total_votes'];
    $blacklist = $votes['blacklist_votes'];
    
    // Two-thirds majority required for blacklist
    $required = ceil($total * 2 / 3);
    
    if ($blacklist >= $required && $total > 0) {
        // Blacklist the publication
        $stmt = $pdo->prepare("UPDATE plagiarism_discussions SET status = 'blacklisted', voting_result = ? WHERE discussion_id = ?");
        $result_msg = "Blacklisted: {$blacklist}/{$total} votes ({$required} required)";
        $stmt->execute([$result_msg, $discussion_id]);
        
        // Mark publication as rejected due to plagiarism
        $stmt = $pdo->prepare("UPDATE publications SET moderation_status = 'rejected', rejection_reason = 'Blacklisted for plagiarism by community vote' WHERE pub_id = ?");
        $stmt->execute([$discussion['pub_id']]);
        
        // Increment plagiarism strike count for this offense
        $stmt = $pdo->prepare("UPDATE members SET plagiarism_strike_count = plagiarism_strike_count + 1 WHERE member_id = ?");
        $stmt->execute([$discussion['author_id']]);
        
        // Issue warning to author
        issue_warning($pdo, $discussion['author_id'], 'plagiarism', $discussion['pub_id'], 'Content blacklisted for plagiarism by community vote', $discussion['initiated_by']);
        
        // Check if author has 3 or more plagiarism blacklists - if so, blacklist the author
        check_and_blacklist_author($pdo, $discussion['author_id']);
        
        return 'blacklisted';
    } else {
        // Clear the publication
        $stmt = $pdo->prepare("UPDATE plagiarism_discussions SET status = 'cleared', voting_result = ? WHERE discussion_id = ?");
        $result_msg = "Cleared: {$blacklist}/{$total} votes for blacklist ({$required} required)";
        $stmt->execute([$result_msg, $discussion_id]);
        
        return 'cleared';
    }
}

// Count how many times an author has been blacklisted for plagiarism
function count_author_plagiarism_blacklists($pdo, $author_id) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS count
        FROM plagiarism_discussions pd
        JOIN publications p ON pd.pub_id = p.pub_id
        WHERE p.author_id = ? 
        AND pd.status IN ('blacklisted', 'accepted', 'appeal_denied')
    ");
    $stmt->execute([$author_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] ?? 0;
}

// Get plagiarism strike count directly from members table (authoritative source)
function get_plagiarism_strike_count($pdo, $member_id) {
    $stmt = $pdo->prepare("SELECT plagiarism_strike_count FROM members WHERE member_id = ?");
    $stmt->execute([$member_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['plagiarism_strike_count'] ?? 0;
}

// Check if author should be blacklisted (3+ plagiarism strikes) and take action
function check_and_blacklist_author($pdo, $author_id) {
    $blacklist_count = count_author_plagiarism_blacklists($pdo, $author_id);
    
    if ($blacklist_count >= 3) {
        // Blacklist the author - change role to 'member' and suspend all their work
        
        // Update author's role to 'member' (removes author privileges)
        $stmt = $pdo->prepare("UPDATE members SET role = 'member' WHERE member_id = ? AND role = 'author'");
        $stmt->execute([$author_id]);
        
        // Suspend all their publications (set to rejected)
        $stmt = $pdo->prepare("
            UPDATE publications 
            SET moderation_status = 'rejected', 
                rejection_reason = 'Author blacklisted for repeated plagiarism (3+ offenses). All work suspended.'
            WHERE author_id = ? AND moderation_status = 'approved'
        ");
        $stmt->execute([$author_id]);
        
        // Issue a final warning
        $stmt = $pdo->prepare("
            INSERT INTO content_warnings (member_id, content_type, content_id, reason, issued_by)
            VALUES (?, 'plagiarism', 0, 'You have been blacklisted for repeated plagiarism (3 offenses). All your work has been suspended and you are no longer allowed to post material.', ?)
        ");
        $stmt->execute([$author_id, $author_id]); // Self-issued system warning
        
        // Update warning count for the final warning (plagiarism_strike_count already incremented by finalize_voting)
        $stmt = $pdo->prepare("UPDATE members SET warning_count = warning_count + 1, last_warning_at = NOW() WHERE member_id = ?");
        $stmt->execute([$author_id]);
        
        return true;
    }
    
    return false;
}

// Check if an author is blacklisted (has 3+ plagiarism strikes)
function is_author_blacklisted($pdo, $author_id) {
    // Use plagiarism_strike_count from members table (authoritative source)
    if (function_exists('get_plagiarism_strike_count')) {
        return get_plagiarism_strike_count($pdo, $author_id) >= 3;
    }
    // Fallback to counting discussions
    return count_author_plagiarism_blacklists($pdo, $author_id) >= 3;
}

// Get discussions in voting period that have ended
function get_expired_voting_discussions($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM plagiarism_discussions WHERE status = 'voting' AND voting_ends_at <= NOW()");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Create appeal
function create_appeal($pdo, $discussion_id, $author_id, $appeal_committee_id, $appeal_reason) {
    $stmt = $pdo->prepare("INSERT INTO blacklist_appeals (discussion_id, author_id, appeal_committee_id, appeal_reason) VALUES (?, ?, ?, ?)");
    $result = $stmt->execute([$discussion_id, $author_id, $appeal_committee_id, $appeal_reason]);
    
    if ($result) {
        // Update discussion status
        $stmt = $pdo->prepare("UPDATE plagiarism_discussions SET status = 'appealing' WHERE discussion_id = ?");
        $stmt->execute([$discussion_id]);
    }
    
    return $result;
}

// Get appeal by ID
function get_appeal_by_id($pdo, $appeal_id) {
    $stmt = $pdo->prepare("
        SELECT ba.*, pd.title AS discussion_title, pd.pub_id, p.title AS pub_title,
               m.pseudonym AS author_name, c.committee_name AS appeal_committee_name
        FROM blacklist_appeals ba
        JOIN plagiarism_discussions pd ON ba.discussion_id = pd.discussion_id
        JOIN publications p ON pd.pub_id = p.pub_id
        JOIN members m ON ba.author_id = m.member_id
        JOIN committees c ON ba.appeal_committee_id = c.committee_id
        WHERE ba.appeal_id = ?
    ");
    $stmt->execute([$appeal_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get pending appeals for a committee
function get_committee_appeals($pdo, $committee_id) {
    $stmt = $pdo->prepare("
        SELECT ba.*, pd.title AS discussion_title, p.title AS pub_title, m.pseudonym AS author_name
        FROM blacklist_appeals ba
        JOIN plagiarism_discussions pd ON ba.discussion_id = pd.discussion_id
        JOIN publications p ON pd.pub_id = p.pub_id
        JOIN members m ON ba.author_id = m.member_id
        WHERE ba.appeal_committee_id = ?
        ORDER BY ba.created_at DESC
    ");
    $stmt->execute([$committee_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Cast appeal vote
function cast_appeal_vote($pdo, $appeal_id, $member_id, $vote) {
    $stmt = $pdo->prepare("SELECT 1 FROM appeal_votes WHERE appeal_id = ? AND member_id = ?");
    $stmt->execute([$appeal_id, $member_id]);
    if ($stmt->fetch()) {
        return false; // Already voted
    }
    
    $stmt = $pdo->prepare("INSERT INTO appeal_votes (appeal_id, member_id, vote) VALUES (?, ?, ?)");
    return $stmt->execute([$appeal_id, $member_id, $vote]);
}

// Get appeal votes
function get_appeal_votes($pdo, $appeal_id) {
    $stmt = $pdo->prepare("
        SELECT av.*, m.pseudonym AS voter_name
        FROM appeal_votes av
        JOIN members m ON av.member_id = m.member_id
        WHERE av.appeal_id = ?
    ");
    $stmt->execute([$appeal_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get appeal vote counts
function get_appeal_vote_counts($pdo, $appeal_id) {
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN vote = 'grant' THEN 1 ELSE 0 END) AS grant_votes,
            SUM(CASE WHEN vote = 'deny' THEN 1 ELSE 0 END) AS deny_votes,
            COUNT(*) AS total_votes
        FROM appeal_votes
        WHERE appeal_id = ?
    ");
    $stmt->execute([$appeal_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Decide appeal (committee decision)
function decide_appeal($pdo, $appeal_id, $decision, $decided_by, $decision_reason) {
    $appeal = get_appeal_by_id($pdo, $appeal_id);
    if (!$appeal) {
        return false;
    }
    
    $stmt = $pdo->prepare("UPDATE blacklist_appeals SET status = ?, decided_at = NOW(), decided_by = ?, decision_reason = ? WHERE appeal_id = ?");
    $result = $stmt->execute([$decision, $decided_by, $decision_reason, $appeal_id]);
    
    if ($result) {
        // Update discussion status
        $new_status = ($decision === 'granted') ? 'appeal_granted' : 'appeal_denied';
        $stmt = $pdo->prepare("UPDATE plagiarism_discussions SET status = ? WHERE discussion_id = ?");
        $stmt->execute([$new_status, $appeal['discussion_id']]);
        
        // If appeal granted, restore publication and reduce plagiarism strike count
        if ($decision === 'granted') {
            $stmt = $pdo->prepare("UPDATE publications SET moderation_status = 'approved', rejection_reason = NULL WHERE pub_id = ?");
            $stmt->execute([$appeal['pub_id']]);
            
            // Reduce plagiarism strike count (but not below 0)
            $stmt = $pdo->prepare("UPDATE members SET plagiarism_strike_count = GREATEST(0, plagiarism_strike_count - 1) WHERE member_id = ?");
            $stmt->execute([$appeal['author_id']]);
        }
    }
    
    return $result;
}

// Get discussions that a member can vote on (downloaded the pub, voting is active)
function get_voteable_discussions_for_member($pdo, $member_id) {
    $stmt = $pdo->prepare("
        SELECT pd.*, p.title AS pub_title, c.committee_name
        FROM plagiarism_discussions pd
        JOIN publications p ON pd.pub_id = p.pub_id
        JOIN committees c ON pd.committee_id = c.committee_id
        JOIN download_Rel d ON p.pub_id = d.pub_id AND d.member_id = ?
        WHERE pd.status = 'voting'
        AND pd.voting_ends_at > NOW()
        AND NOT EXISTS (
            SELECT 1 FROM plagiarism_votes pv 
            WHERE pv.discussion_id = pd.discussion_id AND pv.member_id = ?
        )
        ORDER BY pd.voting_ends_at ASC
    ");
    $stmt->execute([$member_id, $member_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get author's appeals
function get_author_appeals($pdo, $author_id) {
    $stmt = $pdo->prepare("
        SELECT ba.*, pd.title AS discussion_title, p.title AS pub_title
        FROM blacklist_appeals ba
        JOIN plagiarism_discussions pd ON ba.discussion_id = pd.discussion_id
        JOIN publications p ON pd.pub_id = p.pub_id
        WHERE ba.author_id = ?
        ORDER BY ba.created_at DESC
    ");
    $stmt->execute([$author_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get discussions where author's content was blacklisted (for appeal eligibility)
function get_author_blacklisted_discussions($pdo, $author_id) {
    $stmt = $pdo->prepare("
        SELECT pd.*, p.title AS pub_title
        FROM plagiarism_discussions pd
        JOIN publications p ON pd.pub_id = p.pub_id
        WHERE p.author_id = ? AND pd.status = 'blacklisted'
        ORDER BY pd.created_at DESC
    ");
    $stmt->execute([$author_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Check if discussion already has an appeal
function discussion_has_appeal($pdo, $discussion_id) {
    $stmt = $pdo->prepare("SELECT 1 FROM blacklist_appeals WHERE discussion_id = ?");
    $stmt->execute([$discussion_id]);
    return $stmt->fetch() !== false;
}

// ============================================
// PRIVATE MESSAGE FUNCTIONS
// ============================================

// Get unread message count for a member
function get_unread_message_count($pdo, $member_id) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM private_messages WHERE recipient_id = ? AND is_read = 0");
        $stmt->execute([$member_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    } catch (PDOException $e) {
        return 0; // Table might not exist yet
    }
}

// Send a private message
function send_private_message($pdo, $sender_id, $recipient_id, $subject, $message_text, $related_pub_id = null, $related_comment_id = null) {
    $stmt = $pdo->prepare("
        INSERT INTO private_messages (sender_id, recipient_id, subject, message_text, related_pub_id, related_comment_id)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$sender_id, $recipient_id, $subject, $message_text, $related_pub_id, $related_comment_id]);
}

// Get inbox messages for a member
function get_inbox_messages($pdo, $member_id) {
    $stmt = $pdo->prepare("
        SELECT pm.*, m.pseudonym AS sender_name, p.title AS pub_title
        FROM private_messages pm
        JOIN members m ON pm.sender_id = m.member_id
        LEFT JOIN publications p ON pm.related_pub_id = p.pub_id
        WHERE pm.recipient_id = ?
        ORDER BY pm.sent_at DESC
    ");
    $stmt->execute([$member_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get sent messages for a member
function get_sent_messages($pdo, $member_id) {
    $stmt = $pdo->prepare("
        SELECT pm.*, m.pseudonym AS recipient_name, p.title AS pub_title
        FROM private_messages pm
        JOIN members m ON pm.recipient_id = m.member_id
        LEFT JOIN publications p ON pm.related_pub_id = p.pub_id
        WHERE pm.sender_id = ?
        ORDER BY pm.sent_at DESC
    ");
    $stmt->execute([$member_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ============================================
// STATISTICS CONFIGURATION
// ============================================

// Flag to enable/disable public statistics display
// Set to false to hide statistics from public view
define('STATISTICS_ENABLED', true);

// ============================================
// STATISTICS HELPER FUNCTIONS
// ============================================

/**
 * Check if statistics feature is enabled
 * @return bool
 */
function is_statistics_enabled() {
    return defined('STATISTICS_ENABLED') && STATISTICS_ENABLED === true;
}

/**
 * Get available years for statistics filtering
 * @param PDO $pdo
 * @return array of years
 */
function get_available_statistics_years($pdo) {
    $years = [];
    
    try {
        // Get years from publications and downloads
        $stmt = $pdo->query("
            SELECT DISTINCT YEAR(upload_time) as year 
            FROM publications 
            WHERE upload_time IS NOT NULL AND moderation_status = 'approved'
            ORDER BY year DESC
        ");
        $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $years = array_filter($results); // Remove nulls
    } catch (PDOException $e) {
        // Return empty array on error
    }
    
    // If no years found, return current year
    if (empty($years)) {
        $years = [date('Y')];
    }
    
    return $years;
}

/**
 * Get content growth statistics (publications, downloads, members per year)
 * @param PDO $pdo
 * @return array
 */
function get_content_growth_statistics($pdo) {
    $stats = [];
    
    try {
        // First get all available years
        $years_query = $pdo->query("
            SELECT DISTINCT year FROM (
                SELECT YEAR(upload_time) as year FROM publications WHERE moderation_status = 'approved' AND upload_time IS NOT NULL
                UNION
                SELECT YEAR(created_at) as year FROM members WHERE created_at IS NOT NULL
            ) all_years
            WHERE year IS NOT NULL
            ORDER BY year DESC
        ");
        $years = $years_query->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($years as $year) {
            // Publications count for this year
            $pub_stmt = $pdo->prepare("SELECT COUNT(*) FROM publications WHERE moderation_status = 'approved' AND YEAR(upload_time) = ?");
            $pub_stmt->execute([$year]);
            $pubs = (int)$pub_stmt->fetchColumn();
            
            // Downloads count for this year
            $dl_stmt = $pdo->prepare("SELECT COUNT(*) FROM download_Rel WHERE YEAR(download_time) = ?");
            $dl_stmt->execute([$year]);
            $downloads = (int)$dl_stmt->fetchColumn();
            
            // Members count for this year
            $mem_stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE YEAR(created_at) = ?");
            $mem_stmt->execute([$year]);
            $members = (int)$mem_stmt->fetchColumn();
            
            $stats[] = [
                'year' => $year,
                'publications' => $pubs,
                'downloads' => $downloads,
                'members' => $members
            ];
        }
    } catch (PDOException $e) {
        // Return empty array on error
    }
    
    return $stats;
}

/**
 * Get annual access statistics (downloads per year)
 * @param PDO $pdo
 * @return array
 */
function get_annual_access_statistics($pdo) {
    $stats = [];
    
    try {
        $stmt = $pdo->query("
            SELECT 
                YEAR(download_time) as year,
                COUNT(*) as downloads
            FROM download_Rel
            WHERE download_time IS NOT NULL
            GROUP BY YEAR(download_time)
            ORDER BY year DESC
        ");
        $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // If no download data, get years from publications
        if (empty($stats)) {
            $stmt = $pdo->query("
                SELECT DISTINCT YEAR(upload_time) as year, 0 as downloads
                FROM publications 
                WHERE moderation_status = 'approved' AND upload_time IS NOT NULL
                ORDER BY year DESC
            ");
            $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        // Return empty array on error
    }
    
    return $stats;
}

/**
 * Get access statistics by country/organization
 * Extracts country from member's organization or address field
 * @param PDO $pdo
 * @param int|null $year Optional year filter
 * @return array
 */
function get_access_by_country_statistics($pdo, $year = null) {
    $stats = [];
    
    try {
        $yearCondition = "";
        $params = [];
        
        if ($year) {
            $yearCondition = "WHERE YEAR(d.download_time) = ?";
            $params[] = $year;
        }
        
        // First check if there are any downloads
        $check = $pdo->query("SELECT COUNT(*) FROM download_Rel");
        $has_downloads = (int)$check->fetchColumn() > 0;
        
        if ($has_downloads) {
            // Extract country from organization field
            $stmt = $pdo->prepare("
                SELECT 
                    CASE 
                        WHEN m.organization LIKE '%Canada%' OR m.address LIKE '%Canada%' THEN 'Canada'
                        WHEN m.organization LIKE '%USA%' OR m.organization LIKE '%United States%' OR m.address LIKE '%USA%' OR m.address LIKE '%United States%' THEN 'United States'
                        WHEN m.organization LIKE '%UK%' OR m.organization LIKE '%United Kingdom%' OR m.address LIKE '%UK%' OR m.address LIKE '%United Kingdom%' THEN 'United Kingdom'
                        WHEN m.organization LIKE '%France%' OR m.address LIKE '%France%' THEN 'France'
                        WHEN m.organization LIKE '%Germany%' OR m.address LIKE '%Germany%' THEN 'Germany'
                        WHEN m.organization LIKE '%China%' OR m.address LIKE '%China%' THEN 'China'
                        WHEN m.organization LIKE '%Japan%' OR m.address LIKE '%Japan%' THEN 'Japan'
                        WHEN m.organization LIKE '%India%' OR m.address LIKE '%India%' THEN 'India'
                        WHEN m.organization LIKE '%Australia%' OR m.address LIKE '%Australia%' THEN 'Australia'
                        WHEN m.organization LIKE '%Brazil%' OR m.address LIKE '%Brazil%' THEN 'Brazil'
                        WHEN m.organization LIKE '%Mexico%' OR m.address LIKE '%Mexico%' THEN 'Mexico'
                        WHEN m.organization LIKE '%Spain%' OR m.address LIKE '%Spain%' THEN 'Spain'
                        WHEN m.organization LIKE '%Italy%' OR m.address LIKE '%Italy%' THEN 'Italy'
                        WHEN m.organization LIKE '%Netherlands%' OR m.address LIKE '%Netherlands%' THEN 'Netherlands'
                        WHEN m.organization LIKE '%Sweden%' OR m.address LIKE '%Sweden%' THEN 'Sweden'
                        WHEN m.organization LIKE '%Switzerland%' OR m.address LIKE '%Switzerland%' THEN 'Switzerland'
                        WHEN m.organization LIKE '%Singapore%' OR m.address LIKE '%Singapore%' THEN 'Singapore'
                        WHEN m.organization LIKE '%South Korea%' OR m.address LIKE '%Korea%' THEN 'South Korea'
                        ELSE COALESCE(SUBSTRING_INDEX(m.organization, ',', -1), 'Unknown')
                    END as country,
                    COUNT(*) as downloads
                FROM download_Rel d
                JOIN members m ON d.member_id = m.member_id
                $yearCondition
                GROUP BY country
                ORDER BY downloads DESC
                LIMIT 20
            ");
            $stmt->execute($params);
            $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            // No downloads yet - show member distribution by organization
            $stmt = $pdo->query("
                SELECT 
                    CASE 
                        WHEN organization LIKE '%Canada%' OR address LIKE '%Canada%' THEN 'Canada'
                        WHEN organization LIKE '%USA%' OR organization LIKE '%United States%' OR address LIKE '%USA%' OR address LIKE '%United States%' THEN 'United States'
                        WHEN organization LIKE '%UK%' OR organization LIKE '%United Kingdom%' OR address LIKE '%UK%' OR address LIKE '%United Kingdom%' THEN 'United Kingdom'
                        ELSE COALESCE(SUBSTRING_INDEX(organization, ',', -1), 'Unknown')
                    END as country,
                    COUNT(*) as downloads
                FROM members
                GROUP BY country
                ORDER BY downloads DESC
                LIMIT 20
            ");
            $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        // Return empty array on error
    }
    
    return $stats;
}

/**
 * Get access statistics by author
 * @param PDO $pdo
 * @param int|null $year Optional year filter
 * @return array
 */
function get_access_by_author_statistics($pdo, $year = null) {
    $stats = [];
    
    try {
        $yearCondition = "";
        $params = [];
        
        if ($year) {
            $yearCondition = "AND YEAR(d.download_time) = ?";
            $params[] = $year;
        }
        
        $stmt = $pdo->prepare("
            SELECT 
                m.member_id,
                m.pseudonym,
                COUNT(DISTINCT p.pub_id) as publication_count,
                COUNT(d.download_id) as downloads
            FROM members m
            JOIN publications p ON m.member_id = p.author_id AND p.moderation_status = 'approved'
            LEFT JOIN download_Rel d ON p.pub_id = d.pub_id $yearCondition
            GROUP BY m.member_id, m.pseudonym
            ORDER BY downloads DESC, publication_count DESC
            LIMIT 20
        ");
        $stmt->execute($params);
        $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Return empty array on error
    }
    
    return $stats;
}

/**
 * Get top downloaded authors (ranked) - includes authors with 0 downloads
 * @param PDO $pdo
 * @param int $limit Number of authors to return
 * @return array
 */
function get_top_downloaded_authors($pdo, $limit = 10) {
    $stats = [];
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                m.member_id,
                m.pseudonym,
                m.orcid_id,
                COUNT(DISTINCT p.pub_id) as publication_count,
                COALESCE(SUM(download_counts.downloads), 0) as total_downloads
            FROM members m
            JOIN publications p ON m.member_id = p.author_id AND p.moderation_status = 'approved'
            LEFT JOIN (
                SELECT pub_id, COUNT(*) as downloads
                FROM download_Rel
                GROUP BY pub_id
            ) download_counts ON p.pub_id = download_counts.pub_id
            GROUP BY m.member_id, m.pseudonym, m.orcid_id
            ORDER BY total_downloads DESC, publication_count DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Return empty array on error
    }
    
    return $stats;
}

/**
 * Get top downloaded publications - includes publications with 0 downloads
 * @param PDO $pdo
 * @param int $limit Number of publications to return
 * @return array
 */
function get_top_downloaded_publications($pdo, $limit = 10) {
    $stats = [];
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                p.pub_id,
                p.title,
                p.topic,
                p.upload_time,
                p.author_id,
                m.pseudonym as author_name,
                COALESCE(COUNT(d.download_id), 0) as download_count
            FROM publications p
            JOIN members m ON p.author_id = m.member_id
            LEFT JOIN download_Rel d ON p.pub_id = d.pub_id
            WHERE p.moderation_status = 'approved'
            GROUP BY p.pub_id, p.title, p.topic, p.upload_time, p.author_id, m.pseudonym
            ORDER BY download_count DESC, p.upload_time DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Return empty array on error
    }
    
    return $stats;
}

/**
 * Get total publications count (approved only)
 * @param PDO $pdo
 * @return int
 */
function get_total_publications_count($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM publications WHERE moderation_status = 'approved'");
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Get total downloads count
 * @param PDO $pdo
 * @return int
 */
function get_total_downloads_count($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM download_Rel");
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Get total members count
 * @param PDO $pdo
 * @return int
 */
function get_total_members_count($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM members");
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Get total donations amount
 * @param PDO $pdo
 * @return float
 */
function get_total_donations_amount($pdo) {
    try {
        $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM donations");
        return (float)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0.0;
    }
}

/**
 * Get monthly statistics for a specific year
 * @param PDO $pdo
 * @param int $year
 * @return array
 */
function get_monthly_statistics($pdo, $year) {
    $stats = [];
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                months.month,
                COALESCE(downloads.count, 0) as downloads,
                COALESCE(pubs.count, 0) as publications
            FROM (
                SELECT 1 as month UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 
                UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 
                UNION SELECT 9 UNION SELECT 10 UNION SELECT 11 UNION SELECT 12
            ) months
            LEFT JOIN (
                SELECT MONTH(download_time) as month, COUNT(*) as count
                FROM download_Rel
                WHERE YEAR(download_time) = ?
                GROUP BY MONTH(download_time)
            ) downloads ON months.month = downloads.month
            LEFT JOIN (
                SELECT MONTH(upload_time) as month, COUNT(*) as count
                FROM publications
                WHERE YEAR(upload_time) = ? AND moderation_status = 'approved'
                GROUP BY MONTH(upload_time)
            ) pubs ON months.month = pubs.month
            ORDER BY months.month
        ");
        $stmt->execute([$year, $year]);
        $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Return empty array on error
    }
    
    return $stats;
}

?>