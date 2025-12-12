<?php
/*
Plagiarism Testing Page
Quick interface for testing the plagiarism strike system
WARNING: For testing/development only - remove in production!
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../../backend/db_config/db.php";
require_once "../../backend/helpers/query_functions.php";

// Check if user is logged in and is admin
if (!isset($_SESSION['member_id']) || !is_administrator($pdo, $_SESSION['member_id'])) {
    die("Access denied. Admin only.");
}

$message = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'start_quick_vote':
                $discussion_id = $_POST['discussion_id'] ?? null;
                $duration = $_POST['duration'] ?? '10 minutes';
                
                if ($discussion_id) {
                    start_discussion_voting($pdo, $discussion_id, $duration);
                    $message = "Started voting on discussion #$discussion_id - ends in $duration";
                }
                break;
                
            case 'finalize_votes':
                $expired = get_expired_voting_discussions($pdo);
                $count = 0;
                foreach ($expired as $discussion) {
                    finalize_voting($pdo, $discussion['discussion_id']);
                    $count++;
                }
                $message = "Finalized $count expired votes";
                break;
                
            case 'manual_blacklist':
                $pub_id = $_POST['pub_id'] ?? null;
                if ($pub_id) {
                    // Get publication info
                    $stmt = $pdo->prepare("SELECT author_id FROM publications WHERE pub_id = ?");
                    $stmt->execute([$pub_id]);
                    $pub = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($pub) {
                        // Get committee
                        $stmt = $pdo->prepare("SELECT committee_id FROM committees WHERE committee_name = 'Plagiarism Review Committee'");
                        $stmt->execute();
                        $committee = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        // Create blacklisted discussion
                        $stmt = $pdo->prepare("
                            INSERT INTO plagiarism_discussions (pub_id, committee_id, initiated_by, title, description, status, voting_result)
                            VALUES (?, ?, ?, 'TEST: Manual Blacklist', 'Testing 3-strike system', 'blacklisted', 'Manually blacklisted for testing')
                        ");
                        $stmt->execute([$pub_id, $committee['committee_id'], $_SESSION['member_id']]);
                        
                        // Reject publication
                        $stmt = $pdo->prepare("UPDATE publications SET moderation_status = 'rejected', rejection_reason = 'TEST: Blacklisted for plagiarism' WHERE pub_id = ?");
                        $stmt->execute([$pub_id]);
                        
                        // Increment plagiarism strike
                        $stmt = $pdo->prepare("UPDATE members SET plagiarism_strike_count = plagiarism_strike_count + 1 WHERE member_id = ?");
                        $stmt->execute([$pub['author_id']]);
                        
                        // Check for 3-strike ban
                        check_and_blacklist_author($pdo, $pub['author_id']);
                        
                        $message = "Publication #$pub_id manually blacklisted - strike added";
                    }
                }
                break;
                
            case 'reset_strikes':
                $member_id = $_POST['member_id'] ?? null;
                if ($member_id) {
                    $stmt = $pdo->prepare("UPDATE members SET plagiarism_strike_count = 0, warning_count = 0 WHERE member_id = ?");
                    $stmt->execute([$member_id]);
                    $message = "Reset strikes for member #$member_id";
                }
                break;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get data for display
$discussions = $pdo->query("
    SELECT pd.*, p.title, m.pseudonym AS author
    FROM plagiarism_discussions pd
    JOIN publications p ON pd.pub_id = p.pub_id
    JOIN members m ON p.author_id = m.member_id
    ORDER BY pd.created_at DESC
    LIMIT 20
")->fetchAll(PDO::FETCH_ASSOC);

$authors = $pdo->query("
    SELECT member_id, pseudonym, role, warning_count, plagiarism_strike_count
    FROM members
    WHERE role IN ('author', 'member')
    ORDER BY plagiarism_strike_count DESC, pseudonym
")->fetchAll(PDO::FETCH_ASSOC);

$available_pubs = $pdo->query("
    SELECT p.pub_id, p.title, m.pseudonym AS author
    FROM publications p
    JOIN members m ON p.author_id = m.member_id
    WHERE p.moderation_status = 'approved'
    AND p.pub_id NOT IN (SELECT pub_id FROM plagiarism_discussions WHERE status = 'blacklisted')
    ORDER BY p.upload_time DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Plagiarism Testing Tools</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #d32f2f; border-bottom: 3px solid #d32f2f; padding-bottom: 10px; }
        h2 { color: #333; border-bottom: 2px solid #ccc; padding-bottom: 5px; margin-top: 30px; }
        .warning { background: #fff3cd; border: 1px solid #ffc107; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .message { background: #d4edda; border: 1px solid #28a745; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .error { background: #f8d7da; border: 1px solid #dc3545; padding: 10px; border-radius: 4px; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f8f9fa; font-weight: bold; }
        .strike-3 { background: #ffebee; font-weight: bold; }
        .strike-2 { background: #fff3e0; }
        .strike-1 { background: #e3f2fd; }
        button { padding: 8px 15px; margin: 5px; cursor: pointer; border: none; border-radius: 4px; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-warning { background: #ffc107; color: black; }
        .btn-success { background: #28a745; color: white; }
        .btn-info { background: #17a2b8; color: white; }
        select, input { padding: 5px; margin: 5px; }
    </style>
</head>
<body>

<div class="container">
    <h1>⚠️ Plagiarism Testing Tools (ADMIN ONLY)</h1>
    
    <div class="warning">
        <strong>WARNING:</strong> This is a testing interface. Remove this page in production!
    </div>
    
    <?php if ($message): ?>
        <div class="message">✓ <?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="error">✗ Error: <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <h2>Quick Actions</h2>
    
    <form method="POST" style="display: inline;">
        <input type="hidden" name="action" value="finalize_votes">
        <button type="submit" class="btn-success">Finalize All Expired Votes</button>
    </form>
    
    <h2>Author Strike Counts</h2>
    <table>
        <tr>
            <th>ID</th>
            <th>Pseudonym</th>
            <th>Role</th>
            <th>Warnings</th>
            <th>Plagiarism Strikes</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($authors as $author): 
            $rowClass = '';
            if ($author['plagiarism_strike_count'] >= 3) $rowClass = 'strike-3';
            elseif ($author['plagiarism_strike_count'] == 2) $rowClass = 'strike-2';
            elseif ($author['plagiarism_strike_count'] == 1) $rowClass = 'strike-1';
        ?>
        <tr class="<?php echo $rowClass; ?>">
            <td><?php echo $author['member_id']; ?></td>
            <td><?php echo htmlspecialchars($author['pseudonym']); ?></td>
            <td><?php echo $author['role']; ?></td>
            <td><?php echo $author['warning_count']; ?></td>
            <td>
                <?php echo $author['plagiarism_strike_count']; ?>
                <?php if ($author['plagiarism_strike_count'] >= 3): ?>
                    <strong>BANNED</strong>
                <?php endif; ?>
            </td>
            <td>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="reset_strikes">
                    <input type="hidden" name="member_id" value="<?php echo $author['member_id']; ?>">
                    <button type="submit" class="btn-warning" onclick="return confirm('Reset strikes?');">Reset Strikes</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    
    <h2>Manual Blacklist (Instant Strike)</h2>
    <p>Instantly blacklist a publication and add a plagiarism strike (skip voting):</p>
    <form method="POST">
        <input type="hidden" name="action" value="manual_blacklist">
        <select name="pub_id" required>
            <option value="">Select Publication...</option>
            <?php foreach ($available_pubs as $pub): ?>
                <option value="<?php echo $pub['pub_id']; ?>">
                    #<?php echo $pub['pub_id']; ?> - <?php echo htmlspecialchars($pub['title']); ?> by <?php echo htmlspecialchars($pub['author']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-danger">Blacklist Now</button>
    </form>
    
    <h2>Recent Plagiarism Discussions</h2>
    <table>
        <tr>
            <th>ID</th>
            <th>Publication</th>
            <th>Author</th>
            <th>Status</th>
            <th>Voting Ends</th>
            <th>Result</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($discussions as $disc): ?>
        <tr>
            <td><?php echo $disc['discussion_id']; ?></td>
            <td><?php echo htmlspecialchars($disc['title']); ?></td>
            <td><?php echo htmlspecialchars($disc['author']); ?></td>
            <td><?php echo $disc['status']; ?></td>
            <td><?php echo $disc['voting_ends_at'] ?? '-'; ?></td>
            <td><?php echo htmlspecialchars($disc['voting_result'] ?? '-'); ?></td>
            <td>
                <?php if ($disc['status'] === 'discussion'): ?>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="start_quick_vote">
                    <input type="hidden" name="discussion_id" value="<?php echo $disc['discussion_id']; ?>">
                    <select name="duration">
                        <option value="5 minutes">5 min</option>
                        <option value="10 minutes" selected>10 min</option>
                        <option value="1 hour">1 hour</option>
                        <option value="1 day">1 day</option>
                    </select>
                    <button type="submit" class="btn-info">Start Vote</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    
    <h2>Testing Instructions</h2>
    <ol>
        <li><strong>Quick Strike Test:</strong> Use "Manual Blacklist" to instantly add strikes to an author</li>
        <li><strong>Vote Test:</strong> Start a discussion with 10-minute voting period</li>
        <li><strong>3-Strike Test:</strong> Manually blacklist 3 publications by same author</li>
        <li><strong>Appeal Test:</strong> Create an appeal through the regular interface</li>
        <li><strong>Reset:</strong> Use "Reset Strikes" to clear an author's strikes</li>
    </ol>
    
    <p><a href="home_page.php">Back to Home</a></p>
</div>

</body>
</html>