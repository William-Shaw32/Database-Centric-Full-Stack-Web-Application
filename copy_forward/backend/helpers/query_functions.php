<?php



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
    $stmt = $pdo->prepare("INSERT INTO publications (author_id, title, topic, content) VALUES (?, ?, ?, ?)");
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

// Check if member has downloaded a publication
function has_member_downloaded($pdo, $member_id, $pub_id) {
    try {
        $stmt = $pdo->prepare("SELECT 1 FROM download_Rel WHERE member_id = ? AND pub_id = ?");
        $stmt->execute([$member_id, $pub_id]);
        return $stmt->fetch() !== false;
    } catch (PDOException $e) {
        // Table doesn't exist or some other DB error â†’ treat as "not downloaded"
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
    $stmt = $pdo->prepare("INSERT INTO charities (name, description) VALUES (?, ?)");
    return $stmt->execute([$name, $description]);
}

function update_charity($pdo, $charity_id, $name, $description) {
    $stmt = $pdo->prepare("UPDATE charities SET name = ?, description = ? WHERE charity_id = ?");
    return $stmt->execute([$name, $description, $charity_id]);
}

function delete_charity($pdo, $charity_id) {
    $stmt = $pdo->prepare("DELETE FROM charities WHERE charity_id = ?");
    return $stmt->execute([$charity_id]);
}

// Committee
function create_committee($pdo, $name, $description) {
    $stmt = $pdo->prepare("INSERT INTO committees (name, description) VALUES (?, ?)");
    return $stmt->execute([$name, $description]);
}

function update_committee($pdo, $committee_id, $name, $description) {
    $stmt = $pdo->prepare("UPDATE committees SET name = ?, description = ? WHERE committee_id = ?");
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
        // If download_Rel doesn't exist, just fail silently so page doesn't break
        // You could also log this if you want.
        return false;
    }
}

?>