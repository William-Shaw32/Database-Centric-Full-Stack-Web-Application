<?php

require_once '../db_config/db.php';


// Member
function create_member($pdo, $pseudonym, $email_address, $password_hash, $orcid_id) {
    $stmt = $pdo->prepare("INSERT INTO members (pseudonym, email_address, password_hash, orcid_id) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$pseudonym, $email_address, $password_hash, $orcid_id]);
}

function update_member($pdo, $member_id, $pseudonym, $email_address, $password_hash, $orcid_id) {
    $stmt = $pdo->prepare("UPDATE members SET pseudonym = ?, email_address = ?, password_hash = ?, orcid_id = ? WHERE member_id = ?");
    return $stmt->execute([$pseudonym, $email_address, $password_hash, $orcid_id, $member_id]);
}

function delete_member($pdo, $member_id) {
    $stmt = $pdo->prepare("DELETE FROM members WHERE member_id = ?");
    return $stmt->execute([$member_id]);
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

function delete_publication($pdo, $pub_id) {
    $stmt = $pdo->prepare("DELETE FROM publications WHERE pub_id = ?");
    return $stmt->execute([$pub_id]);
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

?>
