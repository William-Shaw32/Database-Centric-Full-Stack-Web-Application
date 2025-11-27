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

    role ENUM('member','author') NOT NULL DEFAULT 'member', -- Type of account

    inviter_member_id INT NULL,                   -- The member who introduced this user
    matrix_code TEXT,                             -- Verification matrix (e.g. 5x5 characters)
    matrix_expires_at DATETIME,                   -- Expiry date/time of current matrix
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, -- Account creation timestamp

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
    FOREIGN KEY (author_id) REFERENCES members(member_id),     -- Foreign key constraint
    FOREIGN KEY (derived_from_pub_id) REFERENCES publications(pub_id) -- Reference to parent publication
);

-- Download Relation
CREATE TABLE IF NOT EXISTS download_Rel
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

-- Committee_members Relation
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
CREATE TABLE Comments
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