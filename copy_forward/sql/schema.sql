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
    plagiarism_strike_count INT NOT NULL DEFAULT 0,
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
    moderation_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    moderated_by INT NULL,
    moderated_at DATETIME NULL,
    rejection_reason TEXT NULL,
    FOREIGN KEY (author_id) REFERENCES members(member_id),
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
    moderation_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    moderated_by INT NULL,
    moderated_at DATETIME NULL,
    rejection_reason TEXT NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pub_id) REFERENCES publications(pub_id),
    FOREIGN KEY (author_id) REFERENCES members(member_id),
    FOREIGN KEY (moderated_by) REFERENCES members(member_id)
);

-- Comment Entity
CREATE TABLE IF NOT EXISTS comments
(
    comment_id INT AUTO_INCREMENT PRIMARY KEY,
    pub_id INT NOT NULL,
    commenter_id INT NOT NULL,
    parent_comment_id INT NULL,
    content TEXT NOT NULL,
    comment_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pub_id) REFERENCES publications(pub_id),
    FOREIGN KEY (commenter_id) REFERENCES members(member_id),
    FOREIGN KEY (parent_comment_id) REFERENCES comments(comment_id) ON DELETE CASCADE
);

-- Download Relationship
CREATE TABLE IF NOT EXISTS download_Rel
(
    download_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    pub_id INT NOT NULL,
    download_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(member_id),
    FOREIGN KEY (pub_id) REFERENCES publications(pub_id)
);

-- Invitation Entity
CREATE TABLE IF NOT EXISTS invitations
(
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

-- Charity Entity
CREATE TABLE IF NOT EXISTS charities
(
    charity_id INT AUTO_INCREMENT PRIMARY KEY,
    charity_name VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    website VARCHAR(255),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Charity Suggestions (from members)
CREATE TABLE IF NOT EXISTS charity_suggestions
(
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

-- Donation Entity
CREATE TABLE IF NOT EXISTS donations
(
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

-- Committees (for plagiarism review and appeals)
CREATE TABLE IF NOT EXISTS committees
(
    committee_id INT AUTO_INCREMENT PRIMARY KEY,
    committee_name VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Committee members table (alternative simpler structure)
CREATE TABLE IF NOT EXISTS committee_members
(
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    committee_id INT NOT NULL,
    join_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(member_id),
    FOREIGN KEY (committee_id) REFERENCES committees(committee_id),
    UNIQUE KEY unique_member_committee (member_id, committee_id)
);

-- Committee memberships (with approval workflow)
CREATE TABLE IF NOT EXISTS committee_memberships
(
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

-- Plagiarism Discussions
CREATE TABLE IF NOT EXISTS plagiarism_discussions
(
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

-- Discussion Posts/Messages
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

-- Plagiarism Discussion Comments
CREATE TABLE IF NOT EXISTS plagiarism_comments
(
    comment_id INT AUTO_INCREMENT PRIMARY KEY,
    discussion_id INT NOT NULL,
    member_id INT NOT NULL,
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (discussion_id) REFERENCES plagiarism_discussions(discussion_id),
    FOREIGN KEY (member_id) REFERENCES members(member_id)
);

-- Plagiarism Votes
CREATE TABLE IF NOT EXISTS plagiarism_votes
(
    vote_id INT AUTO_INCREMENT PRIMARY KEY,
    discussion_id INT NOT NULL,
    member_id INT NOT NULL,
    vote ENUM('blacklist', 'clear') NOT NULL,
    voted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (discussion_id) REFERENCES plagiarism_discussions(discussion_id),
    FOREIGN KEY (member_id) REFERENCES members(member_id),
    UNIQUE KEY unique_discussion_vote (discussion_id, member_id)
);

-- Blacklist Appeals - for authors of blacklisted content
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

-- For invitation codes
CREATE TABLE IF NOT EXISTS invitation_codes 
(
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

 CREATE TABLE IF NOT EXISTS content_warnings
(
    warning_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    issued_by INT NOT NULL,
    reason TEXT NOT NULL,
    content_type VARCHAR(50) NULL,  -- Type of content: 'publication', 'comment', etc.
    content_id INT NULL,             -- ID of the content that triggered the warning
    pub_id INT NULL,                 -- Legacy column for backward compatibility
    acknowledged TINYINT(1) DEFAULT 0,
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(member_id),
    FOREIGN KEY (issued_by) REFERENCES members(member_id),
    FOREIGN KEY (pub_id) REFERENCES publications(pub_id)
);

-- Insert default committees
INSERT IGNORE INTO committees (committee_name, description) VALUES 
    ('Plagiarism Review Committee', 'Committee responsible for reviewing and discussing potential plagiarism cases'),
    ('Appeals Committee', 'Independent committee responsible for handling appeals from authors whose content has been blacklisted');

-- Insert default charities (optional seed data)
INSERT IGNORE INTO charities (charity_name, description, website) VALUES
    ('Red Cross', 'International humanitarian organization', 'https://www.redcross.org'),
    ('Doctors Without Borders', 'Medical humanitarian organization', 'https://www.doctorswithoutborders.org'),
    ('UNICEF', 'United Nations Children''s Fund', 'https://www.unicef.org');