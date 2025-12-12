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

# This is a backend php file for handling committee-related actions

session_start(); 
require_once "../db_config/db.php";
require_once "../helpers/query_functions.php";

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
        
        # Use request_join_committee which returns detailed result
        $result = request_join_committee($pdo, $committee_id, $member_id);
        
        if ($result['success']) {
            $_SESSION['success_message'] = $result['message'] ?? "Your request to join the committee has been submitted. A moderator or administrator will review your request.";
        } else {
            $_SESSION['error_message'] = $result['error'] ?? "Unable to join this committee.";
        }
        
        header("Location: ../../frontend/php_pages/committees_page.php");
        exit;
    
    case 'cancel_request':
        $committee_id = $_POST['committee_id'] ?? null;
        
        if ($committee_id === null) {
            $_SESSION['error_message'] = "Invalid committee.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        $result = cancel_committee_request($pdo, $committee_id, $member_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Your join request has been cancelled.";
        } else {
            $_SESSION['error_message'] = "Error cancelling request.";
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
    
    // ==========================================
    // ADMIN/MODERATOR ACTIONS FOR MEMBERSHIP APPROVAL
    // ==========================================
    
    case 'approve_membership':
        # Check if user is admin or moderator
        if (!is_moderator($pdo, $member_id) && !is_administrator($pdo, $member_id)) {
            $_SESSION['error_message'] = "You don't have permission to approve memberships.";
            header("Location: ../../frontend/php_pages/home_page.php");
            exit;
        }
        
        $membership_id = $_POST['membership_id'] ?? null;
        
        if ($membership_id === null) {
            $_SESSION['error_message'] = "Membership ID is required.";
            header("Location: ../../frontend/php_pages/moderation_page.php");
            exit;
        }
        
        $result = approve_committee_membership($pdo, $membership_id, $member_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Committee membership approved.";
        } else {
            $_SESSION['error_message'] = "Failed to approve membership.";
        }
        
        header("Location: " . ($_POST['redirect'] ?? "../../frontend/php_pages/moderation_page.php"));
        exit;
    
    case 'reject_membership':
        # Check if user is admin or moderator
        if (!is_moderator($pdo, $member_id) && !is_administrator($pdo, $member_id)) {
            $_SESSION['error_message'] = "You don't have permission to reject memberships.";
            header("Location: ../../frontend/php_pages/home_page.php");
            exit;
        }
        
        $membership_id = $_POST['membership_id'] ?? null;
        
        if ($membership_id === null) {
            $_SESSION['error_message'] = "Membership ID is required.";
            header("Location: ../../frontend/php_pages/moderation_page.php");
            exit;
        }
        
        $result = reject_committee_membership($pdo, $membership_id, $member_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Committee membership request rejected.";
        } else {
            $_SESSION['error_message'] = "Failed to reject membership.";
        }
        
        header("Location: " . ($_POST['redirect'] ?? "../../frontend/php_pages/moderation_page.php"));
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
        
        $result = create_plagiarism_discussion($pdo, $pub_id, $committee_id, $member_id, $title, $description);
        
        if ($result) {
            $_SESSION['success_message'] = "Discussion started successfully.";
        } else {
            $_SESSION['error_message'] = "Error starting discussion.";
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
        
        $discussion = get_discussion_by_id($pdo, $discussion_id);
        if (!$discussion) {
            $_SESSION['error_message'] = "Discussion not found.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        # Check if user is a committee member
        if (!is_committee_member($pdo, $discussion['committee_id'], $member_id)) {
            $_SESSION['error_message'] = "You must be a committee member to post.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        $result = add_discussion_post($pdo, $discussion_id, $member_id, $content);
        
        if ($result) {
            $_SESSION['success_message'] = "Post added.";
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
        
        # Check if user is a committee member
        if (!is_committee_member($pdo, $discussion['committee_id'], $member_id)) {
            $_SESSION['error_message'] = "You must be a committee member to start voting.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        $result = start_discussion_voting($pdo, $discussion_id, $voting_days);
        
        if ($result) {
            $_SESSION['success_message'] = "Voting started. Members who downloaded the publication can now vote.";
        } else {
            $_SESSION['error_message'] = "Error starting voting.";
        }
        
        header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
        exit;
        
    case 'cast_vote':
        $discussion_id = $_POST['discussion_id'] ?? null;
        $vote = $_POST['vote'] ?? null;
        
        if ($discussion_id === null || $vote === null) {
            $_SESSION['error_message'] = "Invalid vote.";
            header("Location: ../../frontend/php_pages/committees_page.php");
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
        
        # Get appeals committee
        $stmt = $pdo->prepare("SELECT committee_id FROM committees WHERE committee_name LIKE '%Appeal%' LIMIT 1");
        $stmt->execute();
        $appeals_committee = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$appeals_committee) {
            $_SESSION['error_message'] = "Appeals committee not found.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        $result = create_appeal($pdo, $discussion_id, $member_id, $appeals_committee['committee_id'], $appeal_reason);
        
        if ($result) {
            $_SESSION['success_message'] = "Appeal submitted successfully.";
        } else {
            $_SESSION['error_message'] = "Error submitting appeal.";
        }
        
        header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
        exit;
        
    case 'cast_appeal_vote':
        $appeal_id = $_POST['appeal_id'] ?? null;
        $vote = $_POST['vote'] ?? null;
        
        if ($appeal_id === null || $vote === null) {
            $_SESSION['error_message'] = "Invalid vote.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        $appeal = get_appeal_by_id($pdo, $appeal_id);
        if (!$appeal) {
            $_SESSION['error_message'] = "Appeal not found.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        # Check user is a member of the appeals committee
        if (!is_committee_member($pdo, $appeal['appeal_committee_id'], $member_id)) {
            $_SESSION['error_message'] = "You must be an appeals committee member to vote.";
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
        
        if ($appeal_id === null || $decision === null) {
            $_SESSION['error_message'] = "Invalid decision.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        $appeal = get_appeal_by_id($pdo, $appeal_id);
        if (!$appeal) {
            $_SESSION['error_message'] = "Appeal not found.";
            header("Location: ../../frontend/php_pages/committees_page.php");
            exit;
        }
        
        # Check user is a member of the appeals committee
        if (!is_committee_member($pdo, $appeal['appeal_committee_id'], $member_id)) {
            $_SESSION['error_message'] = "You must be an appeals committee member to decide.";
            header("Location: ../../frontend/php_pages/appeal_page.php?appeal_id=" . $appeal_id);
            exit;
        }
        
        $result = decide_appeal($pdo, $appeal_id, $decision, $member_id, $decision_reason);
        
        if ($result) {
            $_SESSION['success_message'] = "Appeal decision recorded.";
        } else {
            $_SESSION['error_message'] = "Error recording decision.";
        }
        
        header("Location: ../../frontend/php_pages/appeal_page.php?appeal_id=" . $appeal_id);
        exit;
    
    case 'accept_blacklist':
        $discussion_id = $_POST['discussion_id'] ?? null;
        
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
        
        # Check if user is the author
        if ($discussion['author_id'] != $member_id) {
            $_SESSION['error_message'] = "Only the author can accept the blacklist decision.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        # Check if discussion is blacklisted
        if ($discussion['status'] !== 'blacklisted') {
            $_SESSION['error_message'] = "This discussion is not in blacklisted status.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        # Update status to accepted
        $stmt = $pdo->prepare("UPDATE plagiarism_discussions SET status = 'accepted' WHERE discussion_id = ?");
        $result = $stmt->execute([$discussion_id]);
        
        if ($result) {
            $_SESSION['success_message'] = "You have accepted the blacklist decision. The plagiarism strike remains on your record.";
        } else {
            $_SESSION['error_message'] = "Error accepting blacklist decision.";
        }
        
        header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
        exit;
    
    case 'finalize_vote':
        $discussion_id = $_POST['discussion_id'] ?? null;
        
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
        
        # Check if user is administrator (only admins can manually finalize)
        if (!is_administrator($pdo, $member_id)) {
            $_SESSION['error_message'] = "Only administrators can manually finalize votes.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        # Check if discussion is in voting status
        if ($discussion['status'] !== 'voting') {
            $_SESSION['error_message'] = "Discussion is not in voting status.";
            header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
            exit;
        }
        
        # Finalize the vote
        $result = finalize_voting($pdo, $discussion_id);
        
        if ($result) {
            $_SESSION['success_message'] = "Vote finalized. Result: " . ucfirst($result);
        } else {
            $_SESSION['error_message'] = "Error finalizing vote.";
        }
        
        header("Location: ../../frontend/php_pages/discussion_page.php?discussion_id=" . $discussion_id);
        exit;
        
    default:
        $_SESSION['error_message'] = "Invalid action.";
        header("Location: ../../frontend/php_pages/committees_page.php");
        exit;
}
?>