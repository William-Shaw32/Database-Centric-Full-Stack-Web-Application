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
    email_address VARCHAR(255) UNIQUE NOT NULL,   -- Email adress
    password_hash VARCHAR(255) NOT NULL,          -- Password hashed by PHP
    orcid_id VARCHAR(255)                         -- Orcid or author id, nullable
);

-- Publication Entity
CREATE TABLE publications
(
    pub_id INT AUTO_INCREMENT PRIMARY KEY,                     -- Primary key
    author_id INT NOT NULL,                                    -- Author id, from member id
    title VARCHAR(255) NOT NULL,                               -- Title
    content TEXT NOT NULL,                                     -- Text content from text file
    upload_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   -- Upload timestamp
    FOREIGN KEY (author_id) REFERENCES Members(member_id)      -- Foreign key constraint
);

-- Download Relation
CREATE TABLE download_Rel
(
    download_id INT AUTO_INCREMENT PRIMARY KEY,                  -- Primary key (Increments even when same member downloads same publication multiple times)
    member_id INT NOT NULL,                                      -- Member who downloaded
    pub_id INT NOT NULL,                                         -- Publication that was downloaded
    download_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   -- Download timestamp
    FOREIGN KEY (member_id) REFERENCES Members(member_id),       -- Foreign key constraint
    FOREIGN KEY (pub_id) REFERENCES Publications(pub_id)         -- Foreign key constraint
);

-- Donations Relation
CREATE TABLE donations
(
    donation_id INT AUTO_INCREMENT PRIMARY KEY,                  -- Primary key
    member_id INT NOT NULL,                                      -- Member who donated
    pub_id INT NOT NULL,                                         -- Publication that was donated to
    amount DECIMAL(10, 2) NOT NULL,                              -- Donation amount
    donation_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   -- Donation timestamp
    FOREIGN KEY (member_id) REFERENCES Members(member_id),        -- Foreign key constraint
    FOREIGN KEY (pub_id) REFERENCES Publications(pub_id)         -- Foreign key constraint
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

