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
?>

<?php

# This is a backend php file for handling committee-related actions

session_start(); 
require_once "../db_config/db.php";
require_once "../helpers/query_functions.php";
require_once "../helpers/committee_functions.php";

# Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    $_SESSION['error_message'] = "You must be logged in.";
    header("Location: ../../frontend/php_pages/login_page.php");
    exit;
}

$member_id = $_SESSION['member_id'];
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'join':
        $committee_id = $_POST['committee_id'] ?? null;
        
        if ($committee_id === null) {
            $_SESSION['error_message'] = "Invalid committee.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        $result = join_committee($pdo, $committee_id, $member_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Successfully joined the committee.";
        } else {
            $_SESSION['error_message'] = "You are already a member of this committee.";
        }
        
        header("Location: ../../frontend/php_pages/committees_page.php");
        exit;
        
    case 'leave':
        $committee_id = $_POST['committee_id'] ?? null;
        
        if ($committee_id === null) {
            $_SESSION['error_message'] = "Invalid committee.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        $result = leave_committee($pdo, $committee_id, $member_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Successfully left the committee.";
        } else {
            $_SESSION['error_message'] = "Error leaving committee.";
        }
        
        header("Location: ../../frontend/php_pages/committees_page.php");
        exit;
        
    case 'create_discussion':
        $committee_id = $_POST['committee_id'] ?? null;
        $pub_id = $_POST['pub_id'] ?? null;
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if ($committee_id === null || $pub_id === null || $title === '' || $description === '') {
            $_SESSION['error_message'] = "All fields are required.";
            header("Location: ../../frontend/php_pages/committee_page.php?committee_id=" . $committee_id);
            exit;
        }
        
        # Check if user is a committee member
        if (!is_committee_member($pdo, $committee_id, $member_id)) {
            $_SESSION['error_message'] = "You must be a committee member to start discussions.";
            header("Location: ../../frontend/php_pages/committee_page.php?committee_id=" . $committee_id);
            exit;
        }
        
        # Check if publication exists and is approved
        $pub = get_publication_by_id($pdo, $pub_id);
        if (!$pub || $pub['moderation_status'] !== 'approved') {
            $_SESSION['error_message'] = "Publication not found or not approved.";
            header("Location: ../../frontend/php_pages/committee_page.php?committee_id=" . $committee_id);
            exit;
        }
        
        $result = create_plagiarism_discussion($pdo, $pub_id, $committee_id, $member_id, $title, $description);
        
        if ($result) {
            $_SESSION['success_message'] = "Discussion created successfully.";
        } else {
            $_SESSION['error_message'] = "Error creating discussion.";
        }
        
        header("Location: ../../frontend/php_pages/committee_page.php?committee_id=" . $committee_id);
        exit;
        
    case 'add_post':
        $discussion_id = $_POST['discussion_id'] ?? null;
        $content = trim($_POST['content'] ?? '');
        
        if ($discussion_id === null || $content === '') {
            $_SESSION['error_message'] = "Content is required.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        # Get discussion to check committee membership
        $discussion = get_discussion_by_id($pdo, $discussion_id);
        if (!$discussion) {
            $_SESSION['error_message'] = "Discussion not found.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        if (!is_committee_member($pdo, $discussion['committee_id'], $member_id)) {
            $_SESSION['error_message'] = "You must be a committee member to post.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        $result = add_discussion_post($pdo, $discussion_id, $member_id, $content);
        
        if ($result) {
            $_SESSION['success_message'] = "Post added successfully.";
        } else {
            $_SESSION['error_message'] = "Error adding post.";
        }
        
        header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
        exit;
        
    case 'start_voting':
        $discussion_id = $_POST['discussion_id'] ?? null;
        $voting_days = intval($_POST['voting_days'] ?? 7);
        
        if ($discussion_id === null) {
            $_SESSION['error_message'] = "Invalid discussion.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        $discussion = get_discussion_by_id($pdo, $discussion_id);
        if (!$discussion) {
            $_SESSION['error_message'] = "Discussion not found.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        if (!is_committee_member($pdo, $discussion['committee_id'], $member_id)) {
            $_SESSION['error_message'] = "You must be a committee member to start voting.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        if ($discussion['status'] !== 'discussion') {
            $_SESSION['error_message'] = "Voting can only be started during discussion phase.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        $result = start_discussion_voting($pdo, $discussion_id, $voting_days);
        
        if ($result) {
            $_SESSION['success_message'] = "Voting has started. Members who downloaded the publication can now vote.";
        } else {
            $_SESSION['error_message'] = "Error starting voting.";
        }
        
        header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
        exit;
        
    case 'cast_vote':
        $discussion_id = $_POST['discussion_id'] ?? null;
        $vote = $_POST['vote'] ?? null;
        
        if ($discussion_id === null || !in_array($vote, ['blacklist', 'clear'])) {
            $_SESSION['error_message'] = "Invalid vote.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        $discussion = get_discussion_by_id($pdo, $discussion_id);
        if (!$discussion) {
            $_SESSION['error_message'] = "Discussion not found.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        # Check voting is active
        if ($discussion['status'] !== 'voting' || strtotime($discussion['voting_ends_at']) <= time()) {
            $_SESSION['error_message'] = "Voting is not active for this discussion.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        # Check user has downloaded the publication
        if (!has_member_downloaded($pdo, $member_id, $discussion['pub_id'])) {
            $_SESSION['error_message'] = "You must download the publication to vote.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        # Check user is not the author
        if ($discussion['author_id'] == $member_id) {
            $_SESSION['error_message'] = "You cannot vote on discussions about your own content.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        $result = cast_plagiarism_vote($pdo, $discussion_id, $member_id, $vote);
        
        if ($result) {
            $_SESSION['success_message'] = "Vote cast successfully.";
        } else {
            $_SESSION['error_message'] = "You have already voted on this discussion.";
        }
        
        header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
        exit;
        
    case 'create_appeal':
        $discussion_id = $_POST['discussion_id'] ?? null;
        $appeal_reason = trim($_POST['appeal_reason'] ?? '');
        
        if ($discussion_id === null || $appeal_reason === '') {
            $_SESSION['error_message'] = "Appeal reason is required.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        $discussion = get_discussion_by_id($pdo, $discussion_id);
        if (!$discussion) {
            $_SESSION['error_message'] = "Discussion not found.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        # Check user is the author
        if ($discussion['author_id'] != $member_id) {
            $_SESSION['error_message'] = "Only the author can appeal.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        # Check discussion is blacklisted
        if ($discussion['status'] !== 'blacklisted') {
            $_SESSION['error_message'] = "Can only appeal blacklisted content.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        # Check no existing appeal
        if (discussion_has_appeal($pdo, $discussion_id)) {
            $_SESSION['error_message'] = "An appeal already exists for this discussion.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        # Find appeals committee (different from the plagiarism committee)
        $all_committees = get_all_committees($pdo);
        $appeal_committee_id = null;
        foreach ($all_committees as $comm) {
            if (strpos(strtolower($comm['committee_name']), 'appeal') !== false && 
                $comm['committee_id'] != $discussion['committee_id']) {
                $appeal_committee_id = $comm['committee_id'];
                break;
            }
        }
        
        if ($appeal_committee_id === null) {
            $_SESSION['error_message'] = "No appeals committee available.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        $result = create_appeal($pdo, $discussion_id, $member_id, $appeal_committee_id, $appeal_reason);
        
        if ($result) {
            $_SESSION['success_message'] = "Appeal submitted successfully. The appeals committee will review your case.";
        } else {
            $_SESSION['error_message'] = "Error submitting appeal.";
        }
        
        header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
        exit;
        
    case 'cast_appeal_vote':
        $appeal_id = $_POST['appeal_id'] ?? null;
        $vote = $_POST['vote'] ?? null;
        
        if ($appeal_id === null || !in_array($vote, ['grant', 'deny'])) {
            $_SESSION['error_message'] = "Invalid vote.";
            header("Location: ../../frontend/php_pages/appeal_page.php?appeal_id=" . $appeal_id);
            exit;
        }
        
        $appeal = get_appeal_by_id($pdo, $appeal_id);
        if (!$appeal) {
            $_SESSION['error_message'] = "Appeal not found.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        # Check user is committee member
        if (!is_committee_member($pdo, $appeal['appeal_committee_id'], $member_id)) {
            $_SESSION['error_message'] = "You must be an appeals committee member to vote.";
            header("Location: ../../frontend/php_pages/appeal_page.php?appeal_id=" . $appeal_id);
            exit;
        }
        
        if ($appeal['status'] !== 'pending') {
            $_SESSION['error_message'] = "This appeal has already been decided.";
            header("Location: ../../frontend/php_pages/appeal_page.php?appeal_id=" . $appeal_id);
            exit;
        }
        
        $result = cast_appeal_vote($pdo, $appeal_id, $member_id, $vote);
        
        if ($result) {
            $_SESSION['success_message'] = "Vote cast successfully.";
        } else {
            $_SESSION['error_message'] = "You have already voted on this appeal.";
        }
        
        header("Location: ../../frontend/php_pages/appeal_page.php?appeal_id=" . $appeal_id);
        exit;
        
    case 'decide_appeal':
        $appeal_id = $_POST['appeal_id'] ?? null;
        $decision = $_POST['decision'] ?? null;
        $decision_reason = trim($_POST['decision_reason'] ?? '');
        
        if ($appeal_id === null || !in_array($decision, ['granted', 'denied']) || $decision_reason === '') {
            $_SESSION['error_message'] = "All fields are required.";
            header("Location: ../../frontend/php_pages/appeal_page.php?appeal_id=" . $appeal_id);
            exit;
        }
        
        $appeal = get_appeal_by_id($pdo, $appeal_id);
        if (!$appeal) {
            $_SESSION['error_message'] = "Appeal not found.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        if (!is_committee_member($pdo, $appeal['appeal_committee_id'], $member_id)) {
            $_SESSION['error_message'] = "You must be an appeals committee member.";
            header("Location: ../../frontend/php_pages/appeal_page.php?appeal_id=" . $appeal_id);
            exit;
        }
        
        $result = decide_appeal($pdo, $appeal_id, $decision, $member_id, $decision_reason);
        
        if ($result) {
            $_SESSION['success_message'] = "Appeal decision recorded. " . 
                ($decision === 'granted' ? "Publication has been restored." : "Blacklist upheld.");
        } else {
            $_SESSION['error_message'] = "Error recording decision.";
        }
        
        header("Location: ../../frontend/php_pages/appeal_page.php?appeal_id=" . $appeal_id);
        exit;
        
    default:
        $_SESSION['error_message'] = "Invalid action.";
        header("Location: ../../frontend/php_pages/committees_page.php");
        exit;
}
?>