<?php
session_start();

include __DIR__ . '/../db_config/db.php';
require_once "../helpers/query_functions.php";

$action = $_POST['action'] ?? '';
$type = $_POST['type'] ?? '';
$member_id = $_SESSION['member_id'] ?? null;

// MEMBERS
if ($type === 'member') {
    $pseudonym = $_POST['pseudonym'] ?? '';
    $email_address = $_POST['email_address'] ?? '';
    $password_hash = $_POST['password'] ?? '';
    $orcid_id = $_POST['orcid_id'] ?? '';

    if ($action === 'create') create_member($pdo, $pseudonym, $email_address, $password_hash, $orcid_id);
    if ($action === 'update') {
        $id = $_POST['member_id'] ?? 0;
        update_member($pdo, $id, $pseudonym, $email_address, $password_hash, $orcid_id);
    }
    if ($action === 'delete') {
        $id = $_POST['member_id'] ?? 0;
        delete_member($pdo, $id);
    }
}

// PUBLICATIONS
if ($type === 'publication') {
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';

    if ($action === 'create') create_publication($pdo, $member_id, $title, $content);
    if ($action === 'update') {
        $id = $_POST['pub_id'] ?? 0;
        update_publication($pdo, $id, $member_id, $title, $content);
    }
    if ($action === 'delete') {
        $id = $_POST['pub_id'] ?? 0;
        delete_publication($pdo, $id);
    }
}

// CHARITIES
if ($type === 'charity') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';

    if ($action === 'create') create_charity($pdo, $name, $description);
    if ($action === 'update') {
        $id = $_POST['charity_id'] ?? 0;
        update_charity($pdo, $id, $name, $description);
    }
    if ($action === 'delete') {
        $id = $_POST['charity_id'] ?? 0;
        delete_charity($pdo, $id);
    }
}

// COMMITTEES
if ($type === 'committee') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';

    if ($action === 'create') create_committee($pdo, $name, $description);
    if ($action === 'update') {
        $id = $_POST['committee_id'] ?? 0;
        update_committee($pdo, $id, $name, $description);
    }
    if ($action === 'delete') {
        $id = $_POST['committee_id'] ?? 0;
        delete_committee($pdo, $id);
    }
}
?>
