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
CREATE TABLE Members
(
    member_id INT AUTO_INCREMENT PRIMARY KEY,     -- Primary key
    pseudonym VARCHAR(255) UNIQUE NOT NULL,       -- Anonymous Pseudonym
    email_address VARCHAR(255) UNIQUE NOT NULL,   -- Email adress
    password_hash VARCHAR(255) NOT NULL,          -- Password hashed by PHP
    orcid_id VARCHAR(255)                         -- Orcid or author id, nullable
);

-- Publication Entity
CREATE TABLE Publications
(
    pub_id INT AUTO_INCREMENT PRIMARY KEY,                     -- Primary key
    author_id INT NOT NULL,                                    -- Author id, from member id
    title VARCHAR(255) NOT NULL,                               -- Title
    content TEXT NOT NULL,                                     -- Text content from text file
    upload_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   -- Upload timestamp
    FOREIGN KEY (author_id) REFERENCES Members(member_id)      -- Foreign key constraint
);

-- Download Relation
CREATE TABLE Download_Rel
(
    download_id INT AUTO_INCREMENT PRIMARY KEY,                  -- Primary key (Increments even when same member downloads same publication multiple times)
    member_id INT NOT NULL,                                      -- Member who downloaded
    pub_id INT NOT NULL,                                         -- Publication that was downloaded
    download_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   -- Download timestamp
    FOREIGN KEY (member_id) REFERENCES Members(member_id),       -- Foreign key constraint
    FOREIGN KEY (pub_id) REFERENCES Publications(pub_id)         -- Foreign key constraint
);


