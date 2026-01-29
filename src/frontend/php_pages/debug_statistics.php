<?php
/*
 * Debug script to check statistics data
 * Place this in frontend/php_pages/ and run it to see what's in your database
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../../backend/db_config/db.php";

echo "<h1>Statistics Debug Info</h1>";

// Check publications
echo "<h2>Publications</h2>";
try {
    $stmt = $pdo->query("SELECT pub_id, title, author_id, moderation_status FROM publications LIMIT 10");
    $pubs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Total publications found: " . count($pubs) . "</p>";
    if (!empty($pubs)) {
        echo "<table border='1'><tr><th>ID</th><th>Title</th><th>Author ID</th><th>Status</th></tr>";
        foreach ($pubs as $p) {
            echo "<tr><td>{$p['pub_id']}</td><td>{$p['title']}</td><td>{$p['author_id']}</td><td>{$p['moderation_status']}</td></tr>";
        }
        echo "</table>";
    }
    
    // Check approved count
    $stmt = $pdo->query("SELECT COUNT(*) FROM publications WHERE moderation_status = 'approved'");
    $approved = $stmt->fetchColumn();
    echo "<p><strong>Approved publications: $approved</strong></p>";
    
} catch (PDOException $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}

// Check members with publications
echo "<h2>Members (Authors)</h2>";
try {
    $stmt = $pdo->query("
        SELECT m.member_id, m.pseudonym, m.orcid_id, COUNT(p.pub_id) as pub_count
        FROM members m
        LEFT JOIN publications p ON m.member_id = p.author_id
        GROUP BY m.member_id, m.pseudonym, m.orcid_id
        LIMIT 10
    ");
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Members found: " . count($members) . "</p>";
    if (!empty($members)) {
        echo "<table border='1'><tr><th>ID</th><th>Pseudonym</th><th>ORCID</th><th>Publications</th></tr>";
        foreach ($members as $m) {
            echo "<tr><td>{$m['member_id']}</td><td>{$m['pseudonym']}</td><td>{$m['orcid_id']}</td><td>{$m['pub_count']}</td></tr>";
        }
        echo "</table>";
    }
} catch (PDOException $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}

// Check downloads
echo "<h2>Downloads</h2>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM download_Rel");
    $downloads = $stmt->fetchColumn();
    echo "<p>Total downloads: $downloads</p>";
    
    if ($downloads > 0) {
        $stmt = $pdo->query("SELECT * FROM download_Rel LIMIT 5");
        $dl_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<pre>" . print_r($dl_list, true) . "</pre>";
    }
} catch (PDOException $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}

// Test the actual query used in statistics
echo "<h2>Test Statistics Query (Top Authors)</h2>";
try {
    $stmt = $pdo->query("
        SELECT 
            m.member_id,
            m.pseudonym,
            m.orcid_id,
            COUNT(DISTINCT p.pub_id) as publication_count,
            COALESCE(SUM(download_counts.downloads), 0) as total_downloads
        FROM members m
        JOIN publications p ON m.member_id = p.author_id AND p.moderation_status = 'approved'
        LEFT JOIN (
            SELECT pub_id, COUNT(*) as downloads
            FROM download_Rel
            GROUP BY pub_id
        ) download_counts ON p.pub_id = download_counts.pub_id
        GROUP BY m.member_id, m.pseudonym, m.orcid_id
        ORDER BY total_downloads DESC, publication_count DESC
        LIMIT 10
    ");
    $authors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Authors with approved publications: " . count($authors) . "</p>";
    if (!empty($authors)) {
        echo "<pre>" . print_r($authors, true) . "</pre>";
    } else {
        echo "<p style='color:orange'><strong>No authors found! This means either:</strong></p>";
        echo "<ul>";
        echo "<li>No publications have moderation_status = 'approved'</li>";
        echo "<li>No members have publications</li>";
        echo "</ul>";
    }
} catch (PDOException $e) {
    echo "<p style='color:red'>Query Error: " . $e->getMessage() . "</p>";
}

// Test the actual query used for top publications
echo "<h2>Test Statistics Query (Top Publications)</h2>";
try {
    $stmt = $pdo->query("
        SELECT 
            p.pub_id,
            p.title,
            p.topic,
            p.upload_time,
            p.author_id,
            p.moderation_status,
            m.pseudonym as author_name,
            COALESCE(COUNT(d.download_id), 0) as download_count
        FROM publications p
        JOIN members m ON p.author_id = m.member_id
        LEFT JOIN download_Rel d ON p.pub_id = d.pub_id
        WHERE p.moderation_status = 'approved'
        GROUP BY p.pub_id, p.title, p.topic, p.upload_time, p.author_id, p.moderation_status, m.pseudonym
        ORDER BY download_count DESC, p.upload_time DESC
        LIMIT 10
    ");
    $pubs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Approved publications found: " . count($pubs) . "</p>";
    if (!empty($pubs)) {
        echo "<pre>" . print_r($pubs, true) . "</pre>";
    } else {
        echo "<p style='color:orange'><strong>No approved publications found!</strong></p>";
    }
} catch (PDOException $e) {
    echo "<p style='color:red'>Query Error: " . $e->getMessage() . "</p>";
}

echo "<hr><p><a href='home_page.php'>Back to Home</a></p>";
?>