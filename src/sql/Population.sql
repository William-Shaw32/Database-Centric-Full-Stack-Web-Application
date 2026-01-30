    -- -------------
    -- Members
    -- -------------
    

    -- MATRIX FOR ALL STARTING MEMBERS
    
    /* 
          1   2   3   4   5
    A     3   G   O   B   B
    B     E   B   3   A   2
    C     8   K   G   R   Z
    D     U   G   B   Y   K
    E     D   C   F   X   R
    */

    -- PASSWORD FOR ALL STARTING MEMBERS: Password123!@#

    INSERT INTO members 
    (pseudonym, email_address, password_hash, orcid_id, full_name, organization, address, recovery_email, role, inviter_member_id, matrix_code, matrix_expires_at)
    VALUES
    ('AtlasKeeper', 'admin@gmail.com', '$2b$10$f5.IoDiaX81o0pikoL3JrO2S3mDucv83pdu/jir2GT4u1L7Xy04JK', '0000-0002-9811-4720',
     'Mara Isolde Renn', 'CopyForward HQ', '412 Crescent Road, Montreal, QC', 'mara.renn.recover@gmail.com',
     'administrator', NULL, '3GOBB\nEB3A2\n8KGRZ\nUGBYK\nDCFXR', '2100-01-09 21:55:02');

    INSERT INTO members 
    (pseudonym, email_address, password_hash, orcid_id, full_name, organization, address, recovery_email, role, inviter_member_id, matrix_code, matrix_expires_at)
    VALUES
    ('NorthWind', 'moderator.northwind@cfp.global', '$2b$10$f5.IoDiaX81o0pikoL3JrO2S3mDucv83pdu/jir2GT4u1L7Xy04JK', '0000-0003-4029-1187',
     'Silas Thornewood', 'Independent Ethics Council', '97 Ash Grove Lane, Ottawa, ON', 'silas.thornewood.help@gmail.com',
     'moderator', 1, '3GOBB\nEB3A2\n8KGRZ\nUGBYK\nDCFXR', '2100-01-09 21:55:02');

    INSERT INTO members 
    (pseudonym, email_address, password_hash, orcid_id, full_name, organization, address, recovery_email, role, inviter_member_id, matrix_code, matrix_expires_at)
    VALUES
    ('InkVoyager', 'ink.voyager@literati.press', '$2b$10$f5.IoDiaX81o0pikoL3JrO2S3mDucv83pdu/jir2GT4u1L7Xy04JK', '0000-0001-9923-5510',
     'Daphne Mirecourt', 'Literati Press', '201 Brookline Street, Halifax, NS', 'daphne.backup@mailbox.org',
     'author', 2, '3GOBB\nEB3A2\n8KGRZ\nUGBYK\nDCFXR', '2100-01-09 21:55:02');

    INSERT INTO members 
    (pseudonym, email_address, password_hash, orcid_id, full_name, organization, address, recovery_email, role, inviter_member_id, matrix_code, matrix_expires_at)
    VALUES
    ('QuillHarbor', 'quill.harbor@marinerjournals.com', '$2b$10$f5.IoDiaX81o0pikoL3JrO2S3mDucv83pdu/jir2GT4u1L7Xy04JK', '0000-0001-4082-7744',
     'Jonas Marwick Rell', 'Mariner Research Journals', '18 Gull’s Crest Road, St. John’s, NL', 'jonas.rell.recover@protonmail.com',
     'author', 1, '3GOBB\nEB3A2\n8KGRZ\nUGBYK\nDCFXR', '2100-01-09 21:55:02');

    INSERT INTO members 
    (pseudonym, email_address, password_hash, orcid_id, full_name, organization, address, recovery_email, role, inviter_member_id, matrix_code, matrix_expires_at)
    VALUES
    ('SablePen', 'sable.pen@obscuriaresearch.org', '$2b$10$f5.IoDiaX81o0pikoL3JrO2S3mDucv83pdu/jir2GT4u1L7Xy04JK', '0000-0002-7721-6631',
     'Clara Évrault', 'Obscuria Research Cooperative', '44 Rue des Montagnards, Québec City, QC',
     'clara.evrault.contact@outlook.fr', 'author', 3, '3GOBB\nEB3A2\n8KGRZ\nUGBYK\nDCFXR', '2100-01-09 21:55:02');

    INSERT INTO members 
    (pseudonym, email_address, password_hash, orcid_id, full_name, organization, address, recovery_email, role, inviter_member_id, matrix_code, matrix_expires_at)
    VALUES
    ('MistScanner', 'mist.scanner@cloudmail.net', '$2b$10$f5.IoDiaX81o0pikoL3JrO2S3mDucv83pdu/jir2GT4u1L7Xy04JK', NULL,
     'Everett Rowan Bell', 'Freelance Analyst', '7 Willowlight Ave, Victoria, BC', 'everett.rowan.bell.recover@gmail.com',
     'member', 4, '3GOBB\nEB3A2\n8KGRZ\nUGBYK\nDCFXR', '2100-01-09 21:55:02');

    INSERT INTO members 
    (pseudonym, email_address, password_hash, orcid_id, full_name, organization, address, recovery_email, role, inviter_member_id, matrix_code, matrix_expires_at)
    VALUES
    ('LumenFrost', 'lumen.frost@skyhaven.io', '$2b$10$f5.IoDiaX81o0pikoL3JrO2S3mDucv83pdu/jir2GT4u1L7Xy04JK', NULL,
     'Rhea Linden Voss', 'Skyhaven Technologies', '903 Alder Peak Road, Calgary, AB', 'rhea.voss.reset@skyhaven.io',
     'member', 1, '3GOBB\nEB3A2\n8KGRZ\nUGBYK\nDCFXR', '2100-01-09 21:55:02');

    INSERT INTO members 
    (pseudonym, email_address, password_hash, orcid_id, full_name, organization, address, recovery_email, role, inviter_member_id, matrix_code, matrix_expires_at)
    VALUES
    ('HarborEcho', 'echo.harbor@tidemail.ca', '$2b$10$f5.IoDiaX81o0pikoL3JrO2S3mDucv83pdu/jir2GT4u1L7Xy04JK', NULL,
     'Tobias Arlen Shore', 'North Coast Institute', '15 Brinewharf Court, Vancouver, BC', 'tobias.shore.recover@tidemail.ca',
     'member', 6, '3GOBB\nEB3A2\n8KGRZ\nUGBYK\nDCFXR', '2100-01-09 21:55:02');



    -- -------------
    -- Publications
    -- -------------


    -- 1: Approved
    INSERT INTO publications
    (author_id, title, topic, content, moderation_status, moderated_by, moderated_at)
    VALUES
    (
        3,
        'Recursive Authorship and the Ethics of Citation',
        'scholarly communication',
        'This essay examines how recursive citation chains mask the true origins of ideas across collaborative, digital-first ecosystems. It proposes a transparent provenance ledger to help differentiate remixing, reuse, and plagiarism without discouraging open experimentation.',
        'approved',
        2,
        NOW()
    );

    -- 2: Approved
    INSERT INTO publications
    (author_id, title, topic, content, moderation_status, moderated_by, moderated_at)
    VALUES
    (
        3,
        'Ghost Revisions: When Edits Rewrite History Without Notice',
        'digital integrity',
        'An analysis of silent revisions in online publishing platforms. The essay highlights how even small edits, when unrecorded, can distort public memory and proposes cryptographically anchored edit histories as a safeguard.',
        'approved',
        1,
        NOW()
    );

    -- 3: Pending
    INSERT INTO publications
    (author_id, title, topic, content, moderation_status)
    VALUES
    (
        3,
        'The Reader as Co-Curator: Crowdsourcing Scholarly Validation',
        'peer review futures',
        'This manuscript explores how readers, rather than formal reviewers, might collaboratively shape the validation of research in decentralized communities. The model emphasizes transparency and trust-building through participatory annotation.',
        'pending'
    );

    -- 4: Approved
    INSERT INTO publications
    (author_id, title, topic, content, moderation_status, moderated_by, moderated_at)
    VALUES
    (
        4,
        'Tidal Archives: Preserving At-Risk Research on a Shifting Web',
        'digital preservation',
        'A study on rescuing valuable, independently hosted research from link rot and infrastructural fragility. Proposes a community-owned archival mirror system that authors can optionally join.',
        'approved',
        2,
        NOW()
    );

    -- 5: Rejected (example of a moderated rejection)
    INSERT INTO publications
    (author_id, title, topic, content, moderation_status, moderated_by, moderated_at, rejection_reason)
    VALUES
    (
        4,
        'Silent Appropriations in Decentralized Publishing',
        'ethics',
        'A provocative editorial claiming that decentralized publishing may unintentionally encourage unattributed reuse. While the thesis is compelling, the submission includes claims requiring stronger sourcing.',
        'rejected',
        2,
        NOW(),
        'Insufficient citations for key assertions; author invited to revise.'
    );

    -- 6: Pending
    INSERT INTO publications
    (author_id, title, topic, content, moderation_status)
    VALUES
    (
        4,
        'Metadata Cascades: How Small Errors Propagate Across the Scholarly Web',
        'information science',
        'This article highlights how errors in a single metadata field—such as publication year or author order—can spread across indexing platforms, recommendation engines, and citation aggregators, ultimately distorting the scholarly record.',
        'pending'
    );

    -- 7: Approved
    INSERT INTO publications
    (author_id, title, topic, content, moderation_status, moderated_by, moderated_at)
    VALUES
    (
        5,
        'Shadow Versions: When Preprints Diverge from the Published Record',
        'publication integrity',
        'This piece examines how preprint versions differ from finalized publications. It proposes reputation-aware diff tools to make semantic discrepancies visible to readers and reviewers.',
        'approved',
        1,
        NOW()
    );

    -- 8: Approved
    INSERT INTO publications
    (author_id, title, topic, content, moderation_status, moderated_by, moderated_at)
    VALUES
    (
        5,
        'The Aesthetic of Anonymity in Academic Writing',
        'authorship studies',
        'A reflection on how anonymity—voluntary or enforced—reshapes academic tone, rhetorical freedom, and perceived credibility. Suggests a middle ground between personal voice and protective detachment.',
        'approved',
        2,
        NOW()
    );

    -- 9: Pending
    INSERT INTO publications
    (author_id, title, topic, content, moderation_status)
    VALUES
    (
        5,
        'Hyperlocal Knowledge: Documenting Community Expertise in Open Archives',
        'knowledge equity',
        'This submission argues that community-based expertise often predates academic research yet receives limited archival visibility. It outlines guidelines for ethically recording and crediting such knowledge in open repositories.',
        'pending'
    );

    -- -------------
    -- Downloads
    -- -------------

    INSERT INTO download_Rel (member_id, pub_id) VALUES
        (6, 1),  -- MistScanner downloads InkVoyager
        (7, 1),  -- LumenFrost downloads same pub
        (8, 4),  -- HarborEcho downloads QuillHarbor
        (6, 4),  -- MistScanner again
        (7, 7),  -- LumenFrost downloads SablePen
        (2, 5),  -- Moderator checks a rejected piece
        (3, 8),  -- InkVoyager reads SablePen
        (4, 3),  -- QuillHarbor reads InkVoyager
        (5, 9);  -- SablePen checks own hyperlocal piece


