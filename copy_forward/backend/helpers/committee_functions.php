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

COMMITTEE VOTING SYSTEM - Query Functions
*/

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

// Check if member is in a committee
function is_committee_member($pdo, $committee_id, $member_id) {
    $stmt = $pdo->prepare("SELECT 1 FROM committee_memberships WHERE committee_id = ? AND member_id = ? AND is_active = 1");
    $stmt->execute([$committee_id, $member_id]);
    return $stmt->fetch() !== false;
}

// Join a committee (volunteer)
function join_committee($pdo, $committee_id, $member_id) {
    // Check if already a member
    $stmt = $pdo->prepare("SELECT membership_id, is_active FROM committee_memberships WHERE committee_id = ? AND member_id = ?");
    $stmt->execute([$committee_id, $member_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        if ($existing['is_active']) {
            return false; // Already active member
        }
        // Reactivate membership
        $stmt = $pdo->prepare("UPDATE committee_memberships SET is_active = 1, joined_at = NOW() WHERE membership_id = ?");
        return $stmt->execute([$existing['membership_id']]);
    }
    
    $stmt = $pdo->prepare("INSERT INTO committee_memberships (committee_id, member_id) VALUES (?, ?)");
    return $stmt->execute([$committee_id, $member_id]);
}

// Leave a committee
function leave_committee($pdo, $committee_id, $member_id) {
    $stmt = $pdo->prepare("UPDATE committee_memberships SET is_active = 0 WHERE committee_id = ? AND member_id = ?");
    return $stmt->execute([$committee_id, $member_id]);
}

// Get member's committees
function get_member_committees($pdo, $member_id) {
    $stmt = $pdo->prepare("
        SELECT c.*, cm.joined_at 
        FROM committees c 
        JOIN committee_memberships cm ON c.committee_id = cm.committee_id 
        WHERE cm.member_id = ? AND cm.is_active = 1
        ORDER BY c.committee_name
    ");
    $stmt->execute([$member_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get committee members
function get_committee_members($pdo, $committee_id) {
    $stmt = $pdo->prepare("
        SELECT m.member_id, m.pseudonym, cm.joined_at 
        FROM members m 
        JOIN committee_memberships cm ON m.member_id = cm.member_id 
        WHERE cm.committee_id = ? AND cm.is_active = 1
        ORDER BY cm.joined_at
    ");
    $stmt->execute([$committee_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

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
function start_discussion_voting($pdo, $discussion_id, $voting_days = 7) {
    $voting_ends = date('Y-m-d H:i:s', strtotime("+{$voting_days} days"));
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
        
        // Issue warning to author
        issue_warning($pdo, $discussion['author_id'], 'publication', $discussion['pub_id'], 'Content blacklisted for plagiarism by community vote', $discussion['initiated_by']);
        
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
        AND pd.status IN ('blacklisted', 'appeal_denied')
    ");
    $stmt->execute([$author_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] ?? 0;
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
            VALUES (?, 'publication', 0, 'You have been blacklisted for repeated plagiarism (3 offenses). All your work has been suspended and you are no longer allowed to post material.', ?)
        ");
        $stmt->execute([$author_id, $author_id]); // Self-issued system warning
        
        // Update warning count
        $stmt = $pdo->prepare("UPDATE members SET warning_count = warning_count + 1, last_warning_at = NOW() WHERE member_id = ?");
        $stmt->execute([$author_id]);
        
        return true;
    }
    
    return false;
}

// Check if an author is blacklisted (has 3+ plagiarism strikes)
function is_author_blacklisted($pdo, $author_id) {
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
        
        // If appeal granted, restore publication
        if ($decision === 'granted') {
            $stmt = $pdo->prepare("UPDATE publications SET moderation_status = 'approved', rejection_reason = NULL WHERE pub_id = ?");
            $stmt->execute([$appeal['pub_id']]);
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
?>