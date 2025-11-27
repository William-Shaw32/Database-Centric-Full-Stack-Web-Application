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
    // Insert warning record
    $stmt = $pdo->prepare("INSERT INTO content_warnings (member_id, content_type, content_id, reason, issued_by) VALUES (?, ?, ?, ?, ?)");
    $result = $stmt->execute([$member_id, $content_type, $content_id, $reason, $issued_by]);
    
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

?>