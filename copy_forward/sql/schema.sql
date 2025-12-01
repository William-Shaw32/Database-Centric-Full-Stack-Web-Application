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

-- This file will contain the database schema for the entire project


-- Member Entity
CREATE TABLE members
(
    member_id INT AUTO_INCREMENT PRIMARY KEY,     -- Primary key
    pseudonym VARCHAR(255) UNIQUE NOT NULL,       -- Anonymous Pseudonym
    email_address VARCHAR(255) UNIQUE NOT NULL,   -- Primary email
    password_hash VARCHAR(255) NOT NULL,          -- Password hashed by PHP
    orcid_id VARCHAR(255),                        -- ORCID iD for authors, nullable for members

    full_name VARCHAR(255) NOT NULL,              -- Real name
    organization VARCHAR(255) NOT NULL,           -- Organization
    address TEXT NOT NULL,                        -- Postal address
    recovery_email VARCHAR(255) UNIQUE NOT NULL,         -- Recovery email address

    role ENUM('member','author','moderator','administrator') NOT NULL DEFAULT 'member', -- Type of account

    inviter_member_id INT NULL,                   -- The member who introduced this user
    matrix_code TEXT,                             -- Verification matrix (e.g. 5x5 characters)
    matrix_expires_at DATETIME,                   -- Expiry date/time of current matrix
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, -- Account creation timestamp
    
    -- Warning system for content moderation
    warning_count INT NOT NULL DEFAULT 0,         -- Number of warnings received
    last_warning_at DATETIME NULL,                -- Timestamp of last warning

    FOREIGN KEY (inviter_member_id) REFERENCES members(member_id)
);


-- Publication Entity
CREATE TABLE publications
(
    pub_id INT AUTO_INCREMENT PRIMARY KEY,                     -- Primary key
    author_id INT NOT NULL,                                    -- Author id, from member id
    title VARCHAR(255) NOT NULL,                               -- Title
    topic VARCHAR(255),                                         -- Topic, nullable
    content TEXT NOT NULL,                                     -- Text content from text file
    upload_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   -- Upload timestamp
    derived_from_pub_id INT NULL,                              -- If this is a derived work, reference to original
    
    -- Moderation status
    moderation_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    moderated_by INT NULL,                                     -- Moderator who reviewed
    moderated_at DATETIME NULL,                                -- When it was moderated
    rejection_reason TEXT NULL,                                -- Reason if rejected
    
    FOREIGN KEY (author_id) REFERENCES members(member_id),     -- Foreign key constraint
    FOREIGN KEY (derived_from_pub_id) REFERENCES publications(pub_id), -- Reference to parent publication
    FOREIGN KEY (moderated_by) REFERENCES members(member_id)   -- Moderator reference
);

-- Publication Update Requests (for author edits that need moderation)
CREATE TABLE publication_updates
(
    update_id INT AUTO_INCREMENT PRIMARY KEY,
    pub_id INT NOT NULL,                                       -- Original publication
    author_id INT NOT NULL,                                    -- Author making the update
    new_title VARCHAR(255) NOT NULL,                           -- New title
    new_topic VARCHAR(255),                                    -- New topic
    new_content TEXT NOT NULL,                                 -- New content
    update_reason TEXT,                                        -- Reason for update (e.g., fixing errors from comments)
    
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,  -- When update was submitted
    moderation_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    moderated_by INT NULL,                                     -- Moderator who reviewed
    moderated_at DATETIME NULL,                                -- When it was moderated
    rejection_reason TEXT NULL,                                -- Reason if rejected
    
    FOREIGN KEY (pub_id) REFERENCES publications(pub_id),
    FOREIGN KEY (author_id) REFERENCES members(member_id),
    FOREIGN KEY (moderated_by) REFERENCES members(member_id)
);

-- Content Warnings (blacklisted content records)
CREATE TABLE content_warnings
(
    warning_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,                                    -- Member who was warned
    content_type ENUM('publication', 'update', 'comment') NOT NULL, -- Type of content
    content_id INT NOT NULL,                                   -- ID of the rejected content
    reason TEXT NOT NULL,                                      -- Reason for warning
    issued_by INT NOT NULL,                                    -- Moderator who issued warning
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    acknowledged BOOLEAN NOT NULL DEFAULT 0,                   -- Whether member acknowledged the warning
    
    FOREIGN KEY (member_id) REFERENCES members(member_id),
    FOREIGN KEY (issued_by) REFERENCES members(member_id)
);

-- Download Relation
CREATE TABLE download_Rel
(
    download_id INT AUTO_INCREMENT PRIMARY KEY,                  -- Primary key (Increments even when same member downloads same publication multiple times)
    member_id INT NOT NULL,                                      -- Member who downloaded
    pub_id INT NOT NULL,                                         -- Publication that was downloaded
    download_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   -- Download timestamp
    FOREIGN KEY (member_id) REFERENCES members(member_id),       -- Foreign key constraint
    FOREIGN KEY (pub_id) REFERENCES publications(pub_id)         -- Foreign key constraint
);

-- Donations Relation
CREATE TABLE IF NOT EXISTS donations
(
    donation_id INT AUTO_INCREMENT PRIMARY KEY,                  -- Primary key
    member_id INT NOT NULL,                                      -- Member who donated
    pub_id INT NOT NULL,                                         -- Publication that was donated to
    amount DECIMAL(10, 2) NOT NULL,                              -- Donation amount
    donation_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   -- Donation timestamp
    FOREIGN KEY (member_id) REFERENCES members(member_id),        -- Foreign key constraint
    FOREIGN KEY (pub_id) REFERENCES publications(pub_id)         -- Foreign key constraint
);

-- Committees Entity
CREATE TABLE committees
(
    committee_id INT AUTO_INCREMENT PRIMARY KEY,     -- Primary key
    committee_name VARCHAR(255) UNIQUE NOT NULL,      -- Committee name
    description TEXT NOT NULL                         -- Committee description
);

-- Committee_members Relation (OLD - kept for compatibility)
CREATE TABLE committee_members
(
    member_id INT AUTO_INCREMENT PRIMARY KEY,   -- Primary key
    committee_id INT NOT NULL,                             -- Committee id
    join_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,  -- Join timestamp
    FOREIGN KEY (committee_id) REFERENCES committees(committee_id),  -- Foreign key constraint
    FOREIGN KEY (member_id) REFERENCES members(member_id)           -- Foreign key constraint
);

-- Charities Entity
CREATE TABLE charities
(
    charity_id INT AUTO_INCREMENT PRIMARY KEY,     -- Primary key
    charity_name VARCHAR(255) UNIQUE NOT NULL,      -- Charity name
    description TEXT NOT NULL                        -- Charity description
);

-- Comments Entity
CREATE TABLE comments
(
    comment_id INT AUTO_INCREMENT PRIMARY KEY,
    pub_id INT NOT NULL, -- publication the comment belong to
    member_id INT NOT NULL, -- who wrote the comment
    comment_text TEXT NOT NULL, -- actual comment
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, -- timestamp of when comment is written
    is_author_response BOOLEAN NOT NULL DEFAULT 0, -- 0 = reader comment/1 = author response
    parent_comment_id INT NULL, -- for replies / author responses

    FOREIGN KEY (pub_id) REFERENCES publications(pub_id), -- linking comment to associated publication
    FOREIGN KEY (member_id) REFERENCES members(member_id), -- linking comment to the member who post it
    FOREIGN KEY (parent_comment_id) REFERENCES comments(comment_id) -- allows sys. to identify which comment this one is replying to
);


-- ============================================================================
-- COMMITTEE VOTING SYSTEM - Plagiarism Discussion and Appeal Tables
-- ============================================================================

-- Committee membership (members volunteer for committees)
CREATE TABLE IF NOT EXISTS committee_memberships
(
    membership_id INT AUTO_INCREMENT PRIMARY KEY,
    committee_id INT NOT NULL,
    member_id INT NOT NULL,
    joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN NOT NULL DEFAULT 1,
    
    FOREIGN KEY (committee_id) REFERENCES committees(committee_id),
    FOREIGN KEY (member_id) REFERENCES members(member_id),
    UNIQUE KEY unique_committee_member (committee_id, member_id)
);

-- Plagiarism discussions initiated by committee members
CREATE TABLE IF NOT EXISTS plagiarism_discussions
(
    discussion_id INT AUTO_INCREMENT PRIMARY KEY,
    pub_id INT NOT NULL,                                        -- Publication being discussed
    committee_id INT NOT NULL,                                  -- Committee handling this discussion
    initiated_by INT NOT NULL,                                  -- Committee member who started discussion
    title VARCHAR(255) NOT NULL,                                -- Discussion title
    description TEXT NOT NULL,                                  -- Description of plagiarism concern
    status ENUM('discussion', 'voting', 'blacklisted', 'cleared', 'appealing', 'appeal_granted', 'appeal_denied') NOT NULL DEFAULT 'discussion',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    voting_started_at DATETIME NULL,                            -- When voting period started
    voting_ends_at DATETIME NULL,                               -- When voting period ends
    voting_result VARCHAR(50) NULL,                             -- Result summary
    
    FOREIGN KEY (pub_id) REFERENCES publications(pub_id),
    FOREIGN KEY (committee_id) REFERENCES committees(committee_id),
    FOREIGN KEY (initiated_by) REFERENCES members(member_id)
);

-- Discussion messages/posts
CREATE TABLE IF NOT EXISTS discussion_posts
(
    post_id INT AUTO_INCREMENT PRIMARY KEY,
    discussion_id INT NOT NULL,
    member_id INT NOT NULL,                                     -- Committee member posting
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (discussion_id) REFERENCES plagiarism_discussions(discussion_id),
    FOREIGN KEY (member_id) REFERENCES members(member_id)
);

-- Votes on plagiarism (by members who downloaded the publication)
CREATE TABLE IF NOT EXISTS plagiarism_votes
(
    vote_id INT AUTO_INCREMENT PRIMARY KEY,
    discussion_id INT NOT NULL,
    member_id INT NOT NULL,                                     -- Voter (must have downloaded the pub)
    vote ENUM('blacklist', 'clear') NOT NULL,                   -- Vote decision
    voted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (discussion_id) REFERENCES plagiarism_discussions(discussion_id),
    FOREIGN KEY (member_id) REFERENCES members(member_id),
    UNIQUE KEY unique_vote (discussion_id, member_id)           -- One vote per member per discussion
);

-- Appeals by authors of blacklisted content
CREATE TABLE IF NOT EXISTS blacklist_appeals
(
    appeal_id INT AUTO_INCREMENT PRIMARY KEY,
    discussion_id INT NOT NULL,                                 -- Original discussion that led to blacklist
    author_id INT NOT NULL,                                     -- Author appealing
    appeal_committee_id INT NOT NULL,                           -- Independent committee handling appeal
    appeal_reason TEXT NOT NULL,                                -- Author's appeal argument
    status ENUM('pending', 'granted', 'denied') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at DATETIME NULL,
    decision_reason TEXT NULL,                                  -- Committee's decision explanation
    decided_by INT NULL,                                        -- Committee member who made decision
    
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
    member_id INT NOT NULL,                                     -- Committee member voting
    vote ENUM('grant', 'deny') NOT NULL,
    voted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (appeal_id) REFERENCES blacklist_appeals(appeal_id),
    FOREIGN KEY (member_id) REFERENCES members(member_id),
    UNIQUE KEY unique_appeal_vote (appeal_id, member_id)
);

-- Insert default committees
INSERT INTO committees (committee_name, description) VALUES 
('Plagiarism Review Committee', 'Committee responsible for reviewing and discussing potential plagiarism cases'),
('Appeals Committee', 'Independent committee responsible for handling appeals from authors whose content has been blacklisted');